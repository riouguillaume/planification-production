import { defineConfig, devices } from '@playwright/test';
import { e2eEnvironment, E2E_PORT } from './tests/e2e/support/environment.js';

/*
 * Tests en navigateur (ADR 0011) : gestes de la frise et mise en page.
 * Chrome installé sur le poste (channel « chrome ») : aucun navigateur
 * téléchargé. Serveur PHP intégré sur 127.0.0.1:8010, base planification_e2e
 * (jamais la base de développement : voir support/environment.js et
 * E2eSeeder).
 */
export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: './tests/e2e/global-setup.js',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list']],
    timeout: 30_000,
    use: {
        baseURL: `http://127.0.0.1:${E2E_PORT}`,
        channel: 'chrome',
        storageState: 'tests/e2e/.auth/user.json',
        locale: 'fr-FR',
        timezoneId: 'Europe/Paris',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'bureau', use: { viewport: { width: 1440, height: 900 } } },
        {
            name: 'tablette',
            use: { ...devices['Desktop Chrome'], channel: 'chrome', viewport: { width: 1024, height: 768 }, hasTouch: true },
        },
    ],
    webServer: {
        command: `"${process.env.PHP_BINARY ?? 'C:/wamp64/bin/php/php8.3.6/php.exe'}" -S 127.0.0.1:${E2E_PORT} -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        // Le routeur de Laravel sert le dossier courant : il doit être public/.
        cwd: 'public',
        // Fichier statique : la base peut ne pas être encore migrée (global-setup).
        url: `http://127.0.0.1:${E2E_PORT}/robots.txt`,
        env: e2eEnvironment(),
        reuseExistingServer: false,
        timeout: 30_000,
    },
});
