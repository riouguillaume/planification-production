import { describe, expect, it } from 'vitest';
import {
    CLICK_THRESHOLD,
    MAX_SPAN,
    columnAt,
    createPeriod,
    halfDayDelta,
    isClick,
    nextPeriod,
    samePeriod,
    verticalScrollStep,
} from '../../resources/js/planning/gestures.js';

// Piste de 700 px pour 70 demi-journées : 10 px par demi-journée.
const WIDTH = 700;
const COLUMNS = 70;
const WINDOW = { start: 1000, end: 1070 };

describe('gestures.js — seuil de clic (LD5)', () => {
    it('un appui reste un clic jusqu’à 4 px dans chaque direction', () => {
        expect(CLICK_THRESHOLD).toBe(4);
        expect(isClick(0, 0)).toBe(true);
        expect(isClick(4, -4)).toBe(true);
        expect(isClick(5, 0)).toBe(false);
        expect(isClick(0, -5)).toBe(false);
    });
});

describe('gestures.js — abscisse et demi-journées', () => {
    it('donne la colonne sous le pointeur, null hors de la piste', () => {
        expect(columnAt(100, 100, WIDTH, COLUMNS)).toBe(0);
        expect(columnAt(109.9, 100, WIDTH, COLUMNS)).toBe(0);
        expect(columnAt(110, 100, WIDTH, COLUMNS)).toBe(1);
        expect(columnAt(799, 100, WIDTH, COLUMNS)).toBe(69);
        expect(columnAt(800, 100, WIDTH, COLUMNS)).toBeNull();
        expect(columnAt(99, 100, WIDTH, COLUMNS)).toBeNull();
        expect(columnAt(150, 100, 0, COLUMNS)).toBeNull();
    });

    it('arrondit un déplacement à la demi-journée la plus proche', () => {
        expect(halfDayDelta(0, WIDTH, COLUMNS)).toBe(0);
        expect(halfDayDelta(4, WIDTH, COLUMNS)).toBe(0);
        expect(halfDayDelta(6, WIDTH, COLUMNS)).toBe(1);
        expect(halfDayDelta(34, WIDTH, COLUMNS)).toBe(3);
        expect(halfDayDelta(-26, WIDTH, COLUMNS)).toBe(-3);
        expect(Object.is(halfDayDelta(-4, WIDTH, COLUMNS), 0)).toBe(true);
        expect(halfDayDelta(50, 0, COLUMNS)).toBe(0);
    });
});

describe('gestures.js — nouvelles périodes (LD2 à LD4)', () => {
    it('création : une demi-journée (LD2, E8)', () => {
        expect(createPeriod(1012)).toEqual({ start: 1012, end: 1013 });
    });

    it('déplacement : durée conservée, au moins une demi-journée dans la période affichée (LD4, D-23)', () => {
        const operation = { start: 1010, end: 1014 };
        expect(nextPeriod('move', operation, 3, WINDOW)).toEqual({ start: 1013, end: 1017 });
        expect(nextPeriod('move', operation, -12, WINDOW)).toEqual({ start: 998, end: 1002 });
        expect(nextPeriod('move', operation, -15, WINDOW)).toEqual({ start: 997, end: 1001 });
        expect(nextPeriod('move', operation, 500, WINDOW)).toEqual({ start: WINDOW.end - 1, end: WINDOW.end + 3 });
        expect(nextPeriod('move', { start: 990, end: 1100 }, 2, WINDOW)).toEqual({ start: 992, end: 1102 });
    });

    it('étirement du bord droit : au moins une demi-journée, bord dans la période affichée (LD3)', () => {
        const operation = { start: 1010, end: 1014 };
        expect(nextPeriod('resize-end', operation, 3, WINDOW)).toEqual({ start: 1010, end: 1017 });
        expect(nextPeriod('resize-end', operation, -2, WINDOW)).toEqual({ start: 1010, end: 1012 });
        expect(nextPeriod('resize-end', operation, -10, WINDOW)).toEqual({ start: 1010, end: 1011 });
        expect(nextPeriod('resize-end', operation, 100, WINDOW)).toEqual({ start: 1010, end: 1070 });
    });

    it('étirement du bord gauche : au moins une demi-journée, bord dans la période affichée (LD3)', () => {
        const operation = { start: 1010, end: 1014 };
        expect(nextPeriod('resize-start', operation, -4, WINDOW)).toEqual({ start: 1006, end: 1014 });
        expect(nextPeriod('resize-start', operation, 2, WINDOW)).toEqual({ start: 1012, end: 1014 });
        expect(nextPeriod('resize-start', operation, 10, WINDOW)).toEqual({ start: 1013, end: 1014 });
        expect(nextPeriod('resize-start', operation, -50, WINDOW)).toEqual({ start: 1000, end: 1014 });
    });

    it('durée maximale de 730 demi-journées (G7, LD3)', () => {
        expect(MAX_SPAN).toBe(730);
        const wide = { start: 0, end: 2000 };
        expect(nextPeriod('resize-end', { start: 0, end: 700 }, 100, wide)).toEqual({ start: 0, end: 730 });
        expect(nextPeriod('resize-start', { start: 1000, end: 1700 }, -100, wide)).toEqual({ start: 970, end: 1700 });
    });

    it('bornes incompatibles : la période ne change pas', () => {
        // Début déjà hors de la période affichée (pas de poignée, LD3) : rien ne bouge.
        expect(nextPeriod('resize-start', { start: 1069, end: 1070 }, -5, { start: 1070, end: 1140 })).toEqual({
            start: 1069,
            end: 1070,
        });
    });

    it('refuse un geste inconnu et compare deux périodes', () => {
        expect(() => nextPeriod('rotate', { start: 1, end: 2 }, 1, WINDOW)).toThrow();
        expect(samePeriod({ start: 1, end: 2 }, { start: 1, end: 2 })).toBe(true);
        expect(samePeriod({ start: 1, end: 2 }, { start: 1, end: 3 })).toBe(false);
    });
});

describe('verticalScrollStep (glisser d’une pastille)', () => {
    it('cadre haut : 40 px à chaque bord, 12 px par image', () => {
        expect([101, 139, 141, 459, 461, 499].map((y) => verticalScrollStep(y, 100, 500))).toEqual([-12, -12, 0, 0, 12, 12]);
        expect([99, 501].map((y) => verticalScrollStep(y, 100, 500))).toEqual([0, 0]);
    });

    it('cadre bas : la moitié centrale ne défile pas, et les bords plus lentement', () => {
        expect([110, 121, 159, 170].map((y) => verticalScrollStep(y, 100, 180))).toEqual([-3, 0, 0, 3]);
        expect(verticalScrollStep(50, 100, 100)).toBe(0);
    });
});
