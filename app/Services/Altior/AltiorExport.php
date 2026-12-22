<?php

namespace App\Services\Altior;

/**
 * Contenu d'un export Altior (spécification 003, I1, I2, R1 à R6, Q4) :
 * lignes exploitables, dans l'ordre du fichier, et lignes ignorées. Ne
 * connaît pas la base : voir ManufacturingOrderImportPlan.
 */
final readonly class AltiorExport
{
    public const SHEET = 'Altior';

    /** Largement au-dessus des 80 OF attendus au plus (Q6, R16). */
    public const MAX_LINES = 500;

    /** Lignes où la ligne d'en-têtes est cherchée (R1). */
    private const HEADER_SEARCH_LINES = 20;

    private const COLUMNS = [
        'number' => 'Référence',
        'description' => 'Désignation',
        'customer' => 'Client',
        'delivery_date' => 'Délai',
    ];

    /** Mêmes limites que la saisie manuelle (R6). */
    private const MAX_LENGTHS = ['number' => 50, 'description' => 255, 'customer' => 100];

    /**
     * @param  list<AltiorOrder>  $orders
     * @param  list<IgnoredLine>  $ignored
     * @param  string  $fileHash  SHA-256 du fichier lu
     */
    private function __construct(public array $orders, public array $ignored, public string $fileHash) {}

    /**
     * @throws AltiorFileRefused
     */
    public static function read(string $path): self
    {
        $sheet = new XlsxSheetReader(XlsxArchive::open($path), self::SHEET);
        $columns = null;
        $bestHeader = [];
        $orders = [];
        $ignored = [];
        $lines = 0;
        $firstLines = [];

        foreach ($sheet->rows() as $line => $cells) {
            if ($columns === null) {
                if ($line > self::HEADER_SEARCH_LINES) {
                    break;
                }

                $found = self::headerColumns($cells);

                if (count($found) === count(self::COLUMNS)) {
                    $columns = $found;
                } elseif (count($found) > count($bestHeader)) {
                    $bestHeader = $found;
                }

                continue;
            }

            $values = array_filter(array_map(fn (int $column): ?XlsxCell => $cells[$column] ?? null, $columns));

            // Ligne entièrement vide (R3).
            if ($values === []) {
                continue;
            }

            if (++$lines > self::MAX_LINES) {
                throw new AltiorFileRefused('Le fichier dépasse '.self::MAX_LINES.' lignes : import refusé.');
            }

            $result = self::parse($line, $values);

            if ($result instanceof AltiorOrder) {
                $key = AltiorText::key($result->number);

                // Doublon : la première ligne exploitable est gardée (Q4).
                if (isset($firstLines[$key])) {
                    $result = new IgnoredLine($line, $result->number, "Doublon de la ligne {$firstLines[$key]}");
                } else {
                    $firstLines[$key] = $line;
                    $orders[] = $result;

                    continue;
                }
            }

            $ignored[] = $result;
        }

        if ($columns === null) {
            throw self::missingHeader($bestHeader);
        }

        if ($lines === 0) {
            throw new AltiorFileRefused('Le fichier ne contient aucune ligne de données.');
        }

        return new self($orders, $ignored, (string) hash_file('sha256', $path));
    }

    /**
     * @param  array<int, XlsxCell>  $cells
     * @return array<string, int> champ => colonne
     */
    private static function headerColumns(array $cells): array
    {
        $labels = array_map(AltiorText::key(...), self::COLUMNS);
        $found = [];

        foreach ($cells as $column => $cell) {
            foreach ($labels as $field => $label) {
                if (! isset($found[$field]) && AltiorText::matches($cell->value, $label)) {
                    $found[$field] = $column;
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<string, int>  $found
     */
    private static function missingHeader(array $found): AltiorFileRefused
    {
        $missing = array_values(array_diff_key(self::COLUMNS, $found));

        if (count($missing) === count(self::COLUMNS)) {
            return new AltiorFileRefused("La ligne d'en-têtes (Désignation, Référence, Client, Délai) est introuvable.");
        }

        return new AltiorFileRefused((count($missing) > 1 ? 'En-têtes manquants : ' : 'En-tête manquant : ').implode(', ', $missing).'.');
    }

    /**
     * @param  array<string, XlsxCell>  $cells  cellules non vides, par champ
     */
    private static function parse(int $line, array $cells): AltiorOrder|IgnoredLine
    {
        $values = [];

        foreach (array_keys(self::MAX_LENGTHS) as $field) {
            $cell = $cells[$field] ?? null;
            $values[$field] = $cell === null || $cell->isError() ? null : self::displayed($cell);
        }

        $number = $values['number'];
        $ignore = fn (string $reason): IgnoredLine => new IgnoredLine($line, $number === null ? null : mb_strimwidth($number, 0, 60, '…'), $reason);

        foreach ($cells as $field => $cell) {
            if ($cell->isError()) {
                return $ignore('Cellule en erreur ('.self::COLUMNS[$field].')');
            }
        }

        if ($number === null) {
            return $ignore('Référence vide');
        }

        foreach (self::MAX_LENGTHS as $field => $length) {
            if (mb_strlen((string) $values[$field]) > $length) {
                return $ignore('Valeur trop longue ('.self::COLUMNS[$field]." : {$length} caractères au plus)");
            }
        }

        $date = null;

        if (isset($cells['delivery_date'])) {
            $date = self::date($cells['delivery_date']);

            if ($date === null) {
                return $ignore('Date illisible');
            }
        }

        return new AltiorOrder($line, $number, $values['description'], $values['customer'], $date);
    }

    /**
     * Texte d'une cellule ; une date est écrite comme Excel l'affiche.
     */
    private static function displayed(XlsxCell $cell): string
    {
        return $cell->isDate()
            ? (string) preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3/$2/$1', $cell->value)
            : $cell->value;
    }

    /**
     * Date Excel ou texte jj/mm/aaaa, éventuellement suivi d'une heure,
     * ignorée ; années 2000 à 2100 (R4). Null si illisible.
     */
    private static function date(XlsxCell $cell): ?string
    {
        if (preg_match('~^(\d{2})/(\d{2})/(\d{4})(?:\s+\d{1,2}[:h]\d{2}(?::\d{2})?)?$~u', self::displayed($cell), $matches) !== 1) {
            return null;
        }

        [, $day, $month, $year] = $matches;

        return checkdate((int) $month, (int) $day, (int) $year) && $year >= 2000 && $year <= 2100
            ? "{$year}-{$month}-{$day}"
            : null;
    }
}
