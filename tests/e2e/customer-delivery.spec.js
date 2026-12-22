import { expect, test } from '@playwright/test';
import { deleteOrder, readWindow } from './support/api.js';

/*
 * Client et délai d'un OF (spécification 003, lot 1, I-17 et Q7) : saisie
 * dans la fenêtre, délai visible en entier dans la colonne fixe, recherche
 * par client. Numéro au format d'Altior (OF + 6 chiffres).
 */
test('I-17 : saisir, afficher, rechercher et effacer le client et le délai', async ({ page }) => {
    const number = `OF${String(Date.now()).slice(-6)}`;
    const customer = `Client ${number.slice(2)}`;
    await page.goto('/planning');
    await page.getByRole('button', { name: 'Nouvel OF' }).click();
    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Numéro').fill(number);
    await dialog.getByLabel('Description').fill('Châssis soudé');
    await dialog.getByLabel('Client').fill(customer);
    await dialog.getByLabel('Délai').fill('2027-01-15');
    await dialog.getByRole('button', { name: 'Créer' }).click();
    await expect(dialog).toBeHidden();

    try {
        const row = page.locator('.planning-row').filter({ hasText: number });
        await row.scrollIntoViewIfNeeded();
        await expect(row.locator('time')).toContainText('15/01/27');

        // Ni le numéro ni le délai ne sont tronqués ; même hauteur
        // qu'une ligne sans délai (OF de fond).
        const layout = await row.evaluate((element) => {
            const numberElement = element.querySelector('.planning-row__number');
            const text = element.querySelector('.planning-row__text').getBoundingClientRect();

            return {
                numberCut: numberElement.scrollWidth > numberElement.clientWidth,
                dateOverflow: element.querySelector('time').getBoundingClientRect().right - text.right,
                height: element.getBoundingClientRect().height,
                otherHeight: [...document.querySelectorAll('.planning-row')]
                    .find((other) => !other.querySelector('time'))
                    .getBoundingClientRect().height,
            };
        });
        expect(layout.numberCut).toBe(false);
        expect(layout.dateOverflow).toBeLessThanOrEqual(0.5);
        expect(layout.height).toBe(layout.otherHeight);

        await page.getByRole('searchbox').fill(customer);
        await expect(page.locator('.planning-row')).toHaveCount(1);
        await page.screenshot({ path: test.info().outputPath('client-delai.png') });

        await row.getByRole('button', { name: `Actions de l'OF ${number}` }).click();
        await row.getByRole('button', { name: 'Modifier…' }).click();
        await expect(dialog.getByLabel('Délai')).toHaveValue('2027-01-15');
        await dialog.getByLabel('Délai').fill('');
        await dialog.getByRole('button', { name: 'Enregistrer' }).click();
        await expect(dialog).toBeHidden();
        await expect(row.locator('time')).toHaveCount(0);
    } finally {
        const order = (await readWindow(page)).manufacturing_orders.find((item) => item.number === number);
        await deleteOrder(page, order);
    }
});
