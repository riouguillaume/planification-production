import { describe, expect, it } from 'vitest';
import {
    civilDateLabel,
    dateLabel,
    dateOf,
    dayNumberLabel,
    halfDayLabel,
    indexFromIsoDate,
    indexOf,
    isoDateOf,
    isWeekend,
    isoWeekOf,
    mondayOf,
    durationLabel,
    periodLabel,
    shortWindowLabel,
    slotOf,
    weekdayLabel,
    weekdayOf,
    windowColumns,
    windowLabel,
    windowMonths,
    windowWeeks,
} from '../../resources/js/planning/time.js';

// Valeurs de référence, identiques à App\Support\HalfDay (conception § 2.2).
const WINDOW_LENGTH = 56;
const MONDAY_2027_01_04 = 19726;

describe('index de demi-journée', () => {
    it("part du lundi 3 janvier 2000 au matin", () => {
        expect(indexOf(2000, 1, 3, 0)).toBe(0);
        expect(indexOf(2000, 1, 3, 1)).toBe(1);
        expect(halfDayLabel(0)).toBe('lun. 3 janv. 2000 matin');
        expect(halfDayLabel(1)).toBe('lun. 3 janv. 2000 après-midi');
    });

    it('convertit dans les deux sens', () => {
        expect(indexOf(2027, 1, 4)).toBe(MONDAY_2027_01_04);
        expect(dateOf(MONDAY_2027_01_04).toISOString()).toBe('2027-01-04T00:00:00.000Z');
        expect(dateOf(MONDAY_2027_01_04 + 1).toISOString()).toBe('2027-01-04T00:00:00.000Z');
    });

    it('accepte les index négatifs (navigation sans borne)', () => {
        expect(indexOf(2000, 1, 1, 0)).toBe(-4);
        expect(indexOf(1999, 12, 31, 1)).toBe(-5);
        expect(slotOf(-5)).toBe(1);
        expect(slotOf(-4)).toBe(0);
        expect(dateOf(-5).toISOString()).toBe('1999-12-31T00:00:00.000Z');
        expect(weekdayOf(-4)).toBe(5); // samedi 1er janvier 2000
        expect(isWeekend(-4)).toBe(true);
        expect(mondayOf(-5)).toBe(-14);
        expect(halfDayLabel(-14)).toBe('lun. 27 déc. 1999 matin');
    });

    it('un lundi matin est un multiple de 14', () => {
        expect(MONDAY_2027_01_04 % 14).toBe(0);
        expect(weekdayOf(MONDAY_2027_01_04)).toBe(0);
        expect(mondayOf(MONDAY_2027_01_04 + 13)).toBe(MONDAY_2027_01_04);
    });
});

describe('changements d\'heure (C-6)', () => {
    it.each([
        [2027, 3, 28, 3, 29],
        [2027, 10, 31, 11, 1],
    ])('le %i-%i-%i compte deux demi-journées sans décaler la suite', (year, month, day, nextMonth, nextDay) => {
        const sunday = indexOf(year, month, day);
        expect(weekdayOf(sunday)).toBe(6);
        expect(indexOf(year, nextMonth, nextDay)).toBe(sunday + 2);
        expect(dayNumberLabel(sunday)).toBe(String(day));
        expect(dayNumberLabel(sunday + 1)).toBe(String(day));
        expect(dayNumberLabel(sunday + 2)).toBe(String(nextDay));
        expect(weekdayLabel(sunday + 2)).toBe('lun.');
    });

    it('produit 28 jours de deux demi-journées sur une fenêtre de mars 2027', () => {
        const start = mondayOf(indexOf(2027, 3, 15));
        const columns = windowColumns(start, start + WINDOW_LENGTH, null);
        const mornings = columns.filter((column) => column.morning);
        expect(columns).toHaveLength(56);
        expect(mornings).toHaveLength(28);
        mornings.forEach((column, k) => {
            expect(dateOf(column.index).getTime() - dateOf(start).getTime()).toBe(k * 86_400_000);
        });
    });
});

describe('libellés', () => {
    it('écrit la période de la fenêtre en toutes lettres (C-7)', () => {
        expect(windowLabel(MONDAY_2027_01_04, MONDAY_2027_01_04 + WINDOW_LENGTH)).toBe('du 4 janv. 2027 au 31 janv. 2027');
        expect(dateLabel(MONDAY_2027_01_04)).toBe('4 janv. 2027');
    });

    it('écrit la période de la fenêtre en texte court, année une seule fois si identique (LD14)', () => {
        expect(shortWindowLabel(MONDAY_2027_01_04, MONDAY_2027_01_04 + WINDOW_LENGTH)).toBe('4 janv. – 31 janv. 2027');
        const december = indexOf(2026, 12, 28);
        expect(shortWindowLabel(december, december + WINDOW_LENGTH)).toBe('28 déc. 2026 – 24 janv. 2027');
        const twentyFirst = indexOf(2026, 12, 21);
        expect(shortWindowLabel(twentyFirst, twentyFirst + WINDOW_LENGTH)).toBe('21 déc. 2026 – 17 janv. 2027');
    });

    it('écrit la date avec son jour quand la fenêtre est d’un seul jour', () => {
        expect(windowLabel(MONDAY_2027_01_04, MONDAY_2027_01_04 + 2)).toBe('lun. 4 janv. 2027');
        expect(shortWindowLabel(MONDAY_2027_01_04, MONDAY_2027_01_04 + 2)).toBe('lun. 4 janv. 2027');
    });

    it('découpe la fenêtre en semaines ISO, entamées aux bords', () => {
        const january = indexOf(2027, 1, 1);
        expect(windowWeeks(january, indexOf(2027, 2, 1)).map(({ number, span }) => [number, span])).toEqual([
            [53, 6],
            [1, 14],
            [2, 14],
            [3, 14],
            [4, 14],
        ]);
        const wednesday = MONDAY_2027_01_04 + 4;
        expect(windowWeeks(wednesday, wednesday + 2)).toEqual([{ index: wednesday, number: 1, span: 2 }]);
    });

    it("écrit la période réelle d'une opération (fin exclusive)", () => {
        expect(periodLabel(MONDAY_2027_01_04, MONDAY_2027_01_04 + 1)).toBe('lun. 4 janv. 2027 matin');
        expect(periodLabel(MONDAY_2027_01_04 + 1, MONDAY_2027_01_04 + 5)).toBe(
            'du lun. 4 janv. 2027 après-midi au mer. 6 janv. 2027 matin',
        );
    });

    it('donne le numéro de semaine ISO', () => {
        expect(isoWeekOf(MONDAY_2027_01_04)).toBe(1);
        expect(isoWeekOf(indexOf(2026, 12, 28))).toBe(53); // 2026 compte 53 semaines
        expect(isoWeekOf(indexOf(2027, 12, 27))).toBe(52);
        expect(isoWeekOf(indexOf(2025, 12, 29))).toBe(1); // semaine 1 de 2026
        expect(isoWeekOf(0)).toBe(1);
    });
});

describe('colonnes de la fenêtre', () => {
    it('marque les week-ends et le jour courant entier', () => {
        const today = MONDAY_2027_01_04 + 6; // jeudi 7 janvier, matin
        const columns = windowColumns(MONDAY_2027_01_04, MONDAY_2027_01_04 + 14, today);
        expect(columns.filter((column) => column.weekend).map((column) => column.index - MONDAY_2027_01_04)).toEqual([
            10, 11, 12, 13,
        ]);
        expect(columns.filter((column) => column.today).map((column) => column.index - MONDAY_2027_01_04)).toEqual([6, 7]);
    });
});

describe('mois de la fenêtre (D-24)', () => {
    const months = (start, end) => windowMonths(start, end).map(({ index, label, span }) => [index, label, span]);

    it('un mois entier : un seul segment, avec l’année', () => {
        const [start, end] = [indexOf(2027, 1, 1), indexOf(2027, 2, 1)];
        expect(months(start, end)).toEqual([[start, 'Janvier 2027', 62]]);
    });

    it('semaine à cheval sur deux mois de la même année : deux segments', () => {
        const monday = indexOf(2027, 3, 29); // lundi 29 mars, après le passage à l'heure d'été
        expect(months(monday, monday + 14)).toEqual([
            [monday, 'Mars 2027', 6],
            [indexOf(2027, 4, 1), 'Avril 2027', 8],
        ]);
    });

    it('changement d’année : décembre 2026 puis janvier 2027', () => {
        const monday = indexOf(2026, 12, 28);
        expect(months(monday, monday + 14)).toEqual([
            [monday, 'Décembre 2026', 8],
            [indexOf(2027, 1, 1), 'Janvier 2027', 6],
        ]);
        expect(windowMonths(monday, monday + 14).map((month) => month.shortLabel)).toEqual(['12/2026', '01/2027']);
    });

    it('période étendue à trois mois, février bissextile compris', () => {
        const [start, end] = [indexOf(2027, 12, 1), indexOf(2028, 3, 1)];
        expect(months(start, end)).toEqual([
            [start, 'Décembre 2027', 62],
            [indexOf(2028, 1, 1), 'Janvier 2028', 62],
            [indexOf(2028, 2, 1), 'Février 2028', 58],
        ]);
    });

    it('semaine commençant un 1er, jour seul et index négatifs', () => {
        const monday = indexOf(2027, 2, 1);
        expect(months(monday, monday + 14)).toEqual([[monday, 'Février 2027', 14]]);
        expect(months(monday - 2, monday)).toEqual([[monday - 2, 'Janvier 2027', 2]]);
        expect(months(indexOf(1999, 12, 31), indexOf(2000, 1, 2))).toEqual([
            [indexOf(1999, 12, 31), 'Décembre 1999', 2],
            [indexOf(2000, 1, 1), 'Janvier 2000', 2],
        ]);
    });
});

describe('time.js — champs date des fenêtres d’opération (LD5, LD7)', () => {
    it('convertit une demi-journée en date « AAAA-MM-JJ » et inversement', () => {
        const monday = indexOf(2027, 1, 4, 0);
        expect(isoDateOf(monday)).toBe('2027-01-04');
        expect(isoDateOf(monday + 1)).toBe('2027-01-04');
        expect(isoDateOf(monday + 2)).toBe('2027-01-05');
        expect(indexFromIsoDate('2027-01-04', 0)).toBe(monday);
        expect(indexFromIsoDate('2027-01-04', 1)).toBe(monday + 1);
        // Avant l'origine (index négatifs) et passage à l'heure d'été (C-6).
        expect(indexFromIsoDate(isoDateOf(-7), 1)).toBe(-7);
        expect(indexFromIsoDate('2027-03-29', 0) - indexFromIsoDate('2027-03-27', 0)).toBe(4);
    });

    it('renvoie null pour une date vide ou invalide', () => {
        expect(indexFromIsoDate('', 0)).toBeNull();
        expect(indexFromIsoDate(null, 0)).toBeNull();
        expect(indexFromIsoDate('2027-02-30', 0)).toBeNull();
        expect(indexFromIsoDate('04/01/2027', 0)).toBeNull();
    });
});

describe('civilDateLabel (délai d’un OF, 003)', () => {
    it('date complète ou courte, sans conversion de fuseau', () => {
        expect(civilDateLabel('2027-01-05')).toBe('05/01/2027');
        expect(civilDateLabel('2027-01-05', true)).toBe('05/01/27');
    });

    it('absente ou invalide : chaîne vide', () => {
        expect(civilDateLabel(null)).toBe('');
        expect(civilDateLabel('')).toBe('');
        expect(civilDateLabel('05/01/2027')).toBe('');
    });
});

describe('durationLabel', () => {
    it.each([
        [1, '1 demi-journée'],
        [2, '1 jour'],
        [3, '1,5 jour'],
        [4, '2 jours'],
        [5, '2,5 jours'],
    ])('%i demi-journée(s) : %s', (halfDays, text) => {
        expect(durationLabel(halfDays)).toBe(text);
    });
});
