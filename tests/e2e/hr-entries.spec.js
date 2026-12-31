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
import { center, columnWidth, columnX, drag, usesTouch } from './support/gestures.js';

/*
 * Entrées RH (spécification 002, section 21) : pose par un clic sur une case
 * vide, par le bouton ou en glissant une bulle, modification et suppression, alignement et empilement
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
    await expect(row.locator('[data-double-assignment]')).toHaveCount(0);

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

    // HR-12 : bulles puis bouton, sur la ligne des onglets.
    const tabBox = await page.getByRole('tab', { name: 'Machines' }).boundingBox();
    const addBox = await add.boundingBox();
    expect(addBox.x).toBeGreaterThan(tabBox.x + tabBox.width);
    expect(addBox.y).toBeGreaterThanOrEqual(tabBox.y - 1);
    expect(addBox.y + addBox.height).toBeLessThanOrEqual(tabBox.y + tabBox.height + 1);
    const chips = page.locator('.planning-resources__heading .planning-palette__item');
    for (const category of categories) {
        await expect(chips.filter({ hasText: category.name })).toHaveCount(1);
    }
    const paletteBox = await page.getByRole('list', { name: 'Catégories RH' }).boundingBox();
    expect(paletteBox.x).toBeGreaterThanOrEqual(tabBox.x + tabBox.width);
    expect(paletteBox.x + paletteBox.width).toBeLessThanOrEqual(addBox.x);
    expect(paletteBox.y).toBeGreaterThanOrEqual(tabBox.y - 1);
    expect(paletteBox.y + paletteBox.height).toBeLessThanOrEqual(tabBox.y + tabBox.height + 1);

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
    await expect(chips).toHaveCount(0);
});

test('HR-13, HR-14 : glisser une bulle sur une personne, étirer puis déplacer la barre', async ({ page }, testInfo) => {
    const { window: win } = await readWindow(page);
    const columns = win.end - win.start;
    await page.reload();
    await scrollToStart(page);
    const row = rowOf(page);
    await row.scrollIntoViewIfNeeded();
    const track = await row.locator('.planning-resource-row__track').boundingBox();
    const y = track.y + track.height / 2;
    const width = columnWidth(track, columns);
    const chip = page.locator('.planning-resources__heading .planning-palette__item', { hasText: categories[0].name });
    const bar = row.locator('.planning-hr-bar');
    const dialogs = page.getByRole('dialog');
    const entry = async () => {
        const found = (await readWindow(page)).hr_entries.find((item) => item.person_id === person.id);

        return found ? [found.hr_category_id, found.start - win.start, found.end - win.start] : null;
    };
    const saved = async () => {
        await expect(bar).toHaveCount(1);
        await expect(bar).not.toHaveClass(/is-busy/);
    };

    // Déposée hors d'une ligne : rien.
    await drag(page, testInfo, center(await chip.boundingBox()), center(await page.locator('.planning-toolbar').boundingBox()));
    await expect(bar).toHaveCount(0);

    await drag(page, testInfo, center(await chip.boundingBox()), { x: columnX(track, 6, columns), y }, 12);
    await saved();
    expect(await entry()).toEqual([categories[0].id, 6, 7]);

    // Bord droit : trois demi-journées de plus.
    let box = await bar.boundingBox();
    await drag(page, testInfo, { x: box.x + box.width - 2, y: center(box).y }, { x: box.x + box.width - 2 + 3 * width, y: center(box).y });
    await saved();
    expect(await entry()).toEqual([categories[0].id, 6, 10]);

    // Corps : deux demi-journées plus loin, durée conservée.
    box = await bar.boundingBox();
    await drag(page, testInfo, center(box), { x: center(box).x + 2 * width, y: center(box).y });
    await saved();
    expect(await entry()).toEqual([categories[0].id, 8, 12]);
    await expect(dialogs).toHaveCount(0);

    // Seconde bulle sur la même période : refusée, la première reste seule.
    const other = page.locator('.planning-resources__heading .planning-palette__item', { hasText: categories[1].name });
    await other.scrollIntoViewIfNeeded();
    await drag(page, testInfo, center(await other.boundingBox()), { x: columnX(track, 9, columns), y }, 12);
    await expect(page.locator('.planning-toasts')).toContainText('les entrées RH ne peuvent pas se chevaucher');
    await saved();
    expect(await entry()).toEqual([categories[0].id, 8, 12]);
});
