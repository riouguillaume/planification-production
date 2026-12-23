import { expect, test } from '@playwright/test';
import { createOperation, createOrder, deleteOrder, operationsOf, readWindow, updateOperation } from './support/api.js';
import { center, columnWidth, columnX, drag, pointer, tap } from './support/gestures.js';

/*
 * Édition des opérations sur la frise (lot D) : D-2, D-4 à D-9, et D-15
 * (mêmes gestes sur le profil « tablette », au doigt : voir
 * support/gestures.js).
 *
 * Chaque test crée son OF par l'API (une écriture d'OF à la création, une à
 * la suppression : loin de la limite de 60 par minute) et le supprime à la
 * fin, avec ses opérations. Les demi-journées sont relatives au début de la
 * fenêtre affichée par défaut (mois courant).
 */

let created = null;

test.afterEach(async ({ page }) => {
    if (created) {
        await deleteOrder(page, created);
        created = null;
    }
});

/**
 * Prépare un OF (et, si demandé, une opération [start, end[ relative à la
 * fenêtre), recharge la frise et amène la ligne à l'écran.
 */
async function setup(page, { operation = null } = {}) {
    await page.goto('/planning');
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
    created = await createOrder(page);
    let op = null;

    if (operation) {
        op = await createOperation(page, created.id, type.id, win.window.start + operation.start);

        if (operation.end !== operation.start + 1) {
            op = await updateOperation(page, op, win.window.start + operation.start, win.window.start + operation.end);
        }
    }

    await page.reload();
    const row = page.locator(`[data-order-id="${created.id}"]`);
    await row.scrollIntoViewIfNeeded();
    await page.locator('.planning-scroll').evaluate((element) => {
        element.scrollLeft = 0;
    });
    const track = row.locator('.planning-row__track');

    return { start: win.window.start, columns: win.window.end - win.window.start, type, order: created, op, row, track };
}

async function savedBar(row) {
    const bar = row.locator('.planning-bar');
    await expect(bar).toHaveCount(1);
    await expect(bar).not.toHaveClass(/is-busy/);

    return bar;
}

async function period(page, orderId, start) {
    const [operation] = await operationsOf(page, orderId);

    return operation ? { start: operation.start - start, end: operation.end - start } : null;
}

test.describe('création par glisser-déposer (D-2)', () => {
    test('déposer une pastille crée une opération d’une demi-journée, persistante', async ({ page }, testInfo) => {
        const { start, type, order, row, track, columns } = await setup(page);
        const chip = page.locator('.planning-palette__item', { hasText: 'Usinage' });
        const box = await track.boundingBox();
        // D-15 : le profil « tablette » produit de vrais pointeurs tactiles.
        await page.evaluate(() => {
            window.e2ePointerTypes = [];
            window.addEventListener('pointerdown', (event) => window.e2ePointerTypes.push(event.pointerType), true);
        });

        await drag(page, testInfo, center(await chip.boundingBox()), { x: columnX(box, 12, columns), y: box.y + box.height / 2 }, 12);

        const bar = await savedBar(row);
        await expect(bar).toHaveCSS('background-color', 'rgb(0, 114, 178)');
        expect(await page.evaluate(() => window.e2ePointerTypes)).toEqual([
            testInfo.project.name === 'tablette' ? 'touch' : 'mouse',
        ]);
        const [operation] = await operationsOf(page, order.id);
        expect(operation).toMatchObject({ operation_type_id: type.id, start: start + 12, end: start + 13 });

        await page.reload();
        await expect(page.locator(`[data-order-id="${order.id}"] .planning-bar`)).toHaveCount(1);
    });

    test('Échap ou un dépôt hors d’une piste ne crée rien', async ({ page }, testInfo) => {
        const { order, row, track, columns } = await setup(page);
        const chip = page.locator('.planning-palette__item', { hasText: 'Usinage' });
        const box = await track.boundingBox();

        // Échap pendant le geste, pointeur au-dessus de la piste.
        const gesture = await pointer(page, testInfo);
        await gesture.down(center(await chip.boundingBox()));
        await gesture.move({ x: columnX(box, 15, columns), y: box.y + box.height / 2 }, 12);
        await expect(row.locator('.planning-drop-target')).toHaveCount(1);
        await page.keyboard.press('Escape');
        await gesture.up();
        await expect(row.locator('.planning-drop-target')).toHaveCount(0);

        // Dépôt sur la barre d'outils.
        const toolbar = await page.locator('.planning-toolbar').boundingBox();
        await drag(page, testInfo, center(await chip.boundingBox()), { x: toolbar.x + 300, y: toolbar.y + 10 });

        await expect(row.locator('.planning-bar')).toHaveCount(0);
        expect(await operationsOf(page, order.id)).toHaveLength(0);
    });
});

test.describe('étirement et déplacement (D-4, D-5)', () => {
    test('les deux bords s’étirent par demi-journée, sans descendre sous une demi-journée', async ({ page }, testInfo) => {
        const { start, order, row, track, columns } = await setup(page, { operation: { start: 20, end: 22 } });
        const width = columnWidth(await track.boundingBox(), columns);
        let bar = await savedBar(row);
        let box = await bar.boundingBox();
        const y = box.y + box.height / 2;

        // Bord droit : + 3 demi-journées (week-end compris, E5).
        await drag(page, testInfo, { x: box.x + box.width - 2, y }, { x: box.x + box.width - 2 + 3 * width, y });
        bar = await savedBar(row);
        expect(await period(page, order.id, start)).toEqual({ start: 20, end: 25 });

        // Bord gauche : − 2 demi-journées.
        box = await bar.boundingBox();
        await drag(page, testInfo, { x: box.x + 2, y }, { x: box.x + 2 - 2 * width, y });
        bar = await savedBar(row);
        expect(await period(page, order.id, start)).toEqual({ start: 18, end: 25 });

        // Bord droit tiré bien avant le début : la durée reste d'une demi-journée.
        box = await bar.boundingBox();
        await drag(page, testInfo, { x: box.x + box.width - 2, y }, { x: box.x - 6 * width, y });
        await savedBar(row);
        expect(await period(page, order.id, start)).toEqual({ start: 18, end: 19 });
    });

    test('glisser une barre la décale en conservant sa durée, sur la même ligne', async ({ page }, testInfo) => {
        const { start, order, row, track, columns } = await setup(page, { operation: { start: 20, end: 23 } });
        const width = columnWidth(await track.boundingBox(), columns);
        const bar = await savedBar(row);
        const from = center(await bar.boundingBox());

        // Pointeur relâché sur la ligne voisine : l'opération reste sur son OF (LD4).
        await drag(page, testInfo, from, { x: from.x + 4 * width, y: from.y + 50 });

        await savedBar(row);
        expect(await period(page, order.id, start)).toEqual({ start: 24, end: 27 });
        const [operation] = await operationsOf(page, order.id);
        expect(operation.manufacturing_order_id).toBe(order.id);
    });
});

test.describe('fenêtre « Opération » et suppression (D-6 à D-9)', () => {
    test('un clic ouvre la fenêtre, un glisser ne l’ouvre pas', async ({ page }, testInfo) => {
        const { start, order, row, track, columns } = await setup(page, { operation: { start: 20, end: 24 } });
        const width = columnWidth(await track.boundingBox(), columns);
        const bar = await savedBar(row);
        const dialog = page.getByRole('dialog', { name: 'Opération', exact: true });

        // Appui avec un tremblement de 2 px : reste un clic (seuil de 4 px).
        const point = center(await bar.boundingBox());
        const gesture = await pointer(page, testInfo);
        await gesture.down(point);
        await gesture.move({ x: point.x + 2, y: point.y }, 2);
        await gesture.up();
        await expect(dialog).toBeVisible();
        await expect(dialog).toContainText(order.number);
        await page.keyboard.press('Escape');
        await expect(dialog).toHaveCount(0);

        // Glisser : pas de fenêtre.
        await drag(page, testInfo, point, { x: point.x + 2 * width, y: point.y });
        await savedBar(row);
        await expect(dialog).toHaveCount(0);
        expect(await period(page, order.id, start)).toEqual({ start: 22, end: 26 });
    });

    test('la fenêtre modifie la période ; une fin avant le début est refusée (D-7)', async ({ page }, testInfo) => {
        const { start, order, row } = await setup(page, { operation: { start: 20, end: 22 } });
        const bar = await savedBar(row);
        await tap(page, testInfo, center(await bar.boundingBox()));
        const dialog = page.getByRole('dialog', { name: 'Opération', exact: true });
        await expect(dialog).toBeVisible();

        // Fin le jour d'avant le début : refus du serveur sous le champ.
        const startDate = await dialog.getByLabel('Date de début').inputValue();
        const before = new Date(`${startDate}T00:00:00Z`);
        before.setUTCDate(before.getUTCDate() - 1);
        await dialog.getByLabel('Date de fin').fill(before.toISOString().slice(0, 10));
        await dialog.getByRole('button', { name: 'Enregistrer' }).click();
        await expect(dialog.locator('.erreur-champ')).toBeVisible();
        expect(await period(page, order.id, start)).toEqual({ start: 20, end: 22 });

        // Fin le lendemain du début, après-midi : 4 demi-journées.
        const after = new Date(`${startDate}T00:00:00Z`);
        after.setUTCDate(after.getUTCDate() + 1);
        await dialog.getByLabel('Date de fin').fill(after.toISOString().slice(0, 10));
        await dialog.getByLabel('Créneau de fin').selectOption({ label: 'Après-midi' });
        await dialog.getByRole('button', { name: 'Enregistrer' }).click();
        await expect(dialog).toHaveCount(0);
        await expect(page.locator('.planning-toast--success')).toContainText('modifiée');
        expect(await period(page, order.id, start)).toEqual({ start: 20, end: 24 });
    });

    test('la suppression demande une confirmation ; annuler ne supprime rien (D-8)', async ({ page }, testInfo) => {
        const { order, row } = await setup(page, { operation: { start: 20, end: 22 } });
        const bar = await savedBar(row);

        // Depuis la fenêtre « Opération » : « Supprimer… », puis Annuler.
        await tap(page, testInfo, center(await bar.boundingBox()));
        await page.getByRole('dialog', { name: 'Opération', exact: true }).getByRole('button', { name: 'Supprimer…' }).click();
        const confirm = page.getByRole('dialog', { name: "Supprimer l'opération ?" });
        await expect(confirm).toContainText('Usinage');
        await expect(confirm).toContainText(order.number);
        await expect(confirm).toContainText('du ');
        await expect(confirm).toContainText('définitive');
        await confirm.getByRole('button', { name: 'Annuler' }).click();
        await expect(confirm).toHaveCount(0);
        expect(await operationsOf(page, order.id)).toHaveLength(1);

        // Touche Suppr sur la barre, puis confirmation.
        await bar.focus();
        await page.keyboard.press('Delete');
        await confirm.getByRole('button', { name: 'Supprimer', exact: true }).click();
        await expect(row.locator('.planning-bar')).toHaveCount(0);
        expect(await operationsOf(page, order.id)).toHaveLength(0);
    });

    test('« Ajouter une opération… » crée une opération au clavier seul (D-9)', async ({ page }) => {
        const { start, order, row } = await setup(page);
        const menu = row.getByRole('button', { name: `Actions de l'OF ${order.number}` });
        await menu.focus();
        await page.keyboard.press('Enter');
        await row.getByRole('button', { name: 'Ajouter une opération…' }).focus();
        await page.keyboard.press('Enter');

        const dialog = page.getByRole('dialog', { name: `Ajouter une opération à l'OF ${order.number}` });
        await expect(dialog).toBeVisible();
        await dialog.getByLabel("Type d'opération").selectOption({ label: 'Montage' });
        await dialog.getByLabel('Créneau de début').selectOption({ label: 'Après-midi' });
        await dialog.getByRole('button', { name: 'Créer' }).focus();
        await page.keyboard.press('Enter');
        await expect(dialog).toHaveCount(0);
        await savedBar(row);

        const win = await readWindow(page);
        const [operation] = await operationsOf(page, order.id);
        const today = win.window.today >= start && win.window.today < win.window.end ? win.window.today : start;
        expect(operation).toMatchObject({ start: today + 1, end: today + 2 });
        expect(win.operation_types.find((type) => type.id === operation.operation_type_id).name).toBe('Montage');
    });
});
