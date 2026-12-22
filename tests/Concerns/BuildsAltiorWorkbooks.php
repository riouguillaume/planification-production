<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Classeurs .xlsx fictifs, écrits à la main pour maîtriser chaque partie de
 * l'archive (spécification 003). Jamais de contenu repris de l'export réel.
 */
trait BuildsAltiorWorkbooks
{
    private const HEADERS = ['Désignation', 'Référence', 'Client', 'Délai'];

    /** @var list<string> */
    private array $workbooks = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter($this->workbooks, is_file(...)));

        parent::tearDown();
    }

    /**
     * Classeur conforme : titre en ligne 1, en-têtes en ligne 2, données à
     * partir de la ligne 3 (désignation, référence, client, délai).
     *
     * @param  list<list<mixed>>  $rows
     */
    protected function altiorWorkbook(array $rows): string
    {
        return $this->workbook([1 => ['Informations générales'], 2 => self::HEADERS] + $this->numbered($rows, 3));
    }

    /**
     * Une cellule est un texte, null (absente) ou ['xml' => cellule brute, où
     * {ref} est remplacé par sa position].
     *
     * @param  array<int, list<mixed>>  $lines  numéro de ligne Excel => cellules
     * @param  array<string, ?string>  $parts  parties remplacées, ajoutées ou retirées (null)
     * @param  array<string, string>  $prepend  texte inséré après la déclaration XML d'une partie
     */
    protected function workbook(array $lines, array $parts = [], string $sheet = 'Altior', string $workbookPr = '', array $prepend = []): string
    {
        $data = '';

        foreach ($lines as $line => $cells) {
            $data .= "<row r=\"{$line}\">";

            foreach ($cells as $column => $cell) {
                $reference = chr(65 + $column).$line;
                $data .= match (true) {
                    $cell === null => '',
                    is_array($cell) => str_replace('{ref}', $reference, $cell['xml']),
                    default => "<c r=\"{$reference}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">".htmlspecialchars($cell, ENT_XML1).'</t></is></c>',
                };
            }

            $data .= '</row>';
        }

        $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $relations = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        $contents = [...[
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>',
            'xl/workbook.xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?><workbook {$main} xmlns:r=\"{$relations}\">{$workbookPr}<sheets><sheet name=\"{$sheet}\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?><Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$relations}/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>",
            // Style 1 : date prédéfinie ; style 2 : date personnalisée ; style 3 : nombre avec un « d » entre guillemets.
            'xl/styles.xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?><styleSheet {$main}><numFmts count=\"2\"><numFmt numFmtId=\"164\" formatCode=\"dd/mm/yyyy\"/><numFmt numFmtId=\"165\" formatCode=\"0&quot;d&quot;\"/></numFmts><cellStyleXfs><xf numFmtId=\"14\"/></cellStyleXfs><cellXfs><xf numFmtId=\"0\"/><xf numFmtId=\"14\"/><xf numFmtId=\"164\"/><xf numFmtId=\"165\"/></cellXfs></styleSheet>",
            'xl/worksheets/sheet1.xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?><worksheet {$main}><sheetData>{$data}</sheetData></worksheet>",
        ], ...$parts];

        foreach ($prepend as $name => $text) {
            $contents[$name] = preg_replace('/^<\?xml[^>]*\?>/', '$0'.addcslashes($text, '\\$'), $contents[$name]);
        }

        return $this->archive($contents);
    }

    /**
     * @param  array<string, ?string>  $parts
     */
    protected function archive(array $parts): string
    {
        $path = $this->temporaryFile('');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach (array_filter($parts, fn (?string $content): bool => $content !== null) as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        return $path;
    }

    protected function temporaryFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'altior-test-');
        file_put_contents($path, $content);

        return $this->workbooks[] = $path;
    }

    protected function upload(string $path, string $name = 'export.xlsx'): UploadedFile
    {
        return new UploadedFile($path, $name, null, null, true);
    }

    /**
     * @return array<int, mixed>
     */
    private function numbered(array $rows, int $first): array
    {
        return $rows === [] ? [] : array_combine(range($first, $first + count($rows) - 1), $rows);
    }
}
