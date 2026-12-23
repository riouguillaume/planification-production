import { expect, test } from '@playwright/test';
import { createMachine, createPerson, deleteMachine, deletePerson } from './support/api.js';

/*
 * Charte et refonte visuelle du 2026-12-22 (DESIGN_SYSTEM.md) : menu
 * « Anthracite », connexion en deux panneaux, paramétrage en carte avec
 * recherche et tri, boutons orange à texte noir.
 */
const ORANGE = 'rgb(236, 102, 8)';
const NOIR = 'rgb(17, 17, 17)';
const ANTHRACITE = 'rgb(27, 29, 32)';

const overflowsX = (page) =>
    page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);

test.describe('hors session', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('connexion : image à gauche (45 %), formulaire à droite, bouton orange à texte noir', async ({ page }) => {
        await page.goto('/login');
        const visual = await page.locator('.accueil__visuel').boundingBox();
        const width = page.viewportSize().width;
        expect(visual.width / width).toBeCloseTo(0.45, 2);
        expect(visual.height).toBeGreaterThanOrEqual(page.viewportSize().height - 1);
        await expect(page.locator('.accueil__image')).toHaveCSS('object-fit', 'cover');
        expect(await page.locator('.accueil__image').evaluate((image) => image.naturalWidth)).toBeGreaterThan(0);
        expect((await page.getByLabel('Adresse e-mail').boundingBox()).x).toBeGreaterThan(visual.width);

        const submit = page.getByRole('button', { name: 'Se connecter' });
        await expect(submit).toHaveCSS('background-color', ORANGE);
        await expect(submit).toHaveCSS('color', NOIR);
        await expect(submit).toHaveCSS('text-transform', 'none');

        const password = page.getByLabel('Mot de passe', { exact: true });
        // Tab va de l'e-mail au mot de passe, sans passer par le lien d'oubli.
        await page.getByLabel('Adresse e-mail').press('Tab');
        await expect(password).toBeFocused();
        const eye = page.getByRole('button', { name: 'Afficher le mot de passe' });
        await password.fill('essai');
        await eye.click();
        await expect(password).toHaveAttribute('type', 'text');
        await eye.click();
        await expect(password).toHaveAttribute('type', 'password');
        expect(await overflowsX(page)).toBe(false);
    });

    test('écran étroit : image en bandeau au-dessus du formulaire', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 740 });

        for (const url of ['/login', '/forgot-password']) {
            await page.goto(url);
            const visual = await page.locator('.accueil__visuel').boundingBox();
            const field = await page.getByLabel('Adresse e-mail').boundingBox();
            expect(visual.width).toBe(360);
            expect(visual.height).toBeLessThan(260);
            expect(field.y).toBeGreaterThan(visual.y + visual.height);
            expect(await overflowsX(page)).toBe(false);
        }
    });
});

test('menu : barre anthracite pleine largeur, entrée active orange sans fond, sous-menus', async ({ page }) => {
    await page.goto('/settings/people');
    const bar = page.locator('[data-nav-root]');
    await expect(bar).toHaveCSS('background-color', ANTHRACITE);
    expect((await bar.boundingBox()).width).toBe(page.viewportSize().width);

    const active = page.locator('[data-nav-primary]').getByRole('link', { name: 'Paramétrage' });
    await expect(active).toHaveCSS('color', ORANGE);
    await expect(active).toHaveCSS('border-top-color', ORANGE);
    await expect(active).toHaveCSS('background-color', 'rgba(0, 0, 0, 0)');
    await expect(page.locator('[data-nav-primary]').getByRole('link', { name: 'Planification' })).toHaveCSS(
        'color',
        'rgb(243, 244, 246)',
    );

    // Une seule ligne, y compris à 1024 px (C-54).
    const tops = await page.locator('[data-nav-primary] > li, .menu-compte').evaluateAll((items) =>
        items.map((item) => Math.round(item.getBoundingClientRect().top + item.getBoundingClientRect().height / 2)),
    );
    expect(Math.max(...tops) - Math.min(...tops)).toBeLessThanOrEqual(1);

    await page.getByRole('button', { name: 'Administration' }).click();
    await expect(page.getByRole('link', { name: 'Comptes' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Journal' })).toBeVisible();
    await page.getByRole('button', { name: /Menu du compte/ }).click();
    await expect(page.getByRole('link', { name: 'Comptes' })).toBeHidden();
    await expect(page.getByRole('link', { name: 'Sécurité du compte' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Se déconnecter' })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('button', { name: 'Se déconnecter' })).toBeHidden();
});

test('le sous-menu passe au-dessus de la frise', async ({ page }) => {
    await page.goto('/planning');
    await expect(page.locator('.planning-row').first()).toBeVisible();
    await page.getByRole('button', { name: /Menu du compte/ }).click();
    const logout = page.getByRole('button', { name: 'Se déconnecter' });
    expect(
        await logout.evaluate((element) => {
            const box = element.getBoundingClientRect();

            return element.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2));
        }),
    ).toBe(true);
});

test('sécurité du compte : trois cartes, œil sur chaque mot de passe, couleurs des boutons', async ({ page }) => {
    await page.goto('/user/security');

    for (const name of ['Changer de mot de passe', 'Codes de secours', 'Autres sessions']) {
        const card = page.getByRole('region', { name, exact: true });
        await expect(card).toHaveCSS('border-top-left-radius', '14px');
        await expect(card).not.toHaveCSS('box-shadow', 'none');
        await expect(card.locator('.carte-entete__icone svg')).toBeVisible();
    }

    const fields = [
        ['Mot de passe actuel', 'Afficher le mot de passe actuel'],
        ['Nouveau mot de passe', 'Afficher le nouveau mot de passe'],
        ['Confirmation du nouveau mot de passe', 'Afficher la confirmation du mot de passe'],
    ];

    for (const [label, reveal] of fields) {
        const field = page.getByLabel(label, { exact: true });
        await expect(field).toHaveAttribute('type', 'password');
        await page.getByRole('button', { name: reveal, exact: true }).click();
        await expect(field).toHaveAttribute('type', 'text');
    }

    await expect(page.getByLabel('Nouveau mot de passe', { exact: true })).toHaveAccessibleDescription(
        '12 caractères minimum. Choisissez un mot de passe différent de celui de Microsoft 365.',
    );
    const submit = page.getByRole('button', { name: 'Modifier le mot de passe' });
    await expect(submit).toHaveCSS('background-color', ORANGE);
    await expect(submit).toHaveCSS('color', NOIR);
    await expect(page.getByRole('button', { name: 'Fermer les autres sessions' })).toHaveCSS('background-color', 'rgb(185, 28, 28)');

    // Deux colonnes sur écran large, le mot de passe sur toute la hauteur ; une seule sur tablette et téléphone.
    const box = (name) => page.getByRole('region', { name, exact: true }).boundingBox();
    const cards = async () => [await box('Changer de mot de passe'), await box('Codes de secours'), await box('Autres sessions')];
    await page.setViewportSize({ width: 1440, height: 900 });
    let [password, codes, sessions] = await cards();
    expect(codes.x).toBeGreaterThan(password.x + password.width);
    expect(sessions.x).toBe(codes.x);
    expect(codes.y).toBe(password.y);
    expect(sessions.y).toBeGreaterThan(codes.y + codes.height);
    expect(password.y + password.height).toBeGreaterThanOrEqual(sessions.y + sessions.height - 1);
    await page.screenshot({ path: test.info().outputPath('securite-large.png'), fullPage: true });

    for (const width of [1024, 768, 360]) {
        await page.setViewportSize({ width, height: 768 });
        [password, codes, sessions] = await cards();
        expect([codes.x, sessions.x]).toEqual([password.x, password.x]);
        expect(codes.y).toBeGreaterThan(password.y + password.height);
        expect(sessions.y).toBeGreaterThan(codes.y + codes.height);
        expect(await overflowsX(page)).toBe(false);
    }

    await page.screenshot({ path: test.info().outputPath('securite-compte.png'), fullPage: true });
});

test('écran étroit : menu replié derrière un bouton, aucune page plus large que l’écran', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 740 });

    for (const url of ['/settings/operation-types', '/settings/people', '/settings/machines', '/user/security']) {
        await page.goto(url);
        await expect(page.locator('#menu-principal')).toBeHidden();
        expect(await overflowsX(page)).toBe(false);
    }

    await page.getByRole('button', { name: 'Menu', exact: true }).click();
    await expect(page.getByRole('link', { name: 'Planification' }).last()).toBeVisible();
});

test('écran étroit : une liste aux noms longs défile dans sa carte, pas la page', async ({ page }) => {
    await page.goto('/settings/machines');
    const machine = await createMachine(page, `Assembleuse${Date.now()}`, 'Hydrauliquehautepressionrenforcée');

    try {
        await page.setViewportSize({ width: 360, height: 740 });
        await page.reload();
        await expect(page.locator('tr[data-search]').first()).toBeVisible();
        expect(await overflowsX(page)).toBe(false);
    } finally {
        await deleteMachine(page, machine);
    }
});

test('paramétrage : recherche, nombre d’éléments, tri et actions par icônes', async ({ page }) => {
    const mark = `CH${Date.now().toString(36)}`.toUpperCase();
    const people = [];

    try {
        await page.goto('/settings/people');
        people.push(await createPerson(page, `${mark}A`, 'Zoé'));
        people.push(await createPerson(page, `${mark}B`, 'Élodie'));
        await page.reload();

        await page.getByRole('searchbox', { name: 'Rechercher une personne' }).fill(mark.toLowerCase());
        const rows = page.locator('tr[data-search]:visible');
        await expect(rows).toHaveCount(2);
        await expect(page.locator('[data-list-count]')).toHaveText(/^2 sur \d+$/);
        await expect(rows.first()).toContainText(`${mark}A`);

        // Personnes actives ; les inactives ont leur propre tableau (ADR 0014).
        const active = page.locator('[data-list-table]').first();
        await active.getByRole('button', { name: 'Prénom' }).click();
        await expect(active.getByRole('columnheader', { name: 'Prénom' })).toHaveAttribute('aria-sort', 'ascending');
        await expect(rows.first()).toContainText('Élodie');

        await expect(rows.first().getByRole('link', { name: `Modifier ${mark}B Élodie` })).toBeVisible();
        await expect(rows.first().getByRole('button', { name: `Supprimer ${mark}B Élodie` })).toBeVisible();
        expect(await overflowsX(page)).toBe(false);
    } finally {
        for (const person of people) {
            await deletePerson(page, person);
        }
    }
});

test('tous les boutons orange ont un texte noir, en casse normale', async ({ page }) => {
    let seen = 0;

    for (const url of ['/planning', '/settings/operation-types', '/settings/people/create', '/settings/machines', '/user/security']) {
        await page.goto(url);
        await expect(page.locator('.bouton-principal').first()).toBeVisible();
        const styles = await page.locator('.bouton').evaluateAll((buttons) =>
            buttons.map((button) => {
                const style = getComputedStyle(button);

                return { background: style.backgroundColor, color: style.color, transform: style.textTransform };
            }),
        );

        for (const style of styles) {
            expect(style.transform).toBe('none');

            if (style.background === ORANGE) {
                seen += 1;
                expect(style.color).toBe(NOIR);
            }
        }
    }

    expect(seen).toBeGreaterThanOrEqual(5);
});
