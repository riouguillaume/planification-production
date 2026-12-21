# Architecture logicielle

**Statut : squelette en place (Laravel 13.48) ; module d'authentification développé sur la branche `feat/authentification` (2026-12-21), en attente de validation fonctionnelle.**
Stack et justification : `TECH_STACK.md` et ADR 0003.

## Principes retenus

- Séparation des responsabilités ; logique métier séparée de l'interface.
- Architecture modulaire, sans suringénierie.
- Configuration centralisée ; gestion des erreurs centralisée.
- Une responsabilité identifiable par fichier, classe, fonction ou composant.
- Principes SOLID appliqués lorsqu'ils apportent quelque chose.
- Tests automatisés.

## Structure des dossiers (squelette Laravel standard)

| Dossier | Contenu | Remarque |
|---|---|---|
| `app/Http/Controllers` | Contrôleurs | Fins : ils délèguent la logique métier |
| `app/Models` | Modèles Eloquent | Seul `User` existe (modèle par défaut de Laravel) |
| `app/Providers` | Fournisseurs de services | `AppServiceProvider` par défaut |
| `app/Actions/Accounts`, `app/Actions/Auth`, `app/Actions/Fortify` | Logique métier : une action par opération (créer, activer, désactiver, réactiver, changer de rôle, réinitialiser le TOTP, fermer les sessions, anonymiser…) | Réutilisées par les contrôleurs et les commandes |
| `app/Services` | Services transverses : `AuditLogger`, limiteurs (`LoginRateLimiter`, `TwoFactorAccountRateLimiter`), `InstallationAccess`, `DeferredNotifier` | |
| `app/Enums` | `Role`, `AuditEvent` | |
| `app/Policies` | `UserPolicy`, `AuditLogPolicy` (ADR 0007) | |
| `app/Http/Middleware` | `SecurityHeaders` (global), `EnsureAccountIsActive`, `EnforceTwoFactor` (groupe web, refus par défaut) | |
| `app/Http/Responses` | Réponses Fortify propres au projet (connexion, mot de passe oublié et nouveau mot de passe à réponse unique) | |
| `app/Console/Commands` | `app:create-super-admin`, `app:reset-two-factor`, `app:anonymize-deactivated-accounts`, `app:daily-maintenance` | |
| `cron/daily.php` | Point d'entrée de la tâche planifiée OVH (ADR 0006) | Hors de `public/` |
| `lang/fr`, `lang/fr.json` | Traductions françaises écrites pour le projet | |
| `bootstrap/app.php` | Déclaration des routes, middlewares et gestion des exceptions | Point central de configuration depuis Laravel 11 |
| `config/` | Configuration, alimentée par `.env` | |
| `database/migrations` | Migrations versionnées | Seule voie de modification du schéma |
| `database/factories`, `database/seeders` | Données de test et d'amorçage | |
| `public/` | Seul dossier exposé par le serveur web | Racine du VirtualHost local et du site OVH |
| `resources/views` | Gabarits Blade | |
| `resources/css`, `resources/js` | Sources front (Tailwind CSS 4, Vite 7) | Compilées dans `public/build/` (non versionné) |
| `routes/web.php`, `routes/console.php` | Routes web et commandes | Pas de routes API à ce stade |
| `storage/` | Fichiers déposés, journaux, caches, sessions compilées | Jamais exposé directement |
| `tests/Feature`, `tests/Unit` | Tests PHPUnit | Base `planification_test` |

## Choix de configuration du squelette

| Sujet | Valeur | Où |
|---|---|---|
| Langue | `fr` (repli `en`, Faker `fr_FR`) | `config/app.php`, `.env` |
| Fuseau horaire | Stockage et calculs en **UTC** (`APP_TIMEZONE`), affichage en `Europe/Paris` (`APP_DISPLAY_TIMEZONE`, clé `app.display_timezone`). Décision de l'utilisateur du 2026-12-21 | `config/app.php` |
| Base | MySQL, `utf8mb4_unicode_ci`, mode strict | `config/database.php` |
| Moteur de stockage | **InnoDB imposé** dans la connexion `mysql` | `config/database.php` |
| Sessions, cache, files d'attente | Pilote `database` (défaut Laravel, compatible mutualisé) | `.env` |
| Tests | MySQL `planification_test`, forcé dans `phpunit.xml` | `phpunit.xml` |

InnoDB est imposé côté application, car le moteur par défaut d'un serveur n'est pas fiable : celui de WampServer est MyISAM, sans transactions ni clés étrangères, avec verrouillage par table. C'est incompatible avec la gestion de la concurrence.

## Cycle de vie d'une requête

`public/index.php` → `bootstrap/app.php` (routes, middlewares) → middleware → route → contrôleur → (action ou service métier → modèle) → vue Blade ou réponse JSON.

## À documenter

- Découpage en modules métier et dépendances entre modules (phase 4).
- Stratégie de gestion des accès concurrents à la planification (verrouillage optimiste retenu dans `TECH_STACK.md`, détail à fixer par ADR).
- Intégration du composant Vue 3 de la frise dans les pages Blade.

## Authentification (branche `feat/authentification`)

- Fortify fournit la connexion, l'étape TOTP, la réinitialisation et le changement de mot de passe ; vues Blade, actions et réponses propres au projet (ADR 0004).
- Middlewares : `SecurityHeaders` sur toutes les réponses ; dans le groupe web, `EnsureAccountIsActive` puis `EnforceTwoFactor` (liste blanche de routes accessibles sans TOTP confirmé).
- Autorisations : Policies + groupe `admin.*` sous `can:viewAny` et `password.confirm` (ADR 0007).
- Règle des deux super administrateurs : verrou pessimiste (`lockForUpdate`) sous transaction.
- Envois d'e-mails synchrones, différés après la réponse ; tâches quotidiennes par `cron/daily.php` (ADR 0006).
- Conception détaillée : `specifications/001-authentification-conception.md` ; recette : `specifications/001-authentification-recette.md`.

## Planification — paramétrage (lot A, branche `feat/planification-parametrage`)

- Tables `operation_types`, `people`, `machines` (`DATABASE.md`) ; unicité par index UNIQUE avec la collation `utf8mb4_unicode_ci` (casse, accents, espaces de fin) et retrait des espaces de début dans l'application.
- `app/Actions/Settings` : une action par opération ; `app/Rules` (`SingleLinePrintableText`, unicité des noms) ; `app/Enums/OperationColor` (8 couleurs, classes CSS `couleur-operation-*`, sans style en ligne).
- `app/Services/ChangedValues` (métadonnées anciennes/nouvelles valeurs) et `AuditMetadataFormatter` (affichage français du journal) ; traductions `lang/fr/audit.php`.
- `app/Exceptions/SettingsItemMissing` (élément supprimé entre-temps, non consignée comme erreur).
- Routes `settings.*` sous `auth` (tous les rôles), limiteur `settings-writes` (60 écritures/min/utilisateur).
- Frise des lots C à F : composant Vue 3 développé pour le projet (ADR 0009) ; prototype de départ sur la branche `spike/frise`.
