# 002 — Lots D et E (édition sur la frise, affectations, tableau des ressources) : conception technique

- Statut : **proposition appliquée** (consigne de l'utilisateur, session 007 : enchaîner D puis E, choix par défaut notés pour validation finale).
- Date : 2026-12-21 (session 007). Auteur : session principale.
- Sources : `002-planification.md` sections 14 et 15 (LD1 à LD14, LE1 à LE8, critères D-1 à D-18, E-1 à E-12) ; `002-lot-c-conception.md` (contrats §§ 3.2 et 3.3, demi-journées entières, `version`) ; ADR 0008, 0009, 0010, 0011.

## 1. Schéma

### Lot D

Aucune migration : la table `operations` du lot C a déjà `version` (§ 2.1 du lot C), les clés étrangères (OF en cascade, type en `RESTRICT`) et `CHECK (end_half_day > start_half_day)`.

Durée maximale G7 : `end - start <= 730` (LD3), contrôlée par l'application (constante `Operation::MAX_HALF_DAYS = 730`).

### Lot E

Deux tables pivots, migrations versionnées :

| Table | Colonnes | Contraintes |
|---|---|---|
| `operation_person` | `operation_id`, `person_id` | PK (`operation_id`, `person_id`) ; FK `operation_id` → `operations` **ON DELETE CASCADE** (LE7) ; FK `person_id` → `people` **ON DELETE RESTRICT** (filet de LE5) ; index `person_id` |
| `machine_operation` | `machine_id`, `operation_id` | PK (`operation_id`, `machine_id`) ; FK `operation_id` **CASCADE** ; FK `machine_id` **RESTRICT** ; index `machine_id` |

Pas d'horodatage dans les pivots. `DeletePerson` et `DeleteMachine` (lot A) : sous verrou, `EXISTS` sur le pivot → refus métier (exception rendue en message flash comme les autres refus du paramétrage) ; filet : `QueryException` de contrainte traduite en même refus.

## 2. Contrat — lecture de la fenêtre (extension compatible du § 3.2 du lot C)

`GET /planning/window` et `/planning/window/refresh` : mêmes paramètres. Changements :

- `operation_types` : **tous les types actifs** (palette, LD1) **plus** les types archivés référencés par les opérations renvoyées ; triés par `name` ; champ `archived` inchangé.
- Chaque opération gagne `version` (lot D) et `people`, `machines` : listes d'identifiants triées (lot E), puis `comment` : texte brut ou `null` (section 16 de `002-planification.md`, LG1).
- Nouvelles clés (lot E) : `people: [{ id, last_name, first_name }]` triées par `last_name, first_name, id` ; `machines: [{ id, name, description }]` triées par `name, id`. Toutes les ressources, affectées ou non (LE3).

```json
{ "id": 5, "manufacturing_order_id": 12, "operation_type_id": 2, "start": 19350, "end": 19360,
  "comment": null, "version": 1, "people": [3, 7], "machines": [2] }
```

Requêtes : affectations chargées en deux requêtes (`whereIn operation_id`), sans N+1.

## 3. Contrat — actions sur les opérations

JSON, CSRF par axios, limiteur **`planning-operation-writes` : 300 par minute et par utilisateur** (LD10), clé distincte des trois autres.

| Action | Méthode et URL (nom) | Corps | Succès |
|---|---|---|---|
| Créer | `POST /planning/operations` (`planning.operations.store`) | `{ manufacturing_order_id, operation_type_id, start }` | 201 `{ operation }` ; `end = start + 1` (E8) |
| Modifier | `PUT /planning/operations/{operation}` (`planning.operations.update`) | `{ start, end, version }` ; lot E : `people: [ids]`, `machines: [ids]` facultatifs (absents = inchangés) ; `comment` facultatif (absent = inchangé, vide = retiré ; LG1) | 200 `{ operation }` |
| Supprimer | `DELETE /planning/operations/{operation}` (`planning.operations.destroy`) | `{ version }` | 200 `{ deleted: true }` |

Validation (Form Requests) : `start`, `end` entiers dans [−1 000 000, 1 000 000] ; `end > start` ; `end - start <= 730` ; `operation_type_id` existant et **non archivé** (création seule) ; `manufacturing_order_id` entier ; `people.*` et `machines.*` entiers distincts, existants. Messages en français (attributs « début », « fin », « type d'opération », « personnes », « machines »).

Concurrence : l'action relit l'opération `lockForUpdate()`, compare `version`, écrit, incrémente `version` **si** `start`, `end` ou les affectations changent, journalise, dans une transaction. Sans changement : succès sans incrément ni journal. La version de l'OF n'est jamais touchée (D-11).

Erreurs :

| Code | Corps | Cas |
|---|---|---|
| 422 | format Laravel, clés `start`, `end`, `operation_type_id`, `people`, `machines` | validation |
| 404 | `{ message: "Cette opération n'existe plus.", code: "missing" }` | opération supprimée (liaison de route ou sous verrou) |
| 404 | `{ message: "Cet OF n'existe plus.", code: "missing" }` | création sur un OF supprimé (C-27) |
| 409 | `{ message: "Cette opération a été modifiée par un autre utilisateur.", code: "stale", operation }` | version dépassée (LD8) |
| 429, 401, 419 | comme au lot C | |

Classes : `App\Actions\Planning\{CreateOperation, UpdateOperation, DeleteOperation}` ; exceptions `OperationMissing`, `OperationStale` (avec `render()`) ; `App\Http\Requests\Planning\{StoreOperationRequest, UpdateOperationRequest}` (+ `VersionRequest` réutilisée) ; `App\Http\Controllers\Planning\OperationController` ; `OperationResource` étendue.

Journal (LD9, LE6) : `AuditEvent::OperationCreated = 'operation.created'`, `OperationUpdated = 'operation.updated'`, `OperationDeleted = 'operation.deleted'`, libellés « Opération créée / modifiée / supprimée ». Métadonnées scalaires : `manufacturing_order_number`, `operation_type`, `period` (libellé lisible « du lun. 21 déc. 2026 matin au mar. 22 déc. 2026 après-midi », via `HalfDay`), et pour une modification `old_period` / `new_period`, `assignments` = `changed` si une affectation a changé, `machines_added`, `machines_removed` (noms joints par « , ») ; aucune donnée sur les personnes (LE6 modifiée le 2026-12-22, qui remplace `people_added` et `people_removed`). Aucune clé contenant `code`.

## 4. Frontend

### 4.1 Mise en page (LD14, sous-lot D.0)

- La page de la frise occupe `100dvh` moins l'en-tête de l'application ; `body` ne défile pas sur cette page (classe posée par la vue Blade de la frise, pas de script en ligne).
- Structure verticale : barre d'outils (une ligne, deux au plus à 1024 px) → bande de palette (vide jusqu'au lot D.1, hauteur réservée) → cadre de la frise `flex: 1; min-height: 0; overflow: auto` (échelle `sticky` en haut, colonne des OF `sticky` à gauche ; au lot E le tableau des ressources est dans **ce même cadre**, sous les OF).
- Notifications : composant `PlanningToast.vue` (coin haut droit, `position: fixed`), succès effacé après 5 s, erreur jusqu'à fermeture (bouton « Fermer »), annonce par la région `aria-live` existante (succès) ou `role="alert"` (erreur).
- Design system : variante `.bouton-compact` (hauteur 36 px) et `.bouton-icone` (carré 36 px, `aria-label` + `title`) dans `app.css`, documentées dans `DESIGN_SYSTEM.md`.

### 4.2 Modules purs (Vitest)

| Module | Contenu |
|---|---|
| `gestures.js` | conversion abscisse → demi-journée (largeur de colonne), seuil de clic (4 px), calcul de la nouvelle période pour `create`, `move`, `resize-start`, `resize-end` avec bornes (minimum 1, maximum 730, bord tiré limité à la période affichée) |
| `resources.js` (lot E) | regroupement des opérations par personne et par machine, empilement (réutilise `stacking.js`), détection de double affectation (chevauchement d'au moins une demi-journée, contigu exclu) |

### 4.3 Composants et composables

- Découpage de `PlanningApp.vue` (choix par défaut 20 de la session 006, appliqué) : composables `useRowOrdering.js` (ordre des lignes, glisser de ligne), `useOrderActions.js` (fenêtres et actions sur les OF), `useOperationEditing.js` (gestes et fenêtres d'opération), `useNotifications.js`. `PlanningApp.vue` garde l'état partagé et l'assemblage.
- `OperationPalette.vue` (LD1) : pastilles `pointerdown` → geste de création piloté par `useOperationEditing`.
- `OperationBar.vue` : devient focalisable (`tabindex="0"`, `role="button"`), poignées de bord (`pointerdown`), Entrée → fenêtre, Suppr → confirmation ; `touch-action: none` sur barres, poignées et pastilles.
- `OperationDialog.vue` : fenêtre « Opération » (début et fin : date + créneau ; lot E : étiquettes et liste déroulante filtrable, modèle combobox, `AssignmentList.vue`), conflit affiché comme `OrderDialog`.
- `AddOperationDialog.vue` (LD7).
- `ResourceTable.vue` (lot E) : sections Personnes / Machines, barres en lecture seule, repères de double affectation.

Retour visuel d'un geste : barre fantôme positionnée par variables CSS (CSSOM, CSP). Après relâchement : mise à jour optimiste, annulée en cas de refus.

## 5. Tests en navigateur (ADR 0011)

Playwright avec le Chrome installé (`channel: 'chrome'`), dossier `tests/e2e/`, commande `npm run test:e2e`. Serveur PHP intégré sur le port 8010 (dossier courant `public/`) avec la base dédiée **`planification_e2e`** (variables d'environnement `DB_DATABASE`, `DB_URL` vidée, `APP_ENV=local` ; jamais `--env=testing`). Le nom de la base est contrôlé avant toute migration ; `E2eSeeder` refuse toute base sans suffixe `_e2e` et tout environnement autre que local ou test ; il crée le compte de test et 30 OF de fond. Connexion réelle (mot de passe + TOTP calculé dans le test, secrets tirés au hasard à chaque exécution) ; la session enregistrée est supprimée en fin d'exécution. Base distincte de PHPUnit : les deux suites peuvent tourner en même temps.

## 6. Sous-lots

| Sous-lot | Contenu | Critères |
|---|---|---|
| D.0 | Refonte de la partie haute (LD14), notifications, variante de bouton, découpage de `PlanningApp.vue`, défaut « Traitement », Playwright | D-16 |
| D.1 | Backend complet du lot D ; palette, création par dépôt, étirement | D-1 à D-4, D-11 à D-13, D-17 |
| D.2 | Déplacement, fenêtre « Opération », suppression, « Ajouter une opération… », concurrence côté client, tablette | D-5 à D-10, D-14, D-15 |
| E.1 | Pivots, affectations (API, fenêtre), refus de suppression d'une ressource affectée, journal | E-1 à E-3, E-7 à E-9 |
| E.2 | Tableau des ressources, double affectation, volume | E-4 à E-6, E-10, E-11 |
