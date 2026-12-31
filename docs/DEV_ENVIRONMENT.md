# Environnement de développement

Poste Windows 11, WampServer 3.3.5. Le dépôt reste dans `C:\Projets\planification-production`.

## Prérequis

| Outil | Version cible | Vérification | État au 2026-12-21 |
|---|---|---|---|
| Git | 2.x | `git --version` | Installé (2.55.0) |
| PHP en ligne de commande | 8.4 | `php -v` | **8.3.6** dans le PATH (écart assumé, voir ci-dessous) ; Xdebug 3.3.2 actif |
| PHP servi par Apache | 8.4 | Menu WampServer > PHP > Version | Installés dans `C:\wamp64\bin\php` : 7.4.33, 8.0.30, 8.1.28, 8.2.18, 8.3.6. Addon 8.4 à ajouter. Apache charge 8.3.6 (`httpd.conf`, vérifié le 2026-12-21) |
| MySQL | Aligné sur OVH | Menu WampServer > MySQL | 8.3.0, port 3306 (seule version MySQL présente). MariaDB 11.3.2 tourne aussi, sur le port 3307 : ne pas l'utiliser |
| Composer | 2.x | `composer --version` | Installé : 2.11.4, lié à PHP 8.3.6 |
| Node.js | Version LTS en cours | `node -v` et `npm -v` | Installé : Node 24.22.1, npm 11.19.1 |

Extensions PHP requises par Laravel (ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, pcre, pdo, pdo_mysql, session, tokenizer, xml) : toutes présentes en ligne de commande, vérifié par `php -m` le 2026-12-21. Également présentes : zip, intl, bcmath, gd. À revérifier côté Apache, dont le fichier de configuration est distinct.

## Écart de version PHP

Décision de l'utilisateur du 2026-12-21 : démarrer le développement local en PHP 8.3.6, déjà installé, plutôt que d'ajouter l'addon 8.4. La cible de production reste PHP 8.4.

- Laravel 13 accepte PHP 8.3 : aucun blocage pour développer.
- Ne pas utiliser de syntaxe ou de fonction propre à PHP 8.4 tant que le poste est en 8.3.
- Avant la première mise en production : installer PHP 8.4 en local, relancer toute la suite de tests, puis seulement relever l'hébergement.
- Dans `composer.json`, la contrainte PHP est `^8.3` pour couvrir les deux versions (en place).

## Bases de données locales

| Base | Usage | Jeu de caractères |
|---|---|---|
| `planification_dev` | Développement (`.env`) | utf8mb4, `utf8mb4_unicode_ci` |
| `planification_test` | Tests automatisés (`phpunit.xml`, valeur forcée) | utf8mb4, `utf8mb4_unicode_ci` |

- Compte MySQL dédié `planification` (`@localhost` et `@127.0.0.1`), droits limités à ces deux bases. Son mot de passe aléatoire n'existe que dans `.env`, jamais versionné.
- Les tests qui utilisent `RefreshDatabase` vident et recréent `planification_test` : c'est prévu. La base de développement n'est jamais touchée par les tests.
- Le serveur MySQL de WampServer a pour moteur par défaut **MyISAM** et un `sql_mode` vide (`my.ini`). Le projet impose InnoDB et le mode strict dans `config/database.php` : ne pas retirer ces réglages.

## Installation du projet sur un poste

```
composer install
npm install
copy .env.example .env      (puis renseigner DB_PASSWORD)
php artisan key:generate
php artisan migrate
npm run build
```

## Commandes courantes

| Besoin | Commande |
|---|---|
| Appliquer les migrations | `php artisan migrate` |
| État des migrations | `php artisan migrate:status` |
| Lancer les tests | `php artisan test` |
| Vérifier le style du code | `vendor/bin/pint --test` |
| Compiler les assets (production) | `npm run build` |
| Recompiler à chaud pendant le développement | `npm run dev` |

Désactiver Xdebug pour ces commandes accélère nettement Composer et les tests : définir `XDEBUG_MODE=off` dans la session de terminal.

## Commandes du projet

| Besoin | Commande |
|---|---|
| Créer un super administrateur (saisie interactive, mot de passe masqué) | `php artisan app:create-super-admin` |
| Réinitialiser le TOTP d'un compte en dernier recours (nouveau mot de passe imposé) | `php artisan app:reset-two-factor <email>` |
| Maintenance quotidienne (purge du journal, anonymisation, jetons expirés) | `php cron/daily.php` ou `php artisan app:daily-maintenance` |
| Lister les entrées RH plus anciennes que la durée de conservation, sans rien supprimer | `php artisan app:purge-hr-entries --dry-run` |
| Les supprimer définitivement (LK12 ; non planifiée) | `php artisan app:purge-hr-entries` |

En local, les e-mails (`MAIL_MAILER=log`) sont écrits dans `storage/logs/laravel.log`.

## Points d'attention

- **Ne jamais lancer une commande de base avec `--env=testing`** (`migrate:fresh`, `db:wipe`…) : il n'existe pas de `.env.testing`, la commande viserait `planification_dev`. Les tests utilisent la base de test uniquement via `phpunit.xml`.

- Le PHP du terminal et celui d'Apache peuvent différer sous WampServer : les deux doivent être sur la même version (8.3.6 actuellement).
- Utiliser MySQL (port 3306) et non MariaDB (port 3307).
- Le site local est servi par un VirtualHost WampServer pointant sur le dossier `public/` du projet, jamais sur la racine du dépôt. VirtualHost `planification.local` en place (`httpd-vhosts.conf`, entrées dans le fichier `hosts`), `APP_URL=http://planification.local`. Page d'accueil servie avec un code 200, vérifié par `curl` le 2026-12-21. Le VirtualHost porte `Options +Indexes` (défaut WampServer) : à ne pas reproduire en production.
- Noms de fichiers : respecter strictement la casse (le serveur de production est sous Linux).
- Langue : seuls les fichiers de traduction anglais de Laravel existent. Les messages du framework (validation, erreurs) restent en anglais tant que des traductions françaises ne sont pas ajoutées.
- npm : le script d'installation d'`esbuild` n'est pas exécuté (politique `allowScripts` de npm 11). Le build fonctionne malgré tout ; à surveiller si un build échoue.

## Squelette

Créé le 2026-12-21 par `composer create-project laravel/laravel:^13.0` dans un dossier temporaire, puis intégré au dépôt. Laravel 13.48.0, Vite 7, Tailwind CSS 4. Aucun kit de démarrage, pas de Fortify.

Résultats constatés à la création : `php artisan migrate` réussi (9 tables InnoDB), `php artisan test` 2 tests réussis, `vendor/bin/pint --test` réussi, `npm install` sans vulnérabilité signalée, `npm run build` réussi.
