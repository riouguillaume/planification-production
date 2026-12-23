import { expect, test } from '@playwright/test';
import { createOperation, createOrder, deleteOrder, readWindow, updateOperation } from './support/api.js';
import { center, columnWidth, drag } from './support/gestures.js';

/*
 * Vues « Jour », « Semaine » et « Mois » (spécification 002, section 17) :
 * alignement, navigation, mémorisation et gestes en demi-journées.
 */
const MONTH_DAY = { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' };
const pressed = (page) => page.locator('.planning-toolbar__views [aria-pressed="true"]');
const days = (page) => page.locator('.planning-scale__day');
const choose = async (page, name) => {
    await page.getByRole('button', { name, exact: true }).click();
    await expect(pressed(page)).toHaveText(name);
};

let order = null;

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    await expect(page.locator('.planning-row').first()).toBeVisible();
});

test.afterEach(async ({ page }) => {
    if (order) {
        await deleteOrder(page, order);
        order = null;
    }
});

const measure = (page) =>
    page.evaluate(() => {
        const left = (selector) => [...document.querySelectorAll(selector)].map((el) => el.getBoundingClientRect().left);
        const scroller = document.querySelector('.planning-scroll');
        const today = document.querySelector('.planning-scale__day.is-today')?.getBoundingClientRect();

        return {
            halves: left('.planning-scale__half'),
            background: left('.planning-body > .planning-background > div'),
            weeks: left('.planning-scale__week'),
            days: left('.planning-scale__day'),
            clippedWeeks: [...document.querySelectorAll('.planning-scale__week')].filter((el) => el.scrollWidth > el.clientWidth).length,
            frameOverflow: scroller.scrollWidth - scroller.clientWidth,
            pageOverflowX: document.documentElement.scrollWidth - window.innerWidth,
            pageOverflowY: document.documentElement.scrollHeight - window.innerHeight,
            toolbar: document.querySelector('.planning-toolbar').getBoundingClientRect().height,
            todayShown: today
                ? today.left >= document.querySelector('.planning-scale__corner').getBoundingClientRect().right - 1 &&
                  today.right <= scroller.getBoundingClientRect().right + 1
                : null,
        };
    });

test('trois vues en demi-journées, alignées, jour courant visible', async ({ page }, testInfo) => {
    const { window } = await readWindow(page);
    await expect(pressed(page)).toHaveText('Mois');

    for (const [name, count] of [['Mois', (window.end - window.start) / 2], ['Semaine', 7], ['Jour', 1], ['Mois', (window.end - window.start) / 2]]) {
        await choose(page, name);
        await expect(days(page)).toHaveCount(count);
        await expect(page.locator('.planning-scale__day.is-today')).toHaveCount(1);
        await expect.poll(async () => (await measure(page)).todayShown).toBe(true);
        const m = await measure(page);
        expect(m.halves).toHaveLength(count * 2);
        m.halves.forEach((x, index) => expect(Math.abs(x - m.background[index])).toBeLessThanOrEqual(1));
        m.days.forEach((x, index) => expect(Math.abs(x - m.halves[index * 2])).toBeLessThanOrEqual(1));
        expect(Math.abs(m.weeks[0] - m.halves[0])).toBeLessThanOrEqual(1);
        expect(m.clippedWeeks).toBe(0);
        expect(m.pageOverflowX).toBeLessThanOrEqual(0);
        expect(m.pageOverflowY).toBeLessThanOrEqual(0);
        expect(m.toolbar).toBeLessThanOrEqual(testInfo.project.name === 'bureau' ? 48 : 96);
        if (name !== 'Mois') {
            expect(m.frameOverflow).toBeLessThanOrEqual(0);
        }
        await page.screenshot({ path: testInfo.outputPath(`vue-${name}.png`) });
    }
});

test('navigation du pas de la vue, vue conservée au rechargement', async ({ page }) => {
    const { window } = await readWindow(page);
    const label = (index) =>
        new Intl.DateTimeFormat('fr-FR', MONTH_DAY).format(new Date(Date.UTC(2000, 0, 3) + Math.floor(index / 2) * 86_400_000));
    const first = () => days(page).first();
    const monday = window.today - (window.today % 14);

    await page.getByRole('button', { name: 'Mois suivant' }).click();
    await expect(first()).toHaveAttribute('title', label(window.end));
    await page.getByRole('button', { name: "Aujourd'hui" }).click();
    await expect(first()).toHaveAttribute('title', label(window.start));

    await choose(page, 'Semaine');
    await expect(first()).toHaveAttribute('title', label(monday));
    await page.getByRole('button', { name: 'Semaine précédente' }).click();
    await expect(first()).toHaveAttribute('title', label(monday - 14));

    // Vue mémorisée ; la position, non (C-37).
    await page.reload();
    await expect(pressed(page)).toHaveText('Semaine');
    await expect(first()).toHaveAttribute('title', label(monday));

    await choose(page, 'Jour');
    await expect(first()).toHaveAttribute('title', label(window.today));
    await page.getByRole('button', { name: 'Jour suivant' }).click();
    await expect(first()).toHaveAttribute('title', label(window.today + 2));
});

test('la barre d’outils garde ses lignes avec la période la plus longue', async ({ page }, testInfo) => {
    // Semaine du 28 décembre 2026, à cheval sur deux années, quel que soit le jour du test.
    await page.route(/\/planning\/window\?/, (route) => {
        const url = new URL(route.request().url());
        url.searchParams.set('start', '19712');

        return route.continue({ url: url.toString() });
    });
    await choose(page, 'Semaine');
    await expect(page.locator('.planning-toolbar__period')).toContainText('28 déc. 2026 – 3 janv. 2027');
    expect((await measure(page)).toolbar).toBeLessThanOrEqual(testInfo.project.name === 'bureau' ? 48 : 96);
    await page.screenshot({ path: testInfo.outputPath('periode-longue.png') });
});

for (const [name, columns] of [['Semaine', 14], ['Jour', 2]]) {
    test(`vue « ${name} » : un geste garde le pas d’une demi-journée`, async ({ page }, testInfo) => {
        const win = await readWindow(page);
        const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
        const today = win.window.today;
        order = await createOrder(page);
        const created = await createOperation(page, order.id, type.id, today);
        await updateOperation(page, created, today, today + 1);
        await page.reload();
        await choose(page, name);
        await expect(days(page)).toHaveCount(columns / 2);

        const row = page.locator(`[data-order-id="${order.id}"]`);
        await row.scrollIntoViewIfNeeded();
        const bar = row.locator('.planning-bar');
        await expect(bar).toHaveCount(1);
        const width = columnWidth(await row.locator('.planning-row__track').boundingBox(), columns);
        const box = await bar.boundingBox();
        expect(box.width / width).toBeCloseTo(1, 0);

        const saved = page.waitForResponse((response) => response.request().method() === 'PUT');
        const from = center(box);
        await drag(page, testInfo, from, { x: from.x + width, y: from.y });
        expect((await (await saved).json()).operation).toMatchObject({ start: today + 1, end: today + 2 });
    });
}
