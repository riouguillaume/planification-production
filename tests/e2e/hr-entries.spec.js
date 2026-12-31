import { expect, test } from '@playwright/test';
import {
    createHrCategory,
    createOperation,
    createOrder,
    createPerson,
    deleteHrCategory,
    deleteHrEntriesOf,
    deleteOrder,
    deletePerson,
    readWindow,
    updateOperation,
} from './support/api.js';
import { scrollToStart } from './support/frame.js';
import { usesTouch } from './support/gestures.js';

/*
 * Entrées RH (spécification 002, section 21) : pose par un clic sur une case
 * vide ou par le bouton, modification et suppression, alignement et empilement
 * réels, sous la CSP réelle. Profils « bureau » et « tablette ».
 */
let order = null;
let person = null;
let categories = [];

test.beforeEach(async ({ page }) => {
    await page.goto('/planning');
    const token = `E2E${Date.now().toString(36)}${Math.floor(Math.random() * 1e4)}`.toUpperCase();
    person = await createPerson(page, `${token}RH`, 'Alice');
    categories = [await createHrCategory(page, `${token} Absence`, '#F0E442'), await createHrCategory(page, `${token} Formation`)];
});

test.afterEach(async ({ page }) => {
    if (order) {
        await deleteOrder(page, order);
    }

    await deleteHrEntriesOf(page, person);
    await deletePerson(page, person);

    for (const category of categories) {
        await deleteHrCategory(page, category);
    }

    order = null;
});

const rowOf = (page) =>
    page.locator('.planning-resource-row').filter({ has: page.getByText(`${person.last_name} Alice`, { exact: true }) });

/** Position du milieu d'une demi-journée de la piste, dans la zone visible. */
async function cell(track, column, columns) {
    const box = await track.boundingBox();

    return { x: ((column + 0.5) * box.width) / columns, y: box.height / 2 };
}

test('HR-3, HR-7 : poser par un clic, empiler avec une opération, modifier puis supprimer', async ({ page }, testInfo) => {
    const violations = [];
    page.on('console', (message) => {
        if (/Content.Security.Policy/i.test(message.text())) {
            violations.push(message.text());
        }
    });
    const { window: win, operation_types: types } = await readWindow(page);
    const columns = win.end - win.start;
    order = await createOrder(page);
    const operation = await createOperation(page, order.id, types.find((type) => !type.archived).id, win.start + 2);
    await updateOperation(page, operation, win.start + 2, win.start + 6, { people: [person.id] });

    await page.reload();
    await scrollToStart(page);
    const row = rowOf(page);
    await row.scrollIntoViewIfNeeded();
    const track = row.locator('.planning-resource-row__track');
    const position = await cell(track, 7, columns);
    await (usesTouch(testInfo) ? track.tap({ position }) : track.click({ position }));

    const creation = page.getByRole('dialog', { name: 'Ajouter une entrée RH' });
    await expect(creation).toBeVisible();
    await expect(creation.getByLabel('Personne')).toHaveValue(String(person.id));
    await expect(creation.getByLabel('Créneau de début')).toHaveValue('1');
    await creation.getByLabel('Catégorie').selectOption({ label: categories[0].name });
    // Ramenée au premier jour de l'opération : elles se chevauchent.
    await creation.getByLabel('Date de début').fill(await creation.getByLabel('Date de fin').inputValue());
    await creation.getByRole('button', { name: 'Ajouter' }).click();
    await expect(creation).toBeHidden();

    let entry = (await readWindow(page)).hr_entries.find((item) => item.person_id === person.id);
    expect([entry.start, entry.end]).toEqual([win.start + 7, win.start + 8]);
    const bar = row.locator(`[data-hr-entry-id="${entry.id}"]`);
    await expect(bar).toHaveText(categories[0].name);
    await expect(bar).toHaveCSS('background-color', 'rgb(240, 228, 66)');
    await expect(bar).toHaveCSS('color', 'rgb(0, 0, 0)');

    // Alignée sur la demi-journée 7.
    const [barBox, trackBox] = [await bar.boundingBox(), await track.boundingBox()];
    expect(Math.abs(barBox.x - trackBox.x - (7 * trackBox.width) / columns)).toBeLessThan(1.5);

    // Au clavier : Entrée ouvre la modification ; élargie, elle recouvre l'opération.
    await bar.focus();
    await page.keyboard.press('Enter');
    const edition = page.getByRole('dialog', { name: 'Entrée RH', exact: true });
    await expect(edition).toContainText(`${person.last_name} Alice`);
    const first = await page.evaluate((index) => new Date(Date.UTC(2000, 0, 3) + (index / 2) * 864e5).toISOString().slice(0, 10), win.start + 2);
    await edition.getByLabel('Catégorie').selectOption({ label: categories[1].name });
    await edition.getByLabel('Date de début').fill(first);
    await edition.getByLabel('Créneau de début').selectOption('0');
    await edition.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(edition).toBeHidden();
    await expect(bar).toHaveText(categories[1].name);
    await expect(bar).toBeFocused();

    const operationBox = await row.locator(`[data-resource-operation-id="${operation.id}"]`).boundingBox();
    const stacked = await bar.boundingBox();
    expect(stacked.y + stacked.height <= operationBox.y + 0.5 || operationBox.y + operationBox.height <= stacked.y + 0.5).toBe(true);
    await expect(row.locator('.planning-conflict')).toHaveCount(0);

    await bar.click();
    await edition.getByRole('button', { name: 'Supprimer…' }).click();
    await page.getByRole('dialog', { name: "Supprimer l'entrée RH ?" }).getByRole('button', { name: 'Supprimer' }).click();
    await expect(bar).toHaveCount(0);
    entry = (await readWindow(page)).hr_entries.find((item) => item.person_id === person.id);
    expect(entry).toBeUndefined();
    expect(violations).toEqual([]);
});

test('HR-3, HR-5 : poser par le bouton au clavier ; un chevauchement est refusé', async ({ page }) => {
    await page.reload();
    const add = page.getByRole('button', { name: '+ Entrée RH' });
    await expect(add).toBeInViewport({ ratio: 1 });

    // HR-12 : sur la ligne des onglets ; les catégories ne figurent que dans la fenêtre.
    const tabBox = await page.getByRole('tab', { name: 'Machines' }).boundingBox();
    const addBox = await add.boundingBox();
    expect(addBox.x).toBeGreaterThan(tabBox.x + tabBox.width);
    expect(addBox.y).toBeGreaterThanOrEqual(tabBox.y - 1);
    expect(addBox.y + addBox.height).toBeLessThanOrEqual(tabBox.y + tabBox.height + 1);
    await expect(page.locator('.planning-resources__heading')).not.toContainText(categories[0].name);

    const fill = async () => {
        await add.focus();
        await page.keyboard.press('Enter');
        const dialog = page.getByRole('dialog', { name: 'Ajouter une entrée RH' });
        await expect(dialog.getByLabel('Personne')).toBeFocused();
        await dialog.getByLabel('Personne').selectOption(String(person.id));
        await dialog.getByLabel('Catégorie').selectOption({ label: categories[0].name });
        await dialog.getByLabel('Catégorie').focus();
        await dialog.getByRole('button', { name: 'Ajouter' }).press('Enter');

        return dialog;
    };

    await expect(await fill()).toBeHidden();
    await expect(rowOf(page).locator('.planning-hr-bar')).toHaveCount(1);

    const refused = await fill();
    await expect(refused).toContainText('les entrées RH ne peuvent pas se chevaucher');
    await expect(refused.getByLabel('Date de début')).toHaveAttribute('aria-invalid', 'true');
    await refused.getByRole('button', { name: 'Annuler' }).click();
    await expect(add).toBeFocused();

    // Le bouton ne concerne que les personnes, et reste visible après un défilement horizontal.
    await page.locator('.planning-scroll-resources').evaluate((element) => {
        element.scrollLeft = 300;
    });
    await expect(add).toBeInViewport({ ratio: 1 });
    await page.getByRole('tab', { name: 'Machines' }).click();
    await expect(add).toHaveCount(0);
});
