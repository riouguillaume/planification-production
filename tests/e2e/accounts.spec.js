import { expect, test } from '@playwright/test';
import { csrfHeaders } from './support/api.js';

/*
 * Page d'un compte et page d'un type d'opération refondues (DESIGN_SYSTEM.md,
 * « Compte » et « Type d'opération ») : lignes d'action, fenêtres de
 * confirmation, suppression sous contrôle du serveur, sous la CSP réelle.
 */
const PASSWORD = () => process.env.E2E_PASSWORD;
let email = null;
let violations = [];

const WIDTHS = [360, 768, 1024, 1440];

const overflowsX = (page) =>
    page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);

const animationsDone = (locator) =>
    locator.evaluate((element) => Promise.all(element.getAnimations().map((animation) => animation.finished)));

/** Une modification de compte demande le mot de passe une fois par session (C5). */
async function confirmPasswordIfAsked(page) {
    if (/confirm-password/.test(page.url())) {
        await page.getByLabel('Mot de passe', { exact: true }).fill(PASSWORD());
        await page.getByRole('main').getByRole('button', { name: /confirmer|continuer|valider/i }).click();
    }
}

async function openAccount(page) {
    await page.goto('/admin/accounts');
    await page.locator('tr', { hasText: email }).getByRole('link').click();
    await expect(page.locator('.profil')).toBeVisible();
}

/** Crée le compte d'essai, en attente d'activation. */
async function createAccount(page) {
    await page.goto('/user/confirm-password');
    await confirmPasswordIfAsked(page);
    const stamp = Date.now().toString(36);
    email = `e2e-${stamp}@planification.test`;
    const response = await page.request.post('/admin/accounts', {
        headers: { ...(await csrfHeaders(page)), Accept: 'text/html' },
        form: { last_name: `Essai-${stamp}`, first_name: 'Camille', email, role: 'user' },
        maxRedirects: 0,
    });
    expect(response.status()).toBe(302);
}

test.beforeEach(async ({ page }) => {
    violations = [];
    page.on('console', (message) => {
        if (/Content.Security.Policy/i.test(message.text())) {
            violations.push(message.text());
        }
    });
});

// Un compte laissé en place ajouterait sa personne au tableau des ressources.
test.afterEach(async ({ page }) => {
    if (!email) {
        return;
    }

    await openAccount(page);
    const url = `${page.url()}/removal`;
    await page.goto(url);
    const mode = await page.locator('input[name="mode"]').inputValue();
    const response = await page.request.post(url, {
        headers: { ...(await csrfHeaders(page)), Accept: 'text/html' },
        form: { mode, email, password: PASSWORD() },
        maxRedirects: 0,
    });
    expect(response.status()).toBe(302);
    await page.goto('/admin/accounts');
    await expect(page.locator('tr', { hasText: email })).toHaveCount(0);
    email = null;
});

test('compte : bandeau, lignes, rôle, désactivation réversible, suppression contrôlée', async ({ page }, testInfo) => {
    test.slow();
    await createAccount(page);
    await openAccount(page);
    await expect(page.locator('.profil')).toContainText(email);
    await expect(page.locator('.profil')).toContainText("En attente d'activation");
    await expect(page.locator('h1')).toHaveCount(1);
    expect(await overflowsX(page)).toBe(false);
    await page.screenshot({ path: testInfo.outputPath('compte.png'), fullPage: true });

    // Repli, du téléphone au grand écran.
    const viewport = page.viewportSize();

    for (const width of WIDTHS) {
        await page.setViewportSize({ width, height: 900 });
        expect(await overflowsX(page)).toBe(false);
        const intro = await page.locator('.reglages__intro').first().boundingBox();
        const row = await page.locator('.ligne-action').first().boundingBox();
        expect(row.x > intro.x + 100).toBe(width >= 1024);
        await page.screenshot({ path: testInfo.outputPath(`compte-${width}.png`), fullPage: true });
    }

    await page.setViewportSize(viewport);

    // Rôle : tuiles, au clavier aussi.
    await expect(page.getByRole('radio', { name: 'Utilisateur', exact: true })).toBeChecked();
    await page.getByRole('radio', { name: 'Administrateur', exact: true }).check();
    await page.keyboard.press('ArrowDown');
    await expect(page.getByRole('radio', { name: 'Utilisateur', exact: true })).toBeChecked();
    await page.keyboard.press('ArrowUp');
    await page.getByRole('button', { name: 'Changer le rôle' }).click();
    await expect(page.getByRole('status')).toContainText('Rôle modifié.');
    await expect(page.locator('.profil')).toContainText('Administrateur');

    // Désactivation : annulée, puis confirmée, puis défaite.
    const trigger = page.getByRole('button', { name: 'Désactiver le compte' });
    const dialog = page.getByRole('dialog', { name: 'Désactiver le compte' });
    await trigger.click();
    await expect(dialog.getByRole('button', { name: 'Annuler' })).toBeFocused();
    await animationsDone(dialog);
    await page.screenshot({ path: testInfo.outputPath('desactiver.png') });
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await dialog.getByRole('button', { name: 'Désactiver' }).click();
    await expect(page.getByRole('status')).toContainText('Compte désactivé.');
    await page.getByRole('button', { name: 'Réactiver le compte' }).click();
    await expect(page.getByRole('status')).toContainText('Compte réactivé.');

    // Suppression : le serveur refuse une mauvaise adresse et un mauvais mot de passe.
    const removal = page.getByRole('dialog', { name: 'Supprimer un compte' });
    await page.getByRole('link', { name: 'Supprimer… le compte' }).click();
    const address = removal.getByLabel('Adresse e-mail du compte à supprimer');
    await expect(address).toBeFocused();
    await animationsDone(removal);
    await page.screenshot({ path: testInfo.outputPath('supprimer.png') });
    // Un seul envoi refusé : la route est limitée à 6 par minute.
    await address.fill('autre@planification.test');
    await removal.getByLabel('Votre mot de passe').fill('mauvais mot de passe');
    await removal.getByRole('button', { name: /définitivement/ }).click();
    await expect(page).toHaveURL(/\/removal$/);
    await expect(page.locator('#email-erreur')).toBeVisible();
    await expect(page.locator('#password-erreur')).toBeVisible();

    // Bonne saisie, depuis la fenêtre.
    await page.getByRole('link', { name: 'Annuler' }).click();
    await page.getByRole('link', { name: 'Supprimer… le compte' }).click();
    await address.fill(email);
    await removal.getByLabel('Votre mot de passe').fill(PASSWORD());
    await removal.getByRole('button', { name: /définitivement/ }).click();
    await expect(page.getByRole('status')).toContainText(/Compte (supprimé|anonymisé)\./);
    await page.goto('/admin/accounts');
    await expect(page.locator('tr', { hasText: email })).toHaveCount(0);
    email = null;
    expect(violations).toEqual([]);
});

test('type d’opération : aperçu en direct, repli du téléphone au grand écran', async ({ page }, testInfo) => {
    await page.goto('/settings/operation-types/create');
    await expect(page.locator('[data-color-empty]')).toBeVisible();
    await page.getByLabel('Nom').fill('Soudure');
    await page.getByRole('radio', { name: 'Violet', exact: true }).check();
    await expect(page.locator('[data-char-counter]')).toHaveText('7/50');
    await expect(page.locator('.poutrelle__acier')).toHaveCSS('fill', 'rgb(106, 76, 147)');
    await expect(page.locator('[data-color-contrast]')).toContainText('Texte blanc');

    for (const width of WIDTHS) {
        await page.setViewportSize({ width, height: 900 });
        expect(await overflowsX(page)).toBe(false);
        const fields = await page.locator('.editeur-type__champs').boundingBox();
        const preview = await page.locator('.apercu-type').boundingBox();
        expect(preview.x >= fields.x + fields.width).toBe(width >= 1024);
        await page.screenshot({ path: testInfo.outputPath(`type-${width}.png`), fullPage: true });
    }

    expect(violations).toEqual([]);
});
