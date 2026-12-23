/*
 * Tableau des ressources et double affectation (lot E ; LE3, LE4, E-4,
 * E-6) : module pur resources.js.
 */
import { describe, expect, it } from 'vitest';
import {
    assignedPeople,
    conflictsByOperation,
    doubleAssignmentLabel,
    groupByResource,
    machineLabel,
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

    it('texte accessible du repère, vide sans ressource', () => {
        expect(doubleAssignmentLabel(['Durand Léa'])).toBe('double affectation : Durand Léa');
        expect(doubleAssignmentLabel(['Durand Léa', 'Presse 1'])).toBe('double affectation : Durand Léa, Presse 1');
        expect(doubleAssignmentLabel([])).toBe('');
        expect(doubleAssignmentLabel(undefined)).toBe('');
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

describe('conflictsByOperation (repère de la frise, LE4)', () => {
    it('associe à chaque opération concernée les ressources en double affectation', () => {
        const operations = [op(1, 0, 4, [3], [2]), op(2, 2, 6, [3]), op(3, 3, 5, [], [2]), op(4, 4, 6, [7])];
        const people = [
            { id: 3, last_name: 'Durand', first_name: 'Léa' },
            { id: 7, last_name: 'Martin', first_name: 'Paul' },
        ];
        const machines = [{ id: 2, name: 'Presse 1', description: null }];
        const rows = [
            ...resourceRows(people, groupByResource(operations, 'people'), personLabel, 0, 70),
            ...resourceRows(machines, groupByResource(operations, 'machines'), machineLabel, 0, 70),
        ];

        const conflicts = conflictsByOperation(rows);
        expect(conflicts.get(1)).toEqual(['Durand Léa', 'Presse 1']);
        expect(conflicts.get(2)).toEqual(['Durand Léa']);
        expect(conflicts.get(3)).toEqual(['Presse 1']);
        expect(conflicts.has(4)).toBe(false);
    });
});
