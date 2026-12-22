import { describe, expect, it } from 'vitest';
import {
    applyPositions,
    displayedRank,
    dropTarget,
    moveDownTarget,
    moveUpTarget,
    placementFromPointer,
    sortByNumber,
} from '../../resources/js/planning/ordering.js';

/*
 * Simulation de l'interprétation serveur d'une ancre (§ 2.3) sur l'ordre
 * enregistré complet : vérifie que l'ancre calculée sur les lignes affichées
 * produit bien le déplacement attendu, OF masqués compris.
 */
function serverMove(storedIds, id, { anchorId, placement }) {
    const result = storedIds.filter((item) => item !== id);
    result.splice(result.indexOf(anchorId) + (placement === 'after' ? 1 : 0), 0, id);

    return result;
}

const visibleOf = (storedIds, hidden) => storedIds.filter((id) => !hidden.includes(id));

describe('sortByNumber (D-20, C-20, C-58)', () => {
    const orders = (...numbers) => numbers.map((number, index) => ({ id: index + 1, number }));
    const sorted = (direction, ...numbers) => sortByNumber(orders(...numbers), direction).map((order) => order.number);

    it('mêmes règles que le serveur : valeur numérique, casse, accents, zéros de tête', () => {
        expect(sorted('asc', 'OF-0125', 'OF-10', 'of-3', 'OF-2', 'OF-4')).toEqual(['OF-2', 'of-3', 'OF-4', 'OF-10', 'OF-0125']);
        expect(sorted('asc', 'OF-0125', 'OF-125')).toEqual(['OF-125', 'OF-0125']);
        expect(sorted('asc', 'Zone 1', 'écrou 2', 'Ecrou 1')).toEqual(['Ecrou 1', 'écrou 2', 'Zone 1']);
        expect(sorted('asc', 'OF-2-1', 'OF-2')).toEqual(['OF-2', 'OF-2-1']);
    });

    it('décroissant : inverse exact ; liste reçue inchangée', () => {
        const list = orders('OF260287', 'OF260300', 'OF260286');
        expect(sortByNumber(list, 'desc').map((order) => order.number)).toEqual(['OF260300', 'OF260287', 'OF260286']);
        expect(list.map((order) => order.id)).toEqual([1, 2, 3]);
    });
});

describe('ordering.js — monter et descendre (C-22, QC21)', () => {
    const ids = [1, 2, 3, 4];

    it('monter : ancre = ligne affichée précédente, placement before', () => {
        expect(moveUpTarget(ids, 3)).toEqual({ anchorId: 2, placement: 'before' });
        expect(moveUpTarget(ids, 2)).toEqual({ anchorId: 1, placement: 'before' });
    });

    it('descendre : ancre = ligne affichée suivante, placement after', () => {
        expect(moveDownTarget(ids, 2)).toEqual({ anchorId: 3, placement: 'after' });
        expect(moveDownTarget(ids, 3)).toEqual({ anchorId: 4, placement: 'after' });
    });

    it('extrémités : rien en première ligne pour monter, en dernière pour descendre', () => {
        expect(moveUpTarget(ids, 1)).toBeNull();
        expect(moveDownTarget(ids, 4)).toBeNull();
        expect(moveDownTarget(ids, 1)).not.toBeNull();
        expect(moveUpTarget(ids, 4)).not.toBeNull();
    });

    it('liste à une ligne : ni monter ni descendre', () => {
        expect(moveUpTarget([7], 7)).toBeNull();
        expect(moveDownTarget([7], 7)).toBeNull();
    });

    it('liste vide ou ligne non affichée : rien', () => {
        expect(moveUpTarget([], 7)).toBeNull();
        expect(moveDownTarget([], 7)).toBeNull();
        expect(moveUpTarget(ids, 9)).toBeNull();
        expect(moveDownTarget(ids, 9)).toBeNull();
    });

    it('les OF terminés masqués sont ignorés : un cran parmi les lignes affichées', () => {
        // Ordre enregistré 1, 2, [3 terminé masqué], 4, 5.
        const stored = [1, 2, 3, 4, 5];
        const visible = visibleOf(stored, [3]);

        const up = moveUpTarget(visible, 4);
        expect(up).toEqual({ anchorId: 2, placement: 'before' });
        expect(visibleOf(serverMove(stored, 4, up), [3])).toEqual([1, 4, 2, 5]);

        const down = moveDownTarget(visible, 2);
        expect(down).toEqual({ anchorId: 4, placement: 'after' });
        expect(visibleOf(serverMove(stored, 2, down), [3])).toEqual([1, 4, 2, 5]);
    });

    it('OF masqués en tête et en queue : extrémités calculées sur les lignes affichées', () => {
        const stored = [1, 2, 3, 4];
        const visible = visibleOf(stored, [1, 4]);
        expect(moveUpTarget(visible, 2)).toBeNull();
        expect(moveDownTarget(visible, 3)).toBeNull();
    });

    it('chaque bouton déplace exactement d’un cran dans toutes les positions', () => {
        const stored = [10, 20, 30, 40, 50];

        for (let index = 1; index < stored.length; index++) {
            const id = stored[index];
            const expected = [...stored];
            [expected[index - 1], expected[index]] = [expected[index], expected[index - 1]];
            expect(serverMove(stored, id, moveUpTarget(stored, id))).toEqual(expected);
        }

        for (let index = 0; index < stored.length - 1; index++) {
            const id = stored[index];
            const expected = [...stored];
            [expected[index + 1], expected[index]] = [expected[index], expected[index + 1]];
            expect(serverMove(stored, id, moveDownTarget(stored, id))).toEqual(expected);
        }
    });
});

describe('ordering.js — glisser et déposer (C-21)', () => {
    const ids = [1, 2, 3, 4, 5];

    it('moitié haute : before, moitié basse : after', () => {
        expect(placementFromPointer(100, 40, 100)).toBe('before');
        expect(placementFromPointer(100, 40, 119.9)).toBe('before');
        expect(placementFromPointer(100, 40, 120)).toBe('after');
        expect(placementFromPointer(100, 40, 139)).toBe('after');
    });

    it('dépôt vers le bas ou vers le haut : ancre = ligne de dépôt', () => {
        expect(dropTarget(ids, 1, 4, 'after')).toEqual({ anchorId: 4, placement: 'after' });
        expect(serverMove(ids, 1, dropTarget(ids, 1, 4, 'after'))).toEqual([2, 3, 4, 1, 5]);
        expect(serverMove(ids, 1, dropTarget(ids, 1, 4, 'before'))).toEqual([2, 3, 1, 4, 5]);
        expect(serverMove(ids, 5, dropTarget(ids, 5, 2, 'before'))).toEqual([1, 5, 2, 3, 4]);
        expect(serverMove(ids, 5, dropTarget(ids, 5, 1, 'before'))).toEqual([5, 1, 2, 3, 4]);
        expect(serverMove(ids, 1, dropTarget(ids, 1, 5, 'after'))).toEqual([2, 3, 4, 5, 1]);
    });

    it('dépôt sans effet : sur elle-même ou contre sa place actuelle', () => {
        expect(dropTarget(ids, 3, 3, 'before')).toBeNull();
        expect(dropTarget(ids, 3, 3, 'after')).toBeNull();
        expect(dropTarget(ids, 3, 4, 'before')).toBeNull();
        expect(dropTarget(ids, 3, 2, 'after')).toBeNull();
    });

    it('dépôt juste de l’autre côté du voisin : un cran', () => {
        expect(serverMove(ids, 3, dropTarget(ids, 3, 4, 'after'))).toEqual([1, 2, 4, 3, 5]);
        expect(serverMove(ids, 3, dropTarget(ids, 3, 2, 'before'))).toEqual([1, 3, 2, 4, 5]);
    });

    it('ligne inconnue ou liste à une ligne : rien', () => {
        expect(dropTarget(ids, 9, 2, 'before')).toBeNull();
        expect(dropTarget(ids, 2, 9, 'before')).toBeNull();
        expect(dropTarget([7], 7, 7, 'after')).toBeNull();
    });

    it('OF terminés masqués : le dépôt se place par rapport à la ligne visée', () => {
        // Ordre enregistré 1, [2 masqué], 3, 4.
        const stored = [1, 2, 3, 4];
        const visible = visibleOf(stored, [2]);
        // 1 juste au-dessus de 3 parmi les lignes affichées : dépôt sans effet.
        expect(dropTarget(visible, 1, 3, 'before')).toBeNull();
        const target = dropTarget(visible, 4, 3, 'before');
        expect(visibleOf(serverMove(stored, 4, target), [2])).toEqual([1, 4, 3]);
    });
});

describe('ordering.js — application de la réponse du serveur', () => {
    const orders = [
        { id: 1, number: 'A', position: 1024 },
        { id: 2, number: 'B', position: 2048 },
        { id: 3, number: 'C', position: 3072 },
    ];

    it('applique les positions et trie par position puis id', () => {
        const { orders: result, unknown } = applyPositions(orders, [
            { id: 1, position: 2048 },
            { id: 2, position: 1024 },
            { id: 3, position: 2048 },
        ]);
        expect(result.map((order) => order.id)).toEqual([2, 1, 3]);
        expect(result.map((order) => order.position)).toEqual([1024, 2048, 2048]);
        expect(result[0].number).toBe('B');
        expect(unknown).toBe(0);
    });

    it('ne modifie pas la liste reçue', () => {
        const copy = structuredClone(orders);
        applyPositions(orders, [{ id: 1, position: 9999 }, { id: 2, position: 1 }, { id: 3, position: 2 }]);
        expect(orders).toEqual(copy);
    });

    it('retire les OF absents de la réponse et compte les inconnus', () => {
        const { orders: result, unknown } = applyPositions(orders, [
            { id: 3, position: 10 },
            { id: 1, position: 20 },
            { id: 99, position: 30 },
        ]);
        expect(result.map((order) => order.id)).toEqual([3, 1]);
        expect(unknown).toBe(1);
    });

    it('rang affiché à partir de 1', () => {
        expect(displayedRank([5, 6, 7], 7)).toBe(3);
        expect(displayedRank([5, 6, 7], 5)).toBe(1);
        expect(displayedRank([5, 6, 7], 9)).toBeNull();
    });
});
