import { expect, test } from '@playwright/test';
import { createOperation, createOrder, csrfHeaders, deleteOrder, readWindow, updateOperation } from './support/api.js';
import { center, pointer } from './support/gestures.js';

/*
 * Défilement aux bords et extension de la période pendant un geste (D-23),
 * à la souris (« bureau ») et au doigt (« tablette »).
 */
let order = null;

test.afterEach(async ({ page }) => {
    if (order) {
        await page.unrouteAll({ behavior: 'ignoreErrors' });
        await deleteOrder(page, order);
        order = null;
    }
});

const halves = (page) => page.locator('.planning-scale__half').count();
const scrollLeft = (page) => page.locator('.planning-scroll').evaluate((element) => element.scrollLeft);
/** Bandeau des mois (D-24) : libellé et écart entre chaque segment et sa première demi-journée. */
const monthBand = (page) =>
    page.locator('.planning-scale__month').evaluateAll((segments) => {
        const columns = [...document.querySelectorAll('.planning-scale__half')];
        let first = 0;

        return segments.map((segment) => {
            const gap = segment.getBoundingClientRect().left - columns[first].getBoundingClientRect().left;
            first += Number(segment.style.getPropertyValue('--span'));

            return { label: segment.title, gap: Math.round(Math.abs(gap)) };
        });
    });
const monthLabel = (index) => {
    const date = new Date(Date.UTC(2000, 0, 3) + Math.floor(index / 2) * 86_400_000);
    const label = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(date);

    return label[0].toUpperCase() + label.slice(1);
};
const isVisible = (page, bar) =>
    bar.evaluate((element) => {
        const box = element.getBoundingClientRect();

        return (
            box.right > document.querySelector('.planning-scale__corner').getBoundingClientRect().right &&
            box.left < document.querySelector('.planning-scroll').getBoundingClientRect().right
        );
    });

async function readPeriod(page, start, view = 'month') {
    const response = await page.request.get(`/planning/window?view=${view}&start=${start}`, { headers: await csrfHeaders(page) });

    return response.json();
}

/** Opération [start, end[ relative au mois (négatif : depuis la fin), frise défilée à `scroll` (0 ou 1). */
async function setup(page, { start, end, scroll, view = 'Mois' }) {
    await page.goto('/planning');
    const win = await readWindow(page);
    let shown = win.window;

    if (view === 'Semaine') {
        shown = (await readPeriod(page, win.window.today, 'week')).window;
    }

    const at = (index) => (index < 0 ? shown.end + index : shown.start + index);
    const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
    order = await createOrder(page);
    let operation = await createOperation(page, order.id, type.id, at(start));

    if (at(end) !== at(start) + 1) {
        operation = await updateOperation(page, operation, at(start), at(end));
    }

    await page.reload();

    if (view !== 'Mois') {
        await page.getByRole('button', { name: view, exact: true }).click();
    }

    await expect(page.locator('.planning-scale__half')).toHaveCount(shown.end - shown.start);
    const bar = page.locator(`[data-operation-id="${operation.id}"]`).first();
    await bar.scrollIntoViewIfNeeded();
    await page.locator('.planning-scroll').evaluate((element, ratio) => {
        element.scrollLeft = ratio * element.scrollWidth;
    }, scroll);
    const frame = await page.locator('.planning-scroll').boundingBox();
    const corner = await page.locator('.planning-scale__corner').boundingBox();
    const box = await bar.boundingBox();

    return {
        window: shown,
        operation,
        bar,
        box,
        y: box.y + box.height / 2,
        left: corner.x + corner.width + 5,
        right: frame.x + frame.width - 5,
        middle: (corner.x + corner.width + frame.x + frame.width) / 2,
        find: async (index, period = 'month') =>
            (await readPeriod(page, index, period)).operations.find((item) => item.id === operation.id),
    };
}

const saved = async (bar) => {
    await expect(bar).toBeVisible();
    await expect(bar).not.toHaveClass(/is-busy/);
};

test('dans la période : la frise défile pointeur immobile, la barre suit, arrêt hors du bord', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1024, height: 768 });
    const s = await setup(page, { start: 6, end: 8, scroll: 0 });
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(80);
    // La barre reste sous le pointeur, à une demi-journée près.
    const box = await s.bar.boundingBox();
    expect(Math.abs(box.x + box.width / 2 - s.right)).toBeLessThanOrEqual(45);

    await gesture.move({ x: s.middle, y: s.y });
    await page.waitForTimeout(100);
    const stopped = await scrollLeft(page);
    await page.waitForTimeout(500);
    expect(await scrollLeft(page)).toBe(stopped);

    await gesture.up();
    await saved(s.bar);
    const operation = await s.find(s.window.start);
    expect(operation.start).toBeGreaterThan(s.operation.start + 10);
    expect(operation.end - operation.start).toBe(2);
    expect(await halves(page)).toBe(s.window.end - s.window.start);
});

test('déplacement au-delà de la fin du mois : le mois suivant s’accole, puis reste seul', async ({ page }, testInfo) => {
    const s = await setup(page, { start: -8, end: -5, scroll: 1 });
    const columns = s.window.end - s.window.start;
    const next = (await readPeriod(page, s.window.end)).window;
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => halves(page)).toBe(columns + next.end - next.start);
    // Chaque mois porte son nom, aligné sur ses jours.
    expect(await monthBand(page)).toEqual([
        { label: monthLabel(s.window.start), gap: 0 },
        { label: monthLabel(next.start), gap: 0 },
    ]);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(before + 150);
    await gesture.up();

    await expect.poll(() => halves(page)).toBe(next.end - next.start);
    expect(await monthBand(page)).toEqual([{ label: monthLabel(next.start), gap: 0 }]);
    await saved(s.bar);
    expect(await isVisible(page, s.bar)).toBe(true);
    const operation = await s.find(next.start);
    expect(operation.end).toBeGreaterThan(next.start);
    expect(operation.end - operation.start).toBe(3);

    // La période affichée est une période ordinaire : la navigation en repart.
    await page.getByRole('button', { name: 'Mois précédent' }).click();
    await expect.poll(() => halves(page)).toBe(columns);
});

test('étirement au-delà de la fin du mois', async ({ page }, testInfo) => {
    const s = await setup(page, { start: -8, end: -5, scroll: 1 });
    const gesture = await pointer(page, testInfo);
    await gesture.down({ x: s.box.x + s.box.width - 2, y: s.y });
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(s.window.end - s.window.start);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(before + 150);
    await gesture.up();

    await saved(s.bar);
    expect(await isVisible(page, s.bar)).toBe(true);
    const operation = await s.find(s.window.end);
    expect(operation.start).toBe(s.operation.start);
    expect(operation.end).toBeGreaterThan(s.window.end);
    await expect(s.bar).toHaveClass(/continues-before/);
});

test('déplacement avant le début du mois : barre sous le pointeur malgré les colonnes ajoutées', async ({ page }, testInfo) => {
    const s = await setup(page, { start: 6, end: 9, scroll: 0 });
    const columns = s.window.end - s.window.start;
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.left, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(columns);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeLessThan(before - 150);
    const box = await s.bar.boundingBox();
    expect(Math.abs(box.x + box.width / 2 - s.left)).toBeLessThanOrEqual(45);
    await gesture.up();

    await saved(s.bar);
    expect(await isVisible(page, s.bar)).toBe(true);
    const operation = await s.find(s.window.start - 1);
    expect(operation.start).toBeLessThan(s.window.start);
    expect(operation.end - operation.start).toBe(3);
});

test('Échap après une extension : période et opération de départ', async ({ page }, testInfo) => {
    const s = await setup(page, { start: 6, end: 8, scroll: 0 });
    const columns = s.window.end - s.window.start;
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.left, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(columns);
    await page.keyboard.press('Escape');
    await expect.poll(() => halves(page)).toBe(columns);
    await gesture.up();
    expect(await scrollLeft(page)).toBe(0);
    const box = await s.bar.boundingBox();
    expect(Math.abs(box.x - s.box.x)).toBeLessThanOrEqual(1);
    expect(await s.find(s.window.start)).toMatchObject({ start: s.operation.start, end: s.operation.end, version: s.operation.version });
});

test('vue « Semaine » en 1920 px, sans défilement au départ : deux semaines ajoutées au plus', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1920, height: 1080 });
    const s = await setup(page, { start: 8, end: 10, scroll: 0, view: 'Semaine' });
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => halves(page), { timeout: 15_000 }).toBe(42);
    // Colonnes figées : la barre garde sa largeur.
    expect(Math.abs((await s.bar.boundingBox()).width - s.box.width)).toBeLessThanOrEqual(1);
    const limit = () =>
        page.locator('.planning-scroll').evaluate((element) => element.scrollWidth - element.clientWidth - element.scrollLeft);
    await expect.poll(limit, { timeout: 10_000 }).toBeLessThanOrEqual(1);
    await page.waitForTimeout(900);
    expect(await halves(page)).toBe(42);
    await gesture.up();

    await expect.poll(() => halves(page)).toBe(14);
    await saved(s.bar);
    expect(await isVisible(page, s.bar)).toBe(true);
    expect((await s.find(s.window.end + 14, 'week')).start).toBeGreaterThanOrEqual(s.window.end + 12);
});

test('période voisine illisible : message, geste conservé', async ({ page }, testInfo) => {
    const s = await setup(page, { start: -8, end: -6, scroll: 1 });
    await page.route('**/planning/window?*', (route) => route.abort());
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect(page.getByText("La période suivante n'a pas pu être chargée.")).toBeVisible();
    await expect(s.bar).toHaveClass(/is-previewing/);
    await gesture.up();
    await saved(s.bar);
    expect(await halves(page)).toBe(s.window.end - s.window.start);
    expect((await s.find(s.window.start)).start).toBeGreaterThan(s.operation.start);
});

test('enregistrement refusé après une extension : retour au mois et à la place d’origine', async ({ page }, testInfo) => {
    const s = await setup(page, { start: -8, end: -6, scroll: 1 });
    const columns = s.window.end - s.window.start;
    await page.route(`**/planning/operations/${s.operation.id}`, (route) => route.fulfill({ status: 500, json: { message: 'Erreur' } }));
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(columns);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(before + 150);
    await gesture.up();
    await expect(page.locator('.planning-toasts [role="alert"], .planning-toasts .planning-toast').first()).toBeVisible();
    await expect.poll(() => halves(page)).toBe(columns);
    await expect.poll(async () => Math.abs((await s.bar.boundingBox()).x - s.box.x)).toBeLessThanOrEqual(1);
});

test('relâchement sur la colonne des OF : barre visible, dans la période affichée', async ({ page }, testInfo) => {
    const s = await setup(page, { start: 6, end: 8, scroll: 0 });
    const previous = (await readPeriod(page, s.window.start - 1)).window;
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    // Loin à gauche du bord : vitesse maximale.
    await gesture.move({ x: s.left - 150, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(s.window.end - s.window.start);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeLessThan(before - 150);
    await gesture.up();
    await expect.poll(() => halves(page)).toBe(previous.end - previous.start);
    await saved(s.bar);
    expect(await isVisible(page, s.bar)).toBe(true);
    expect((await s.find(previous.end - 1)).start).toBeLessThan(s.window.start);
});

test('Échap après un défilement sans extension : défilement de départ', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1024, height: 768 });
    const s = await setup(page, { start: 6, end: 8, scroll: 0 });
    const gesture = await pointer(page, testInfo);
    await gesture.down(center(s.box));
    await gesture.move({ x: s.right, y: s.y });
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(80);
    await page.keyboard.press('Escape');
    await gesture.up();
    await expect.poll(() => scrollLeft(page)).toBe(0);
    expect(await s.find(s.window.start)).toMatchObject({ start: s.operation.start, version: s.operation.version });
});

test('refus d’une opération pendant le geste suivant : la seconde garde la date visée', async ({ page }, testInfo) => {
    const s = await setup(page, { start: -8, end: -6, scroll: 1 });
    const type = s.operation.operation_type_id;
    const other = await createOperation(page, order.id, type, s.window.end + 20);
    let refuse;
    const refused = new Promise((resolve) => (refuse = resolve));
    await page.route(`**/planning/operations/${s.operation.id}`, async (route) => {
        await refused;
        await route.fulfill({ status: 500, json: { message: 'Erreur' } });
    });
    const first = await pointer(page, testInfo);
    await first.down(center(s.box));
    await first.move({ x: s.right, y: s.y });
    await expect.poll(() => halves(page)).toBeGreaterThan(s.window.end - s.window.start);
    const before = await scrollLeft(page);
    await expect.poll(() => scrollLeft(page)).toBeGreaterThan(before + 150);
    await first.up();

    const next = (await readPeriod(page, s.window.end)).window;
    await expect.poll(() => halves(page)).toBe(next.end - next.start);
    const bar = page.locator(`[data-operation-id="${other.id}"]`).first();
    const from = center(await bar.boundingBox());
    const width = (await page.locator('.planning-scale__half').first().boundingBox()).width;
    const second = await pointer(page, testInfo);
    await second.down(from);
    await second.move({ x: from.x + 2 * width, y: from.y });
    refuse();
    await expect(page.locator('.planning-toast').first()).toBeVisible();
    await second.move({ x: from.x + 3 * width, y: from.y });
    await second.up();
    await saved(bar);
    const moved = (await readPeriod(page, s.window.end)).operations.find((item) => item.id === other.id);
    expect(moved.start).toBe(other.start + 3);
});
