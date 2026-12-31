import { expect, test } from '@playwright/test';
import {
    createMachine,
    createOperation,
    createOrder,
    createPerson,
    deleteMachine,
    deleteOrder,
    deletePerson,
    operationsOf,
    readWindow,
    updateOperation,
    updateOrder,
} from './support/api.js';
import { scrollToStart } from './support/frame.js';
import { center, tap, usesTouch } from './support/gestures.js';

/*
 * Lot E : affectations dans la fenêtre « Opération » (E-1), tableau des
 * ressources aligné sur la frise et défilant avec elle (E-4), repère de
 * double affectation (E-6). Profils « bureau » (1440 px) et « tablette »
 * (1024 px, toucher).
 *
 * Chaque test crée son OF par l'API de la frise, et ses personnes et
 * machines par les formulaires du paramétrage (noms uniques), puis supprime
 * le tout : l'OF d'abord (ses opérations et leurs affectations partent avec
 * lui, LE7), les ressources ensuite (refusée tant qu'elles sont affectées,
 * LE5).
 */

let order = null;
let people = [];
let machines = [];

test.afterEach(async ({ page }) => {
    if (order) {
        await deleteOrder(page, order);
        order = null;
    }

    for (const person of people) {
        await deletePerson(page, person);
    }

    for (const machine of machines) {
        await deleteMachine(page, machine);
    }

    people = [];
    machines = [];
});

const token = () => `E2E${Date.now().toString(36)}${Math.floor(Math.random() * 1e4)}`.toUpperCase();

async function person(page, lastName, firstName = 'Alice') {
    const created = await createPerson(page, lastName, firstName);
    people.push(created);

    return created;
}

async function machine(page, name, description = '') {
    const created = await createMachine(page, name, description);
    machines.push(created);

    return created;
}

/** Opération [start, end[ relative au début de la fenêtre, avec ses affectations. */
async function operation(page, win, type, start, end, assignments = {}) {
    const created = await createOperation(page, order.id, type.id, win.window.start + start);

    return updateOperation(page, created, win.window.start + start, win.window.start + end, assignments);
}

async function prepare(page) {
    await page.goto('/planning');
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
    order = await createOrder(page);

    return { win, type };
}

const resourceRow = (page, label) =>
    page.locator('.planning-resource-row').filter({
        has: page.locator('.planning-resource-row__name', { hasText: new RegExp(`^${label}$`) }),
    });

/** Onglet du tableau des ressources (« Ressources humaines » par défaut). */
const showTab = (page, name) => page.getByRole('tab', { name, exact: true }).click();

test('E-1 : affecter deux personnes et une machine dans la fenêtre « Opération », persistance', async ({ page }, testInfo) => {
    const { win, type } = await prepare(page);
    const name = token();
    const first = await person(page, `${name}A`);
    const second = await person(page, `${name}B`);
    const press = await machine(page, `${name}-PRESSE`, 'Presse hydraulique');
    const saved = await operation(page, win, type, 20, 22);
    expect(saved.people).toEqual([]);

    await page.reload();
    const row = page.locator(`[data-order-id="${order.id}"]`);
    await row.scrollIntoViewIfNeeded();
    await page.locator('.planning-scroll').evaluate((element) => {
        element.scrollLeft = 0;
    });
    const bar = row.locator('.planning-bar');
    await tap(page, testInfo, center(await bar.boundingBox()));

    const dialog = page.getByRole('dialog', { name: 'Opération', exact: true });
    await expect(dialog).toBeVisible();
    // Hauteur bornée : la fenêtre et son bouton « Enregistrer » tiennent dans l'écran (1024 × 768 en tablette).
    const box = await dialog.boundingBox();
    expect(box.y).toBeGreaterThanOrEqual(0);
    expect(box.y + box.height).toBeLessThanOrEqual(page.viewportSize().height);
    await expect(dialog.getByRole('button', { name: 'Enregistrer' })).toBeInViewport();

    // Rien d'affecté : ni étiquette, ni liste affichée en permanence.
    const peopleField = dialog.getByRole('combobox', { name: 'Filtrer les personnes' });
    const machinesField = dialog.getByRole('combobox', { name: 'Filtrer les machines' });
    const listbox = dialog.getByRole('listbox');
    await expect(listbox).toHaveCount(0);
    const activate = (locator) => (usesTouch(testInfo) ? locator.tap() : locator.click());

    // Souris ou doigt : le champ ouvre la liste, un appui ajoute une étiquette.
    await activate(peopleField);
    await expect(listbox).toBeVisible();
    await peopleField.fill(name.toLowerCase());
    await expect(listbox.getByRole('option')).toHaveCount(2);

    // Liste entière dans l'écran et au premier plan (non rognée par la fenêtre).
    const listBox = await listbox.boundingBox();
    expect(listBox.y).toBeGreaterThanOrEqual(0);
    expect(listBox.y + listBox.height).toBeLessThanOrEqual(page.viewportSize().height);
    expect(
        await listbox.getByRole('option').last().evaluate((element) => {
            const rect = element.getBoundingClientRect();

            return element.contains(document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2));
        }),
    ).toBe(true);

    await activate(listbox.getByRole('option', { name: `${name}A Alice` }));
    const peopleTags = dialog.getByRole('list', { name: 'Personnes sélectionnées' }).getByRole('listitem');
    await expect(peopleTags).toHaveCount(1);
    // Sélection multiple : la liste reste ouverte, sans la ressource déjà choisie.
    await expect(listbox).toBeVisible();
    await expect(listbox.getByRole('option', { name: `${name}A Alice` })).toHaveCount(0);

    // Clavier : saisie, Entrée ajoute sans enregistrer, Échap ferme la liste seule.
    await peopleField.fill(`${name}b`);
    await peopleField.press('Enter');
    await expect(peopleTags).toHaveCount(2);
    await peopleField.press('Enter');
    await expect(dialog).toBeVisible();
    expect((await operationsOf(page, order.id))[0].version).toBe(saved.version);
    await peopleField.press('Escape');
    await expect(listbox).toHaveCount(0);
    await expect(dialog).toBeVisible();

    await activate(machinesField);
    await machinesField.fill(`${name}-presse`);
    await activate(listbox.getByRole('option', { name: new RegExp(`^${name}-PRESSE`) }));
    await machinesField.press('Escape');
    await expect(dialog.getByRole('group', { name: /Personnes/ })).toContainText('2 sélectionnées');
    await expect(dialog.getByRole('button', { name: 'Enregistrer' })).toBeInViewport();

    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(dialog).toHaveCount(0);
    await expect(page.locator('.planning-toast--success')).toContainText('modifiée');

    const [stored] = await operationsOf(page, order.id);
    expect(stored.people).toEqual([first.id, second.id].sort((a, b) => a - b));
    expect(stored.machines).toEqual([press.id]);

    // Persistance : après rechargement, étiquettes et barres dans le tableau.
    await page.reload();
    await expect(page.getByRole('tab')).toHaveText(['Ressources humaines', 'Machines']);
    await showTab(page, 'Machines');
    await expect(resourceRow(page, `${name}-PRESSE`).locator('.planning-resource-bar')).toContainText(order.number);
    await page.reload();
    await expect(page.getByRole('tab', { name: 'Ressources humaines', exact: true })).toHaveAttribute('aria-selected', 'true');
    await expect(resourceRow(page, `${name}A Alice`).locator('.planning-resource-bar')).toHaveCount(1);
    await expect(resourceRow(page, `${name}B Alice`).locator('.planning-resource-bar')).toHaveCount(1);
    await expect(resourceRow(page, `${name}-PRESSE`)).toHaveCount(0);

    const reloadedRow = page.locator(`[data-order-id="${order.id}"]`);
    await reloadedRow.scrollIntoViewIfNeeded();
    await page.locator('.planning-scroll').evaluate((element) => {
        element.scrollLeft = 0;
    });
    await tap(page, testInfo, center(await reloadedRow.locator('.planning-bar').boundingBox()));
    await expect(dialog.getByRole('button', { name: `Retirer ${name}A Alice` })).toBeVisible();
    await expect(dialog.getByRole('button', { name: `Retirer ${name}-PRESSE` })).toBeVisible();

    // La croix de l'étiquette retire l'affectation.
    await activate(dialog.getByRole('button', { name: `Retirer ${name}B Alice` }));
    await dialog.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(dialog).toHaveCount(0);
    const [updated] = await operationsOf(page, order.id);
    expect(updated.people).toEqual([first.id]);
    await expect(resourceRow(page, `${name}B Alice`).locator('.planning-resource-bar')).toHaveCount(0);
});

test('barres des ressources : « OF · client · intitulé », tronquées si étroites, texte entier au survol', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1024, height: 768 });
    const { win, type } = await prepare(page);
    order = await updateOrder(page, order, { customer: 'Chantier Nord', description: 'Bride DN150 inox' });
    const name = token();
    const worker = await person(page, name);
    const press = await machine(page, `${name}-PRESSE`);
    const both = { people: [worker.id], machines: [press.id] };
    const wide = await operation(page, win, type, 2, 24, both);
    const narrow = await operation(page, win, type, 26, 27, both);
    const label = `${order.number} · Chantier Nord · Bride DN150 inox`;

    await page.reload();
    await page.locator('.planning-scroll').evaluate((element) => { element.scrollLeft = 0; });

    for (const [tab, title] of [['Machines', `${name}-PRESSE`], ['Ressources humaines', `${name} Alice`]]) {
        await showTab(page, tab);
        const row = resourceRow(page, title);
        await row.scrollIntoViewIfNeeded();

        for (const [saved, truncated] of [[wide, false], [narrow, true]]) {
            const bar = row.locator(`[data-resource-operation-id="${saved.id}"]`);
            await expect(bar.locator('.planning-bar__name')).toHaveText(label);
            await expect(bar).toHaveAttribute('title', new RegExp(`^${label}, Usinage, `));
            const box = await bar.evaluate((element) => {
                const text = element.querySelector('.planning-bar__name');

                return {
                    truncated: text.scrollWidth > text.clientWidth,
                    ellipsis: getComputedStyle(text).textOverflow,
                    // Une seule ligne, contenue dans la barre.
                    inside: text.getBoundingClientRect().right <= element.getBoundingClientRect().right &&
                        text.getBoundingClientRect().height <= element.getBoundingClientRect().height,
                };
            });
            expect(box).toEqual({ truncated, ellipsis: 'ellipsis', inside: true });
        }

        await page.screenshot({ path: testInfo.outputPath(`bulles-${tab}.png`) });
    }
});

test('E-4 : tableau des ressources aligné sur la frise, défilement horizontal commun', async ({ page }) => {
    // À 1024 px, le mois ne tient pas : la frise défile horizontalement.
    await page.setViewportSize({ width: 1024, height: 768 });
    const { win, type } = await prepare(page);
    const name = token();
    const worker = await person(page, name);
    const saved = await operation(page, win, type, 24, 30, { people: [worker.id] });

    await page.reload();
    await showTab(page, 'Ressources humaines');
    const scroller = page.locator('.planning-scroll');
    const frise = page.locator(`[data-order-id="${order.id}"] .planning-bar`);
    const resource = resourceRow(page, `${name} Alice`).locator(`[data-resource-operation-id="${saved.id}"]`);
    await expect(resource).toHaveCount(1);

    // Tableau dans le même cadre que la frise, sous la zone des OF, avec son propre défilement vertical.
    expect(await page.locator('[data-resource-table]').evaluate((table) => table.closest('.planning-frame') !== null)).toBe(true);
    expect(await page.locator('[data-resource-table]').evaluate((table) => table.closest('.planning-scroll') === null)).toBe(true);

    await scroller.evaluate((element) => {
        element.scrollLeft = 0;
    });
    const frameScrollsX = await scroller.evaluate((element) => element.scrollWidth > element.clientWidth);
    expect(frameScrollsX).toBe(true);

    // Même échelle : la barre du tableau a l'abscisse et la largeur de celle de la frise.
    const before = { frise: await frise.boundingBox(), resource: await resource.boundingBox() };
    expect(Math.abs(before.resource.x - before.frise.x)).toBeLessThanOrEqual(1);
    expect(Math.abs(before.resource.width - before.frise.width)).toBeLessThanOrEqual(1);

    // Défilement horizontal du cadre : les deux barres bougent ensemble, les
    // colonnes de noms restent fixes à gauche, au même endroit.
    await scroller.evaluate((element) => {
        element.scrollLeft = 200;
    });
    // Position recopiée au tableau et à la barre horizontale à l'événement « scroll ».
    for (const zone of ['.planning-scroll-resources', '.planning-hscroll']) {
        await expect.poll(() => page.locator(zone).evaluate((element) => element.scrollLeft)).toBe(200);
    }
    const after = { frise: await frise.boundingBox(), resource: await resource.boundingBox() };
    expect(Math.abs(after.frise.x - (before.frise.x - 200))).toBeLessThanOrEqual(1);
    expect(Math.abs(after.resource.x - after.frise.x)).toBeLessThanOrEqual(1);

    const labels = await page.evaluate((orderId) => {
        const ofLabel = document.querySelector(`[data-order-id="${orderId}"] .planning-row__label`).getBoundingClientRect();
        const resourceLabel = document.querySelector('.planning-resource-row__label').getBoundingClientRect();
        const frame = document.querySelector('.planning-scroll').getBoundingClientRect();

        return { of: ofLabel.x, resource: resourceLabel.x, width: [ofLabel.width, resourceLabel.width], frame: frame.x };
    }, order.id);
    expect(Math.abs(labels.of - labels.resource)).toBeLessThanOrEqual(1);
    expect(Math.abs(labels.width[0] - labels.width[1])).toBeLessThanOrEqual(1);
    expect(Math.abs(labels.of - labels.frame)).toBeLessThanOrEqual(2);

    // Dans l'autre sens : le tableau, puis la barre horizontale, entraînent la frise.
    for (const [zone, left] of [['.planning-scroll-resources', 120], ['.planning-hscroll', 60]]) {
        await page.locator(zone).evaluate((element, value) => { element.scrollLeft = value; }, left);
        await expect.poll(() => scroller.evaluate((element) => element.scrollLeft)).toBe(left);
    }

    // La page elle-même ne défile toujours pas (D-16).
    const pageScrolls = await page.evaluate(
        () => document.documentElement.scrollWidth > document.documentElement.clientWidth,
    );
    expect(pageScrolls).toBe(false);

    // Consultation seule (E-5) : rien de focalisable hors des onglets.
    expect(await page.locator('[data-resource-section]').locator('button, input, select, [tabindex]').count()).toBe(0);
});

test('E-6 : repère de double affectation pour un chevauchement, pas pour deux opérations contiguës', async ({ page }, testInfo) => {
    const { win, type } = await prepare(page);
    const name = token();
    const busy = await person(page, `${name}C`);
    const free = await person(page, `${name}D`);

    // Chevauchement d'une demi-journée : enregistrements acceptés (aucun blocage).
    const first = await operation(page, win, type, 20, 24, { people: [busy.id] });
    const second = await operation(page, win, type, 23, 26, { people: [busy.id] });
    // Contiguës : la seconde commence quand la première finit.
    await operation(page, win, type, 30, 32, { people: [free.id] });
    await operation(page, win, type, 32, 34, { people: [free.id] });
    expect(second.people).toEqual([busy.id]);

    await page.reload();
    await showTab(page, 'Ressources humaines');
    const label = `double affectation : ${name}C Alice`;
    const busyRow = resourceRow(page, `${name}C Alice`);
    const freeRow = resourceRow(page, `${name}D Alice`);

    // En-tête de la ligne de la ressource.
    await expect(busyRow.locator('.planning-resource-row__label')).toContainText(`Double affectation : ${name}C Alice, voir le détail`);
    await expect(freeRow.locator('[data-double-assignment]')).toHaveCount(0);

    // Plus de « ! » dans l'onglet des personnes.
    await expect(busyRow.locator('.planning-conflict')).toHaveCount(0);

    // Badge : couleurs, police, arrondi et contraste AA réellement calculés.
    const badge = await busyRow.locator('.planning-overlap-badge').evaluate((element) => {
        const { color, backgroundColor, fontSize, borderRadius } = getComputedStyle(element);
        const luminance = (rgb) => rgb.match(/\d+/g).slice(0, 3)
            .map((value) => value / 255)
            .map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4))
            .reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
        const contrast = (luminance(backgroundColor) + 0.05) / (luminance(color) + 0.05);

        return { color, backgroundColor, fontSize, radius: parseFloat(borderRadius), height: element.offsetHeight, contrast };
    });
    expect(badge).toMatchObject({ color: 'rgb(194, 65, 12)', backgroundColor: 'rgb(255, 242, 232)', fontSize: '11px' });
    expect(badge.radius).toBeGreaterThanOrEqual(badge.height / 2);
    expect(badge.contrast).toBeGreaterThanOrEqual(4.5);

    // Détail : à la souris ou au doigt, puis au clavier (E-6 bis).
    const button = busyRow.getByRole('button', { name: /^Double affectation/ });
    const details = page.getByRole('dialog', { name: `Double affectation : ${name}C Alice` });
    await button.scrollIntoViewIfNeeded();
    await tap(page, testInfo, center(await button.boundingBox()));
    await expect(details).toBeVisible();
    await expect(details.locator('.planning-conflicts__overlap')).toContainText('Chevauchement : 1 demi-journée');
    await expect(details.locator('.planning-conflicts__orders > li')).toHaveCount(2);
    await expect(details.locator('.planning-conflicts__orders > li').first()).toContainText(order.number);
    await tap(page, testInfo, { x: 5, y: 5 });
    await expect(details).toBeHidden();
    await expect(button).toBeFocused();

    await page.keyboard.press('Enter');
    await expect(details).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(details).toBeHidden();
    await expect(button).toBeFocused();

    // Double-clic : le second clic, sur le fond, ne referme pas la fenêtre.
    if (testInfo.project.name === 'bureau') {
        const { x, y } = center(await button.boundingBox());
        await page.mouse.dblclick(x, y);
        await expect(details).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(details).toBeHidden();
    }

    // Frise des OF : aucun repère, ni mention dans l'info-bulle.
    const ofRow = page.locator(`[data-order-id="${order.id}"]`);
    await expect(ofRow.locator('.planning-bar')).not.toHaveCount(0);
    await expect(ofRow.locator('[data-double-assignment], .planning-conflict')).toHaveCount(0);
    await expect(ofRow.locator(`.planning-bar[data-operation-id="${first.id}"]`)).not.toHaveAttribute('title', /double affectation/i);

    // Étiquette de la ressource dans la fenêtre « Opération ».
    await ofRow.scrollIntoViewIfNeeded();
    await scrollToStart(page);
    await tap(page, testInfo, center(await ofRow.locator(`.planning-bar[data-operation-id="${first.id}"]`).boundingBox()));
    const tag = page.getByRole('dialog', { name: 'Opération', exact: true }).locator(`[data-tag-id="${busy.id}"]`);
    await expect(tag.locator('[data-double-assignment]')).toHaveAttribute('title', label);
});
