/*
 * Préparation des tests en navigateur (ADR 0011) :
 * 1. migrations (non destructives) et E2eSeeder sur planification_e2e ;
 * 2. connexion réelle (mot de passe puis code TOTP) et enregistrement de la
 *    session dans tests/e2e/.auth/user.json (ignoré par Git).
 */
import { execFileSync } from 'node:child_process';
import { chromium } from '@playwright/test';
import { e2eEnvironment, E2E_PORT, PHP } from './support/environment.js';
import { totp } from './support/totp.js';

const EMAIL = 'e2e@planification.test';

function artisan(...args) {
    execFileSync(PHP, ['artisan', ...args], { env: e2eEnvironment(), stdio: 'inherit' });
}

// Contrôle de la base AVANT toute migration (F-D1) : seule une base « _e2e ».
function assertE2eDatabase() {
    const name = execFileSync(
        PHP,
        ['artisan', 'tinker', '--execute', 'echo DB::connection()->getDatabaseName();'],
        { env: e2eEnvironment(), encoding: 'utf8' },
    ).trim();

    if (!name.endsWith('_e2e')) {
        throw new Error(`Base « ${name} » refusée : les tests en navigateur n'utilisent qu'une base « _e2e ».`);
    }
}

export default async function globalSetup() {
    assertE2eDatabase();
    artisan('migrate', '--force');
    artisan('db:seed', '--class=E2eSeeder', '--force');

    const browser = await chromium.launch({ channel: 'chrome' });
    const page = await browser.newPage({ baseURL: `http://127.0.0.1:${E2E_PORT}` });

    await page.goto('/login');
    await page.getByLabel('Adresse e-mail').fill(EMAIL);
    await page.getByLabel('Mot de passe', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /se connecter/i }).click();
    await page.waitForURL(/two-factor-challenge/);

    // Un code déjà utilisé est refusé (rejeu) : attendre un pas de 30 s neuf
    // s'il reste moins de 3 s sur le pas courant.
    if (30_000 - (Date.now() % 30_000) < 3_000) {
        await page.waitForTimeout(3_500);
    }

    await page.getByLabel(/code à 6 chiffres/i).fill(totp(process.env.E2E_TOTP_SECRET));
    await page.getByRole('button', { name: /valider|continuer|se connecter/i }).click();
    await page.waitForURL(/\/planning/);

    await page.context().storageState({ path: 'tests/e2e/.auth/user.json' });
    await browser.close();
}
