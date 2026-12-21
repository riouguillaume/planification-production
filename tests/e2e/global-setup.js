/*
 * Préparation des tests en navigateur (ADR 0011) :
 * 1. migrations (non destructives) et E2eSeeder sur planification_test ;
 * 2. connexion réelle (mot de passe puis code TOTP) et enregistrement de la
 *    session dans tests/e2e/.auth/user.json (ignoré par Git).
 */
import { execFileSync } from 'node:child_process';
import { chromium } from '@playwright/test';
import { e2eEnvironment, E2E_PORT } from './support/environment.js';
import { totp } from './support/totp.js';

const PHP = process.env.PHP_BINARY ?? 'C:/wamp64/bin/php/php8.3.6/php.exe';
const EMAIL = 'e2e@planification.test';

function artisan(...args) {
    execFileSync(PHP, ['artisan', ...args], { env: e2eEnvironment(), stdio: 'inherit' });
}

export default async function globalSetup() {
    artisan('migrate', '--force');
    artisan('db:seed', '--class=E2eSeeder', '--force');

    const browser = await chromium.launch({ channel: 'chrome' });
    const page = await browser.newPage({ baseURL: `http://127.0.0.1:${E2E_PORT}` });

    await page.goto('/login');
    await page.getByLabel('Adresse e-mail').fill(EMAIL);
    await page.getByLabel('Mot de passe').fill(process.env.E2E_PASSWORD);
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
