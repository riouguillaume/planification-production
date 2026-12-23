import { expect, test } from '@playwright/test';
import { createOperation, createOrder, deleteOrder, readWindow, updateOperation } from './support/api.js';

/*
 * D-16 (LD14) : la page de la frise ne défile jamais, la barre d'outils tient
 * sur une ligne (deux au plus à 1024 px), la frise occupe la hauteur restante
 * et défile dans son cadre. Profils « bureau » (1440 px) et « tablette »
 * (1024 px, toucher) de playwright.config.js.
 */
test.describe('mise en page de la frise', () => {
    // Les 60 OF de fond d'E2eSeeder suffisent à faire défiler la frise.
    test.beforeEach(async ({ page }) => {
        await page.goto('/planning');
        await expect(page.locator('.planning-row').first()).toBeVisible();
    });

    test('la page ne défile pas, la frise défile dans son cadre', async ({ page }, testInfo) => {
        const metrics = await page.evaluate(() => {
            const doc = document.documentElement;
            const toolbar = document.querySelector('.planning-toolbar').getBoundingClientRect();
            const scroller = document.querySelector('.planning-scroll');
            const frame = document.querySelector('.planning-frame').getBoundingClientRect();

            return {
                pageScrollsY: doc.scrollHeight > doc.clientHeight,
                pageScrollsX: doc.scrollWidth > doc.clientWidth,
                toolbarHeight: toolbar.height,
                frameBottom: frame.bottom,
                viewport: window.innerHeight,
                frameScrollsY: scroller.scrollHeight > scroller.clientHeight,
            };
        });

        expect(metrics.pageScrollsY).toBe(false);
        expect(metrics.pageScrollsX).toBe(false);
        // Une ligne (≈ 40 px) sur bureau ; deux lignes au plus à 1024 px.
        expect(metrics.toolbarHeight).toBeLessThanOrEqual(testInfo.project.name === 'bureau' ? 48 : 96);
        // La frise occupe la hauteur restante (à quelques pixels de bordure près).
        expect(metrics.viewport - metrics.frameBottom).toBeLessThanOrEqual(8);
        expect(metrics.frameScrollsY).toBe(true);
    });

    test("l'en-tête reste visible quand la frise défile", async ({ page }) => {
        const scroller = page.locator('.planning-scroll');
        const scale = page.locator('.planning-scale');
        const before = await scale.boundingBox();
        await scroller.evaluate((element) => {
            element.scrollTop = element.scrollHeight;
        });
        const after = await scale.boundingBox();
        expect(Math.abs(after.y - before.y)).toBeLessThanOrEqual(1);
    });
});

test('une barre sur un week-end a la couleur de son type (défaut « Traitement »)', async ({ page }) => {
    await page.goto('/planning');
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === 'Traitement');
    const order = await createOrder(page);
    // Premier samedi du mois affiché (index 0 : un lundi).
    const saturday = win.window.start + ((10 - (win.window.start % 14) + 14) % 14);
    const operation = await createOperation(page, order.id, type.id, saturday);
    await updateOperation(page, operation, saturday, saturday + 4);
    await page.reload();

    const bar = page.locator(`[data-order-id="${order.id}"] .planning-bar`);
    await expect(bar).toHaveCSS('background-color', 'rgb(106, 76, 147)');
    await expect(bar).toHaveCSS('color', 'rgb(255, 255, 255)');
    await deleteOrder(page, order);
});
