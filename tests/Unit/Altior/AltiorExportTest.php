<?php

namespace Tests\Unit\Altior;

use App\Services\Altior\AltiorExport;
use App\Services\Altior\AltiorFileRefused;
use App\Services\Altior\AltiorOrder;
use App\Services\Altior\IgnoredLine;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsAltiorWorkbooks;
use Tests\TestCase;

/**
 * Lecture d'un export Altior (spécification 003, R1 à R6, R16, R17, Q4 ;
 * critères I-1, I-2, I-5, I-10, I-13). Classeurs fictifs.
 */
class AltiorExportTest extends TestCase
{
    use BuildsAltiorWorkbooks;

    /**
     * @return list<array{int, string, ?string, ?string, ?string}>
     */
    private function orders(AltiorExport $export): array
    {
        return array_map(fn (AltiorOrder $o): array => [$o->line, $o->number, $o->description, $o->customer, $o->deliveryDate], $export->orders);
    }

    /**
     * @return array<int, string>
     */
    private function reasons(AltiorExport $export): array
    {
        return array_column(array_map(fn (IgnoredLine $i): array => [$i->line, $i->reason], $export->ignored), 1, 0);
    }

    private function assertRefused(string $path, string $message): void
    {
        try {
            AltiorExport::read($path);
        } catch (AltiorFileRefused $refusal) {
            $this->assertStringContainsString($message, $refusal->getMessage());

            return;
        }

        $this->fail("Fichier accepté au lieu de : {$message}");
    }

    public function test_i1_reads_a_conforming_export(): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([
            ['Châssis', 'OF000001', 'Client A', '15/01/2027'],
            ['Capot', 'OF000002', null, null],
        ]));

        $this->assertSame([
            [3, 'OF000001', 'Châssis', 'Client A', '2027-01-15'],
            [4, 'OF000002', 'Capot', null, null],
        ], $this->orders($export));
        $this->assertSame([], $export->ignored);
    }

    public function test_i1_finds_headers_anywhere_in_the_first_twenty_lines_and_in_any_order(): void
    {
        $lines = [
            20 => ['Atelier', ' DELAI ', 'client', 'reference', 'Désigna tion'],
            22 => ['x', '01/02/2027', 'B', 'OF1', 'Pièce'],
        ];

        $this->assertSame([[22, 'OF1', 'Pièce', 'B', '2027-02-01']], $this->orders(AltiorExport::read($this->workbook($lines))));

        $this->assertRefused($this->workbook([21 => self::HEADERS, 22 => ['a', 'OF1', 'b', null]]), 'introuvable');
    }

    public function test_reads_shared_strings_without_phonetic_hints(): void
    {
        $strings = '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<si><t>OF1</t></si><si><r><t>Pi</t></r><r><t>èce</t></r><rPh sb="0" eb="1"><t>zz</t></rPh></si><si><t/></si></sst>';
        $path = $this->workbook([
            1 => self::HEADERS,
            2 => [
                ['xml' => "<c r=\"{ref}\" t=\"s\">\n<v>\n1\n</v>\n</c>"],
                ['xml' => '<c r="{ref}" t="s"><v>0</v></c>'],
                ['xml' => '<c r="{ref}" t="s"><v>2</v></c>'],
            ],
        ], ['xl/sharedStrings.xml' => $strings]);

        $this->assertSame([[2, 'OF1', 'Pièce', null, null]], $this->orders(AltiorExport::read($path)));
    }

    /**
     * I-5 : 46037 est le 15/01/2026 dans le calendrier d'Excel.
     *
     * @return array<string, array{mixed, ?string}>
     */
    public static function deliveryDates(): array
    {
        $number = fn (string $value, int $style): array => ['xml' => "<c r=\"{ref}\" s=\"{$style}\"><v>{$value}</v></c>"];

        return [
            'texte' => ['15/01/2026', '2026-01-15'],
            'texte avec heure' => ['15/01/2026 08:30', '2026-01-15'],
            'texte avec espaces' => [' 15/01/2026 ', '2026-01-15'],
            'date Excel prédéfinie' => [$number('46037', 1), '2026-01-15'],
            'date Excel personnalisée' => [$number('46037', 2), '2026-01-15'],
            'date Excel avec heure' => [$number('46037.99', 1), '2026-01-15'],
            'date ISO' => [['xml' => '<c r="{ref}" t="d"><v>2026-01-15T10:00:00</v></c>'], '2026-01-15'],
            'première année' => ['01/01/2000', '2000-01-01'],
            'dernière année' => ['31/12/2100', '2100-12-31'],
            'date impossible' => ['31/02/2027', null],
            'autre format' => ['2027-01-15', null],
            'sans zéro' => ['5/1/2027', null],
            'avant 2000' => ['31/12/1999', null],
            'après 2100' => ['01/01/2101', null],
            'nombre ordinaire' => [$number('46037', 0), null],
            'nombre au format « 0"d" »' => [$number('46037', 3), null],
            'nombre immense' => [$number('1e300', 1), null],
            'nombre négatif' => [$number('-5', 1), null],
        ];
    }

    #[DataProvider('deliveryDates')]
    public function test_i5_delivery_dates(mixed $cell, ?string $expected): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([['Pièce', 'OF1', 'A', $cell]]));

        if ($expected === null) {
            $this->assertSame([3 => 'Date illisible'], $this->reasons($export));
        } else {
            $this->assertSame([[3, 'OF1', 'Pièce', 'A', $expected]], $this->orders($export));
        }
    }

    public function test_i5_workbook_using_the_1904_calendar(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['Pièce', 'OF1', 'A', ['xml' => '<c r="{ref}" s="1"><v>44575</v></c>']]];

        $this->assertSame('2026-01-15', AltiorExport::read($this->workbook($lines, workbookPr: '<workbookPr date1904="1"/>'))->orders[0]->deliveryDate);
    }

    public function test_reads_the_stored_value_of_a_formula(): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([
            [['xml' => '<c r="{ref}" t="str"><f>"a"&amp;"b"</f><v>ab</v></c>'], 'OF1', null, null],
        ]));

        $this->assertSame('ab', $export->orders[0]->description);
    }

    public function test_r3_r5_r6_ignored_lines_carry_their_excel_line_and_reason(): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([
            ['Sans référence', null, 'A', '15/01/2027'],
            [null, null, null, null],
            ["\u{A0}", ' ', "\n", null],
            ['Erreur', 'OF2', ['xml' => '<c r="{ref}" t="e"><v>#N/A</v></c>'], null],
            [str_repeat('é', 256), 'OF3', null, null],
            ['Trop long', str_repeat('9', 51), null, null],
            ['Client long', 'OF4', str_repeat('c', 101), null],
            [str_repeat('é', 255), str_repeat('8', 50), str_repeat('c', 100), "\u{A0}"],
        ]));

        $this->assertSame([
            3 => 'Référence vide',
            6 => 'Cellule en erreur (Client)',
            7 => 'Valeur trop longue (Désignation : 255 caractères au plus)',
            8 => 'Valeur trop longue (Référence : 50 caractères au plus)',
            9 => 'Valeur trop longue (Client : 100 caractères au plus)',
        ], $this->reasons($export));
        $this->assertSame([10], array_column($this->orders($export), 0));
        $this->assertNull($export->orders[0]->deliveryDate);
    }

    public function test_r6_line_breaks_become_spaces(): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([["Châssis\r\nsoudé_x000D_ ", "OF1\n", "A\tB\u{200B}", null]]));

        $this->assertSame([[3, 'OF1', 'Châssis soudé', 'A B', null]], $this->orders($export));
    }

    public function test_i10_keeps_the_first_line_of_a_duplicate(): void
    {
        $export = AltiorExport::read($this->altiorWorkbook([
            ['Premier', 'OF 1', null, null],
            ['Deuxième', 'of1', null, null],
            ['Troisième', "O\u{A0}F1", null, null],
            ['Illisible', 'OF2', null, 'demain'],
            ['Repris', 'OF2', null, null],
        ]));

        $this->assertSame(['Premier', 'Repris'], array_column($this->orders($export), 2));
        $this->assertSame([4 => 'Doublon de la ligne 3', 5 => 'Doublon de la ligne 3', 6 => 'Date illisible'], $this->reasons($export));
    }

    public function test_i2_refuses_a_workbook_without_the_expected_structure(): void
    {
        $data = [2 => ['a', 'OF1', 'b', null]];

        $this->assertRefused($this->workbook([1 => self::HEADERS] + $data, sheet: 'Feuil1'), 'La feuille « Altior » est absente');
        $this->assertRefused($this->workbook([1 => ['Désignation', 'Référence', 'Client']] + $data), 'En-tête manquant : Délai.');
        $this->assertRefused($this->workbook([1 => ['Référence', 'Client']] + $data), 'En-têtes manquants : Désignation, Délai.');
        $this->assertRefused($this->workbook($data), 'est introuvable');
        $this->assertRefused($this->altiorWorkbook([]), 'aucune ligne de données');
    }

    public function test_r16_accepts_500_lines_and_refuses_501(): void
    {
        $rows = array_map(fn (int $i): array => ['Pièce', "OF{$i}", null, null], range(1, 501));

        $this->assertCount(500, AltiorExport::read($this->altiorWorkbook(array_slice($rows, 0, 500)))->orders);
        $this->assertRefused($this->altiorWorkbook($rows), 'dépasse 500 lignes');
    }

    public function test_i13_refuses_files_that_are_not_readable_workbooks(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];

        $this->assertRefused($this->temporaryFile("Référence;Client\nOF1;A"), 'pas un classeur');
        $this->assertRefused($this->temporaryFile(''), 'pas un classeur');
        $this->assertRefused($this->temporaryFile("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 600)), 'mot de passe');
        $this->assertRefused($this->archive(['lisez-moi.txt' => 'bonjour']), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => '<worksheet><sheetData><row r="1">']), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => null]), 'pas un classeur');
    }

    public function test_i13_refuses_macros_even_in_a_renamed_file(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $macroType = '<Types><Override PartName="/xl/workbook.xml" ContentType="application/vnd.ms-excel.sheet.macroEnabled.main+xml"/></Types>';

        $this->assertRefused($this->workbook($lines, ['xl/vbaProject.bin' => 'x']), 'macros');
        $this->assertRefused($this->workbook($lines, ['xl/macrosheets/sheet1.xml' => '<x/>']), 'macros');
        $this->assertRefused($this->workbook($lines, ['[Content_Types].xml' => $macroType]), 'macros');
        $this->assertRefused($this->workbook($lines, ['[Content_Types].xml' => str_replace('macroEnabled', 'macro&#69;nabled', $macroType)]), 'macros');
        $this->assertRefused($this->workbook($lines, ['[Content_Types].xml' => '<Types><!-- application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml --></Types>']), 'pas un classeur');
    }

    public function test_i13_refuses_excessive_decompression(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];

        // Taille annoncée par l'archive.
        $bomb = $this->workbook($lines, ['xl/sharedStrings.xml' => '<sst>'.str_repeat(' ', 11 * 1024 * 1024).'</sst>']);
        $this->assertLessThan(100 * 1024, filesize($bomb));
        $this->assertRefused($bomb, 'trop volumineux');

        // Même archive, taille annoncée falsifiée : jamais acceptée.
        $size = pack('V', 11 * 1024 * 1024 + strlen('<sst></sst>'));
        $content = file_get_contents($bomb);
        $this->assertSame(2, substr_count($content, $size));
        $forged = $this->temporaryFile(str_replace($size, pack('V', 100), $content));
        $this->assertRefused($forged, 'trop volumineux');
    }

    /**
     * Bombe sous le plafond de 10 Mo : refusée par son ratio, annoncé ou réel.
     */
    public function test_i13_refuses_an_excessive_compression_ratio(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $length = 2 * 1024 * 1024;
        $bomb = $this->workbook($lines, ['xl/sharedStrings.xml' => '<sst>'.str_repeat(' ', $length).'</sst>']);
        $this->assertRefused($bomb, 'trop volumineux');

        $forged = $this->temporaryFile(str_replace(pack('V', $length + 11), pack('V', 100), file_get_contents($bomb)));
        $this->assertRefused($forged, 'trop volumineux');
    }

    public function test_r17_refuses_too_many_cells_rows_or_shared_strings(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $many = fn (string $element): string => implode('', array_map(fn (int $i): string => sprintf($element, $i, md5((string) $i)), range(1, 20_001)));
        $sheet = fn (string $rows): string => '<worksheet><sheetData>'.$rows.'</sheetData></worksheet>';
        $headers = '<row r="1">'.implode('', array_map(fn (string $h): string => "<c t=\"str\"><v>{$h}</v></c>", self::HEADERS)).'</row>';

        foreach ([
            ['xl/worksheets/sheet1.xml' => $sheet($headers.'<row r="2">'.$many('<c s="%d" x="%s"/>').'</row>')],
            ['xl/worksheets/sheet1.xml' => $sheet($headers.$many('<row r="%d" x="%s"/>'))],
            ['xl/sharedStrings.xml' => '<sst>'.$many('<si><t>%d%s</t></si>').'</sst>'],
        ] as $parts) {
            $this->assertRefused($this->workbook($lines, $parts), 'trop de cellules');
        }
    }

    public function test_i13_refuses_other_archives_and_prefixed_files(): void
    {
        $valid = $this->altiorWorkbook([['a', 'OF1', 'b', null]]);

        $this->assertRefused($this->temporaryFile('<?php exit; ?>'.file_get_contents($valid)), 'pas un classeur');
        $this->assertRefused($this->workbook([1 => self::HEADERS], ['[Content_Types].xml' => '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>']), 'pas un classeur');
    }

    public function test_i13_refuses_billion_laughs(): void
    {
        $entities = '<!ENTITY a "ha">';

        foreach (range('b', 'j') as $name) {
            $entities .= "<!ENTITY {$name} \"".str_repeat('&'.chr(ord($name) - 1).';', 10).'">';
        }

        foreach (['xl/worksheets/sheet1.xml', 'xl/workbook.xml', 'xl/styles.xml', '[Content_Types].xml'] as $part) {
            // Contenu valide, au DOCTYPE près : c'est bien lui qui fait refuser.
            $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
            $prolog = "<!DOCTYPE x [{$entities}]>";
            $this->assertRefused($this->workbook($lines, prepend: [$part => $prolog]), 'pas un classeur');
            $this->assertCount(1, AltiorExport::read($this->workbook($lines, prepend: [$part => '<!-- x -->']))->orders);
        }
    }

    public function test_i13_refuses_doctype_entities_and_disguised_encodings(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $secret = $this->temporaryFile('secret');
        $sheet = fn (string $prolog): string => $prolog.'<worksheet><sheetData><row r="1"><c r="A1" t="str"><v>&x;</v></c></row></sheetData></worksheet>';
        $external = '<!DOCTYPE w [<!ENTITY x SYSTEM "file:///'.str_replace('\\', '/', $secret).'">]>';

        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => $sheet($external)]), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => $sheet('<!DOCTYPE w [<!ENTITY x "xx">]>')]), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => mb_convert_encoding($sheet($external), 'UTF-16', 'UTF-8')]), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/worksheets/sheet1.xml' => $sheet('<?xml version="1.0" encoding="UTF-7"?>')]), 'pas un classeur');
    }

    /**
     * Textes démesurés : refusés avant tout traitement coûteux (relecture du
     * lot 2 : 58 Ko suffisaient à occuper le serveur 44 s, ou sa mémoire).
     */
    public function test_r17_refuses_oversized_texts(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $noise = fn (int $length): string => substr(str_repeat(bin2hex(random_bytes(500)), (int) ceil($length / 1000)), 0, $length);

        // Caractères que la forme KD multiplie, tirés au hasard pour rester sous le ratio de compression.
        $ligatures = fn (int $length): string => implode('', array_map(fn (): string => mb_chr(random_int(0xFDFA, 0xFDFB)), range(1, $length)));

        $this->assertRefused($this->workbook($lines, ['xl/sharedStrings.xml' => '<sst><si><t>'.$noise(32_768).'</t></si></sst>']), 'trop longue');
        $this->assertRefused($this->workbook([1 => [$noise(32_768)]] + $lines), 'trop longue');

        // Sous la limite : accepté, mais jamais normalisé comme en-tête ou nom de feuille.
        $this->assertCount(1, AltiorExport::read($this->workbook([1 => [$ligatures(32_767)], 2 => self::HEADERS, 3 => ['a', 'OF1', 'b', null]]))->orders);
        $this->assertRefused($this->workbook($lines, sheet: $ligatures(5_000)), 'est absente');
    }

    public function test_i2_refuses_damaged_workbooks_without_a_server_error(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];

        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/worksheets/sheet1.xml', 'xl/sharedStrings.xml', 'xl/styles.xml'] as $part) {
            $this->assertRefused($this->workbook($lines, [$part => '']), 'pas un classeur');
        }

        // Données de la feuille altérées, puis CRC faux.
        $path = $this->workbook($lines);
        $content = file_get_contents($path);
        $name = strpos($content, 'xl/worksheets/sheet1.xml');
        $this->assertRefused($this->temporaryFile(substr_replace($content, "\xFF\xFF\xFF\xFF", $name + 60, 4)), 'pas un classeur');

        $zip = new \ZipArchive;
        $zip->open($path);
        $crc = pack('V', $zip->statName('xl/worksheets/sheet1.xml')['crc']);
        $zip->close();
        $this->assertRefused($this->temporaryFile(str_replace($crc, "\1\2\3\4", $content)), 'pas un classeur');
    }

    public function test_cells_never_take_a_value_that_is_not_theirs(): void
    {
        $strings = ['xl/sharedStrings.xml' => '<sst><si><t>PREMIER</t></si></sst>'];
        $row = fn (string $client): array => [1 => self::HEADERS, 2 => ['a', 'OF1', ['xml' => $client], null]];

        $this->assertNull(AltiorExport::read($this->workbook($row('<c r="{ref}" t="s"><v/></c>'), $strings))->orders[0]->customer);
        $this->assertRefused($this->workbook($row('<c r="{ref}" t="s"><v>x</v></c>'), $strings), 'pas un classeur');
        $this->assertRefused($this->workbook($row('<c r="{ref}" t="s"><v>1</v></c>'), $strings), 'pas un classeur');
        $this->assertSame('-5', AltiorExport::read($this->workbook($row('<c r="{ref}" s="1"><v>-5</v></c>')))->orders[0]->customer);
    }

    public function test_reads_french_date_format_codes(): void
    {
        $styles = '<styleSheet><numFmts><numFmt numFmtId="170" formatCode="jj/mm/aaaa"/></numFmts><cellXfs><xf numFmtId="170"/></cellXfs></styleSheet>';
        $path = $this->workbook([1 => self::HEADERS, 2 => ['a', 'OF1', 'b', ['xml' => '<c r="{ref}" s="0"><v>46037</v></c>']]], ['xl/styles.xml' => $styles]);

        $this->assertSame('2026-01-15', AltiorExport::read($path)->orders[0]->deliveryDate);
    }

    /**
     * Audit de sécurité du lot 3 : DOCTYPE en UTF-7, derrière une déclaration
     * assez longue pour faire échouer une expression régulière.
     */
    public function test_i13_refuses_a_doctype_hidden_by_a_huge_declaration(): void
    {
        $sheet = fn (int $spaces): string => '<?xml version="1.0"'.strtr(random_bytes($spaces), implode('', array_map(chr(...), range(0, 255))), str_repeat(" \t\n ", 64)).'encoding="UTF-7"?>'
            .'+ADwAIQ-DOCTYPE w [+ADwAIQ-ENTITY x "77">]><worksheet><sheetData><row r="&x;"/></sheetData></worksheet>';

        foreach ([1, 1_500_000] as $spaces) {
            $this->assertRefused($this->workbook([], ['xl/worksheets/sheet1.xml' => $sheet($spaces)]), 'pas un classeur');
        }
    }

    /**
     * Audit de sécurité du lot 3 : fichiers de moins de 140 Ko qui occupaient
     * PHP 13 à 20 secondes.
     */
    public function test_r17_refuses_quadratic_inputs_quickly(): void
    {
        $lines = [1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]];
        $attributes = fn (int $count): string => implode('', array_map(fn (int $i): string => " a{$i}=\"\"", range(1, $count)));
        $format = implode('', array_map(fn (): string => ['&quot;[', '['][random_int(0, 1)], range(1, 150_000)));
        $start = hrtime(true);

        $this->assertRefused($this->workbook($lines, ['xl/styles.xml' => '<s'.$attributes(60_000).'/>']), 'pas un classeur');
        $this->assertRefused($this->workbook($lines, ['xl/styles.xml' => '<s><numFmt numFmtId="170" formatCode="'.$format.'"/></s>']), 'pas un classeur');

        $this->assertLessThan(5, (hrtime(true) - $start) / 1e9);
        $this->assertCount(1, AltiorExport::read($this->workbook($lines, ['xl/styles.xml' => '<s'.$attributes(64).'/>']))->orders);
    }

    public function test_r17_refuses_impossible_line_numbers(): void
    {
        foreach (['-5', '0', '1048577', '9223372036854775807'] as $line) {
            $this->assertRefused($this->workbook([], ['xl/worksheets/sheet1.xml' => "<worksheet><sheetData><row r=\"{$line}\"/></sheetData></worksheet>"]), 'pas un classeur');
        }
    }

    public function test_r17_never_follows_an_external_sheet(): void
    {
        $path = $this->workbook([1 => self::HEADERS, 2 => ['a', 'OF1', 'b', null]], ['xl/_rels/workbook.xml.rels' => '<Relationships><Relationship Id="rId1" TargetMode="External" Target="worksheets/sheet1.xml"/></Relationships>']);

        $this->assertRefused($path, 'pas un classeur');
    }

    /**
     * Positions extrêmes : aucune mémoire réservée d'après elles.
     */
    public function test_r17_extreme_positions_reserve_no_memory(): void
    {
        $sheet = '<worksheet><dimension ref="A1:XFD1048576"/><sheetData>'
            .'<row r="1" spans="1:2000000000"><c r="A1" t="str"><v>Référence</v></c><c r="B1" t="str"><v>Client</v></c><c r="C1" t="str"><v>Délai</v></c><c r="D1" t="str"><v>Désignation</v></c></row>'
            .'<row r="1048576"><c r="A1048576" t="str"><v>OF1</v></c><c r="XFD1048576" t="str"><v>x</v></c></row></sheetData></worksheet>';
        $before = memory_get_usage();
        $export = AltiorExport::read($this->workbook([], ['xl/worksheets/sheet1.xml' => $sheet]));

        $this->assertSame([[1048576, 'OF1', null, null, null]], $this->orders($export));
        $this->assertLessThan(4 * 1024 * 1024, memory_get_usage() - $before);
    }
}
