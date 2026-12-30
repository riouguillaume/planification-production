import { expect, test } from '@playwright/test';
import {
    createMachine,
    createOperation,
    createOrder,
    csrfHeaders,
    deleteMachine,
    deleteOrder,
    readWindow,
    updateOperation,
} from './support/api.js';

/*
 * Couleur d'un type d'opération (E16 bis révisé, ADR 0016) : teintes
 * prédéfinies, couleur personnalisée, texte noir ou blanc, sous la CSP réelle.
 */
let order = null;
let machine = null;
let typeName = null;

test.afterEach(async ({ page }) => {
    if (order) {
        await deleteOrder(page, order);
    }

    if (machine) {
        await deleteMachine(page, machine);
    }

    const type = (await readWindow(page)).operation_types.find((item) => item.name === typeName);

    if (type) {
        const headers = { ...(await csrfHeaders(page)), Accept: 'text/html' };
        await page.request.fetch(`/settings/operation-types/${type.id}`, { method: 'DELETE', headers, maxRedirects: 0 });
    }

    order = machine = typeName = null;
});

const rgb = (hex) => `rgb(${[1, 3, 5].map((start) => parseInt(hex.slice(start, start + 2), 16)).join(', ')})`;
const BLACK = 'rgb(0, 0, 0)';
const WHITE = 'rgb(255, 255, 255)';

async function expectColors(locator, hex, text) {
    await expect(locator).toHaveCSS('background-color', rgb(hex));
    await expect(locator).toHaveCSS('color', text);
}

test('teinte prédéfinie puis couleur personnalisée, jusqu’à la frise et aux ressources', async ({ page }, testInfo) => {
    const violations = [];
    page.on('console', (message) => {
        if (/Content.Security.Policy/i.test(message.text())) {
            violations.push(message.text());
        }
    });

    typeName = `E2E couleur ${Date.now().toString(36)}`;
    const sample = page.locator('[data-color-sample]');
    const hex = page.getByLabel('Code hexadécimal');
    const picker = page.getByLabel('Choisir une couleur personnalisée');

    // Création avec une teinte prédéfinie.
    await page.goto('/settings/operation-types/create');
    await expect(page.locator('[data-color-field] input[type="radio"]')).toHaveCount(21);
    await expect(sample).toBeHidden();
    await page.getByLabel('Nom').fill(typeName);
    // « Personnalisée » seule : la couleur montrée par le sélecteur est reprise.
    await page.getByRole('radio', { name: 'Personnalisée' }).check();
    await expect(hex).toHaveValue('#1A5F2B');
    await expect(sample).toBeVisible();
    await hex.fill('');
    await page.getByRole('radio', { name: 'Vert sapin' }).check();
    await expect(sample).toHaveText(typeName);
    await expectColors(sample, '#1A5F2B', WHITE);
    expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(0);
    await page.screenshot({ path: testInfo.outputPath('formulaire.png'), fullPage: true });
    await page.getByRole('button', { name: 'Créer le type' }).click();
    const line = page.locator('tr', { hasText: typeName });
    await expect(line).toContainText('Vert sapin');

    // Modification : saisie du code, puis sélecteur, synchronisés.
    await line.getByRole('link').first().click();
    await expect(page.getByRole('radio', { name: 'Vert sapin' })).toBeChecked();
    await hex.fill('ffe');
    await expect(page.getByRole('radio', { name: 'Personnalisée' })).toBeChecked();
    await expect(sample).toBeHidden();
    await hex.fill('ffeedd');
    await expect(picker).toHaveValue('#ffeedd');
    await expectColors(sample, '#FFEEDD', BLACK);
    await picker.fill('#123abc');
    await expect(hex).toHaveValue('#123ABC');
    await expectColors(sample, '#123ABC', WHITE);
    await hex.fill('#ffeedd');
    await page.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(line).toContainText('#FFEEDD');
    await expect(line.locator('rect').first()).toHaveCSS('fill', rgb('#FFEEDD'));
    await expect(line.locator('.pastille-couleur')).toHaveCSS('color', BLACK);
    await page.screenshot({ path: testInfo.outputPath('liste.png'), fullPage: true });

    // Frise : pastille, barre et tableau des ressources.
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === typeName);
    expect(type.color).toBe('#FFEEDD');
    machine = await createMachine(page, `E2E-COULEUR-${Date.now().toString(36)}`);
    order = await createOrder(page);
    const created = await createOperation(page, order.id, type.id, win.window.today);
    const operation = await updateOperation(page, created, created.start, created.start + 4, { machines: [machine.id] });
    await page.goto('/planning');
    await expectColors(page.locator(`[data-type-id="${type.id}"]`), '#FFEEDD', BLACK);
    await expectColors(page.locator(`[data-operation-id="${operation.id}"]`), '#FFEEDD', BLACK);
    await page.getByRole('tab', { name: 'Machines', exact: true }).click();
    await expectColors(page.locator(`[data-resource-operation-id="${operation.id}"]`), '#FFEEDD', BLACK);
    await page.locator(`[data-operation-id="${operation.id}"]`).scrollIntoViewIfNeeded();
    await page.screenshot({ path: testInfo.outputPath('frise.png') });
    expect(violations).toEqual([]);
});

test('sans JavaScript : la couleur personnalisée s’enregistre par le champ hexadécimal', async ({ browser, page, baseURL }) => {
    typeName = `E2E sans JS ${Date.now().toString(36)}`;
    const context = await browser.newContext({ baseURL, storageState: 'tests/e2e/.auth/user.json', javaScriptEnabled: false });
    const plain = await context.newPage();
    await plain.goto('/settings/operation-types/create');
    await expect(plain.locator('[data-color-picker]')).toBeHidden();
    await plain.getByLabel('Nom').fill(typeName);
    await plain.getByRole('radio', { name: 'Personnalisée' }).check();
    await plain.getByLabel('Code hexadécimal').fill('a1b2c3');
    await plain.getByRole('button', { name: 'Créer le type' }).click();
    await expect(plain.locator('tr', { hasText: typeName })).toContainText('#A1B2C3');
    await context.close();
    await page.goto('/planning');
});
