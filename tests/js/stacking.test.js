import { describe, expect, it } from 'vitest';
import { groupByOrder, stackRow } from '../../resources/js/planning/stacking.js';

const W0 = 0;
const W1 = 70;

const op = (id, start, end) => ({ id, start, end, manufacturing_order_id: 1, operation_type_id: 1 });
const tracks = (result) => Object.fromEntries(result.bars.map((bar) => [bar.operation.id, bar.track]));

describe('empilement (C-9, C-35)', () => {
    it('une ligne sans opération a une piste', () => {
        expect(stackRow([], W0, W1)).toEqual({ bars: [], trackCount: 1 });
    });

    it('deux opérations qui se chevauchent prennent deux pistes', () => {
        const result = stackRow([op(1, 0, 4), op(2, 2, 6)], W0, W1);
        expect(tracks(result)).toEqual({ 1: 0, 2: 1 });
        expect(result.trackCount).toBe(2);
    });

    it('trois opérations chevauchantes prennent trois pistes', () => {
        const result = stackRow([op(1, 0, 10), op(2, 2, 8), op(3, 4, 6)], W0, W1);
        expect(tracks(result)).toEqual({ 1: 0, 2: 1, 3: 2 });
        expect(result.trackCount).toBe(3);
    });

    it('bout à bout : reprend la piste libérée (fin exclusive)', () => {
        const result = stackRow([op(1, 0, 4), op(2, 4, 8)], W0, W1);
        expect(tracks(result)).toEqual({ 1: 0, 2: 0 });
        expect(result.trackCount).toBe(1);
    });

    it('à début égal, la plus longue prend la piste du haut', () => {
        const result = stackRow([op(1, 2, 4), op(2, 2, 10)], W0, W1);
        expect(tracks(result)).toEqual({ 2: 0, 1: 1 });
    });

    it('la plus tôt prend la première piste libre en partant du haut', () => {
        // 1 occupe la piste 0 jusqu'à 10 ; 2 la piste 1 jusqu'à 4 ; 3 commence à 5 : piste 1.
        const result = stackRow([op(3, 5, 7), op(1, 0, 10), op(2, 1, 4)], W0, W1);
        expect(tracks(result)).toEqual({ 1: 0, 2: 1, 3: 1 });
        expect(result.trackCount).toBe(2);
    });

    it("départage par identifiant à bornes égales (ordre stable)", () => {
        const result = stackRow([op(9, 2, 6), op(4, 2, 6)], W0, W1);
        expect(result.bars.map((bar) => bar.operation.id)).toEqual([4, 9]);
        expect(tracks(result)).toEqual({ 4: 0, 9: 1 });
    });

    it('calcule sur la seule fenêtre affichée (bornes tronquées)', () => {
        // Hors fenêtre, 1 et 2 se chevauchent ; dans la fenêtre [10, 80[, 2 commence
        // à 10 et 1 aussi : la plus longue (dans la fenêtre) d'abord.
        const result = stackRow([op(1, -20, 12), op(2, 5, 30)], 10, 80);
        expect(result.bars.map((bar) => [bar.operation.id, bar.start, bar.end, bar.track])).toEqual([
            [2, 10, 30, 0],
            [1, 10, 12, 1],
        ]);
    });

    it('une opération sortie de la fenêtre libère la piste', () => {
        // Les deux se chevauchent avant la fenêtre, plus dedans.
        const result = stackRow([op(1, -10, 2), op(2, -5, 0)], 0, 70);
        expect(result.bars.map((bar) => bar.operation.id)).toEqual([1]);
        expect(result.trackCount).toBe(1);
    });

    it('fonctionne avec des index négatifs', () => {
        const result = stackRow([op(1, -140, -130), op(2, -135, -120)], -140, -70);
        expect(tracks(result)).toEqual({ 1: 0, 2: 1 });
    });
});

describe('troncature et débordements (C-10)', () => {
    it('signale le bord concerné', () => {
        const result = stackRow([op(1, -4, 6), op(2, 60, 80), op(3, -2, 90), op(4, 10, 20)], W0, W1);
        const byId = Object.fromEntries(result.bars.map((bar) => [bar.operation.id, bar]));
        expect(byId[1]).toMatchObject({ start: 0, end: 6, continuesBefore: true, continuesAfter: false });
        expect(byId[2]).toMatchObject({ start: 60, end: 70, continuesBefore: false, continuesAfter: true });
        expect(byId[3]).toMatchObject({ start: 0, end: 70, continuesBefore: true, continuesAfter: true });
        expect(byId[4]).toMatchObject({ start: 10, end: 20, continuesBefore: false, continuesAfter: false });
        expect(byId[1].operation.start).toBe(-4);
    });

    it("n'affiche pas une opération entièrement hors de la fenêtre", () => {
        const result = stackRow([op(1, -10, 0), op(2, 70, 72), op(3, 69, 70)], W0, W1);
        expect(result.bars.map((bar) => bar.operation.id)).toEqual([3]);
    });
});

describe('regroupement par OF', () => {
    it("range chaque opération sous son OF, dans l'ordre reçu", () => {
        const groups = groupByOrder([
            { id: 1, manufacturing_order_id: 7 },
            { id: 2, manufacturing_order_id: 8 },
            { id: 3, manufacturing_order_id: 7 },
        ]);
        expect(groups.get(7).map((o) => o.id)).toEqual([1, 3]);
        expect(groups.get(8).map((o) => o.id)).toEqual([2]);
        expect(groups.has(9)).toBe(false);
    });
});
