import { crc32 } from 'node:zlib';

/*
 * Classeur .xlsx fictif minimal (feuille « Altior ») : archive ZIP sans
 * compression, construite en mémoire. Jamais de contenu de l'export réel.
 */
const escape = (text) => text.replaceAll('&', '&amp;').replaceAll('<', '&lt;');

function zip(parts) {
    const files = [];
    const directory = [];
    let offset = 0;

    for (const [name, content] of Object.entries(parts)) {
        const data = Buffer.from(content);
        const header = Buffer.alloc(26);
        header.writeUInt16LE(20, 0);
        header.writeUInt32LE(crc32(data), 10);
        header.writeUInt32LE(data.length, 14);
        header.writeUInt32LE(data.length, 18);
        header.writeUInt16LE(name.length, 22);

        const place = Buffer.alloc(14);
        place.writeUInt32LE(offset, 10);
        const file = Buffer.concat([Buffer.from('PK\x03\x04'), header, Buffer.from(name), data]);
        files.push(file);
        directory.push(Buffer.from('PK\x01\x02'), Buffer.from([20, 0]), header, place, Buffer.from(name));
        offset += file.length;
    }

    const central = Buffer.concat(directory);
    const end = Buffer.alloc(18);
    end.writeUInt16LE(files.length, 4);
    end.writeUInt16LE(files.length, 6);
    end.writeUInt32LE(central.length, 8);
    end.writeUInt32LE(offset, 12);

    return Buffer.concat([...files, central, Buffer.from('PK\x05\x06'), end]);
}

/** @param {string[][]} rows  désignation, référence, client, délai, à partir de la ligne 3 */
export function altiorWorkbook(rows) {
    const lines = [['Informations générales'], ['Désignation', 'Référence', 'Client', 'Délai'], ...rows];
    const data = lines
        .map((cells, index) => {
            const columns = cells.map(
                (cell, column) => `<c r="${'ABCD'[column]}${index + 1}" t="inlineStr"><is><t>${escape(cell)}</t></is></c>`,
            );

            return `<row r="${index + 1}">${columns.join('')}</row>`;
        })
        .join('');

    return {
        name: 'export-fictif.xlsx',
        mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        buffer: zip({
            '[Content_Types].xml': 
                '<Types><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>',
            'xl/workbook.xml':
                '<workbook xmlns:r="urn:r"><sheets><sheet name="Altior" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels':
                '<Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml': `<worksheet><sheetData>${data}</sheetData></worksheet>`,
        }),
    };
}
