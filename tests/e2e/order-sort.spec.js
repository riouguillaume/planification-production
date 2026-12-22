import { expect, test } from '@playwright/test';
import { createOrder, deleteOrder, readWindow } from './support/api.js';
import { usesTouch } from './support/gestures.js';

/*
 * D-20 (demande et décision de l'utilisateur, 2026-12-22) : l'en-tête « OF »
 * trie par numéro, pour l'affichage de l'utilisateur seulement. Un OF au
 * numéro le plus petit, créé donc en fin de liste, rend l'ordre enregistré
 * différent des deux tris.
 */
let order = null;

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    order = await createOrder(page, `A-${Date.now()}`);
    await page.reload();
    await expect(page.locator('.planning-row').nth(60)).toBeAttached();
});

test.afterEach(async ({ page }) => deleteOrder(page, order));

const shown = (page) => page.locator('.planning-row__number').allTextContents();
const saved = async (page) =>
    (await readWindow(page)).manufacturing_orders.filter((item) => !item.completed).map((item) => item.number);

test('en-tête « OF » : ▲ puis ▼, en haut de liste, sans changer l’ordre enregistré', async ({ page }, testInfo) => {
    const header = page.locator('.planning-scale__corner').getByRole('button', { name: /^OF, tri/ });
    const manual = await saved(page);
    expect(await shown(page)).toEqual(manual);
    expect(manual.at(-1)).toBe(order.number);
    await expect(header).toContainText('▲▼');

    // Tout l'en-tête de la colonne est cliquable.
    const [corner, button] = [await page.locator('.planning-scale__corner').boundingBox(), await header.boundingBox()];
    expect(button.width).toBeGreaterThanOrEqual(corner.width - 2);
    expect(button.height).toBeGreaterThanOrEqual(corner.height - 2);

    await page.locator('.planning-scroll').evaluate((element) => { element.scrollTop = 600; });
    await (usesTouch(testInfo) ? header.tap() : header.click());
    await expect(header).toHaveAttribute('data-direction', 'asc');
    const ascending = await shown(page);
    expect(ascending[0]).toBe(order.number);
    expect(await page.locator('.planning-scroll').evaluate((element) => element.scrollTop)).toBe(0);

    // Clavier.
    await header.focus();
    await page.keyboard.press('Enter');
    await expect(header).toHaveAttribute('data-direction', 'desc');
    expect(await shown(page)).toEqual([...ascending].reverse());
    await page.keyboard.press('Space');
    await expect(header).toHaveAttribute('data-direction', 'asc');
    expect(await saved(page)).toEqual(manual);

    // Réordonnancement expliqué, puis possible après le retour à l'ordre manuel.
    const down = page.locator(`[data-order-id="${order.id}"] [data-move="down"]`);
    await expect(down).toHaveAttribute('aria-disabled', 'true');
    await expect(page.locator('.planning-strip__hint')).toBeVisible();
    await page.getByRole('button', { name: 'Autres actions' }).click();
    await expect(page.getByRole('button', { name: 'Rétablir le tri par numéro' })).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('tri.png') });
    await page.getByRole('button', { name: "Revenir à l'ordre manuel" }).click();
    expect(await shown(page)).toEqual(manual);

    const moved = page.waitForResponse((response) => response.url().endsWith('/position'));
    await page.locator(`[data-order-id="${order.id}"] [data-move="up"]`).click();
    expect((await moved).ok()).toBe(true);
    await expect.poll(async () => (await shown(page)).indexOf(order.number)).toBe(manual.length - 2);
});

test('tri mémorisé : conservé au rechargement et à l’actualisation automatique, effacé par le menu', async ({ page }) => {
    const header = page.locator('.planning-scale__corner button');
    const manual = await saved(page);
    await header.click();
    await expect(header).toHaveAttribute('data-direction', 'asc');
    const ascending = await shown(page);

    await page.clock.install();
    await page.reload();
    await expect(page.locator('.planning-row').nth(60)).toBeAttached();
    await expect(header).toHaveAttribute('data-direction', 'asc');
    expect(await shown(page)).toEqual(ascending);

    // OF créé ailleurs, en fin d'ordre partagé : rangé selon le tri à l'actualisation.
    const other = await createOrder(page, `A-0-${Date.now()}`);

    try {
        const refreshed = page.waitForResponse((response) => response.url().includes('/planning/window/refresh'));
        await page.clock.runFor(61_000);
        expect((await refreshed).ok()).toBe(true);
        await expect.poll(async () => (await shown(page))[0]).toBe(other.number);
        await expect(header).toHaveAttribute('data-direction', 'asc');
        expect(await shown(page)).toEqual([other.number, ...ascending]);
        expect(await saved(page)).toEqual([...manual, other.number]);
    } finally {
        await deleteOrder(page, other);
    }

    await page.getByRole('button', { name: 'Autres actions' }).click();
    await page.getByRole('button', { name: "Revenir à l'ordre manuel" }).click();
    await page.reload();
    await expect(page.locator('.planning-row').nth(60)).toBeAttached();
    await expect(header).toHaveAttribute('data-direction', 'manual');
    expect(await shown(page)).toEqual(manual);
});

test('le tri s’applique aussi aux résultats d’une recherche', async ({ page }) => {
    await page.getByRole('searchbox').fill('E2E-FOND-0');
    await expect(page.locator('.planning-row')).toHaveCount(9);
    const header = page.locator('.planning-scale__corner button');
    await header.click();
    await header.click();
    await expect(header).toHaveAttribute('data-direction', 'desc');
    expect((await shown(page))[0]).toBe('E2E-FOND-09');
});
