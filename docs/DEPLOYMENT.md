# Déploiement

**Statut : première mise en production le 2026-12-23 (historique : `PROJECT_STATUS.md`, « Mise en production ») ; méthode suivie et contrôles non consignés. Mode d'emploi rédigé le 2026-12-22 : `HOSTING_OVH.md`, section « Déploiement en production »** (préparation, dépôt, migrations, recette, sauvegardes, retour arrière). Ce fichier garde les règles et la liste de contrôle issue de l'audit de sécurité du 2026-12-21.

## Règles

- Aucun déploiement en production sans validation explicite de l'utilisateur.
- Chaque environnement (développement, recette si possible, production) a sa configuration et sa base.
- Toute procédure de déploiement est accompagnée d'une procédure de retour arrière.
- Sauvegarde vérifiée avant tout déploiement touchant la base.

## Liste de contrôle de production (authentification)

- Racine du site OVH sur `public/` uniquement ; HTTPS forcé.
- `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en `https://`, `SESSION_SECURE_COOKIE=true` (défaut en production), `LOG_LEVEL=warning`, `LOG_STACK=daily` et `LOG_DAILY_DAYS=14` (constat R1 de `SECURITY.md`), `QUEUE_CONNECTION=sync`, `MAIL_MAILER=microsoft-graph` et ses identifiants (ADR 0013).
- Premier compte : `INSTALLATION_TOKEN` d'au moins 32 caractères, page `/installation`, puis **vider** le jeton ; créer aussitôt un second super administrateur.
- Tâche planifiée OVH quotidienne sur `cron/daily.php` (ADR 0006).
- PHP 8.4 avec les extensions json, openssl, mbstring, iconv, pdo_mysql (à confirmer côté OVH).
- À mesurer sur OVH : adresse IP vue par PHP (`REMOTE_ADDR`) derrière la passerelle — si elle est commune à tous, la limite par IP bloquerait tout le monde ; détection du HTTPS ; temps de hachage (Timebox de 200 ms du mot de passe oublié).
- Vérifier la présence des en-têtes de sécurité et l'absence de `X-Powered-By`.

## À documenter ici

- Résultat du premier déploiement et des mesures sur OVH
- Environnement de recette éventuel
- Surveillance des journaux en production
