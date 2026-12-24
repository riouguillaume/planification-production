import { expect, test } from '@playwright/test';
import { createOperation, createOrder, deleteOrder, readWindow } from './support/api.js';
import { usesTouch } from './support/gestures.js';

/*
 * D-19 (demande de l'utilisateur, 2026-12-22) : le libellé d'un OF ouvre la
 * même fenêtre que « Modifier… » ; les autres commandes de la ligne et les
 * barres gardent leur effet. L'état de l'OF se change aussi dans la fenêtre.
 */
let order = null;

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    order = await createOrder(page, undefined, 'Support de palier');
});

test.afterEach(async ({ page }) => {
    const current = (await readWindow(page)).manufacturing_orders.find((item) => item.id === order.id);
    await deleteOrder(page, current ?? order);
});

const labelOf = (row) => row.locator('.planning-row__text');

test('clic sur le numéro ou la description, Entrée et Espace : la fenêtre de l’OF s’ouvre', async ({ page }, testInfo) => {
    await page.reload();
    const row = page.locator(`[data-order-id="${order.id}"]`);
    const label = labelOf(row);
    const dialog = page.getByRole('dialog', { name: `Modifier l'OF ${order.number}` });
    const activate = (locator) => (usesTouch(testInfo) ? locator.tap() : locator.click());

    for (const part of ['.planning-row__number', '.planning-row__description']) {
        await activate(row.locator(part));
        await expect(dialog.getByLabel('Numéro')).toHaveValue(order.number);
        await expect(dialog.getByLabel('Description')).toHaveValue('Support de palier');
        await expect(dialog.getByLabel('OF terminé')).not.toBeChecked();
        await page.keyboard.press('Escape');
        await expect(dialog).toHaveCount(0);
        await expect(label).toBeFocused();
    }

    for (const key of ['Enter', 'Space']) {
        await page.keyboard.press(key);
        await expect(dialog).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(dialog).toHaveCount(0);
        await expect(label).toBeFocused();
    }

    // Atteint à la tabulation, focus visible ; main et survol à la souris.
    await page.keyboard.press('Tab');
    await page.keyboard.press('Shift+Tab');
    await expect(label).toBeFocused();
    await expect(label).not.toHaveCSS('outline-style', 'none');
    await expect(label).toHaveCSS('cursor', 'pointer');

    if (!usesTouch(testInfo)) {
        await label.hover();
        await expect(row.locator('.planning-row__number')).toHaveCSS('text-decoration-line', 'underline');
    }

    // Même fenêtre par le menu.
    await row.getByRole('button', { name: `Actions de l'OF ${order.number}` }).click();
    await row.getByRole('button', { name: 'Modifier…' }).click();
    await expect(dialog).toBeVisible();
});

test('poignée, flèches, menu et barres : leur effet habituel, pas la fenêtre de l’OF', async ({ page }) => {
    const win = await readWindow(page);
    await createOperation(page, order.id, win.operation_types.find((type) => !type.archived).id, win.window.start + 2);
    await page.reload();
    const row = page.locator(`[data-order-id="${order.id}"]`);
    const orderDialog = page.getByRole('dialog', { name: `Modifier l'OF ${order.number}` });

    await row.locator('.planning-row__handle').click();
    await expect(orderDialog).toHaveCount(0);

    await row.locator('.planning-row__menu-button').click();
    await expect(row.locator('.planning-row__menu')).toBeVisible();
    await expect(orderDialog).toHaveCount(0);
    await page.keyboard.press('Escape');

    const moved = page.waitForResponse((response) => response.url().endsWith('/position'));
    await row.locator('[data-move="up"]').click();
    expect((await moved).ok()).toBe(true);
    await expect(orderDialog).toHaveCount(0);

    await row.locator('.planning-bar').focus();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('dialog', { name: 'Opération', exact: true })).toBeVisible();
    await expect(orderDialog).toHaveCount(0);
});

test('pendant une recherche : ouvrir, terminer puis rouvrir l’OF depuis la fenêtre', async ({ page }) => {
    await page.reload();
    await page.getByRole('searchbox').fill(order.number);
    await expect(page.locator('.planning-row')).toHaveCount(1);
    const row = page.locator(`[data-order-id="${order.id}"]`);
    const dialog = page.getByRole('dialog', { name: `Modifier l'OF ${order.number}` });

    await labelOf(row).click();
    await dialog.getByLabel('OF terminé').check();
    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(page.locator('.planning-toast--success')).toContainText('modifié et marqué terminé');
    await expect(row).toHaveCount(0);

    await page.locator('.planning-toolbar__filter input').check();
    await labelOf(row).click();
    await expect(dialog.getByLabel('OF terminé')).toBeChecked();
    await dialog.getByLabel('OF terminé').uncheck();
    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(page.locator('.planning-toast--success')).toContainText('modifié et rouvert');
    // En cours de nouveau : hors de la vue des OF terminés, de retour dans la vue normale.
    await expect(row).toHaveCount(0);
    await page.locator('.planning-toolbar__filter input').uncheck();
    await expect(row).toBeVisible();
    await expect(row.locator('.planning-row__completed')).toHaveCount(0);
});
