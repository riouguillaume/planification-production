# Architecture logicielle

**Statut (2026-12-22) : authentification et paramétrage (lot A) dans `main`, recettes utilisateur en attente ; planification : lots C (frise en consultation, OF), D (édition), E (affectations) et refonte visuelle dans `main`, recettes utilisateur en attente.**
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
| `app/Models` | Modèles Eloquent | `User`, `AuditLog`, `OperationType`, `Person`, `Machine`, `ManufacturingOrder`, `Operation` |
| `app/Providers` | Fournisseurs de services | `AppServiceProvider` par défaut |
| `app/Actions/Accounts`, `app/Actions/Auth`, `app/Actions/Fortify` | Logique métier : une action par opération (créer, activer, désactiver, réactiver, changer de rôle, réinitialiser le TOTP, fermer les sessions, anonymiser…) | Réutilisées par les contrôleurs et les commandes |
| `app/Services` | Services transverses : `AuditLogger`, limiteurs (`LoginRateLimiter`, `TwoFactorAccountRateLimiter`), `InstallationAccess`, `DeferredNotifier` | |
| `app/Services/Altior` | Import des OF (spécification 003, ADR 0012) : `XlsxArchive` (contrôles du fichier), `XlsxSheetReader` (cellules), `AltiorExport` (lignes de l'export), `ManufacturingOrderImportPlan` (rapprochement avec les OF, sans écriture) | |
| `app/Services/Planning/PeopleSchedule*`, `resources/views/pdf`, `resources/pdf` | Planning des ressources humaines en PDF (002, section 20, ADR 0017) : lecture, composition dompdf, gabarit, logo et police | Le gabarit n'est jamais servi au navigateur |
| `app/Enums` | `Role`, `AuditEvent` | |
| `app/Policies` | `UserPolicy`, `AuditLogPolicy` (ADR 0007), `ManufacturingOrderPolicy` (import, 003-Q1) | |
| `app/Http/Middleware` | `SecurityHeaders` (global), `EnsureAccountIsActive`, `EnforceTwoFactor` (groupe web, refus par défaut) | |
| `app/Http/Responses` | Réponses Fortify propres au projet (connexion, mot de passe oublié et nouveau mot de passe à réponse unique) | |
| `app/Console/Commands` | `app:create-super-admin`, `app:reset-two-factor`, `app:anonymize-deactivated-accounts`, `app:daily-maintenance`, `app:purge-hr-entries` (non planifiée, LK12) | |
| `cron/daily.php` | Point d'entrée de la tâche planifiée OVH (ADR 0006) | Hors de `public/` |
| `lang/fr`, `lang/fr.json` | Traductions françaises écrites pour le projet | |
| `bootstrap/app.php` | Déclaration des routes, middlewares et gestion des exceptions | Point central de configuration depuis Laravel 11 |
| `config/` | Configuration, alimentée par `.env` | |
| `database/migrations` | Migrations versionnées | Seule voie de modification du schéma |
| `database/factories`, `database/seeders` | Données de test et d'amorçage | |
| `public/` | Seul dossier exposé par le serveur web | Racine du VirtualHost local et du site OVH |
| `resources/views` | Gabarits Blade | |
| `resources/css`, `resources/js` | Sources front (Tailwind CSS 4, Vite 7) | Compilées dans `public/build/` (non versionné) |
| `routes/web.php`, `routes/console.php` | Routes web et commandes | Pas de `routes/api.php` : les échanges JSON de la frise sont des routes web (session, CSRF), groupe `planning.*` |
| `storage/` | Fichiers déposés, journaux, caches, sessions compilées | Jamais exposé directement |
| `tests/Feature`, `tests/Unit` | Tests PHPUnit | Base `planification_test` |
| `tests/js` | Tests Vitest des modules et composants de la frise (ADR 0010) | `TESTING.md` |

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
- Accès concurrents : décrits dans `DATABASE.md` (sections « Planification — lot C » et « Planification — lots D et E »). Aucun ADR dédié : les conceptions des lots C, D et E en tiennent lieu.

## Authentification (branche `feat/authentification`)

- Fortify fournit la connexion, l'étape TOTP, la réinitialisation et le changement de mot de passe ; vues Blade, actions et réponses propres au projet (ADR 0004).
- Middlewares : `SecurityHeaders` sur toutes les réponses ; dans le groupe web, `EnsureAccountIsActive` puis `EnforceTwoFactor` (liste blanche de routes accessibles sans TOTP confirmé).
- Autorisations : Policies + groupe `admin.*` sous `can:viewAny`, et `password.confirm` sur ses seules routes d'écriture (ADR 0007, révisé le 2026-12-22).
- Règle des deux super administrateurs : verrou pessimiste (`lockForUpdate`) sous transaction.
- Envois d'e-mails synchrones, différés après la réponse ; tâches quotidiennes par `cron/daily.php` (ADR 0006). En production, envoi par Microsoft Graph (ADR 0013).
- Conception détaillée : `specifications/001-authentification-conception.md` ; recette : `specifications/001-authentification-recette.md`.

## Planification — paramétrage (lot A, branche `feat/planification-parametrage`)

- Tables `operation_types`, `people`, `machines` (`DATABASE.md`) ; unicité par index UNIQUE avec la collation `utf8mb4_unicode_ci` (casse, accents, espaces de fin) et retrait des espaces de début dans l'application.
- `app/Actions/Settings` : une action par opération ; `app/Rules` (`SingleLinePrintableText`, unicité des noms) ; `app/Enums/OperationColor` (20 teintes prédéfinies) et `app/Support/HexColor` (code « #RRGGBB », nom, texte noir ou blanc ; composant Blade `pastille-couleur`, sans style en ligne, ADR 0016). Formulaire : `partials/editor`, aperçu `partials/preview`, script `resources/js/type-color.js`.
- `app/Services/ChangedValues` (métadonnées anciennes/nouvelles valeurs) et `AuditMetadataFormatter` (affichage français du journal) ; traductions `lang/fr/audit.php`.
- `app/Exceptions/SettingsItemMissing` (élément supprimé entre-temps, non consignée comme erreur).
- Routes `settings.*` sous `auth` (tous les rôles), limiteur `settings-writes` (60 écritures/min/utilisateur).
- Frise des lots C à F : composant Vue 3 développé pour le projet (ADR 0009) ; prototype de départ sur la branche `spike/frise`.

## Planification — frise et OF (lot C, branche `feat/planification-consultation`)

Conception : `specifications/002-lot-c-conception.md` (contrats JSON §§ 3.2 et 3.3). Schéma : `DATABASE.md`, section « Planification — lot C ».

### Serveur

| Dossier | Contenu |
|---|---|
| `app/Support/HalfDay.php` | Conversion demi-journée ↔ date (index entier depuis le lundi 3 janvier 2000), lundi courant à l'heure de Paris |
| `app/Actions/Planning` | `CreateManufacturingOrder`, `UpdateManufacturingOrder`, `CompleteManufacturingOrder`, `ReopenManufacturingOrder`, `DeleteManufacturingOrder`, `MoveManufacturingOrder`, `ResetManufacturingOrderSorting` |
| `app/Services/Planning` | `PlanningWindowQuery` (lecture d'une fenêtre : jour, semaine ou mois, `App\Enums\PlanningView`), `ManufacturingOrderPositions` (ordre manuel, verrou, renumérotation, tri naturel), `LockedManufacturingOrder` (relecture sous verrou et contrôle de version) |
| `app/Exceptions` | `ManufacturingOrderMissing` (404 JSON), `ManufacturingOrderStale` (409 avec l'OF actuel), `ManufacturingOrderOrderChanged` (409, ancre disparue) |
| `app/Http/Requests/Planning` | `PlanningWindowRequest`, `ManufacturingOrderRequest`, `VersionRequest`, `MoveManufacturingOrderRequest` |
| `app/Http/Controllers/Planning` | `PlanningController` (page), `PlanningWindowController`, `ManufacturingOrderController`, `ManufacturingOrderCompletionController`, `ManufacturingOrderPositionController`, `ManufacturingOrderSortingController` |
| `app/Http/Resources` | `ManufacturingOrderResource`, `OperationResource`, `OperationTypeResource` (forme JSON unique) |
| `app/Rules/UniqueManufacturingOrderNumber.php` | Unicité du numéro (G6) ; `SingleLinePrintableText` réutilisée |
| `database/seeders` | `PlanningDemoSeeder`, `PlanningVolumeSeeder` (refusés hors `local` et `testing`) |

Routes (groupe `auth`, préfixe `/planning`, nom `planning.*`, tous les rôles, sans confirmation du mot de passe) :

| Méthode et adresse | Nom | Rôle | Limiteur |
|---|---|---|---|
| `GET /planning` | `planning.index` | Page Blade qui monte la frise | — |
| `GET /planning/window` | `planning.window` | Lecture d'une fenêtre (action de l'utilisateur) | — |
| `GET /planning/window/refresh` | `planning.window.refresh` | Même réponse, actualisation automatique : **route passive**, ne compte pas comme activité | — |
| `POST /planning/manufacturing-orders` | `planning.orders.store` | Créer un OF (en fin de liste) | `planning-of-writes` (60/min) |
| `PUT /planning/manufacturing-orders/{id}` | `planning.orders.update` | Modifier | idem |
| `DELETE /planning/manufacturing-orders/{id}` | `planning.orders.destroy` | Supprimer (avec ses opérations) | idem |
| `POST` / `DELETE /planning/manufacturing-orders/{id}/completion` | `planning.orders.complete` / `.reopen` | Terminer / rouvrir | idem |
| `PUT /planning/manufacturing-orders/{id}/position` | `planning.orders.move` | Déplacer par rapport à une ancre | `planning-order-writes` (300/min) |
| `POST /planning/order/reset` | `planning.order.reset` | Rétablir le tri par numéro | idem |
| `POST /planning/manufacturing-orders/import/preview` | `planning.orders.import.preview` | Aperçu d'un import Altior, sans écriture | administrateurs, `planning-imports`, 10/min |
| `POST /planning/manufacturing-orders/import` | `planning.orders.import` | Import confirmé : même fichier et empreinte de l'aperçu ; tous les OF verrouillés, rapprochement refait, 409 `import_changed` avec un nouvel aperçu s'il diffère ; tout ou rien (`ImportManufacturingOrders`) | idem |

L'adresse `/` (`home`) redirige un utilisateur connecté vers `/planning` (LC15) ; l'ancienne page d'accueil (`DashboardController`, `dashboard.blade.php`) est supprimée. Les trois limiteurs d'écriture (`settings-writes`, `planning-of-writes`, `planning-order-writes`) sont déclarés dans `AppServiceProvider`, chacun avec son compteur par utilisateur et un message de dépassement commun. Erreurs JSON en français : 422 (validation), 409 `stale` / `order_changed`, 404 `missing`, 429, 401 / 419.

### Inactivité : middleware `TrackUserActivity`

- Problème : le pilote de session `database` réécrit `last_activity` à chaque requête ; l'actualisation de 60 s maintiendrait la session indéfiniment (contraire à G9 et C-30).
- Le middleware tient en session `last_user_activity_at`, mis à jour à chaque requête sauf pour les routes passives (`TrackUserActivity::PASSIVE_ROUTES` : `planning.window.refresh`). Au-delà de `session.lifetime` minutes (120 par défaut) sans action, il invalide la session **sans** `Auth::logout()` : sans « Rester connecté », la requête devient anonyme (401 JSON ou renvoi vers la connexion) ; avec « Rester connecté », le garde reconnecte l'utilisateur par son cookie (entrée de journal « session prolongée »).
- Ordre des middlewares (`bootstrap/app.php`, vérifié par `tests/Feature/Auth/InactivityTest.php`) : `StartSession`, `ShareErrorsFromSession`, `PreventRequestForgery`, `TrackUserActivity`, `Authenticate`, …, `EnsureAccountIsActive`, `EnforceTwoFactor`, `SubstituteBindings`. Conséquence assumée : une écriture envoyée avec un jeton CSRF valide après expiration est exécutée si « Rester connecté » reconnecte l'utilisateur (l'expiration naturelle aurait répondu 419).

### Client (`resources/js/planning/`, Vue 3)

Point d'entrée `main.js`, monté sur `#planning-app` de `resources/views/planning/index.blade.php` (adresses passées en attributs `data-*`, aucun script en ligne, compatible avec la CSP de l'ADR 0008).

| Module pur (sans Vue, testé par Vitest) | Rôle |
|---|---|
| `time.js` | Demi-journées ↔ dates en UTC, mois, semaine ISO, libellés |
| `colors.js` | Couleur d'un type (« #RRGGBB »), texte noir ou blanc, variables CSS de `.couleur-type` (ADR 0016) ; aussi utilisé par le formulaire du paramétrage (`resources/js/type-color.js`) |
| `usePlanningView.js` | Vue choisie (jour, semaine, mois), mémorisée par utilisateur ; date gardée au changement de vue |
| `stacking.js` | Pistes d'empilement sur la fenêtre affichée, troncature et repères de débordement |
| `ordering.js` | Ancre et placement pour monter, descendre et déposer |
| `search.js` | Normalisation (casse, accents, ponctuation, espaces) et correspondance par mots |
| `refresh.js` | Minuteur de 60 s réarmé après chaque réponse, report pendant une fenêtre ou un glisser |
| `api.js` | Appels axios (jeton `X-XSRF-TOKEN`) et traduction des erreurs en résultats typés |

| Composant | Rôle |
|---|---|
| `PlanningApp.vue` | État (fenêtre, filtre, recherche, ordre), chargements, actions, messages et région `aria-live`. Découpé au lot D en composables (voir ci-dessous) |
| `PlanningToolbar.vue` | « Nouvel OF », navigation, période, filtre des OF terminés, « Rétablir le tri par numéro », zone d'actualisation |
| `PlanningSearch.vue` | Barre de recherche et bouton « Effacer la recherche » |
| `TimeScale.vue` | Échelle : semaines ISO, jours, M / A, week-ends, jour courant |
| `OrderRow.vue` | Colonne fixe de l'OF (numéro, description, « Terminé », poignée de glisser, monter / descendre, menu « ⋯ ») et piste des barres |
| `OperationBar.vue` | Barre d'opération, éditable depuis le lot D (gestes, clavier) |
| `ModalDialog.vue`, `OrderDialog.vue`, `ConfirmDialog.vue`, `FieldError.vue` | Fenêtres de saisie et de confirmation (`<dialog>` natif), erreurs sous les champs |

Ajouts des lots D et E (dans `main` depuis le 2026-12-22) :

| Fichier | Rôle |
|---|---|
| `gestures.js`, `resources.js` | Modules purs : calcul des gestes ; regroupement par ressource et double affectation |
| `useOrderActions.js`, `useRowOrdering.js`, `useNotifications.js`, `useDisclosureMenu.js` | Composables issus du découpage de `PlanningApp.vue` : fenêtres et actions des OF, ordre des lignes, notifications, menus |
| `useOrderSort.js` | Tri personnel des OF par numéro (D-20) |
| `ColumnResizer.vue`, `ResourceResizer.vue` | Poignées de la largeur de la colonne des OF (D-21) et de la hauteur du tableau des ressources (D-22) |
| `useResizeHandle.js`, `frameSizes.js` | Geste et clavier communs aux deux poignées ; bornes et valeur relue |
| `userPreferences.js` | Préférences d'affichage gardées dans le navigateur (`localStorage`, une clé par préférence et par utilisateur) : tri, vue, largeur de colonne et hauteur du tableau des ressources |
| `useTimelineGestures.js`, `useLocalItems.js` | Communs aux opérations et aux entrées RH : moteur des gestes (Pointer Events), qui reçoit un adaptateur par sorte d'élément (ADR 0018, révision) ; liste locale et enregistrements en cours |
| `useOperationEditing.js`, `useOperationData.js`, `useOperationGestures.js`, `useOperationDialogs.js` | Édition des opérations : assemblage, données locales, adaptateur des gestes, fenêtres |
| `edgeScroll.js`, `useWindowExtension.js`, `useEdgeFollowing.js` | Défilement aux bords pendant un geste, relié au geste en cours ; ajout temporaire des périodes voisines, puis retour à une seule période (D-23) |
| `GesturePalette.vue`, `GestureTip.vue`, `PlanningToast.vue` | Palette de pastilles à glisser (types d'opération, catégories RH), info-bulle d'un geste, notifications |
| `OperationDialog.vue`, `AddOperationDialog.vue`, `AssignmentList.vue` | Fenêtre « Opération », ajout au clavier, affectation (étiquettes et combobox) |
| `ResourceTable.vue`, `ResourceRow.vue`, `ResourceBar.vue`, `DoubleAssignmentMark.vue`, `DoubleAssignmentBadge.vue` | Tableau des ressources (opérations en consultation, entrées RH modifiables) ; double affectation : repère « ! », ou badge pour une personne, qui ouvre `ConflictsDialog.vue` |
| `useHrEntries.js`, `useHrEntryGestures.js`, `HrEntryBar.vue`, `HrEntryDialog.vue` | Entrées RH (section 21) : fenêtres et données locales, adaptateur des gestes, barre d'une entrée, saisie |
| `PeriodFields.vue` | Saisie d'une période, commune aux fenêtres « Opération » et « Entrée RH » |

Côté serveur : `App\Actions\Planning\{Create,Update,Delete}Operation`, `OperationController`, exceptions `OperationMissing`, `OperationStale` et `SettingsResourceAssigned`. Contrats : `specifications/002-lots-d-e-conception.md`.

**Entrées RH** (ADR 0018) : `POST /planning/hr-entries`, `PUT` et `DELETE /planning/hr-entries/{id}` (`planning.hr-entries.*`, limiteur `planning-hr-writes`, 60/min) ; `App\Actions\Planning\{Create,Update,Delete}HrEntry`, contrôles sous verrou dans `HrEntryGuard`, exceptions `HrEntryMissing` (404) et `HrEntryStale` (409). La fenêtre de la frise renvoie en plus `hr_entries` et `hr_categories`. Paramétrage : `settings.hr-categories.*`, vues `settings/color-labels/` et `ColorLabelRequest` communes avec les types d'opérations.

Styles : `resources/css/planning.css` (grille, pistes, positions par variables CSS). Menu principal : `resources/views/layouts/partials/navigation.blade.php` et `resources/js/navigation.js` (`DESIGN_SYSTEM.md`, « Menu principal »).
