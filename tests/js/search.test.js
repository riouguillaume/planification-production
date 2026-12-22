import { describe, expect, it } from 'vitest';
import { matchesSearch, normalizeSearchText, searchKey, searchTerms } from '../../resources/js/planning/search.js';

const order = (number, description = null, extra = {}) => ({ id: 1, number, description, completed: false, ...extra });
const matches = (query, ...args) => matchesSearch(order(...args), searchTerms(query));

describe('normalizeSearchText (QC37 modifiée)', () => {
    it('minuscules, accents, ponctuation et espaces retirés', () => {
        expect(normalizeSearchText('OF-12')).toBe('of12');
        expect(normalizeSearchText('OF 12')).toBe('of12');
        expect(normalizeSearchText('  Perçage du bâti ! ')).toBe('percagedubati');
        expect(normalizeSearchText('ÉTÉ_Œuvre/2026.1')).toBe('eteœuvre20261');
        expect(normalizeSearchText(null)).toBe('');
        expect(normalizeSearchText(undefined)).toBe('');
    });
});

describe('searchTerms', () => {
    it('saisie vide, espaces seuls ou ponctuation seule : aucune recherche', () => {
        expect(searchTerms('')).toEqual([]);
        expect(searchTerms('   ')).toEqual([]);
        expect(searchTerms(' - / ')).toEqual([]);
        expect(searchTerms(null)).toEqual([]);
    });

    it('découpage en mots sur les espaces avant normalisation, espaces répétés ignorés', () => {
        expect(searchTerms('  Bride   INOX ')).toEqual(['bride', 'inox']);
        expect(searchTerms('OF-12')).toEqual(['of12']);
        expect(searchTerms('OF 12')).toEqual(['of', '12']);
    });
});

describe('matchesSearch (C-44)', () => {
    it('exemples de C-44', () => {
        expect(matches('of-12', 'OF-12')).toBe(true);
        expect(matches('OF12', 'OF-12')).toBe(true);
        expect(matches('OF12', 'OF 12')).toBe(true);
        expect(matches('12', 'OF-0125')).toBe(true);
        expect(matches('12', 'OF-7', 'Bride 120 mm')).toBe(true);
        expect(matches('percage', 'OF-7', 'Perçage du bâti')).toBe(true);
        expect(matches('bride inox', 'OF-7', 'Bride DN150 inox')).toBe(true);
    });

    it('« contient » : un mot au milieu du numéro ou de la description', () => {
        expect(matches('f-1', 'OF-12')).toBe(true);
        expect(matches('DN15', 'OF-7', 'Bride DN150 inox')).toBe(true);
    });

    it('plusieurs mots : tous requis, dans n’importe quel ordre, chacun dans le numéro ou la description', () => {
        expect(matches('inox bride', 'OF-7', 'Bride DN150 inox')).toBe(true);
        expect(matches('of-7 inox', 'OF-7', 'Bride DN150 inox')).toBe(true);
        expect(matches('bride acier', 'OF-7', 'Bride DN150 inox')).toBe(false);
    });

    it('aucune correspondance, description absente', () => {
        expect(matches('13', 'OF-12')).toBe(false);
        expect(matches('bride', 'OF-12', null)).toBe(false);
    });

    it('sans mot, tout OF correspond', () => {
        expect(matches('   ', 'OF-12')).toBe(true);
    });

    it('client examiné aussi, combinable avec les autres champs (003-Q5)', () => {
        const item = order('OF-1', 'Bride', { customer: 'Société Été-Nord' });
        expect(matchesSearch(item, searchTerms('ete nord'))).toBe(true);
        expect(matchesSearch(item, searchTerms('etenord bride'))).toBe(true);
        expect(matchesSearch(item, searchTerms('sud'))).toBe(false);
        expect(matchesSearch(order('OF-1', null, { customer: null }), searchTerms('nord'))).toBe(false);
    });

    it('aucune autre donnée n’est examinée, délai compris (QC43)', () => {
        const item = order('OF-1', null, { operation_type: 'Usinage', delivery_date: '2027-01-15' });
        expect(matchesSearch(item, searchTerms('usinage'))).toBe(false);
        expect(matchesSearch(item, searchTerms('2027'))).toBe(false);
    });

    it('clé mémorisée par objet ; un OF modifié (nouvel objet) est recalculé', () => {
        const item = order('OF-1', 'Bride');
        expect(searchKey(item)).toBe(searchKey(item));
        const updated = { ...item, description: 'Flasque' };
        expect(matchesSearch(updated, searchTerms('flasque'))).toBe(true);
        expect(matchesSearch(item, searchTerms('flasque'))).toBe(false);
    });
});

describe('Temps de filtrage indicatif (C-43 : 0,2 s par caractère, 80 OF)', () => {
    it('filtre 160 OF (80 ouverts, 80 terminés) caractère par caractère largement sous 0,2 s', () => {
        const orders = Array.from({ length: 160 }, (_, index) =>
            order(`OF-${index + 1}`, `Bride DN${index} inox, perçage du bâti ${index}`, {
                id: index + 1,
                completed: index >= 80,
            }),
        );
        const query = 'bride inox 4';
        let worst = 0;

        for (let length = 1; length <= query.length; length++) {
            const terms = searchTerms(query.slice(0, length));
            const begin = performance.now();
            orders.filter((item) => !item.completed && matchesSearch(item, terms));
            worst = Math.max(worst, performance.now() - begin);
        }

        // Mesure indicative du seul filtrage (le rendu se mesure en recette, C-43).
        expect(worst).toBeLessThan(200);
    });
});
