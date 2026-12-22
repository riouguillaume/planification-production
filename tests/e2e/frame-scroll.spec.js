import { expect, test } from '@playwright/test';
import { createMachine, deleteMachine, readWindow } from './support/api.js';

/*
 * D-16, C-56 (demande de l'utilisateur, 2026-12-22) : avec 60 OF, la page ne
 * défile jamais ; seul le cadre de la frise défile, échelle de temps et
 * colonne des OF restant en place. Les 60 OF de fond viennent d'E2eSeeder.
 *
 * 853 × 533 : écran de 1280 × 800 avec un affichage Windows à 150 %.
 * 640 × 360 : fenêtre très basse, sans garantie de confort, mais la page ne
 * défile pas davantage.
 */
const SIZES = [
    [1440, 900],
    [1280, 720],
    [1024, 768],
    [853, 533],
    [768, 1024],
    [640, 360],
];

const measure = (page) =>
    page.evaluate(() => {
        const doc = document.scrollingElement;
        const box = (selector) => {
            const { top, left, bottom, right } = document.querySelector(selector).getBoundingClientRect();

            return { top, left, bottom, right };
        };
        const scroller = document.querySelector('.planning-scroll');
        const row = document.querySelector('.planning-row');

        return {
            page: { top: doc.scrollTop, left: doc.scrollLeft, bodyTop: document.body.scrollTop },
            pageOverflow: { y: doc.scrollHeight - window.innerHeight, x: doc.scrollWidth - window.innerWidth },
            header: box('body > header'),
            toolbar: box('.planning-toolbar'),
            scale: box('.planning-scale'),
            corner: box('.planning-scale__corner'),
            frame: box('.planning-scroll'),
            labelLeft: row.querySelector('.planning-row__label').getBoundingClientRect().left,
            rowTop: row.getBoundingClientRect().top,
            dayLeft: document.querySelector('.planning-background > div').getBoundingClientRect().left,
            scroll: { top: scroller.scrollTop, left: scroller.scrollLeft },
            canScrollY: scroller.scrollHeight - scroller.clientHeight,
            canScrollX: scroller.scrollWidth - scroller.clientWidth,
            viewport: window.innerHeight,
        };
    });

for (const [width, height] of SIZES) {
    test(`60 OF, ${width} × ${height} : la page ne défile pas, seul le cadre défile`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await page.goto('/planning');
        await expect(page.locator('.planning-row').nth(59)).toBeAttached();
        expect((await readWindow(page)).manufacturing_orders.filter((order) => !order.completed).length).toBeGreaterThanOrEqual(60);

        const before = await measure(page);
        expect(before.pageOverflow.y).toBeLessThanOrEqual(0);
        expect(before.pageOverflow.x).toBeLessThanOrEqual(0);
        expect(before.canScrollY).toBeGreaterThan(0);
        // Le cadre occupe la hauteur restante ; au moins trois lignes utiles
        // aux tailles d'usage.
        expect(Math.abs(before.viewport - before.frame.bottom)).toBeLessThanOrEqual(10);
        expect(before.frame.bottom - before.scale.bottom).toBeGreaterThan(height >= 500 ? 120 : 24);

        // Molette au-dessus des lignes : le cadre défile, verticalement.
        await page.mouse.move(before.frame.left + 300, (before.scale.bottom + before.frame.bottom) / 2);
        await page.mouse.wheel(0, 500);
        await expect.poll(async () => (await measure(page)).scroll.top).toBeGreaterThan(300);

        // Jusqu'au bout, puis au-delà : la page ne prend pas le relais.
        await page.mouse.wheel(0, 20_000);
        await expect.poll(async () => { const m = await measure(page); return m.canScrollY - m.scroll.top; }).toBeLessThanOrEqual(1);
        await page.mouse.wheel(0, 2_000);
        // Défilement forcé de la page (focus, script) : sans effet non plus.
        await page.evaluate(() => { window.scrollTo(0, 5_000); document.body.scrollTop = 5_000; });
        const down = await measure(page);
        expect(down.page).toEqual({ top: 0, left: 0, bodyTop: 0 });
        for (const part of ['header', 'toolbar', 'scale', 'corner', 'frame']) {
            expect(down[part], part).toEqual(before[part]);
        }
        expect(down.rowTop).toBeLessThan(before.rowTop - 300);
        expect(down.labelLeft).toBe(before.labelLeft);

        // Horizontalement : les jours défilent, la colonne des OF reste.
        if (before.canScrollX > 0) {
            await page.locator('.planning-scroll').evaluate((element) => { element.scrollLeft = 200; });
            const right = await measure(page);
            expect(right.scroll.left).toBeGreaterThan(0);
            expect(right.dayLeft).toBeCloseTo(before.dayLeft - right.scroll.left, 0);
            expect(right.labelLeft).toBe(before.labelLeft);
            expect(right.corner).toEqual(before.corner);
            expect(right.page).toEqual({ top: 0, left: 0, bodyTop: 0 });
        }
    });
}

/*
 * Menu principal toujours visible (demande du 2026-12-22), à 1440 et 1024 px :
 * molette, clavier, lien d'évitement, puis un contenu qui dépasserait de la
 * page. Aucun ne doit déplacer le menu ; seules les lignes d'OF bougent.
 */
for (const [width, height] of [[1440, 900], [1024, 768]]) {
    test(`menu principal fixe, 60 OF, ${width} × ${height} : seules les lignes d'OF bougent`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await page.goto('/planning');
        await expect(page.locator('.planning-row').nth(59)).toBeAttached();
        const menu = page.locator('body > header');
        const entries = [
            menu.getByRole('img', { name: /Damsteel/ }),
            menu.getByRole('link', { name: 'Planification', exact: true }),
            menu.getByRole('link', { name: 'Paramétrage' }),
            menu.getByRole('button', { name: 'Administration' }),
        ];
        const before = await measure(page);
        expect(before.header.top).toBe(0);
        // 100vh dépasse la hauteur visible quand un navigateur de tablette
        // montre sa barre d'adresse : aucun plancher de hauteur sur la page.
        await expect(page.locator('body')).toHaveCSS('min-height', /^(0px|auto)$/);

        const expectMenuStill = async () => {
            for (const entry of entries) {
                await expect(entry).toBeInViewport({ ratio: 1 });
            }
            const now = await measure(page);
            expect(now.header).toEqual(before.header);
            expect(now.frame).toEqual(before.frame);
            expect(now.scale).toEqual(before.scale);
            expect(now.page).toEqual({ top: 0, left: 0, bodyTop: 0 });

            return now;
        };

        await page.mouse.move(before.frame.left + 300, (before.scale.bottom + before.frame.bottom) / 2);
        await page.mouse.wheel(0, 20_000);
        await expect.poll(async () => { const m = await measure(page); return m.canScrollY - m.scroll.top; }).toBeLessThanOrEqual(1);
        await page.mouse.wheel(0, 2_000);
        expect((await expectMenuStill()).rowTop).toBeLessThan(before.rowTop - 300);

        // Molette au-dessus du menu, clavier, lien « Aller au contenu ».
        await page.mouse.move(width / 2, 20);
        await page.mouse.wheel(0, 2_000);
        await page.evaluate(() => document.activeElement?.blur());
        await page.keyboard.press('End');
        await page.keyboard.press('PageDown');
        await page.evaluate(() => { window.location.hash = 'contenu'; });
        await expectMenuStill();

        // Un élément qui dépasserait de la page ne la fait pas défiler.
        await page.evaluate(() => {
            const extra = document.createElement('p');
            extra.id = 'debordement';
            extra.textContent = 'x';
            extra.style.cssText = 'position:absolute;top:5000px;left:0';
            document.querySelector('#planning-app, main').append(extra);
            extra.scrollIntoView();
            window.scrollTo(0, 5_000);
            document.body.scrollTop = 5_000;
        });
        await expectMenuStill();
        expect((await measure(page)).pageOverflow.y).toBeLessThanOrEqual(0);
    });
}

for (const [width, height] of [[853, 533], [640, 360]]) {
    test(`menu déplié, ${width} × ${height} : il se superpose, la page ne défile pas`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await page.goto('/planning');
        await expect(page.locator('.planning-row').first()).toBeAttached();
        const before = await measure(page);

        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        const logout = page.getByRole('button', { name: 'Se déconnecter' });
        const account = page.getByRole('button', { name: /Menu du compte/ });
        await account.click();
        await logout.scrollIntoViewIfNeeded();
        await expect(logout).toBeInViewport({ ratio: 0.9 });

        const after = await measure(page);
        expect(after.pageOverflow.y).toBeLessThanOrEqual(0);
        expect(after.page).toEqual({ top: 0, left: 0, bodyTop: 0 });
        expect(after.frame).toEqual(before.frame);
    });
}

test('tableau des ressources présent : il défile dans le cadre, pas la page', async ({ page }) => {
    await page.goto('/planning');
    const machine = await createMachine(page, `Cadre ${Date.now()}`);

    try {
        await page.reload();
        const resource = page.getByText(machine.name).first();
        await expect(resource).toBeAttached();
        const before = await measure(page);
        await resource.scrollIntoViewIfNeeded();
        await expect(resource).toBeInViewport();
        const after = await measure(page);
        expect(after.pageOverflow.y).toBeLessThanOrEqual(0);
        expect(after.page).toEqual({ top: 0, left: 0, bodyTop: 0 });
        expect(after.scroll.top).toBeGreaterThan(0);
        expect(after.scale).toEqual(before.scale);
        expect(after.corner).toEqual(before.corner);
    } finally {
        await deleteMachine(page, machine);
    }
});
