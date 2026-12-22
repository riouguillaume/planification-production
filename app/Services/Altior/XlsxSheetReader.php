<?php

namespace App\Services\Altior;

use DateTimeImmutable;
use Generator;
use XMLReader;

/**
 * Lecture limitée d'une feuille .xlsx (spécification 003, R4, R5 ; ADR
 * 0012) : textes, nombres, dates et erreurs, avec le numéro de ligne Excel.
 * Lecture au fil de l'eau : aucune mémoire n'est réservée d'après les
 * dimensions annoncées par le fichier.
 *
 * Aucune formule n'est calculée : seule la dernière valeur enregistrée par
 * Excel est lue (R5). Mises en forme, lignes masquées et liens sont ignorés.
 */
final class XlsxSheetReader
{
    /**
     * Cellules, lignes et textes partagés lus au plus, vides compris (R17) :
     * 500 lignes de 40 colonnes, pour 4 colonnes utiles.
     */
    public const MAX_ITEMS = 20_000;

    /** Longueur d'un texte : limite d'Excel, vérifiée avant tout traitement (R17). */
    private const MAX_TEXT_LENGTH = 32_767;

    /** Octets d'un format de nombre (255 caractères au plus dans Excel). */
    private const MAX_FORMAT_LENGTH = 1_020;

    private const MAX_LINE = 1_048_576;

    /** Colonnes lues : au-delà, les cellules sont ignorées. */
    private const MAX_COLUMNS = 256;

    /** Formats de nombre prédéfinis d'Excel qui affichent une date. */
    private const BUILT_IN_DATE_FORMATS = [14, 15, 16, 17, 22, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 50, 51, 52, 53, 54, 55, 56, 57, 58];

    /** @var list<string> */
    private array $sharedStrings;

    /** @var array<int, true> styles de cellule qui affichent une date */
    private array $dateStyles;

    private bool $uses1904Dates = false;

    private string $sheetPath;

    public function __construct(private readonly XlsxArchive $archive, string $sheetName)
    {
        $this->sheetPath = $this->locateSheet($sheetName);
        $this->sharedStrings = $this->readSharedStrings();
        $this->dateStyles = $this->readDateStyles();
    }

    /**
     * Lignes de la feuille : numéro de ligne Excel => cellules par index de
     * colonne (0 pour A). Les cellules vides, ou ne contenant que des espaces
     * même insécables, sont absentes.
     *
     * @return Generator<int, array<int, XlsxCell>>
     */
    public function rows(): Generator
    {
        $items = 0;
        $line = 0;
        $column = -1;
        $cells = [];
        $type = 'n';
        $style = 0;
        $text = null;

        foreach ($this->nodes($this->archive->xml($this->sheetPath)) as [$kind, $name, $reader]) {
            if ($kind === XMLReader::ELEMENT) {
                if (in_array($name, ['row', 'c'], true)) {
                    self::limit(++$items);
                }

                switch ($name) {
                    case 'row':
                        $line = (int) ($reader->getAttribute('r') ?? $line + 1);
                        $column = -1;
                        $cells = [];

                        if ($line < 1 || $line > self::MAX_LINE) {
                            throw AltiorFileRefused::unreadable();
                        }
                        break;
                    case 'c':
                        $column = $this->columnIndex($reader->getAttribute('r')) ?? $column + 1;
                        $type = $reader->getAttribute('t') ?? 'n';
                        $style = (int) $reader->getAttribute('s');
                        $text = null;
                        break;
                    case 'v':
                    case 'is':
                        $text = '';
                        break;
                }
            } elseif ($kind === XMLReader::TEXT) {
                if ($text !== null && in_array($name, ['v', 't'], true)) {
                    $text .= $reader->value;
                }
            } elseif ($name === 'c') {
                if ($text !== null && $column < self::MAX_COLUMNS) {
                    $cell = $this->cell($type, $style, $text);

                    if ($cell->isError() || $cell->value !== '') {
                        $cells[$column] = $cell;
                    }
                }

                $text = null;
            } elseif ($name === 'row') {
                yield $line => $cells;
            }
        }
    }

    private static function limit(int $items): void
    {
        if ($items > self::MAX_ITEMS) {
            throw new AltiorFileRefused('Le fichier contient trop de cellules. Supprimez les lignes et colonnes inutiles, même vides, puis réessayez.');
        }
    }

    private function cell(string $type, int $style, string $raw): XlsxCell
    {
        return match ($type) {
            's' => new XlsxCell(XlsxCell::TEXT, $this->sharedString(trim($raw))),
            'e' => new XlsxCell(XlsxCell::ERROR, ''),
            'd' => self::dateOrText(preg_match('/^\d{4}-\d{2}-\d{2}(?=T|$)/', trim($raw), $matches) === 1 ? $matches[0] : null, $raw),
            'n' => self::dateOrText(isset($this->dateStyles[$style]) && is_numeric(trim($raw)) ? $this->dateFromSerial((float) $raw) : null, $raw),
            default => new XlsxCell(XlsxCell::TEXT, self::text($raw)),
        };
    }

    private static function dateOrText(?string $date, string $raw): XlsxCell
    {
        return $date === null ? new XlsxCell(XlsxCell::TEXT, self::text($raw)) : new XlsxCell(XlsxCell::DATE, $date);
    }

    private function sharedString(string $index): string
    {
        if ($index === '') {
            return '';
        }

        return ctype_digit($index) && isset($this->sharedStrings[(int) $index])
            ? $this->sharedStrings[(int) $index]
            : throw AltiorFileRefused::unreadable();
    }

    /**
     * Texte nettoyé (AltiorText::clean), '' si vide. Un texte partagé n'est
     * nettoyé qu'une fois, quel que soit le nombre de cellules qui le citent.
     */
    private static function text(string $raw): string
    {
        if (mb_strlen($raw) > self::MAX_TEXT_LENGTH) {
            throw new AltiorFileRefused('Le fichier contient une cellule trop longue : import refusé.');
        }

        return AltiorText::clean(self::unescape($raw)) ?? '';
    }

    /**
     * Numéro de jour Excel vers date civile, sans fuseau ; heure ignorée.
     * Null hors du calendrier d'Excel.
     */
    private function dateFromSerial(float $serial): ?string
    {
        $days = (int) floor(max(-1.0, min($serial, 2_958_466.0)));

        if ($days < 0 || $days > 2_958_465) {
            return null;
        }

        $origin = new DateTimeImmutable($this->uses1904Dates ? '1904-01-01 UTC' : '1899-12-30 UTC');

        return $origin->modify("+{$days} days")->format('Y-m-d');
    }

    private function locateSheet(string $sheetName): string
    {
        $wanted = AltiorText::key($sheetName);
        $relationId = null;
        $sheets = 0;

        foreach ($this->nodes($this->archive->xml('xl/workbook.xml')) as [$kind, $name, $reader]) {
            if ($kind !== XMLReader::ELEMENT) {
                continue;
            }

            if ($name === 'workbookPr') {
                $this->uses1904Dates = in_array($reader->getAttribute('date1904'), ['1', 'true'], true);
            } elseif ($name === 'sheet' && $relationId === null) {
                self::limit(++$sheets);

                if (AltiorText::matches((string) $reader->getAttribute('name'), $wanted)) {
                    $relationId = $this->relationId($reader);
                }
            }
        }

        if ($relationId === null) {
            throw new AltiorFileRefused("La feuille « {$sheetName} » est absente du fichier.");
        }

        foreach ($this->nodes($this->archive->xml('xl/_rels/workbook.xml.rels')) as [$kind, $name, $reader]) {
            if ($kind === XMLReader::ELEMENT && $name === 'Relationship' && $reader->getAttribute('Id') === $relationId
                && strcasecmp((string) $reader->getAttribute('TargetMode'), 'External') !== 0) {
                $target = (string) $reader->getAttribute('Target');

                return str_starts_with($target, '/') ? substr($target, 1) : "xl/{$target}";
            }
        }

        throw AltiorFileRefused::unreadable();
    }

    /**
     * Attribut « id » de l'espace de noms des relations, quel que soit son
     * préfixe.
     */
    private function relationId(XMLReader $reader): ?string
    {
        $id = null;

        while ($reader->moveToNextAttribute()) {
            if ($reader->localName === 'id' && $reader->namespaceURI !== '') {
                $id = $reader->value;
            }
        }

        $reader->moveToElement();

        return $id;
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(): array
    {
        $xml = $this->archive->optionalXml('xl/sharedStrings.xml');
        $strings = [];
        $text = '';
        $phonetic = false;

        foreach ($xml === null ? [] : $this->nodes($xml) as [$kind, $name, $reader]) {
            if ($kind === XMLReader::TEXT) {
                if ($name === 't' && ! $phonetic) {
                    $text .= $reader->value;
                }
            } elseif ($name === 'si') {
                if ($kind === XMLReader::ELEMENT) {
                    $text = '';
                } else {
                    $strings[] = self::text($text);
                    self::limit(count($strings));
                }
            } elseif ($name === 'rPh') {
                $phonetic = $kind === XMLReader::ELEMENT;
            }
        }

        return $strings;
    }

    /**
     * @return array<int, true>
     */
    private function readDateStyles(): array
    {
        $xml = $this->archive->optionalXml('xl/styles.xml');
        $dateFormats = array_fill_keys(self::BUILT_IN_DATE_FORMATS, true);
        $styles = [];
        $index = 0;
        $formats = 0;
        $inCellFormats = false;

        foreach ($xml === null ? [] : $this->nodes($xml) as [$kind, $name, $reader]) {
            if ($name === 'cellXfs') {
                $inCellFormats = $kind === XMLReader::ELEMENT;
            } elseif ($kind === XMLReader::ELEMENT && $name === 'numFmt') {
                self::limit(++$formats);
                $id = (int) $reader->getAttribute('numFmtId');

                if ($this->isDateFormat((string) $reader->getAttribute('formatCode'))) {
                    $dateFormats[$id] = true;
                } else {
                    unset($dateFormats[$id]);
                }
            } elseif ($kind === XMLReader::ELEMENT && $name === 'xf' && $inCellFormats) {
                if (isset($dateFormats[(int) $reader->getAttribute('numFmtId')])) {
                    $styles[$index] = true;
                }

                self::limit(++$index);
            }
        }

        return $styles;
    }

    /**
     * Un format personnalisé affiche une date s'il contient un jour ou une
     * année (codes français compris), hors textes entre guillemets, caractères échappés et [options].
     */
    private function isDateFormat(string $code): bool
    {
        if (strlen($code) > self::MAX_FORMAT_LENGTH) {
            throw AltiorFileRefused::unreadable();
        }

        $code = (string) preg_replace('/"[^"]*"|\\\\.|\[[^\[\]]*\]/u', '', $code);

        return preg_match('/^(general|standard)$/i', trim($code)) !== 1 && preg_match('/[dyj]|aa/i', $code) === 1;
    }

    private function columnIndex(?string $reference): ?int
    {
        if ($reference === null || preg_match('/^([A-Z]{1,3})\d+$/', $reference, $matches) !== 1) {
            return null;
        }

        $index = 0;

        foreach (str_split($matches[1]) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }

    /**
     * Caractères de contrôle écrits « _x000D_ » par Excel.
     */
    private static function unescape(string $text): string
    {
        return (string) preg_replace_callback(
            '/_x([0-9A-F]{4})_/i',
            fn (array $matches): string => mb_chr((int) hexdec($matches[1]), 'UTF-8') ?: '',
            $text,
        );
    }

    /**
     * Nœuds utiles d'un document : débuts d'élément, fins d'élément et textes
     * (avec le nom de l'élément parent). Un élément vide produit aussi sa fin.
     *
     * @return Generator<int, array{int, string, XMLReader}>
     */
    private function nodes(string $xml): Generator
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $reader = new XMLReader;

        try {
            if (! $reader->XML($xml, 'UTF-8', LIBXML_NONET)) {
                throw AltiorFileRefused::unreadable();
            }

            // Valeurs par défaut de libxml, rendues explicites : aucune DTD
            // chargée, aucune entité remplacée (DOCTYPE déjà refusé par
            // XlsxArchive).
            $reader->setParserProperty(XMLReader::LOADDTD, false);
            $reader->setParserProperty(XMLReader::SUBST_ENTITIES, false);

            $parents = [];

            while ($reader->read()) {
                switch ($reader->nodeType) {
                    case XMLReader::DOC_TYPE:
                        throw AltiorFileRefused::unreadable();
                    case XMLReader::ELEMENT:
                        $name = $reader->localName;
                        $empty = $reader->isEmptyElement;
                        yield [XMLReader::ELEMENT, $name, $reader];

                        if ($empty) {
                            yield [XMLReader::END_ELEMENT, $name, $reader];
                        } else {
                            $parents[] = $name;
                        }
                        break;
                    case XMLReader::END_ELEMENT:
                        array_pop($parents);
                        yield [XMLReader::END_ELEMENT, $reader->localName, $reader];
                        break;
                    case XMLReader::TEXT:
                    case XMLReader::CDATA:
                    case XMLReader::WHITESPACE:
                    case XMLReader::SIGNIFICANT_WHITESPACE:
                        yield [XMLReader::TEXT, end($parents) ?: '', $reader];
                        break;
                }
            }

            if (libxml_get_errors() !== []) {
                throw AltiorFileRefused::unreadable();
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
