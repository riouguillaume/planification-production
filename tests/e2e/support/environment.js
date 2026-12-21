/*
 * Environnement commun au serveur PHP et au seeder des tests en navigateur.
 * Les variables d'environnement réelles l'emportent sur le fichier .env
 * (Dotenv immuable de Laravel) : la base devient planification_e2e (dédiée, distincte de celle de PHPUnit).
 * Le mot de passe et le secret TOTP du compte de test sont tirés au hasard
 * une fois par exécution (variables E2E_*), jamais écrits dans le dépôt.
 */
import { randomBytes } from 'node:crypto';
import { base32Encode } from './totp.js';

export const E2E_PORT = 8010;

// PHP de WampServer (DEV_ENVIRONMENT.md) ; PHP_BINARY pour un autre poste.
export const PHP = process.env.PHP_BINARY ?? 'C:/wamp64/bin/php/php8.3.6/php.exe';

if (!process.env.E2E_PASSWORD) {
    process.env.E2E_PASSWORD = randomBytes(18).toString('base64url');
    process.env.E2E_TOTP_SECRET = base32Encode(randomBytes(20));
}

export function e2eEnvironment() {
    return {
        ...process.env,
        // Fixés explicitement, quel que soit l'environnement du poste (F-D2) ;
        // DB_URL l'emporterait sur DB_DATABASE (F-D1).
        APP_ENV: 'local',
        APP_DEBUG: 'true',
        DB_URL: '',
        APP_URL: `http://127.0.0.1:${E2E_PORT}`,
        DB_DATABASE: 'planification_e2e',
        SESSION_SECURE_COOKIE: 'false',
        XDEBUG_MODE: 'off',
    };
}
