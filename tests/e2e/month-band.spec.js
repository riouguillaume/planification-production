import { expect, test } from '@playwright/test';

/*
 * Bandeau des mois au-dessus des semaines (D-24) : découpage, alignement sur
 * les jours, défilement et hauteur. L'extension pendant un geste est
 * vérifiée dans edge-scroll.spec.js.
 */

/** Ouvre la frise sur la période qui contient `start`, quel que soit le jour du test. */
async function open(page, view, start) {
    await page.route(/\/planning\/window\?/, (route) => {
        const url = new URL(route.request().url());
        url.searchParams.set('start', String(start));

        return route.continue({ url: url.toString() });
    });
    await page.goto('/planning');
    await expect(page.locator('.planning-row').first()).toBeVisible();

    if (view !== 'Mois') {
        await page.getByRole('button', { name: view, exact: true }).click();
        await expect(page.locator('.planning-scale__half')).toHaveCount(view === 'Semaine' ? 14 : 2);
    }
}

const measure = (page) =>
    page.evaluate(() => {
        const rect = (element) => element.getBoundingClientRect();
        const shown = (element) => getComputedStyle(element).display !== 'none';

        return {
            corner: rect(document.querySelector('.planning-scale__corner')).toJSON(),
            scale: rect(document.querySelector('.planning-scale')).toJSON(),
            lastHalf: rect([...document.querySelectorAll('.planning-scale__half')].at(-1)).toJSON(),
            week: rect(document.querySelector('.planning-scale__week')).toJSON(),
            days: [...document.querySelectorAll('.planning-scale__day')].map((day) => rect(day).left),
            months: [...document.querySelectorAll('.planning-scale__month')].map((month) => {
                const text = [...month.children].find(shown);

                return {
                    label: text.textContent,
                    box: rect(month).toJSON(),
                    text: rect(text).toJSON(),
                    clipped: text.scrollWidth > month.clientWidth,
                };
            }),
        };
    });

const WEEK_2026_12_28 = 19712;
const DAY_2027_01_01 = 19720;
const WEEK_2027_07_26 = 20132; // le 1er août est un dimanche : un seul jour dans le deuxième mois

test('semaine à cheval sur deux années : deux segments alignés sur les jours', async ({ page }, testInfo) => {
    await open(page, 'Semaine', WEEK_2026_12_28);
    const m = await measure(page);
    expect(m.months.map((month) => month.label)).toEqual(['Décembre 2026', 'Janvier 2027']);
    // Lundi 28 décembre, puis vendredi 1er janvier.
    expect(Math.abs(m.months[0].box.left - m.days[0])).toBeLessThanOrEqual(1);
    expect(Math.abs(m.months[1].box.left - m.days[4])).toBeLessThanOrEqual(1);
    expect(Math.abs(m.months[1].box.right - m.lastHalf.right)).toBeLessThanOrEqual(1);
    m.months.forEach((month) => expect(month.clipped).toBe(false));
    // Bandeau fin, au-dessus des semaines, et rien ne dépasse de l'échelle.
    expect(m.months[0].box.height).toBeLessThanOrEqual(18);
    expect(Math.abs(m.months[0].box.bottom - m.week.top)).toBeLessThanOrEqual(1);
    expect(m.lastHalf.bottom).toBeLessThanOrEqual(m.scale.bottom);
    await page.screenshot({ path: testInfo.outputPath('bandeau-semaine.png') });
});

test('fenêtre très basse : l’échelle garde sa hauteur d’avant le bandeau', async ({ page }) => {
    await page.setViewportSize({ width: 640, height: 360 });
    await open(page, 'Mois', DAY_2027_01_01);
    const m = await measure(page);
    expect(m.scale.height).toBeLessThanOrEqual(78);
    expect(m.lastHalf.bottom).toBeLessThanOrEqual(m.scale.bottom);
});

test('vue « Jour » : le mois du jour affiché', async ({ page }) => {
    await open(page, 'Jour', DAY_2027_01_01);
    expect((await measure(page)).months.map((month) => month.label)).toEqual(['Janvier 2027']);
});

test('vue « Mois » : le bandeau défile, son nom et la colonne des OF restent visibles', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1024, height: 768 });
    await open(page, 'Mois', DAY_2027_01_01);
    const scroller = page.locator('.planning-scroll');
    await scroller.evaluate((element) => { element.scrollLeft = 0; });
    const before = await measure(page);
    expect(before.months.map((month) => month.label)).toEqual(['Janvier 2027']);

    await scroller.evaluate((element) => { element.scrollLeft = 300; });
    await expect.poll(async () => (await measure(page)).months[0].box.left).toBeCloseTo(before.months[0].box.left - 300, 0);
    const after = await measure(page);
    expect(after.corner).toEqual(before.corner);
    expect(after.days[0]).toBeCloseTo(before.days[0] - 300, 0);
    expect(after.months[0].text.left).toBeGreaterThanOrEqual(after.corner.right - 1);
    expect(after.months[0].text.left).toBeLessThanOrEqual(after.corner.right + 2);
    await page.screenshot({ path: testInfo.outputPath('bandeau-mois.png') });
});

test('cadre étroit : mois et année abrégés, non tronqués', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 640, height: 700 });
    await open(page, 'Semaine', WEEK_2027_07_26);
    const m = await measure(page);
    expect(m.months.map((month) => month.label)).toEqual(['Juillet 2027', '08/2027']);
    m.months.forEach((month) => expect(month.clipped).toBe(false));
    await page.screenshot({ path: testInfo.outputPath('bandeau-etroit.png') });
});
