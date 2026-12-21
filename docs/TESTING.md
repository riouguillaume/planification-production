# Tests

**Statut : outillage en place (PHPUnit, Laravel 13).**

## Règles

- Un test n'est déclaré réussi que s'il a été réellement exécuté ; le résultat est rapporté tel quel.
- Chaque fonctionnalité a des critères d'acceptation avant son développement, et chaque critère au moins un test (matrice de recette par spécification).
- Niveaux visés : unitaires, intégration, fonctionnels, non-régression.

## Outils et commandes

| Besoin | Commande |
|---|---|
| Toute la suite | `php artisan test` |
| Un sous-ensemble | `php artisan test --filter=NomDuTest` |
| Style du code | `vendor/bin/pint --test` (correction : `vendor/bin/pint`) |
| Assets | `npm run build` |

Définir `XDEBUG_MODE=off` accélère nettement l'exécution.

## Base de test

- MySQL `planification_test`, forcée dans `phpunit.xml` (`DB_CONNECTION`, `DB_DATABASE`, `APP_NAME`). Les tests utilisent `RefreshDatabase`, qui recrée cette base.
- **Ne jamais lancer de commande de base avec `--env=testing`** : sans fichier `.env.testing`, elle viserait la base de développement.
- **Ne jamais exécuter deux suites de tests en même temps** (deux terminaux, deux agents) : elles partagent `planification_test`, et les tests de migrations modifient son schéma. Constaté le 2026-12-21 : 15 à 40 échecs aléatoires en exécution simultanée, 449 tests réussis en exécution seule.

## Organisation

- `tests/Unit` : énumérations (`RoleTest`, `AuditEventTest`).
- `tests/Feature/{Auth,Account,Admin,Audit,Database,Installation,Localization,Maintenance,Models,Security,Ui}` : parcours HTTP, règles, migrations, traductions, en-têtes, rendu.
- Matrice critère → test de l'authentification : `specifications/001-authentification-recette.md`.

## État au 2026-12-21

`php artisan test` : 349 tests réussis, 4871 assertions (branche `feat/authentification`).

## Limites connues

Non couverts automatiquement : concurrence réelle (verrou de la règle des deux super administrateurs), temps de réponse constant, rendu visuel, envoi SMTP réel.
