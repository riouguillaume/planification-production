import { expect, test } from '@playwright/test';
import { createOrder, deleteOrder, uniqueNumber } from './support/api.js';
import { center, drag } from './support/gestures.js';

/*
 * D-21 (demande de l'utilisateur, 2026-12-22) : largeur de la colonne des OF
 * réglée par une poignée, conservée au rechargement ; quatre semaines
 * affichées (C-3 révisé).
 */
let order = null;

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    order = await createOrder(page, uniqueNumber(), 'Châssis mécano-soudé avec perçage, peinture et contrôle dimensionnel complet');
    await page.reload();
    await expect(page.locator(`[data-order-id="${order.id}"]`)).toBeAttached();
});

test.afterEach(async ({ page }) => deleteOrder(page, order));

const measure = (page) =>
    page.evaluate((id) => {
        const row = document.querySelector(`[data-order-id="${id}"]`);
        const rect = (element) => element.getBoundingClientRect();

        return {
            description: row.querySelector('.planning-row__description').clientWidth,
            label: rect(row.querySelector('.planning-row__label')).width,
            corner: rect(document.querySelector('.planning-scale__corner')).width,
            trackLeft: rect(row.querySelector('.planning-row__track')).left,
            firstDay: rect(document.querySelector('.planning-scale__day')).left,
            background: rect(document.querySelector('.planning-background > div')).left,
            resizerRight: rect(document.querySelector('.planning-resizer')).right,
            column: rect(document.querySelector('.planning-scale__half')).width,
            pageOverflow: document.documentElement.scrollWidth - window.innerWidth,
        };
    }, order.id);

const expectAligned = (m) => {
    expect(m.corner).toBeCloseTo(m.label, 0);
    for (const left of [m.firstDay, m.background, m.resizerRight]) {
        expect(Math.abs(left - m.trackLeft)).toBeLessThanOrEqual(1);
    }
    expect(m.column).toBeGreaterThanOrEqual(19.9);
    expect(m.pageOverflow).toBeLessThanOrEqual(0);
};

test('quatre semaines affichées, à partir du lundi de la semaine en cours', async ({ page }) => {
    await expect(page.locator('.planning-scale__week')).toHaveCount(4);
    await expect(page.locator('.planning-scale__day')).toHaveCount(28);
    await expect(page.locator('.planning-scale__day').first()).toContainText('lun.');
    await expect(page.locator('.planning-scale__week').first().locator('xpath=..').locator('.is-today').first()).toBeAttached();
    const [todayIndex] = await page.locator('.planning-scale__day').evaluateAll((days) => [days.findIndex((day) => day.classList.contains('is-today'))]);
    expect(todayIndex).toBeLessThan(7);
});

test('poignée tirée : colonne élargie, description plus longue, timeline ajustée, conservée au rechargement', async ({ page }, testInfo) => {
    const handle = page.getByRole('separator', { name: 'Largeur de la colonne des OF' });
    const before = await measure(page);
    expectAligned(before);

    // Prise dans l'échelle de temps, puis au milieu des lignes.
    const box = await handle.boundingBox();
    const grip = { x: center(box).x, y: box.y + 40 };
    await drag(page, testInfo, grip, { x: grip.x + 120, y: grip.y + 5 });
    const wide = await measure(page);
    expect(wide.label - before.label).toBeCloseTo(120, 0);
    expect(wide.description - before.description).toBeCloseTo(120, 0);
    expect(wide.trackLeft - before.trackLeft).toBeCloseTo(120, 0);
    expect(wide.column).toBeLessThanOrEqual(before.column);
    expectAligned(wide);
    await page.screenshot({ path: testInfo.outputPath('colonne-large.png') });

    await page.reload();
    await expect(page.locator(`[data-order-id="${order.id}"]`)).toBeAttached();
    expect((await measure(page)).label).toBeCloseTo(wide.label, 0);

    const middle = center(await handle.boundingBox());
    await drag(page, testInfo, middle, { x: middle.x - 600, y: middle.y });
    const narrow = await measure(page);
    expect(narrow.label).toBeLessThan(before.label);
    expect(await handle.getAttribute('aria-valuenow')).toBe(await handle.getAttribute('aria-valuemin'));
    expectAligned(narrow);
    await page.screenshot({ path: testInfo.outputPath('colonne-etroite.png') });
});

test('poignée au clavier : flèches, focus visible, moitié de la largeur au plus', async ({ page }) => {
    const handle = page.getByRole('separator', { name: 'Largeur de la colonne des OF' });
    const before = await measure(page);
    await handle.focus();
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('ArrowRight');
    expect((await measure(page)).label - before.label).toBeCloseTo(32, 0);
    expect(await handle.evaluate((element) => getComputedStyle(element).outlineStyle)).not.toBe('none');

    await page.keyboard.press('End');
    const widest = await measure(page);
    expect(widest.label).toBeLessThanOrEqual(page.viewportSize().width / 2 + 25);
    expectAligned(widest);
    await page.keyboard.press('Home');
    await expect(handle).toHaveAttribute('aria-valuenow', '208');
});
