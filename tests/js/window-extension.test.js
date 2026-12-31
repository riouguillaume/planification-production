/* Extension temporaire de la période pendant un geste (D-23). */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';

vi.mock('../../resources/js/planning/api.js', () => ({ fetchWindow: vi.fn() }));

const { fetchWindow } = await import('../../resources/js/planning/api.js');
const { MAX_ADDED_PERIODS, mergeWindows, useWindowExtension } = await import(
    '../../resources/js/planning/useWindowExtension.js'
);

const operation = (id, start, end, version = 1) => ({ id, manufacturing_order_id: 10, start, end, version });
const windowOf = (start, end, operations = [], extra = {}) => ({
    window: { start, end, today: 3 },
    operations,
    manufacturing_orders: [{ id: 10 }],
    operation_types: [{ id: 1 }],
    people: [],
    machines: [],
    ...extra,
});

describe('mergeWindows', () => {
    it('accole à droite et à gauche, sans doublon, les données affichées l’emportant', () => {
        const current = windowOf(14, 28, [operation(1, 20, 30, 1)]);
        const after = mergeWindows(
            current,
            windowOf(28, 42, [operation(1, 20, 30, 2), operation(2, 30, 31)], { operation_types: [{ id: 1 }, { id: 2 }], manufacturing_orders: [{ id: 99 }] }),
        );
        expect(after.window).toEqual({ start: 14, end: 42, today: 3 });
        expect(after.operations).toEqual([operation(1, 20, 30, 1), operation(2, 30, 31)]);
        expect(after.operation_types).toEqual([{ id: 1 }, { id: 2 }]);
        expect(after.manufacturing_orders).toEqual([{ id: 10 }]);

        // Entrées RH (section 21) : comme les opérations.
        const withEntries = mergeWindows(windowOf(14, 28, [], { hr_entries: [{ id: 1, version: 1 }], hr_categories: [{ id: 1 }] }),
            windowOf(28, 42, [], { hr_entries: [{ id: 1, version: 2 }, { id: 2 }], hr_categories: [{ id: 2 }] }));
        expect(withEntries.hr_entries).toEqual([{ id: 1, version: 1 }, { id: 2 }]);
        expect(withEntries.hr_categories).toEqual([{ id: 1 }, { id: 2 }]);

        expect(mergeWindows(after, windowOf(0, 14)).window).toEqual({ start: 0, end: 42, today: 3 });
    });

    it('refuse une période qui ne touche pas la période affichée', () => {
        expect(mergeWindows(windowOf(14, 28), windowOf(42, 56))).toBeNull();
    });
});

describe('useWindowExtension', () => {
    let data;
    let scroller;
    let onPeriodChange;
    let markMutated;
    let extension;

    beforeEach(() => {
        // Vue « Semaine » : périodes de 14 demi-journées, une opération par semaine.
        fetchWindow.mockReset();
        fetchWindow.mockImplementation((url, { start }) => {
            const first = Math.floor(start / 14) * 14;

            return Promise.resolve(windowOf(first, first + 14, [operation(100 + first, first, first + 1)]));
        });
        data = ref(windowOf(14, 28, [operation(1, 20, 22)]));
        scroller = ref({ scrollLeft: 5, querySelector: () => null });
        onPeriodChange = vi.fn();
        markMutated = vi.fn();
        extension = useWindowExtension({
            props: { windowUrl: '/w' },
            data,
            view: ref('week'),
            showCompleted: ref(true),
            scroller,
            scrollTo: (left) => (scroller.value.scrollLeft = left),
            markMutated,
            onPeriodChange,
        });
    });

    const bounds = () => [data.value.window.start, data.value.window.end];
    const ids = () => data.value.operations.map(({ id }) => id);

    it('à droite : période suivante, largeur figée, défilement inchangé', async () => {
        expect(await extension.extend(1, 30)).toBe(0);
        expect(fetchWindow).toHaveBeenCalledWith('/w', { view: 'week', start: 28, completed: true });
        expect(bounds()).toEqual([14, 42]);
        expect(extension.columnWidth.value).toBe(30);
        expect(extension.basePeriod.value).toEqual({ start: 14, end: 28 });
        expect(scroller.value.scrollLeft).toBe(5);
        expect(markMutated).toHaveBeenCalled();
    });

    it('à gauche : période précédente, défilement compensé', async () => {
        expect(await extension.extend(-1, 30)).toBe(14 * 30);
        expect(fetchWindow).toHaveBeenCalledWith('/w', { view: 'week', start: 13, completed: true });
        expect(bounds()).toEqual([0, 28]);
        expect(scroller.value.scrollLeft).toBe(5 + 14 * 30);
    });

    it('deux périodes ajoutées au plus, des deux côtés confondus', async () => {
        expect(MAX_ADDED_PERIODS).toBe(2);
        await extension.extend(1, 30);
        await extension.extend(-1, 30);
        expect(await extension.extend(1, 30)).toBeNull();
        expect(bounds()).toEqual([0, 42]);
        expect(fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('annulation : période, opérations et défilement de départ', async () => {
        await extension.extend(-1, 30);
        await extension.restore(5);
        expect(onPeriodChange).not.toHaveBeenCalled();
        expect(bounds()).toEqual([14, 28]);
        expect(ids()).toEqual([1]);
        expect(scroller.value.scrollLeft).toBe(5);
        expect(extension.columnWidth.value).toBeNull();
    });

    it('relâchement : seule la période de la demi-journée tenue reste', async () => {
        await extension.extend(1, 30);
        data.value.operations = data.value.operations.map((item) => (item.id === 1 ? operation(1, 30, 32) : item));
        extension.settle(30, 100);
        expect(bounds()).toEqual([28, 42]);
        expect(ids()).toEqual([1, 128]);
        expect(onPeriodChange).toHaveBeenLastCalledWith({ start: 28, end: 42 });
        expect(extension.columnWidth.value).toBeNull();
    });

    it('relâchement dans la période de départ : rien à défaire', async () => {
        await extension.extend(1, 30);
        extension.settle(25, 100, 5);
        expect(bounds()).toEqual([14, 28]);
        expect(onPeriodChange).not.toHaveBeenCalled();
    });

    it('refus du serveur : retour à la période de départ, sauf navigation entre-temps', async () => {
        await extension.extend(1, 30);
        data.value.operations.push(operation(2, 15, 16));
        const settled = extension.settle(30, 100, 5);
        scroller.value.scrollLeft = 300;
        expect(ids()).not.toContain(2);
        await extension.undo(settled);
        expect(bounds()).toEqual([14, 28]);
        expect(ids().sort()).toEqual([1, 2]);
        expect(scroller.value.scrollLeft).toBe(5);

        data.value = windowOf(56, 70);
        await extension.undo(settled);
        expect(bounds()).toEqual([56, 70]);
    });

    it('entrées RH : filtrées comme les opérations, rétablies après un refus', async () => {
        const entry = (id, start, end) => ({ id, person_id: 1, start, end, version: 1 });
        data.value.hr_entries = [entry(1, 20, 22), entry(2, 15, 16)];
        await extension.extend(1, 30);
        data.value.hr_entries = data.value.hr_entries.map((item) => (item.id === 1 ? entry(1, 30, 32) : item));
        const settled = extension.settle(30, 100, 5);
        expect(data.value.hr_entries).toEqual([entry(1, 30, 32)]);

        data.value.hr_entries = [entry(1, 20, 22)];
        await extension.undo(settled);
        expect(data.value.hr_entries).toEqual([entry(1, 20, 22), entry(2, 15, 16)]);
    });

    it('sans extension : annulation et refus rétablissent le défilement de départ', async () => {
        scroller.value.scrollLeft = 300;
        await extension.restore(5);
        expect(scroller.value.scrollLeft).toBe(5);

        const settled = extension.settle(20, 100, 5);
        scroller.value.scrollLeft = 300;
        await extension.undo(settled);
        expect(scroller.value.scrollLeft).toBe(5);
        expect(bounds()).toEqual([14, 28]);
    });

    it('réponse ou échec arrivés après la fin du geste : ignorés', async () => {
        const late = extension.extend(1, 30);
        extension.restore();
        expect(await late).toBeNull();
        expect(bounds()).toEqual([14, 28]);

        fetchWindow.mockRejectedValueOnce(new Error('réseau'));
        const failed = extension.extend(1, 30);
        extension.restore();
        expect(await failed).toBeNull();
    });

    it('échec de lecture : transmis, période inchangée', async () => {
        fetchWindow.mockRejectedValueOnce(new Error('réseau'));
        await expect(extension.extend(1, 30)).rejects.toThrow('réseau');
        expect(bounds()).toEqual([14, 28]);
        expect(extension.columnWidth.value).toBeNull();
    });
});
