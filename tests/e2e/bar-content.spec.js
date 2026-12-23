import { expect, test } from '@playwright/test';
import { createOperation, createOrder, createPerson, deleteOrder, deletePerson, readWindow, updateOperation, updateOrder } from './support/api.js';

/*
 * Contenu enrichi des barres et client de l'OF (spécification 002, section
 * 18, B-1 à B-4). Profils « bureau » et « tablette ».
 */
const people = [];
let order = null;

test.afterEach(async ({ page }) => {
    if (order) {
        const { manufacturing_orders: orders } = await readWindow(page);
        await deleteOrder(page, orders.find(({ id }) => id === order.id));
        order = null;
    }

    while (people.length) {
        await deletePerson(page, people.pop());
    }
});

test('B-1 à B-4 : initiales, barre courte, repères et client', async ({ page }, testInfo) => {
    const suffix = Date.now().toString(36);
    await page.goto('/planning');
    const { window: period, operation_types: types } = await readWindow(page);
    const type = types.find(({ name, archived }) => name === 'Usinage' && !archived);
    people.push(await createPerson(page, `Durand ${suffix}`, 'Léa'), await createPerson(page, `Petit ${suffix}`, 'Ana'));
    const ids = people.map(({ id }) => id);

    order = await createOrder(page, undefined, 'Châssis soudé');
    await updateOrder(page, order, { customer: 'Client au nom vraiment très long pour la colonne' });

    // Longue barre à deux personnes, commentée, en conflit avec une barre d'une demi-journée.
    const start = period.start + 4;
    const long = await createOperation(page, order.id, type.id, start);
    await updateOperation(page, long, start, start + 12, { people: ids, comment: 'Pont roulant' });
    const short = await createOperation(page, order.id, type.id, start + 2);
    await updateOperation(page, short, start + 2, start + 3, { people: [ids[0]] });
    await page.reload();

    const row = page.locator(`[data-order-id="${order.id}"]`);
    const bar = (operation) => row.locator(`[data-operation-id="${operation.id}"]`);
    await row.scrollIntoViewIfNeeded();
    await bar(long).scrollIntoViewIfNeeded();

    // Barre longue : nom entier, initiales et repères, sans recouvrement.
    const mark = bar(long).locator('[data-people-mark]');
    await expect(mark).toBeVisible();
    await expect(mark).toHaveText('LD +1');
    await expect(bar(long).locator('[data-double-assignment]')).toBeVisible();
    const name = bar(long).locator('.planning-bar__name');
    expect(await name.evaluate((element) => element.scrollWidth <= element.clientWidth)).toBe(true);
    const [markBox, commentBox, barBox] = [
        await mark.boundingBox(),
        await bar(long).locator('[data-comment-mark]').boundingBox(),
        await bar(long).boundingBox(),
    ];
    expect(markBox.x + markBox.width).toBeLessThanOrEqual(commentBox.x + 0.5);
    expect(markBox.y).toBeGreaterThanOrEqual(barBox.y);
    expect(markBox.y + markBox.height).toBeLessThanOrEqual(barBox.y + barBox.height);

    // Aucune nouvelle couleur : celle du texte de la barre.
    const colors = await mark.evaluate((element) => {
        const { color, borderTopColor, backgroundColor } = getComputedStyle(element);

        return { color, borderTopColor, backgroundColor, bar: getComputedStyle(element.parentElement).color };
    });
    expect(colors).toEqual({ color: colors.bar, borderTopColor: colors.bar, backgroundColor: 'rgba(0, 0, 0, 0)', bar: colors.bar });

    // Barre courte : initiales masquées, détail au survol, repère de conflit conservé.
    await expect(bar(short).locator('[data-people-mark]')).toBeHidden();
    await expect(bar(short)).toHaveAttribute('title', new RegExp(`\\nPersonne : Durand ${suffix} Léa$`));
    await expect(bar(short).locator('[data-double-assignment]')).toBeVisible();

    // Client sous la description, tronqué, dans une ligne de hauteur normale.
    const label = await row.locator('.planning-row__text').evaluate((element) => {
        const box = (part) => element.querySelector(`.planning-row__${part}`).getBoundingClientRect();
        const customer = element.querySelector('.planning-row__customer');

        return {
            below: box('customer').top - box('description').bottom,
            cut: customer.scrollWidth > customer.clientWidth,
            overflow: box('customer').right - element.getBoundingClientRect().right,
        };
    });
    expect(label.below).toBeGreaterThanOrEqual(0);
    expect(label.cut).toBe(true);
    expect(label.overflow).toBeLessThanOrEqual(0.5);
    await expect(row.locator('.planning-row__text')).toHaveAttribute('title', /Client : Client au nom vraiment très long pour la colonne/);
    await page.screenshot({ path: testInfo.outputPath('barres.png') });

    // Fenêtre très basse : le client cède la place, il reste dans l'info-bulle.
    const size = page.viewportSize();
    await page.setViewportSize({ width: 640, height: 360 });
    await expect(row.locator('.planning-row__customer')).toBeHidden();
    await page.setViewportSize(size);
    await expect(row.locator('.planning-row__customer')).toBeVisible();

    // Vue « Semaine » : la demi-journée courte reste lisible, sans déborder.
    await page.getByRole('button', { name: 'Semaine', exact: true }).click();
    await page.screenshot({ path: testInfo.outputPath('barres-semaine.png') });
});
