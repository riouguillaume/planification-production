/*
 * Tableau des ressources et double affectation (lot E ; LE3, LE4, E-4,
 * E-6) : module pur resources.js.
 */
import { describe, expect, it } from 'vitest';
import {
    assignedPeople,
    doubleAssignmentLabel,
    groupByResource,
    groupHrEntries,
    machineLabel,
    overlapPairs,
    overlapPeriods,
    overlappingIds,
    personInitials,
    personLabel,
    resourceRows,
    visiblePeopleRows,
} from '../../resources/js/planning/resources.js';

const op = (id, start, end, people = [], machines = []) => ({
    id,
    manufacturing_order_id: 1,
    operation_type_id: 1,
    start,
    end,
    people,
    machines,
});

describe('personne inactive (ADR 0014)', () => {
    it('n’a de ligne que si elle a une opération sur la période', () => {
        const row = (id, active, bars = []) => ({ resource: { id, active }, bars });
        const rows = [row(1, true), row(2, false), row(3, false, [{}]), row(4, undefined)];
        expect(visiblePeopleRows(rows).map(({ resource }) => resource.id)).toEqual([1, 3, 4]);
    });
});

describe('personnes d’une barre (LI1)', () => {
    it('initiales : prénom puis nom, en majuscules, accents et parties absentes compris', () => {
        expect(personInitials({ last_name: 'Durand', first_name: 'Léa' })).toBe('LD');
        expect(personInitials({ last_name: 'étienne', first_name: 'zoé' })).toBe('ZÉ');
        expect(personInitials({ last_name: 'Martin', first_name: '' })).toBe('M');
    });

    it('personnes dans l’ordre du serveur, identifiants inconnus ignorés', () => {
        const people = new Map([[9, { id: 9 }], [3, { id: 3 }], [7, { id: 7 }]]);
        expect(assignedPeople([3, 9, 50], people).map(({ id }) => id)).toEqual([9, 3]);
        expect(assignedPeople([7], people).map(({ id }) => id)).toEqual([7]);
        expect(assignedPeople([50], people)).toEqual([]);
        expect(assignedPeople(undefined, people)).toEqual([]);
    });
});

describe('libellés', () => {
    it('« Nom Prénom » pour une personne, nom pour une machine', () => {
        expect(personLabel({ id: 1, last_name: 'Durand', first_name: 'Léa' })).toBe('Durand Léa');
        expect(machineLabel({ id: 1, name: 'Presse 1', description: 'Hydraulique' })).toBe('Presse 1');
    });

    it('texte accessible du repère', () => {
        expect(doubleAssignmentLabel('Durand Léa')).toBe('double affectation : Durand Léa');
    });
});

describe('groupByResource', () => {
    it('regroupe par personne ou par machine ; une opération peut figurer dans plusieurs groupes', () => {
        const a = op(1, 0, 2, [3, 7], [2]);
        const b = op(2, 4, 6, [7]);
        const c = { id: 3, start: 0, end: 1 }; // sans liste (barre provisoire)

        const people = groupByResource([a, b, c], 'people');
        expect([...people.keys()]).toEqual([3, 7]);
        expect(people.get(7)).toEqual([a, b]);
        expect(groupByResource([a, b, c], 'machines').get(2)).toEqual([a]);
    });
});

describe('overlappingIds (LE4)', () => {
    it('chevauchement d’au moins une demi-journée', () => {
        expect([...overlappingIds([op(1, 0, 4), op(2, 3, 5)])].sort()).toEqual([1, 2]);
    });

    it('deux opérations contiguës ne se chevauchent pas (fin exclusive)', () => {
        expect(overlappingIds([op(1, 0, 4), op(2, 4, 6)]).size).toBe(0);
    });

    it('une opération incluse dans une autre, et une troisième sans chevauchement', () => {
        const ids = overlappingIds([op(1, 0, 10), op(2, 12, 14), op(3, 2, 3)]);
        expect([...ids].sort()).toEqual([1, 3]);
    });

    it('chevauchement avec une opération plus ancienne mais encore en cours', () => {
        const ids = overlappingIds([op(1, 0, 10), op(2, 1, 2), op(3, 5, 6), op(4, 10, 11)]);
        expect([...ids].sort()).toEqual([1, 2, 3]);
    });

    it('même période ; liste vide ou d’un seul élément', () => {
        expect([...overlappingIds([op(1, 3, 4), op(2, 3, 4)])].sort()).toEqual([1, 2]);
        expect(overlappingIds([]).size).toBe(0);
        expect(overlappingIds([op(1, 0, 1)]).size).toBe(0);
    });
});

describe('resourceRows (LE3)', () => {
    const people = [
        { id: 3, last_name: 'Durand', first_name: 'Léa' },
        { id: 7, last_name: 'Martin', first_name: 'Paul' },
        { id: 9, last_name: 'Petit', first_name: 'Ana' },
    ];

    it('une ligne par ressource, dans l’ordre reçu, y compris sans opération', () => {
        const rows = resourceRows(people, groupByResource([op(1, 10, 12, [7])], 'people'), personLabel, 0, 70);
        expect(rows.map((row) => row.label)).toEqual(['Durand Léa', 'Martin Paul', 'Petit Ana']);
        expect(rows[0].bars).toEqual([]);
        expect(rows[0].trackCount).toBe(1);
        expect(rows[1].bars).toHaveLength(1);
    });

    it('empilement de la frise (stacking.js) et bornes tronquées à la période affichée', () => {
        const operations = [op(1, -4, 6, [3]), op(2, 2, 8, [3]), op(3, 6, 9, [3]), op(4, 68, 80, [3])];
        const [row] = resourceRows(people.slice(0, 1), groupByResource(operations, 'people'), personLabel, 0, 70);
        expect(row.bars.map((bar) => [bar.operation.id, bar.start, bar.end, bar.track])).toEqual([
            [1, 0, 6, 0],
            [2, 2, 8, 1],
            [3, 6, 9, 0],
            [4, 68, 70, 0],
        ]);
        expect(row.bars[0].continuesBefore).toBe(true);
        expect(row.bars[3].continuesAfter).toBe(true);
        expect(row.trackCount).toBe(2);
    });

    it('double affectation calculée sur les périodes réelles, même hors de la période affichée', () => {
        // Chevauchement avant la période affichée seulement : opérations chargées, repère posé.
        const operations = [op(1, -10, 2, [3]), op(2, -8, 1, [3]), op(3, 2, 4, [3])];
        const [row] = resourceRows(people.slice(0, 1), groupByResource(operations, 'people'), personLabel, 0, 70);
        expect([...row.conflictIds].sort()).toEqual([1, 2]);
    });
});

describe('overlapPeriods (soulignement, LE4)', () => {
    it('réunit les périodes communes qui se touchent, sépare les autres', () => {
        const periods = overlapPeriods([op(1, 0, 10), op(2, 1, 4), op(3, 4, 6), op(4, 8, 12), op(5, 12, 14)]);
        expect(periods.get(1)).toEqual([{ start: 1, end: 6 }, { start: 8, end: 10 }]);
        expect(periods.get(2)).toEqual([{ start: 1, end: 4 }]);
        expect(periods.get(4)).toEqual([{ start: 8, end: 10 }]);
        expect(periods.has(5)).toBe(false);
    });

    it('garde la plus longue de deux périodes imbriquées', () => {
        const periods = overlapPeriods([op(1, 0, 10), op(2, 1, 8), op(3, 2, 4)]);
        expect(periods.get(1)).toEqual([{ start: 1, end: 8 }]);
        expect(periods.get(3)).toEqual([{ start: 2, end: 4 }]);
    });
});

describe('entrées RH (section 21)', () => {
    const people = [{ id: 7, last_name: 'Martin', first_name: 'Paul', active: false }];
    const entry = { id: 1, person_id: 7, hr_category_id: 1, start: 80, end: 82, version: 1 };
    const rows = (start, end) =>
        resourceRows(people, groupByResource([op(1, 10, 12, [7])], 'people'), personLabel, start, end, groupHrEntries([entry]));

    it("n'est dessinée que sur sa période, même gardée après un ajout temporaire (D-23)", () => {
        expect(rows(0, 70)[0].bars.map((bar) => bar.operation.id)).toEqual([1]);
        expect(rows(70, 140)[0].bars.map((bar) => bar.operation.hrEntry)).toEqual([entry]);
        expect(rows(140, 210)[0].bars).toEqual([]);
        // Même numéro, même créneau : deux éléments distincts, sans double affectation.
        const same = resourceRows(people, groupByResource([op(1, 80, 82, [7])], 'people'), personLabel, 70, 140, groupHrEntries([entry]))[0];
        expect(same.bars.map((bar) => bar.operation.id).sort()).toEqual([-1, 1]);
        expect(same.conflictIds.size).toBe(0);
    });
});

describe('overlapPairs (fenêtre « Double affectation », LE4)', () => {
    const op = (id, start, end) => ({ id, start, end });
    const pairs = (...operations) =>
        overlapPairs(operations).map(({ operations: [a, b], start, end }) => [a.id, b.id, start, end]);

    it('donne la période commune ; contiguës ou seule : aucune paire', () => {
        expect(pairs(op(2, 4, 10), op(1, 0, 6))).toEqual([[1, 2, 4, 6]]);
        expect(pairs(op(1, 0, 10), op(2, 4, 8))).toEqual([[1, 2, 4, 8]]);
        expect(pairs(op(1, 0, 4), op(2, 4, 8))).toEqual([]);
        expect(pairs(op(1, 0, 4))).toEqual([]);
    });

    it('trois opérations : chaque paire qui se chevauche, triée par début', () => {
        expect(pairs(op(1, 0, 20), op(2, 2, 5), op(3, 4, 8), op(4, 15, 25))).toEqual([
            [1, 2, 2, 5],
            [2, 3, 4, 5],
            [1, 3, 4, 8],
            [1, 4, 15, 20],
        ]);
    });

    it('désigne les mêmes opérations que overlappingIds, sans modifier la liste reçue', () => {
        const operations = [op(5, 30, 31), op(1, 0, 6), op(2, 4, 10), op(3, 10, 12), op(4, 11, 12)];
        const ids = overlapPairs(operations).flatMap((pair) => pair.operations.map(({ id }) => id));
        expect([...new Set(ids)].sort()).toEqual([...overlappingIds(operations)].sort());
        expect(operations[0].id).toBe(5);
    });
});
