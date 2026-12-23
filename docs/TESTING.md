# Tests

**Statut : PHPUnit (Laravel 13) et Vitest (frise, ADR 0010) en place.**

## Règles

- Un test n'est déclaré réussi que s'il a été réellement exécuté ; le résultat est rapporté tel quel.
- Chaque fonctionnalité a des critères d'acceptation avant son développement, et chaque critère au moins un test (matrice de recette par spécification).
- Niveaux visés : unitaires, intégration, fonctionnels, non-régression.
- Avant de proposer un commit : `php artisan test`, `vendor/bin/pint --test` et, si du JavaScript de la frise a changé, `npm test`.

## Outils et commandes

| Besoin | Commande |
|---|---|
| Toute la suite PHP | `php artisan test` |
| Un sous-ensemble PHP | `php artisan test --filter=NomDuTest` |
| Style du code PHP | `vendor/bin/pint --test` (correction : `vendor/bin/pint`) |
| Tests JavaScript (toute la suite) | `npm test` (script `vitest run`) ou `npx vitest run` |
| Un fichier de tests JavaScript | `npx vitest run tests/js/search.test.js` |
| Assets | `npm run build` |
| Vulnérabilités des dépendances | `npm audit`, `composer audit` |

Définir `XDEBUG_MODE=off` accélère nettement l'exécution des tests PHP.

## Base de test

- MySQL `planification_test`, forcée dans `phpunit.xml` (`DB_CONNECTION`, `DB_DATABASE`, `APP_NAME`). Les tests utilisent `RefreshDatabase`, qui recrée cette base.
- **Ne jamais lancer de commande de base avec `--env=testing`** : sans fichier `.env.testing`, elle viserait la base de développement.
- **Une seule suite PHP à la fois** (deux terminaux, deux agents) : elles partagent `planification_test`, et les tests de migrations modifient son schéma. Constaté le 2026-12-21 : 15 à 40 échecs aléatoires en exécution simultanée, 449 tests réussis en exécution seule. Les tests Vitest n'utilisent pas la base et peuvent tourner en parallèle d'une suite PHP.

## Tests JavaScript (Vitest)

- Configuration : `vitest.config.js` ; fichiers `tests/js/**/*.test.js` ; données d'exemple dans `tests/js/fixtures/` (`window.json`, conforme au contrat de lecture de la fenêtre).
- Environnement `node` par défaut pour les modules purs (`time`, `stacking`, `ordering`, `search`, `refresh`) ; les tests de composants (`*-ui.test.js`, `PlanningApp.test.js`, `orders.test.js`) et `api.test.js` passent en `jsdom` par la directive `// @vitest-environment jsdom` en tête de fichier ; les composants sont montés **directement par Vue**, sans `@vue/test-utils` (retiré, voir ADR 0010, note du 2026-12-21).
- **Fuseau** : `vitest.config.js` force `process.env.TZ = 'Europe/Paris'`, pour vérifier que les calculs de demi-journées ne dépendent pas des changements d'heure (C-6).
- Outils de développement uniquement : rien n'entre dans le build déployé.

## Tests en navigateur (Playwright, ADR 0011)

- Commande : `npm run test:e2e` (build puis tests). Fichiers `tests/e2e/**/*.spec.js` ; configuration `playwright.config.js`.
- Navigateur : le **Chrome installé** (`channel: 'chrome'`), aucun navigateur téléchargé. Profils « bureau » (1440 × 900) et « tablette » (1024 × 768, toucher : vrais événements tactiles envoyés par le protocole DevTools).
- Serveur : PHP intégré de WampServer sur `127.0.0.1:8010` (chemin dans `tests/e2e/support/environment.js`, variable `PHP_BINARY` pour un autre poste), base dédiée **`planification_e2e`** (créée le 2026-12-21). Le nom de la base est contrôlé avant toute migration ; `E2eSeeder` refuse toute autre base. Peut tourner en même temps que `php artisan test`.
- Connexion réelle (mot de passe et TOTP) d'un compte de test dont le mot de passe et le secret sont tirés au hasard à chaque exécution ; session supprimée en fin d'exécution. Les traces d'échec (`test-results/`, ignoré par Git) contiennent ce mot de passe éphémère : ne pas les partager.
- Données : 60 OF de fond « E2E-FOND-… » créés une fois ; chaque test crée et supprime ses propres OF et opérations, sous les limites d'écritures (C-33).
- Couverture : mise en page de la frise (D-16), gestes du lot D (D-2, D-4 à D-6, D-8, D-15), affectations au clavier, à la souris et au doigt, tableau des ressources et double affectation (E-1, E-4 à E-6), charte et refonte visuelle (`charte.spec.js` : connexion en deux panneaux et en bandeau, menu, recherche et tri du paramétrage, boutons orange à texte noir, absence de débordement à 360 px).
- Le compte de test est administrateur depuis le 2026-12-22, pour couvrir le menu « Administration » ; aucun parcours navigateur n'utilise donc plus le rôle Utilisateur (droits couverts par les tests PHP).

## Organisation

- `tests/Unit` : énumérations (`RoleTest`, `AuditEventTest`), `HalfDayTest`, `ManufacturingOrderNaturalSortTest`.
- `tests/Feature/{Auth,Account,Admin,Audit,Database,Installation,Localization,Maintenance,Models,Planning,Security,Settings,Ui}` : parcours HTTP, règles, migrations, traductions, en-têtes, rendu. Lot C : `Planning/*` (accès, fenêtre, gestion, concurrence, ordre, protections, journal, données de démonstration et de volume), `Auth/InactivityTest`, `Auth/LandingPageTest`, `Ui/MainNavigationTest`, `Settings/OperationTypeArchivingTest`.
- `tests/js` : modules et composants de la frise.
- Matrice critère → test de l'authentification : `specifications/001-authentification-recette.md` ; du lot A : `specifications/002-lot-a-recette.md`.

## État au 2026-12-21 (session 006, branche `feat/planification-consultation`)

| Vérification | Résultat au commit `39eb8a3` |
|---|---|
| `php artisan test` | 617 tests réussis, 8028 assertions |
| `vendor/bin/pint --test` | Réussi |
| `npm test` | 142 tests Vitest réussis |
| `npm run build` | Réussi |
| `npm audit`, `composer audit` | Aucune vulnérabilité |

Au commit `c7ccc5f` (corrections de revue), exécution réelle : 617 tests PHP réussis (8028 assertions) et 142 tests JavaScript réussis.

## Mesures de performance (C-43, session 006)

> **À refaire** : ces mesures portent sur cinq semaines. Depuis le 2026-12-22, la frise affiche un jour, une semaine ou un mois civil (62 demi-journées au plus).

Mesure faite par la session principale le 2026-12-21 ; verdict : **les trois seuils sont respectés sur le poste local**. À refaire par HTTP réel (connexion et TOTP), puis sur l'hébergement OVH avant la mise en production.

- Conditions : Windows 11 Pro, PHP 8.3.6 avec Xdebug en mode `develop` (comme l'Apache de WampServer), MySQL 8.3.0, Chrome 159 sans interface et sans GPU ; largeurs 1344, 1024 et 1002 px ; temps réel (le temps virtuel de Chrome faussait les chiffres et a été écarté).
- Données : `PlanningVolumeSeeder` dans la base de test, dans une transaction annulée (base de développement non touchée) : 160 OF dont 80 ouverts (8 sans opération), 1 080 opérations visibles (1 880 avec les OF terminés) ; réponse JSON de 128 ko (202 ko avec les OF terminés).
- Serveur (requête et sérialisation, 10 répétitions, médiane / maximum) : avec Xdebug 343 / 349 ms (`completed=0`) et 555 / 566 ms (`completed=1`) ; sans Xdebug 85 / 87 ms et 131 / 135 ms.

| Cas (total estimé = serveur avec Xdebug + rendu client) | Mesure | Seuil |
|---|---|---|
| Ouverture | environ 0,75 s (maximum environ 1 s) | 2 s |
| « Semaine suivante », « Aujourd'hui » | environ 0,5 s | 1 s |
| Cocher « Afficher les OF terminés » | environ 0,79 s (cas le plus serré) | 1 s |
| « Actualiser maintenant » | environ 0,45 s | 1 s |
| Actualisation automatique | environ 0,39 s | 1 s |
| Recherche, par caractère | médiane 33 ms, maximum 150 ms (retour arrière de 10 à 80 lignes : 127 à 150 ms) | 0,2 s |

Limites : le total est une addition (JSON statique côté client ; serveur mesuré séparément, sans HTTP, sans middlewares ni session) ; page de mesure sans le menu ; actualisation automatique déclenchée en appelant directement le rappel du minuteur. Marges faibles : recherche et filtre des OF terminés (`TECHNICAL_DEBT.md` DT-013).

## Mesure E-11 (lot E, 2026-12-22)

Verdict : **seuils de E-11 respectés sur le poste local** après correction ; à refaire par HTTP réel, puis sur OVH.

- Conditions : Windows 11 Pro, PHP 8.3.6, MySQL 8.3.0, Chrome installé sans interface, 1440 et 1024 px. `PlanningVolumeSeeder` dans la base de test, transaction annulée : 1 080 opérations visibles (1 880 avec les OF terminés), 30 personnes et 20 machines, 2 160 barres dans le tableau des ressources ; réponse de 165 ko (267 ko).
- Serveur : requête complète de l'application en test (middlewares compris), 10 répétitions. Client : JSON servi localement, du clic à la dernière mise à jour de l'affichage, 4 ou 5 répétitions. Le total est l'addition des deux médianes, serveur avec Xdebug en mode `develop` (comme l'Apache de WampServer).

| Cas | Avant correction | Après correction | Seuil |
|---|---|---|---|
| Ouverture | environ 2,3 à 2,4 s | environ 1,1 s | 2 s |
| « Semaine suivante » | environ 1,5 s | environ 0,75 s | 1 s |
| « Aujourd'hui » | environ 2,1 s | environ 0,87 s | 1 s |
| « Actualiser maintenant » | environ 1,9 s | environ 0,73 s | 1 s |
| Cocher « Afficher les OF terminés » | environ 3,2 s | **environ 1,4 s** (0,9 s sans Xdebug) | 1 s (C-43) |
| Recherche, par caractère | médiane 78 ms, maximum 114 ms | médiane 72 ms, maximum 85 ms | 0,2 s |

- Corrections : identifiants d'affectation lus directement dans les tables pivots, sans modèle Eloquent (serveur : 1 402 à 449 ms à l'ouverture) ; lignes du tableau hors écran non dessinées (`content-visibility`).
- **Dépassement restant** : le filtre des OF terminés avec Xdebug (`TECHNICAL_DEBT.md` DT-013). Sans Xdebug, situation attendue en production, le serveur répond en 100 à 185 ms.
- Limites : addition de deux mesures séparées ; page de mesure sans le menu ; première requête à froid non retenue par la médiane (4,3 s relevées une fois).

## Limites connues

Non couverts automatiquement : concurrence réelle à plusieurs processus (verrous), temps de réponse constant, rendu visuel et mise en page (aucun outil de test en navigateur : les mesures du menu et de C-43 ont été faites ponctuellement dans Chrome sans interface, `TECHNICAL_DEBT.md` DT-006), envoi SMTP réel.
