# Architecture logicielle

**Statut : squelette en place (Laravel 13.48, 2026-12-21). Aucun module métier.**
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
| `app/Actions`, `app/Services` | Logique métier | **À créer** au premier besoin réel (convention de `CLAUDE.md`) |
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
