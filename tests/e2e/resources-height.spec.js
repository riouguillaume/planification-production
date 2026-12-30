import { expect, test } from '@playwright/test';
import { createMachine, deleteMachine } from './support/api.js';
import { center, drag } from './support/gestures.js';

/*
 * D-22 (demande de l'utilisateur, 2026-12-23) : hauteur du tableau des
 * ressources réglée par une poignée, conservée au rechargement. Les 60 OF de
 * fond viennent d'E2eSeeder.
 */
let machine = null;

const splitter = (page) => page.getByRole('separator', { name: 'Hauteur du tableau des ressources' });

async function open(page) {
    await page.goto('/planning');
    await expect(page.locator('.planning-row').nth(59)).toBeAttached();
    await expect(splitter(page)).toBeVisible();
    // La machine créée : un onglet vide est plus bas que la hauteur minimale.
    await page.getByRole('tab', { name: 'Machines', exact: true }).click();
}

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    machine = await createMachine(page, `Hauteur ${Date.now()}`);
    await open(page);
});

test.afterEach(async ({ page }) => deleteMachine(page, machine));

const measure = (page) =>
    page.evaluate(() => {
        const box = (selector) => document.querySelector(selector).getBoundingClientRect();
        const zone = box('.planning-zone--orders');
        const scale = box('.planning-scale');
        const table = box('.planning-zone--resources');
        const frame = box('.planning-frame');
        const handle = box('.planning-splitter');
        const rail = document.querySelector('.planning-zone--orders .planning-rail');

        return {
            orders: zone.height,
            table: table.height,
            // Écarts entre voisins : poignée collée aux deux zones, tableau dans le cadre.
            gaps: [handle.top - zone.bottom, table.top - handle.bottom],
            overflow: table.bottom - frame.bottom,
            tabs: box('.planning-resources__heading').bottom - table.bottom,
            rowsShown: [...document.querySelectorAll('.planning-row')].filter((row) => {
                const rect = row.getBoundingClientRect();

                return rect.top >= scale.bottom - 1 && rect.bottom <= zone.bottom + 1;
            }).length,
            rail: rail.offsetHeight,
            page: [document.documentElement.scrollHeight - window.innerHeight, document.documentElement.scrollWidth - window.innerWidth],
        };
    });

function expectSound(m) {
    m.gaps.forEach((gap) => expect(Math.abs(gap)).toBeLessThanOrEqual(1));
    expect(m.overflow).toBeLessThanOrEqual(0);
    expect(m.tabs).toBeLessThan(0);
    expect(m.rowsShown).toBeGreaterThanOrEqual(1);
    expect(m.rowsShown).toBeLessThanOrEqual(10);
    expect(m.rail).toBeGreaterThan(0);
    m.page.forEach((value) => expect(value).toBeLessThanOrEqual(0));
}

test('poignée tirée : tableau agrandi, moins d’OF et ascenseur, bornes, conservée au rechargement', async ({ page }, testInfo) => {
    const handle = splitter(page);
    const pull = async (distance) => {
        const grip = center(await handle.boundingBox());
        await drag(page, testInfo, grip, { x: grip.x + 5, y: grip.y + distance });
    };
    const before = await measure(page);
    expectSound(before);

    await pull(-120);
    const taller = await measure(page);
    expectSound(taller);
    expect(before.orders - taller.orders).toBeCloseTo(120, 0);
    expect(taller.table).toBeGreaterThan(before.table);
    expect(taller.rowsShown).toBeLessThan(before.rowsShown);
    await page.screenshot({ path: testInfo.outputPath('tableau-agrandi.png') });

    // Le dernier OF reste accessible par défilement.
    const last = page.locator('.planning-row').nth(59).locator('.planning-row__label');
    await last.scrollIntoViewIfNeeded();
    await expect(last).toBeInViewport({ ratio: 0.9 });

    await open(page);
    const reloaded = await measure(page);
    expect(reloaded.table).toBeCloseTo(taller.table, 0);
    expect(reloaded.orders).toBeCloseTo(taller.orders, 0);

    // Aussi haut que possible : deux OF restent visibles.
    await pull(-700);
    const highest = await measure(page);
    expectSound(highest);
    expect(highest.rowsShown).toBe(2);
    await expect(handle).toHaveAttribute('aria-valuenow', await handle.getAttribute('aria-valuemax'));

    // Aussi bas que possible : onglets et une ligne de ressource, 10 OF au plus.
    await pull(700);
    const lowest = await measure(page);
    expectSound(lowest);
    expect(lowest.table).toBeGreaterThanOrEqual(79);
    await expect(handle).toHaveAttribute('aria-valuenow', await handle.getAttribute('aria-valuemin'));
    await page.screenshot({ path: testInfo.outputPath('tableau-reduit.png') });
});

test('poignée au clavier, focus visible ; fenêtre basse sans perdre le choix', async ({ page }) => {
    const handle = splitter(page);
    await handle.focus();
    await page.keyboard.press('End');
    const highest = await measure(page);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('ArrowDown');
    const lower = await measure(page);
    expect(highest.table - lower.table).toBeCloseTo(32, 0);
    await page.keyboard.press('ArrowUp');
    expect((await measure(page)).table - lower.table).toBeCloseTo(16, 0);
    expect(await handle.evaluate((element) => getComputedStyle(element).outlineStyle)).not.toBe('none');

    const chosen = await measure(page);
    const size = page.viewportSize();
    await page.setViewportSize({ width: size.width, height: 560 });
    await expect.poll(async () => (await measure(page)).table).toBeLessThan(chosen.table);
    expectSound(await measure(page));
    await page.setViewportSize(size);
    await expect.poll(async () => Math.round((await measure(page)).table)).toBe(Math.round(chosen.table));
});
