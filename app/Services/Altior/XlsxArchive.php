<?php

namespace App\Services\Altior;

use ZipArchive;

/**
 * Archive .xlsx non fiable (spécification 003, R16, R17 ; ADR 0012) :
 * contrôles avant toute lecture, puis accès aux seules parties demandées.
 *
 * - format réel vérifié : signature ZIP avant l'ouverture, puis type de
 *   classeur déclaré ; macros refusées même dans un .xlsm renommé ;
 * - taille décompressée et ratio de compression plafonnés deux fois : tailles
 *   annoncées par l'archive, puis octets réellement décompressés (l'annonce
 *   peut mentir) ;
 * - XML en UTF-8 sans DOCTYPE : ni entité externe, ni expansion d'entités,
 *   ni contournement par un autre encodage ;
 * - rien n'est extrait sur le disque.
 */
final class XlsxArchive
{
    /** Taille décompressée totale (un export de 500 lignes fait moins de 1 Mo). */
    public const MAX_UNCOMPRESSED_BYTES = 10 * 1024 * 1024;

    /** Taille décompressée rapportée à la taille compressée (une bombe dépasse 1 000). */
    public const MAX_COMPRESSION_RATIO = 100;

    private const MAX_ENTRIES = 1000;

    private const MAX_DECLARATION_LENGTH = 200;

    /** Attributs par balise : une balise d'Excel en porte une vingtaine au plus. */
    private const MAX_ATTRIBUTES = 64;

    private const ZIP_SIGNATURE = "PK\x03\x04";

    /** Signature des anciens .xls et des classeurs protégés par mot de passe. */
    private const OLE_SIGNATURE = "\xD0\xCF\x11\xE0";

    /** Type déclaré d'un classeur .xlsx sans macros. */
    private const WORKBOOK_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';

    private int $bytesRead = 0;

    private function __construct(private readonly ZipArchive $zip, private readonly int $maxBytes) {}

    public static function open(string $path): self
    {
        $signature = file_get_contents($path, false, null, 0, 4);

        if ($signature === self::OLE_SIGNATURE) {
            throw new AltiorFileRefused('Le fichier est protégé par un mot de passe ou dans un ancien format Excel. Enregistrez-le en .xlsx, sans mot de passe.');
        }

        $zip = new ZipArchive;

        if ($signature !== self::ZIP_SIGNATURE || $zip->open($path, ZipArchive::RDONLY) !== true) {
            throw AltiorFileRefused::unreadable();
        }

        $archive = new self($zip, min(self::MAX_UNCOMPRESSED_BYTES, self::MAX_COMPRESSION_RATIO * (int) filesize($path)));
        $archive->check();

        return $archive;
    }

    /**
     * Partie XML obligatoire de l'archive.
     */
    public function xml(string $name): string
    {
        return $this->optionalXml($name) ?? throw AltiorFileRefused::unreadable();
    }

    public function optionalXml(string $name): ?string
    {
        $entry = $this->zip->statName($name);

        if ($entry === false) {
            return null;
        }

        // Un flux abîmé émet un avertissement et rend un contenu partiel :
        // l'intégrité est contrôlée plus bas (taille et CRC).
        $stream = @$this->zip->getStream($name);

        if ($stream === false) {
            throw AltiorFileRefused::unreadable();
        }

        $content = @stream_get_contents($stream, $this->maxBytes - $this->bytesRead + 1);
        fclose($stream);

        if ($content === false) {
            throw AltiorFileRefused::unreadable();
        }

        $this->bytesRead += strlen($content);

        if ($this->bytesRead > $this->maxBytes) {
            throw self::tooLarge();
        }

        if (strlen($content) !== $entry['size'] || crc32($content) !== $entry['crc']) {
            throw AltiorFileRefused::unreadable();
        }

        return self::safeXml($content);
    }

    private function check(): void
    {
        if ($this->zip->numFiles > self::MAX_ENTRIES) {
            throw self::tooLarge();
        }

        $total = 0;

        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $entry = $this->zip->statIndex($i);

            if ($entry === false || $entry['encryption_method'] !== ZipArchive::EM_NONE) {
                throw AltiorFileRefused::unreadable();
            }

            $total += $entry['size'];

            if ($entry['size'] > self::MAX_COMPRESSION_RATIO * $entry['comp_size']) {
                throw self::tooLarge();
            }

            if (preg_match('/vbaProject|vbaData|macrosheets|dialogsheets/i', $entry['name']) === 1) {
                throw self::macros();
            }
        }

        if ($total > $this->maxBytes) {
            throw self::tooLarge();
        }

        // Références de caractères décodées et commentaires écartés : ils ne
        // peuvent ni masquer un type à macros, ni simuler le type attendu.
        $xml = $this->xml('[Content_Types].xml');
        $types = html_entity_decode($xml, ENT_QUOTES | ENT_XML1, 'UTF-8');

        if (preg_match('/macroEnabled|vbaProject|ms-excel\.(intl)?macrosheet/i', $types) === 1) {
            throw self::macros();
        }

        if (! str_contains((string) preg_replace('/<!--.*?-->/s', '', $xml), self::WORKBOOK_TYPE)) {
            throw AltiorFileRefused::unreadable();
        }
    }

    /**
     * Seule une déclaration XML courte et complète est admise : une
     * déclaration démesurée pourrait cacher un autre encodage, et avec lui un
     * DOCTYPE. Le lecteur impose aussi l'UTF-8 et refuse tout DOCTYPE.
     */
    private static function safeXml(string $content): string
    {
        $start = str_starts_with($content, "\xEF\xBB\xBF") ? 3 : 0;
        $declaration = substr($content, $start, self::MAX_DECLARATION_LENGTH);
        $safeStart = str_starts_with($declaration, '<?xml')
            ? preg_match('/^<\?xml\s[^<>?]*\?>/', $declaration, $matches) === 1
                && preg_match('/encoding\s*=\s*["\'](?!utf-8["\'])/i', $matches[0]) === 0
            : trim($content) !== '';

        if (! $safeStart
            || str_contains($content, "\0")
            || ! mb_check_encoding($content, 'UTF-8')
            || stripos($content, '<!DOCTYPE') !== false
            || self::hasOversizedTag($content)) {
            throw AltiorFileRefused::unreadable();
        }

        return $content;
    }

    /**
     * Balise aux attributs trop nombreux : leur lecture par libxml prend un
     * temps proportionnel au carré de leur nombre. Un échec du motif vaut refus.
     */
    private static function hasOversizedTag(string $content): bool
    {
        $attribute = '\s++[^\s=<>]++\s*+=\s*+(?:"[^"<]*+"|\'[^\'<]*+\')';

        return preg_match('/<[^\s<>\/!?]++(?:'.$attribute.'){'.(self::MAX_ATTRIBUTES + 1).'}/', $content) !== 0;
    }

    private static function macros(): AltiorFileRefused
    {
        return new AltiorFileRefused('Le fichier contient des macros : import refusé. Exportez-le de nouveau depuis Altior.');
    }

    private static function tooLarge(): AltiorFileRefused
    {
        return new AltiorFileRefused('Le contenu du fichier est trop volumineux : import refusé.');
    }
}
