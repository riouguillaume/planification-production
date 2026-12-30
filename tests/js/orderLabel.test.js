import { describe, expect, it } from 'vitest';
import { orderDetails, orderLabel } from '../../resources/js/planning/orderLabel.js';

// Mêmes cas que tests/Unit/OrderLabelTest.php.
const CASES = [
    ['client cité au début', 'MEDIACO HEAVY LIFT', 'MEDIACO HEAVY LIFT - Support THL', ['MEDIACO HEAVY LIFT - Support THL']],
    ['client cité au milieu', 'Mediaco', 'Support pour MEDIACO, lot 2', ['Support pour MEDIACO, lot 2']],
    ['casse et accents', 'Société Été', 'SOCIETE ETE - bride', ['SOCIETE ETE - bride']],
    ['accents décomposés', 'Socie\u0301te\u0301', 'Société Nord', ['Société Nord']],
    ['espaces', ' MEDIACO  HEAVY LIFT', 'Mediaco\u00A0heavy   lift : support', ['Mediaco\u00A0heavy   lift : support']],
    ['client absent de l’intitulé', 'Chantier Nord', 'Bride DN150', ['Chantier Nord', 'Bride DN150']],
    ['client cité en partie seulement', 'MEDIACO HEAVY LIFT', 'MEDIACO - Support', ['MEDIACO HEAVY LIFT', 'MEDIACO - Support']],
    ['sans client', null, 'Bride', ['Bride']],
    ['sans intitulé', 'Chantier Nord', null, ['Chantier Nord']],
    ['sans client ni intitulé', null, null, []],
];

describe('Libellé d’un OF sans client répété (LE3)', () => {
    it.each(CASES)('%s', (_, customer, description, expected) => {
        expect(orderDetails(customer, description)).toEqual(expected);
    });

    it('commence par le numéro', () => {
        expect(orderLabel({ number: 'OF260272', customer: 'MEDIACO HEAVY LIFT', description: 'MEDIACO HEAVY LIFT - Support THL' })).toBe(
            'OF260272 · MEDIACO HEAVY LIFT - Support THL',
        );
        expect(orderLabel({ number: 'OF-3', customer: null, description: null })).toBe('OF-3');
        expect(orderLabel(null)).toBe('');
    });
});
