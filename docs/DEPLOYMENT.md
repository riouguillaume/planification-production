# Déploiement

**Statut : procédure à définir (agent `devops-ovh`). Liste de contrôle de production issue de l'audit de sécurité du 2026-12-21 ci-dessous.**

## Règles

- Aucun déploiement en production sans validation explicite de l'utilisateur.
- Chaque environnement (développement, recette si possible, production) a sa configuration et sa base.
- Toute procédure de déploiement est accompagnée d'une procédure de retour arrière.
- Sauvegarde vérifiée avant tout déploiement touchant la base.

## Liste de contrôle de production (authentification)

- Racine du site OVH sur `public/` uniquement ; HTTPS forcé.
- `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en `https://`, `SESSION_SECURE_COOKIE=true` (défaut en production), `LOG_LEVEL=warning`, `LOG_STACK=daily` et `LOG_DAILY_DAYS=14` (constat R1 de `SECURITY.md`), `QUEUE_CONNECTION=sync`, paramètres SMTP de `contact@damsteel.fr`.
- Premier compte : `INSTALLATION_TOKEN` d'au moins 32 caractères, page `/installation`, puis **vider** le jeton ; créer aussitôt un second super administrateur.
- Tâche planifiée OVH quotidienne sur `cron/daily.php` (ADR 0006).
- PHP 8.4 avec les extensions json, openssl, mbstring, iconv, pdo_mysql (à confirmer côté OVH).
- À mesurer sur OVH : adresse IP vue par PHP (`REMOTE_ADDR`) derrière la passerelle — si elle est commune à tous, la limite par IP bloquerait tout le monde ; détection du HTTPS ; temps de hachage (Timebox de 200 ms du mot de passe oublié).
- Vérifier la présence des en-têtes de sécurité et l'absence de `X-Powered-By`.

## À documenter ici

- Environnements et leurs adresses
- Procédure de déploiement pas à pas (sans SSH : build et `vendor/` préparés en local, migrations)
- Procédure de retour arrière
- Sauvegarde et restauration (fichiers et base)
- Journalisation en production
