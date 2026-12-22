import { expect, test } from '@playwright/test';
import { createOperation, createOrder, deleteOrder, readWindow } from './support/api.js';
import { center, tap } from './support/gestures.js';

/*
 * Commentaire d'une opération (spécification 002, section 16) : saisie,
 * persistance, repère visible sur une demi-journée, texte au survol (CO-1,
 * CO-2). Profils « bureau » et « tablette ».
 */
let order = null;

test.afterEach(async ({ page }) => {
    if (order) {
        await deleteOrder(page, order);
        order = null;
    }
});

test('CO-1, CO-2 : saisir un commentaire, repère sur la frise, retrait', async ({ page }, testInfo) => {
    const text = 'Opération nécessitant 4 personnes\n<b>pont roulant</b>';
    await page.goto('/planning');
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
    order = await createOrder(page);
    await createOperation(page, order.id, type.id, win.window.start + 4);

    const bar = page.locator(`[data-order-id="${order.id}"] .planning-bar`);
    const mark = bar.locator('[data-comment-mark]');
    const dialog = page.getByRole('dialog', { name: 'Opération', exact: true });
    const field = dialog.getByRole('textbox', { name: 'Commentaire' });

    async function open() {
        await page.reload();
        await bar.scrollIntoViewIfNeeded();
        await tap(page, testInfo, center(await bar.boundingBox()));
        await expect(dialog).toBeVisible();
    }

    await open();
    await expect(mark).toHaveCount(0);
    await field.fill(text);
    // La fenêtre tient dans l'écran, bouton d'enregistrement visible.
    const box = await dialog.boundingBox();
    expect(box.y).toBeGreaterThanOrEqual(0);
    expect(box.y + box.height).toBeLessThanOrEqual(page.viewportSize().height);
    await expect(dialog.getByRole('button', { name: 'Enregistrer' })).toBeInViewport();
    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(dialog).toHaveCount(0);

    // Repère entier dans une barre d'une demi-journée ; la poignée reste saisissable dessous.
    await expect(mark).toBeVisible();
    const [markBox, barBox] = [await mark.boundingBox(), await bar.boundingBox()];
    expect(markBox.width).toBeGreaterThanOrEqual(6);
    expect(markBox.x).toBeGreaterThanOrEqual(barBox.x);
    expect(markBox.x + markBox.width).toBeLessThanOrEqual(barBox.x + barBox.width + 0.5);
    expect(await mark.evaluate((element) => getComputedStyle(element).pointerEvents)).toBe('none');
    await expect(bar).toHaveAttribute('title', new RegExp(`\\nCommentaire : ${text}$`));
    await expect(bar.locator('b')).toHaveCount(0);
    await bar.screenshot({ path: testInfo.outputPath('repere-commentaire.png') });

    await open();
    await expect(field).toHaveValue(text);
    await dialog.screenshot({ path: testInfo.outputPath('fenetre-commentaire.png') });
    await field.fill('');
    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(dialog).toHaveCount(0);
    await expect(mark).toHaveCount(0);
});
