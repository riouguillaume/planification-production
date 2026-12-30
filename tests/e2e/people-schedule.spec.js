import { readFile } from 'node:fs/promises';
import { expect, test } from '@playwright/test';
import { readWindow } from './support/api.js';
import { isoDateOf } from '../../resources/js/planning/time.js';

/*
 * Planning des ressources humaines en PDF (spécification 002, section 20) :
 * le bouton télécharge un vrai fichier, celui de la période et du filtre
 * affichés, sans quitter la frise.
 */
async function exportPdf(page) {
    const link = page.getByRole('link', { name: 'Exporter PDF' });
    const [download] = await Promise.all([page.waitForEvent('download'), link.click()]);

    // Même schéma et même hôte que la page : jamais de contenu mixte.
    expect(await link.getAttribute('href')).toMatch(/^\/planning\/people-schedule\?/);
    expect(new URL(download.url()).origin).toBe(new URL(page.url()).origin);
    expect((await readFile(await download.path())).subarray(0, 5).toString()).toBe('%PDF-');
    await expect(page.locator('.planning-toolbar')).toBeVisible();

    return { name: download.suggestedFilename(), query: new URL(download.url()).searchParams };
}

for (const { view, id, prefix, step, first } of [
    { view: 'Jour', id: 'day', prefix: '', step: 2, first: (today) => today },
    { view: 'Semaine', id: 'week', prefix: 'semaine-du-', step: 14, first: (today) => today - (today % 14) },
]) {
    test(`« Exporter PDF » télécharge la période affichée en vue « ${view} »`, async ({ page }) => {
        await page.goto('/planning');
        const start = first((await readWindow(page)).window.today);
        const nameOf = (index) => `planning-ressources-humaines-${prefix}${isoDateOf(index)}.pdf`;
        await page.getByRole('button', { name: view, exact: true }).click();

        // Un clic sur « suivant » est sans effet pendant un chargement : attendre la vue choisie.
        await expect(page.getByRole('link', { name: 'Exporter PDF' })).toHaveAttribute('href', new RegExp(`view=${id}&start=${start}&`));
        const current = await exportPdf(page);
        expect(current.name).toBe(nameOf(start));
        expect(current.query.get('view')).toBe(id);
        expect(current.query.get('completed')).toBe('0');

        await page.getByRole('button', { name: /^(Jour suivant|Semaine suivante)$/ }).click();
        await expect(page.getByRole('link', { name: 'Exporter PDF' })).toHaveAttribute('href', new RegExp(`start=${start + step}&`));
        await page.getByRole('checkbox', { name: /OF terminés/ }).check();
        await expect(page.getByRole('link', { name: 'Exporter PDF' })).toHaveAttribute('href', /completed=1/);

        const next = await exportPdf(page);
        expect(next.name).toBe(nameOf(start + step));
        expect(next.query.get('completed')).toBe('1');
    });
}

test('« Exporter PDF » est désactivé et expliqué en vue « Mois »', async ({ page }) => {
    let requested = false;
    page.on('request', (request) => {
        requested ||= request.url().includes('people-schedule');
    });
    await page.goto('/planning');
    await page.getByRole('button', { name: 'Mois', exact: true }).click();

    const button = page.getByRole('button', { name: /Exporter PDF/ });
    await expect(button).toHaveAttribute('aria-disabled', 'true');
    await expect(button).toHaveAttribute('title', /choisir la vue « Jour » ou « Semaine »/);
    await expect(page.getByRole('link', { name: 'Exporter PDF' })).toHaveCount(0);

    await button.click({ force: true });
    await page.waitForTimeout(300);
    expect(requested).toBe(false);
});

test('le bouton est entier dans la bande de la palette, au clavier aussi', async ({ page }, testInfo) => {
    await page.goto('/planning');
    await page.getByRole('button', { name: 'Semaine', exact: true }).click();

    const link = page.getByRole('link', { name: 'Exporter PDF' });
    await link.focus();
    await expect(link).toBeInViewport({ ratio: 1 });
    await page.screenshot({ path: testInfo.outputPath('bouton.png') });
});
