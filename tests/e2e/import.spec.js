import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import { createOrder, deleteOrder, readWindow, uniqueNumber, updateOrder } from './support/api.js';
import { e2eEnvironment, PHP } from './support/environment.js';
import { altiorWorkbook } from './support/xlsx.js';

/*
 * Import Altior (spécification 003 : I-3, I-12, I-18, I-19) dans un vrai
 * navigateur, au clavier et à 1024 px.
 */
// Les deux profils partagent un compte : compteur des 10 envois par minute
// (R18) remis à zéro, dans le cache de la base planification_e2e.
test.beforeEach(() => {
    execFileSync(PHP, ['artisan', 'cache:clear', 'database'], { env: { ...e2eEnvironment(), CACHE_STORE: 'database' } });
});

test('I-3, I-19 : aperçu d’un export, au clavier, sans rien enregistrer', async ({ page }) => {
    await page.goto('/planning');
    const before = (await readWindow(page)).manufacturing_orders;
    const existing = before[0].number;

    await page.getByRole('button', { name: 'Importer' }).focus();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Importer des OF' });
    const input = dialog.getByLabel("Fichier exporté d'Altior");
    await expect(input).toBeFocused();

    await input.setInputFiles({ name: 'faux.xlsx', mimeType: 'text/plain', buffer: Buffer.from('texte') });
    await expect(dialog.getByText("faux.xlsx : Le fichier n'est pas un classeur Excel .xlsx lisible.")).toBeVisible();

    // 40 lignes ignorées : la fenêtre reste dans l'écran, son contenu défile.
    const ignored = Array.from({ length: 40 }, () => ['Pièce', '', 'Client', '']);
    await input.setInputFiles(
        altiorWorkbook([['Neuf', uniqueNumber(), 'Client', '15/01/2027'], ['Changé', existing, 'Client', '15/01/2027'], ...ignored]),
    );
    await expect(dialog.getByRole('heading', { name: 'Aperçu de export-fictif.xlsx' })).toBeFocused();
    await expect(input).toHaveValue(/export-fictif\.xlsx$/);
    await expect(dialog.getByText("Rien n'est encore enregistré")).toBeInViewport();
    await expect(dialog.locator('dd')).toHaveText(['1', '1', '0', '40']);
    await expect(dialog.getByRole('row').nth(1)).toHaveText(/5\s*—\s*Référence vide/);
    await page.screenshot({ path: test.info().outputPath('apercu-import.png') });

    const box = await dialog.boundingBox();
    const viewport = page.viewportSize();
    expect(box.y).toBeGreaterThanOrEqual(0);
    expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
    await expect(dialog.getByRole('button', { name: "Confirmer l'import" })).toBeInViewport();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(page.getByRole('button', { name: 'Importer' })).toBeFocused();
    expect((await readWindow(page)).manufacturing_orders).toEqual(before);
});

test('I-12, I-18, I-19 : importer au clavier, après un changement, puis réimporter', async ({ page }) => {
    await page.goto('/planning');
    const existing = await createOrder(page, uniqueNumber('IMP'), 'Ancienne');
    const created = uniqueNumber('IMP');
    const file = altiorWorkbook([['Neuf', created, 'Client fictif', '15/01/2027'], ['Nouvelle', existing.number, '', '']]);
    const dialog = page.getByRole('dialog', { name: 'Importer des OF' });
    const confirm = dialog.getByRole('button', { name: "Confirmer l'import" });
    const open = async () => {
        await page.getByRole('button', { name: 'Importer', exact: true }).click();
        await dialog.getByLabel("Fichier exporté d'Altior").setInputFiles(file);
    };

    try {
        await open();
        await expect(dialog.locator('dd')).toHaveText(['1', '1', '0', '0']);

        // L'OF change entre l'aperçu et la confirmation : nouvel aperçu, rien d'écrit.
        await updateOrder(page, existing, { description: 'Entre-temps' });
        await confirm.focus();
        await page.keyboard.press('Enter');
        await expect(dialog.getByRole('alert')).toContainText("rien n'a été importé");
        await page.screenshot({ path: test.info().outputPath('import-change.png') });

        await confirm.focus();
        await page.keyboard.press('Enter');
        await expect(dialog).toBeHidden();
        await expect(page.getByText('Import terminé : 1 OF créé, 1 mis à jour, 0 inchangé, 0 ligne ignorée.').first()).toBeVisible();

        const row = page.locator('.planning-row').filter({ hasText: created });
        await row.scrollIntoViewIfNeeded();
        await expect(row.locator('time')).toContainText('15/01/27');
        await expect(page.locator('.planning-row').last()).toContainText(created);

        await open();
        await expect(dialog.locator('dd')).toHaveText(['0', '0', '2', '0']);
        await expect(dialog.getByText('Rien à importer')).toBeVisible();
        await expect(confirm).toHaveCount(0);
    } finally {
        const orders = (await readWindow(page)).manufacturing_orders;

        for (const order of orders.filter((item) => [created, existing.number].includes(item.number))) {
            await deleteOrder(page, order);
        }
    }
});
