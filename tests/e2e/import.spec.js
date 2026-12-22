import { expect, test } from '@playwright/test';
import { readWindow, uniqueNumber } from './support/api.js';
import { altiorWorkbook } from './support/xlsx.js';

/*
 * Import Altior, lot 2 (spécification 003 : I-3, I-19) : aperçu dans un vrai
 * navigateur, au clavier et à 1024 px. Rien n'est enregistré.
 */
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
    await expect(dialog.getByText("aucun OF n'a été créé ni modifié")).toBeInViewport();
    await expect(dialog.locator('dd')).toHaveText(['1', '1', '0', '40']);
    await expect(dialog.getByRole('row').nth(1)).toHaveText(/5\s*—\s*Référence vide/);
    await page.screenshot({ path: test.info().outputPath('apercu-import.png') });

    const box = await dialog.boundingBox();
    const viewport = page.viewportSize();
    expect(box.y).toBeGreaterThanOrEqual(0);
    expect(box.y + box.height).toBeLessThanOrEqual(viewport.height);
    await expect(dialog.getByRole('button', { name: 'Fermer' })).toBeInViewport();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(page.getByRole('button', { name: 'Importer' })).toBeFocused();
    expect((await readWindow(page)).manufacturing_orders).toEqual(before);
});
