# 002 — Lot C (frise en consultation, gestion des OF, recherche) : conception technique

- Statut : **mise en œuvre** dans les sous-lots C.1 à C.6 (commits `d1b598d` à `39eb8a3`, branche `feat/planification-consultation`, 2026-12-21, session 006). Statut d'origine : « proposition, à valider ; aucune migration ni aucun code écrits ». Écarts constatés à la fin du lot : `@vue/test-utils` (§ 7) installé puis retiré (ADR 0010, note du 2026-12-21) ; réponse de lecture mesurée à 128 ko pour le jeu C-43, et non 60 ko (§ 3.2) ; adresse racine et page d'arrivée modifiées par LC15 (§ 1 : « Accueil inchangé » n'est plus vrai). Choix par défaut du § 9 : à valider (compte rendu de la session 006).
- Date : 2026-12-21 (session 006). Auteur : agent `software-architect`.
- Sources : `002-planification.md` (sections 2, 3, 8, 11 à 13 — lot C validé), `002-lot-a-conception.md`, ADR 0003, 0005 à 0009, code de la branche `feat/planification-consultation`, prototype P2 (branche jetable `spike/frise`).
- Consigne de l'utilisateur (session 006) : priorité à la frise visible à l'écran ; développement parallèle backend / frontend sur des fichiers strictement distincts. Le document est volontairement resserré sur l'utile.
- À vérifier par `database-architect` avant les migrations : les points marqués **[DBA]**.

## 1. Impacts sur l'existant

| Sujet | Constat dans le code | Impact du lot C |
|---|---|---|
| Navigation | `layouts/app.blade.php` : Accueil, Paramétrage, Comptes/Journal (`@can`) | Entrée « Planification » **sans `@can`** (C-39). Accueil inchangé. |
| Routes | `routes/web.php`, groupe `auth` ; `settings.*` hors groupe `admin` | Groupe `planning.*` (préfixe `/planning`) dans `auth`, hors `admin`, sans `password.confirm`. |
| TOTP, compte actif | `EnforceTwoFactor`, `EnsureAccountIsActive` dans le groupe `web`, avant `SubstituteBindings` (`bootstrap/app.php`) | Rien à ajouter : C-1 couvert d'office. Pour les requêtes JSON, le refus doit être un **401/403 JSON**, pas une redirection HTML : à vérifier dans les deux middlewares (`expectsJson()`), sinon le client reçoit une page de connexion en 200. |
| Autorisation | Pas de Policy pour le paramétrage (tous les rôles, A9) | Même choix (G1) : pas de Policy pour les OF. |
| Session et inactivité | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` ; l'inactivité est mesurée par Laravel sur `sessions.last_activity`, **réécrite à chaque requête** (le middleware `StartSession` enregistre la session à chaque réponse). « Rester connecté » : cookie de rappel 30 jours (`auth.guards.web.remember = 43200`, jeton renouvelé dans `User`) | Une actualisation toutes les 60 s **prolongerait la session indéfiniment** : contraire à G9 et C-30. Correction au § 3.4 (nouveau middleware `TrackUserActivity`). |
| Journal | `AuditEvent` + `label()` ; `AuditLogger::record()` ; métadonnées scalaires, clés contenant `code` refusées | Codes `manufacturing_order.created/updated/completed/reopened/deleted` et `operation_type.archived` (C-31, C-42). Aucun événement pour l'ordre des lignes (QC31). Le filtre de la page Journal existe déjà (lot A). |
| Paramétrage : suppression d'un type | `DeleteOperationType` supprime toujours (commentaire « archivage ajouté au lot D ») | **Modifié** (QC30, C-42) : sous verrou, `EXISTS` sur `operations` → archivage + `operation_type.archived`, sinon suppression. Filet : la clé étrangère `RESTRICT` ; une `QueryException` de contrainte se traduit en archivage. Message de retour du contrôleur distinct (« archivé » / « supprimé »). |
| Limites d'écritures | Limiteur `settings-writes` (`AppServiceProvider`, 60/min, `ThrottleRequestsException` en français) | Deux limiteurs de plus, **indépendants** (clés distinctes) : `planning-of-writes` 60/min, `planning-order-writes` 300/min (LC11, C-33). Lectures non limitées. |
| CSP (ADR 0008) | `style-src 'self'`, `script-src 'self'`, pas de `connect-src` en production (donc `default-src 'self'`) | Vue compilé au build (modèles des `.vue` précompilés, build « runtime » sans `eval`) : compatible. **Jamais** de modèle dans le DOM ni de `v-html`. Positions par variables CSS posées en CSSOM (`:style` objet, comme P2). Couleurs par classes. Les appels `fetch`/axios vers la même origine passent par `default-src 'self'`. Contrôle sur `npm run build` (ADR 0009). |
| Tailwind | `app.css` : `@source '../**/*.js'` et `*.blade.php`, **pas `*.vue`** | Ajouter `@source '../**/*.vue'`, sinon les classes utilisées dans les composants ne sont pas générées. |
| Vite | `vite.config.js` : entrées `app.css`, `app.js` ; pas de plugin Vue | Ajouter `@vitejs/plugin-vue` et l'entrée `resources/js/planning/main.js`. Les tests PHP qui rendent la page doivent appeler `$this->withoutVite()` (pas de manifeste en test). |
| CSRF | `resources/js/bootstrap.js` (axios, déjà en dépendance) ; cookie `XSRF-TOKEN` posé par Laravel | Le client utilise **axios**, qui renvoie le cookie `XSRF-TOKEN` dans l'en-tête `X-XSRF-TOKEN` : aucune balise ni script en ligne. Pas de nouvelle dépendance HTTP. |
| Langue | `lang/fr.json`, `lang/fr/*` | Attributs `number`, `description`, messages, libellés d'événements (C-34). |
| Purge | `AuditLog::prunable()` à 12 mois | Déjà assurée pour les nouveaux événements. |

## 2. Schéma proposé [DBA]

### 2.1 Tables

**`manufacturing_orders`** (modèle `ManufacturingOrder`) — nom anglais conforme aux autres tables ; « OF » reste le terme de l'interface.

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED | |
| `number` | VARCHAR(50), `UNIQUE` | G5, G6 ; unicité par la collation `utf8mb4_unicode_ci` comme au lot A (casse, accents, espaces de fin ; trim applicatif pour le début) |
| `description` | VARCHAR(255) NULL | G5 (facultative ; chaîne vide → `NULL`) |
| `completed_at` | TIMESTAMP NULL | nul = non terminé (convention du projet, pas de booléen) |
| `position` | BIGINT, index | ordre manuel commun (§ 2.3) |
| `version` | INT UNSIGNED, défaut 1 | concurrence optimiste G8 (§ 2.4) |
| `created_at`, `updated_at` | TIMESTAMP | |

**`operations`** (modèle `Operation`)

| Colonne | Type | Rôle |
|---|---|---|
| `id` | BIGINT UNSIGNED | |
| `manufacturing_order_id` | FK → `manufacturing_orders.id` **ON DELETE CASCADE** | C-17 : la base supprime les opérations avec l'OF |
| `operation_type_id` | FK → `operation_types.id` **ON DELETE RESTRICT** | QC30 : filet de l'archivage (prévu au lot A, § 2.3) |
| `start_half_day` | INT (signé) | première demi-journée occupée (§ 2.2) |
| `end_half_day` | INT (signé) | demi-journée **exclusive** de fin ; `CHECK (end_half_day > start_half_day)` |
| `version` | INT UNSIGNED, défaut 1 | E14 octies au lot D ; créée dès maintenant pour éviter une migration de plus |
| `created_at`, `updated_at` | TIMESTAMP | |

Index : `(start_half_day, end_half_day)` pour la requête de fenêtre (`start_half_day < :fin AND end_half_day > :debut`) ; l'index de la clé étrangère `manufacturing_order_id` est créé d'office. À 2 000 lignes, le choix d'index est secondaire ; [DBA] à confirmer par `EXPLAIN` sur le jeu de C-43.

La durée maximale G7 (« un an ») n'est pas contrôlée au lot C (aucune saisie d'opération) : sa traduction en demi-journées (730 ou 732 ?) est à fixer au lot D.

### 2.2 Demi-journées : date + créneau ou index entier

| | Date + créneau (`start_date`, `start_slot`, `end_date`, `end_slot`) | Index entier depuis une origine fixe |
|---|---|---|
| Lisibilité en base | Bonne | Faible (`19352`) : il faut une fonction de conversion |
| Requête de fenêtre | Comparaisons composites `(date, créneau)` sur deux colonnes, index moins direct | `start < fin AND end > début`, une colonne de chaque côté |
| Calculs (durée, empilement, déplacement) | Conversions partout | Soustraction d'entiers ; c'est le modèle de P2 |
| Fuseau, changement d'heure | Aucun (pas d'heure) | Aucun (pas d'heure) |

**Recommandation : index entier**, défini sans heure ni fuseau, conforme à QC5 :

- Origine : **lundi 3 janvier 2000, matin = 0**. `index = 2 × (nombre de jours entre l'origine et la date) + créneau` (0 matin, 1 après-midi). Index négatif admis (pas de borne, QC3).
- Une seule implémentation par côté, testée sur les mêmes exemples : `App\Support\HalfDay` (PHP, arithmétique de dates `CarbonImmutable` en UTC, jamais d'heure) et `resources/js/planning/time.js` (JS, `Date.UTC` et `Intl.DateTimeFormat` avec `timeZone: 'UTC'`, jamais de `Date` locale).
- **Correction du P2** : P2 calcule l'origine et les dates avec des `Date` locales et `Math.round` pour absorber les changements d'heure. Le lot C abandonne cette approche : le client ne calcule jamais « aujourd'hui » ; le **serveur** fournit l'index du jour courant à l'heure de Paris (`now('Europe/Paris')->toDateString()`), et le début de fenêtre par défaut (C-4, exemple du 4 janvier 2027 à 0 h 30).
- Pour la lecture humaine en base, `HalfDay` sert aux factories, au seeder et aux tests ; une vue SQL de lecture n'est pas utile à ce volume.

### 2.3 Ordre manuel (E2 quinquies, QC15, QC23, LC10)

| Option | Coût d'un déplacement | Concurrence | Complexité |
|---|---|---|---|
| Entiers contigus, renumérotation complète sous verrou | ~80 `UPDATE` | Simple (verrou) | Faible |
| **Entiers espacés** (pas de 1 024), renumérotation seulement quand l'écart est épuisé | 1 `UPDATE` en général | Simple (verrou) | Faible |
| Rang fractionnaire (chaînes « lexorank ») | 1 `UPDATE` | Comparaisons de chaînes dépendantes de la collation | Élevée, inutile à 80 lignes |

**Recommandation : entiers espacés, sous verrou.**

- Chaque écriture de l'ordre (déplacement, création, renumérotation, rétablissement du tri) s'exécute en transaction après `SELECT id, position FROM manufacturing_orders ORDER BY position, id FOR UPDATE` : les écritures d'ordre sont **sérialisées**, ce qui supprime les ex aequo de deux calculs de milieu simultanés. 80 lignes : coût négligeable.
- Déplacement : la requête désigne l'OF déplacé et **une ancre** (`anchor_id` + `placement` `before`/`after`), interprétée dans l'ordre enregistré au moment de l'action (QC23, C-25). Nouvelle position = milieu entier entre l'ancre et son voisin ; s'il n'y a plus d'écart, renumérotation complète (`k × 1 024`) dans la même transaction.
- « Monter » : ancre = ligne affichée précédente, `before`. « Descendre » : ligne affichée suivante, `after`. Glisser : ligne de dépôt. Les OF masqués (terminés, QC21) sont ainsi ignorés sans que le serveur ait à connaître le filtre.
- Création et renumérotation au sens de G6 (LC10) : `max(position) + 1 024` (fin de liste, QC15/QC16).
- Rétablir le tri (C-20, C-24) : tri naturel en PHP sur une clé `Str::lower(Str::ascii($number))` avec `strnatcmp`, départage par `id`, puis `k × 1 024`. Pas d'extension `intl` (`Collator`) : sa présence sur OVH n'est pas vérifiée.
- L'ordre ne modifie **pas** `version` (C-26 : un déplacement ne compte pas comme modification) et n'est pas journalisé (QC31).
- Cas non spécifié, **proposition la plus simple, à valider** : si l'ancre a été supprimée entre-temps, réponse 409 `order_changed`, message « La frise a changé : réessayez », rechargement. L'OF déplacé supprimé relève de C-27 (404).

### 2.4 Concurrence optimiste des OF (G8, QC25, LC8, C-26)

- `version` est incrémentée **uniquement** quand `number`, `description` ou `completed_at` changent. Pas de `updated_at` : précision à la seconde, et `updated_at` bouge aussi au déplacement.
- Toute écriture sur un OF (modifier, terminer, rouvrir, supprimer) envoie la `version` affichée ; l'action relit l'OF `lockForUpdate()`, compare, puis écrit et journalise dans la même transaction. Écart → 409 avec l'OF actuel (pour l'affichage côte à côte de C-26). Absent → 404 « Cet OF n'existe plus. ».
- Un enregistrement sans changement : succès, pas d'incrément ni de journal (O3 du lot A).
- Course sur l'unicité : `UniqueConstraintViolationException` → 422 sur `number` (comme au lot A).

## 3. Échanges client-serveur

### 3.1 Page

`GET /planning` (`planning.index`) → Blade `resources/views/planning/index.blade.php`, qui étend le layout, charge `@vite('resources/js/planning/main.js')` dans son contenu et pose :

```html
<div id="planning-app"
     data-window-url="/planning/window"
     data-refresh-url="/planning/window/refresh"
     data-orders-url="/planning/manufacturing-orders"
     data-order-reset-url="/planning/order/reset"
     data-login-url="/login"></div>
```

URLs générées par `route()`. Aucune donnée ni script en ligne (CSP). Le composant charge la fenêtre par `GET` au montage.

### 3.2 Contrat figé — lecture de la fenêtre (sous-lot C.1)

`GET /planning/window?start=<int>&completed=<0|1>` (`planning.window`) — action de l'utilisateur (compte comme activité).
`GET /planning/window/refresh?start=<int>&completed=<0|1>` (`planning.window.refresh`) — même réponse ; **actualisation automatique seulement** (ne compte pas comme activité, § 3.4).

- `start` facultatif ; absent → période du jour courant (Paris). Validation : entier (le multiple de 14 n'est plus exigé depuis le 2026-12-22), entre −1 000 000 et 1 000 000. Erreur → 422.
- `completed` : `1` inclut les opérations des OF terminés (filtre « Afficher les OF terminés »). Défaut `0`.
- Fenêtre : depuis le 2026-12-22, `view=day|week|month` (défaut `month`) et `start` = demi-journée quelconque ; la réponse couvre la période entière de la vue qui contient `start` (`App\Enums\PlanningView`, section 17 de `002-planification.md`). Auparavant : cinq, puis quatre semaines à partir d'un lundi.

Réponse 200 :

```json
{
  "window": { "start": 19352, "end": 19422, "today": 19356 },
  "generated_at": "2026-12-21T10:15:00+01:00",
  "operation_types": [
    { "id": 2, "name": "Usinage", "color": "blue", "archived": false }
  ],
  "manufacturing_orders": [
    { "id": 12, "number": "OF-12", "description": "Bride DN150 inox",
      "completed": false, "position": 4096, "version": 3, "operations_count": 5 }
  ],
  "operations": [
    { "id": 5, "manufacturing_order_id": 12, "operation_type_id": 2,
      "start": 19350, "end": 19360 }
  ]
}
```

- `window.today` : index du **matin** du jour courant à Paris (le client met en évidence la colonne du jour, sans repère de demi-journée, C-7).
- `manufacturing_orders` : **tous** les OF, terminés compris, triés par `position, id`. Les OF terminés servent au filtre et au message de C-49 sans requête de plus. `description` vaut `null` si vide. `operations_count` : total de l'OF (toutes dates), pour la confirmation de suppression (C-17).
- `operations` : celles qui **chevauchent** la fenêtre (`start < window.end AND end > window.start`), des OF non terminés, ou de tous les OF si `completed=1`. `start`/`end` réels (hors fenêtre possibles : le client tronque et pose le repère de débordement, C-10). `end` exclusif.
- `operation_types` : ceux référencés par `operations` (actifs ou archivés), nom et couleur **actuels** (QA6, C-8, C-42). `color` : clé de palette du lot A.
- Volume C-43 : ~160 OF + ~1 000 opérations ≈ 60 ko non compressé, une requête par table, sans N+1.

### 3.3 Contrat figé — actions (sous-lots C.2 et C.3)

Tout en JSON, `Accept: application/json`, CSRF par `X-XSRF-TOKEN` (axios). Représentation d'un OF : celle de § 3.2.

| Action | Méthode et URL (nom) | Corps | Succès |
|---|---|---|---|
| Créer | `POST /planning/manufacturing-orders` (`planning.orders.store`) | `{ number, description }` | 201 `{ manufacturing_order }` (en fin de liste) |
| Modifier | `PUT /planning/manufacturing-orders/{id}` (`planning.orders.update`) | `{ number, description, version }` | 200 `{ manufacturing_order }` |
| Terminer | `POST /planning/manufacturing-orders/{id}/completion` (`planning.orders.complete`) | `{ version }` | 200 `{ manufacturing_order }` |
| Rouvrir | `DELETE /planning/manufacturing-orders/{id}/completion` (`planning.orders.reopen`) | `{ version }` | 200 `{ manufacturing_order }` |
| Supprimer | `DELETE /planning/manufacturing-orders/{id}` (`planning.orders.destroy`) | `{ version }` | 200 `{ deleted_operations: 5 }` |
| Déplacer | `PUT /planning/manufacturing-orders/{id}/position` (`planning.orders.move`) | `{ anchor_id, placement: "before"\|"after" }` | 200 `{ manufacturing_orders: [ {id, position}, … ] }` (ordre complet à jour) |
| Rétablir le tri | `POST /planning/order/reset` (`planning.order.reset`) | `{}` | 200 `{ manufacturing_orders: [ {id, position}, … ] }` |

Limiteurs : `planning-of-writes` sur les cinq premières, `planning-order-writes` sur les deux dernières.

Erreurs (toutes avec `message` en français) :

| Code HTTP | Corps | Cas | Réaction du client |
|---|---|---|---|
| 422 | `{ message, errors: { number: [..], description: [..] } }` (format Laravel) | Validation, doublon | Erreurs sous les champs, fenêtre ouverte |
| 409 | `{ message, code: "stale", manufacturing_order }` | Version dépassée (C-26) | Fenêtre de saisie : saisie conservée à côté des nouvelles valeurs, `version` mise à jour pour la reprise. Action sans saisie : message, OF rechargé, rien de relancé (LC8) |
| 409 | `{ message, code: "order_changed" }` | Ancre disparue (§ 2.3) | Message, rechargement |
| 404 | `{ message: "Cet OF n'existe plus.", code: "missing" }` | OF supprimé entre-temps : à la liaison de route (`->missing()` renvoyant ce JSON) ou sous verrou (exception métier rendue en JSON) (C-27) | Message, rechargement de la frise |
| 429 | `{ message }` | Limite atteinte (C-33) | Message, rien d'enregistré |
| 401 / 419 | `{ message }` | Session expirée, jeton CSRF périmé (C-30) | Redirection vers `data-login-url?session=expired` ; la page de connexion affiche « Votre session a expiré » |

### 3.4 Inactivité de 2 heures (G9, QC28, C-30)

Constat (§ 1) : la session base de données est rafraîchie à chaque requête ; le sondage la maintiendrait en vie. Proposition :

- Nouveau middleware `TrackUserActivity`, ajouté au groupe `web` **après `StartSession` et avant l'authentification** [à vérifier par le backend : ordre de priorité, comme `bootstrap/app.php` le fait déjà pour deux middlewares].
- Il conserve en session `last_user_activity_at`. À chaque requête : si cette valeur est plus vieille que `config('session.lifetime')` minutes, il **invalide la session** (`$request->session()->invalidate()`) **sans** `Auth::logout()`. Ensuite :
  - sans « Rester connecté », le garde ne trouve plus d'utilisateur → 401 JSON (ou redirection HTML vers la connexion) ;
  - avec « Rester connecté », le garde reconnecte par le cookie de rappel, exactement comme à l'expiration naturelle d'aujourd'hui (événement de connexion « session prolongée » existant) : P7 bis respecté. Un `logout()` aurait au contraire supprimé le cookie de rappel.
- Il **met à jour** `last_user_activity_at` pour toute requête, **sauf** les routes passives, listées par nom dans le middleware : `planning.window.refresh` (et lot E : celle du tableau des ressources).
- L'expiration naturelle (`last_activity`) reste en place pour les sessions sans sondage.
- Le bouton « Actualiser maintenant » est une action de l'utilisateur : il appelle `planning.window`, pas la route passive.
- Le marqueur « passif » étant choisi par le client, un utilisateur pourrait prolonger sa propre session en trichant ; c'est sans enjeu (la mesure protège un poste laissé sans surveillance, pas contre l'utilisateur lui-même).

### 3.5 Actualisation de 60 s (G9, LC5)

Simple sondage `setTimeout` de 60 s côté client (compatible mutualisé : aucune connexion persistante, ni WebSocket ni SSE). Le minuteur est réarmé après chaque réponse (pas de recouvrement de requêtes). Différé si fenêtre ouverte, glisser en cours, saisie conservée (C-29, LC9). Échec réseau ou 5xx : message discret, nouvelle tentative au cycle suivant (C-38). Charge : ~1 requête/minute/utilisateur, légère.

## 4. Structure du code

### 4.1 Backend

| Dossier | Fichiers |
|---|---|
| `database/migrations` | `create_manufacturing_orders_table`, `create_operations_table` |
| `app/Models` | `ManufacturingOrder` (`completed_at` en date, portées `open()`, `completed()`, relation `operations`), `Operation` |
| `app/Support` | `HalfDay` (conversion index ↔ date + créneau, lundi courant à Paris) |
| `app/Actions/Planning` | `CreateManufacturingOrder`, `UpdateManufacturingOrder`, `CompleteManufacturingOrder`, `ReopenManufacturingOrder`, `DeleteManufacturingOrder`, `MoveManufacturingOrder`, `ResetManufacturingOrderSorting` ; service `App\Services\Planning\ManufacturingOrderPositions` (verrou, milieu, renumérotation, tri naturel) ; requête `App\Services\Planning\PlanningWindowQuery` (lecture de la fenêtre) |
| `app/Exceptions` | `ManufacturingOrderMissing` (404 JSON), `ManufacturingOrderStale` (409 JSON avec l'OF), `ManufacturingOrderOrderChanged` (409) — chacune avec `render()` |
| `app/Http/Requests/Planning` | `PlanningWindowRequest`, `ManufacturingOrderRequest` (création, modification), `VersionRequest`, `MoveManufacturingOrderRequest` |
| `app/Http/Controllers/Planning` | `PlanningController` (page), `PlanningWindowController` (lecture, utilisé par les deux routes), `ManufacturingOrderController` (`store`, `update`, `destroy`), `ManufacturingOrderCompletionController` (`store`, `destroy`), `ManufacturingOrderPositionController` (`update`), `ManufacturingOrderSortingController` (`store`) |
| `app/Http/Resources` | `ManufacturingOrderResource` (forme JSON unique de § 3.2) |
| `app/Http/Middleware` | `TrackUserActivity` |
| `app/Rules` | `UniqueManufacturingOrderNumber` (sur le modèle des règles du lot A) ; `SingleLinePrintableText` réutilisée |
| `database/factories` | `ManufacturingOrderFactory` (états `completed()`), `OperationFactory` |
| `database/seeders` | `PlanningDemoSeeder` (§ 5), `PlanningVolumeSeeder` (C-43) |

### 4.2 Frontend (`resources/js/planning/`)

Modules purs (sans Vue ni DOM, testés par Vitest) :

| Module | Contenu | Repris de P2 |
|---|---|---|
| `time.js` | index ↔ date (UTC), semaine ISO, libellés (« lun. 4 », « du 4 janv. 2027 au 7 févr. 2027 »), week-end | Réécrit (correction § 2.2) |
| `stacking.js` | pistes : tri `début ↑, fin ↓, id`, première piste libre, réutilisation à `fin == début` ; calcul sur les bornes **tronquées à la fenêtre** (QC9) ; troncature et indicateurs de débordement (C-10) | Algorithme de `lignesCalculees` extrait de `Frise.vue` |
| `ordering.js` | ancre et placement pour monter / descendre / dépôt à partir des lignes affichées ; application locale d'un ordre renvoyé | Logique de `deposerLigne` et du clavier, extraite |
| `search.js` | normalisation (NFD, retrait des diacritiques `\p{M}`, minuscules, retrait de tout ce qui n'est pas `\p{L}\p{N}`), découpage en mots, correspondance « chaque mot contenu dans numéro ou description » (C-44) | Nouveau |
| `api.js` | appels axios, traduction des codes d'erreur de § 3.3 en résultats typés | Remplace `serveur.js` (simulé) |
| `refresh.js` | minuteur réarmable, report pendant une fenêtre ou un glisser | Inspiré de `actualisation.js` |

Composants :

| Composant | Rôle |
|---|---|
| `PlanningApp.vue` | État (fenêtre, filtre, recherche), chargements, messages, région `aria-live` |
| `PlanningToolbar.vue` | Navigation, période en toutes lettres, filtre terminés, « Nouvel OF », « Rétablir le tri », actualisation (heure + bouton) |
| `PlanningSearch.vue` | Barre de recherche et bouton d'effacement (C.4) |
| `TimeScale.vue` | Semaines ISO, jours, M/A, week-end, jour courant |
| `OrderRow.vue` | Colonne fixe (numéro, description tronquée + `title`, mention « Terminé », actions, monter/descendre) et piste des barres |
| `OperationBar.vue` | Barre en lecture seule (classe de couleur, texte accessible, `title`, repères de débordement) ; ni clic ni Entrée (C-8, C-11) |
| `OrderDialog.vue`, `ConfirmDialog.vue` | Fenêtres (C.2) ; `<dialog>` natif |

Ce qu'on **ne reprend pas** du P2 : `Date` locales, palette de types et glisser-déposer des barres (lot D), `FenetreDetail` (lot E), `serveur.js` simulé.

CSS : `resources/css/planning.css` importé par `main.js` (grille, pistes, barres : positions par variables CSS `--debut`, `--duree`, `--piste`, `--nb-pistes` posées par `:style` objet) ; couleurs (remplacé le 2026-12-24 par l'ADR 0016) par classes `planning-color-<clé>` s'appuyant sur les variables `--color-operation-*` existantes de `app.css`. Colonne fixe par `position: sticky` (C-40).

## 5. Données de démonstration (LC12, C-41)

- `PlanningDemoSeeder` : première instruction, `if (! app()->environment('local', 'testing')) throw new RuntimeException('Données de démonstration interdites hors local et test.');`. Liste blanche plutôt que « pas production » : un environnement mal nommé (`prod`, `staging`) est refusé aussi.
- Non appelé par `DatabaseSeeder` : lancement explicite `php artisan db:seed --class=PlanningDemoSeeder`.
- Contenu (QC12) relatif à la semaine courante : OF terminés et non terminés, OF sans opération, chevauchements sur trois niveaux, débordements gauche, droite et des deux côtés, « OF-2 », « OF-10 », « of-3 », une description accentuée et une longue ; positions par tri naturel. Utilise les types d'opérations existants ou en crée (jamais de suppression de données existantes).
- `PlanningVolumeSeeder` (C-43) : même garde ; 80 OF ouverts (8 sans opération), ~15 opérations par OF dans la fenêtre, 80 OF terminés à 10 opérations.
- Test C-41 : environnement forcé à `production` → exception, zéro ligne créée.

## 6. Sous-lots et répartition des fichiers

Règle : un fichier n'appartient qu'à un agent par sous-lot. Le backend démarre C.2 pendant que le frontend termine C.1. Contrat : §§ 3.2 et 3.3, figés ; toute modification passe par la session principale.

### C.1 — Frise en consultation — **jalon « frise visible à l'écran »**

Contenu : schéma, modèles, démonstration, lecture de la fenêtre, page, menu, installation de Vue et de Vitest, échelle de temps, navigation (précédente, suivante, aujourd'hui), lignes dans l'ordre enregistré, barres empilées et tronquées, filtre des OF terminés, colonne fixe.
Critères : C-1 (lecture), C-3 à C-12, C-19 (affichage), C-20 (ordre du seeder), C-37, C-39, C-40, C-41, C-35 (empilement).

- **Backend** : migrations, `ManufacturingOrder`, `Operation`, `HalfDay`, factories, `PlanningDemoSeeder`, `PlanningWindowQuery`, `PlanningWindowRequest`, `PlanningController`, `PlanningWindowController`, `ManufacturingOrderResource`, `routes/web.php`, `resources/views/planning/index.blade.php`, `resources/views/layouts/app.blade.php` (entrée de menu), `lang/fr*`, tests PHP.
- **Frontend** : `package.json`, `package-lock.json`, `vite.config.js`, `vitest.config.js`, `resources/css/app.css` (`@source` des `.vue`), `resources/css/planning.css`, `resources/js/planning/**` (`main.js`, `time.js`, `stacking.js`, `api.js`, `PlanningApp.vue`, `PlanningToolbar.vue`, `TimeScale.vue`, `OrderRow.vue`, `OperationBar.vue`), `tests/js/**`.
- Le frontend peut démarrer sur un JSON d'exemple conforme à § 3.2 (fichier dans `tests/js/fixtures/`).
- **Jalon** : atteint quand `npm run build` est fait, la page `/planning` affiche sous WampServer les données de `PlanningDemoSeeder` et que la console du navigateur ne montre aucune violation de CSP. La session principale prévient alors l'utilisateur.

### C.2 — Gestion des OF, concurrence, journal, archivage d'un type utilisé

Critères : C-2, C-13 à C-19, C-26, C-27, C-31, C-32, C-33 (OF), C-34, C-42.

- **Backend** : actions de création à suppression, exceptions, `ManufacturingOrderRequest`, `VersionRequest`, `UniqueManufacturingOrderNumber`, contrôleurs OF et terminaison, `AuditEvent` (+ libellés), `AppServiceProvider` (limiteur `planning-of-writes`), `DeleteOperationType` et `OperationTypeController` (message archivé), `ManufacturingOrderPositions` (fin de liste à la création et à la renumérotation), `routes/web.php`, `lang/fr*`, tests PHP.
- **Frontend** : `OrderDialog.vue`, `ConfirmDialog.vue`, actions dans `OrderRow.vue` et `PlanningToolbar.vue`, `api.js` (erreurs), `PlanningApp.vue`, tests JS.

### C.3 — Ordre manuel

Critères : C-21 à C-25, C-33 (déplacements), C-35 (réordonnancement).

- **Backend** : `MoveManufacturingOrder`, `ResetManufacturingOrderSorting`, `ManufacturingOrderPositions` (milieu, renumérotation, tri naturel), `MoveManufacturingOrderRequest`, contrôleurs de position et de tri, limiteur `planning-order-writes` (`AppServiceProvider`), `routes/web.php`, tests PHP.
- **Frontend** : `ordering.js`, glisser de ligne (Pointer Events) et boutons dans `OrderRow.vue`, focus conservé, tests JS.

### C.4 — Recherche (frontend seul)

Critères : C-44 à C-51. **Frontend** : `search.js`, `PlanningSearch.vue`, `PlanningApp.vue`, désactivation du réordonnancement, annonces `aria-live`, tests JS. Aucun fichier backend (les OF terminés sont déjà dans la réponse).

### C.5 — Actualisation et session

Critères : C-23, C-28 à C-30, C-38.

- **Backend** : `TrackUserActivity`, `bootstrap/app.php`, route `planning.window.refresh`, message « session expirée » sur la page de connexion (vue de connexion), tests PHP (C-30 avec et sans cookie de rappel, voyage dans le temps).
- **Frontend** : `refresh.js`, report pendant fenêtre et glisser, conservation de défilement et focus, gestion 401/419, tests JS.

### C.6 — Volume et bilan

Critères : C-43, C-36. **Backend** : `PlanningVolumeSeeder`. Mesure sur le poste de recette (à consigner avec ses conditions, à refaire sur OVH). Puis revue de code et de sécurité unique (consigne de l'utilisateur).

## 7. Dépendances npm (développement et build, rien n'est déployé côté serveur)

| Paquet | Rôle | Statut |
|---|---|---|
| `vue` ^3.5 | Frise (embarquée dans le build) | Prévu par ADR 0003 / 0009 |
| `@vitejs/plugin-vue` (version compatible Vite 7) | Compilation des `.vue` | Prévu par ADR 0009 |
| `vitest`, `jsdom`, `@vue/test-utils` | Tests JS | ADR 0010 |

Versions exactes et `npm audit` relevés à l'installation (C.1) et consignés dans `TECH_STACK.md` § 8 en fin de lot.

## 8. Risques et points à vérifier

- **[DBA]** Collation de `number`, index, `CHECK`, cascade : reprendre le lot A ; `CHECK` sans effet avant MySQL 8.0.16 (version OVH inconnue).
- **Session** : le comportement de § 3.4 avec « Rester connecté » repose sur la reconnexion par cookie de rappel de Laravel ; à couvrir par un test dans les deux cas avant d'être déclaré conforme.
- **Middlewares et JSON** : `EnsureAccountIsActive`, `EnforceTwoFactor` et `Authenticate` doivent répondre en JSON (401/403) aux requêtes `Accept: application/json` ; à tester (C-1).
- **Croissance** : `manufacturing_orders` renvoie tous les OF terminés ; sans archivage, la réponse grossit avec les années (≈ 80 octets par OF). Négligeable pendant plusieurs années ; à surveiller, sans action au lot C.
- **Node** : Vitest 5 exige Node ≥ 22.12 (ADR 0010) ; vérifier la version locale, sinon Vitest 4.
- **Performances C-43** : 1 000 barres rendues par Vue ; si le seuil de 1 s n'est pas tenu, première piste : `v-memo` par ligne et calcul d'empilement par ligne mis en cache, avant toute virtualisation.
- **Tablette** : le glisser de ligne au doigt est vérifié au lot D (13.2) ; les boutons monter / descendre suffisent au lot C.

## 9. Décisions prises par défaut (proposition la plus simple, à valider en fin de lot)

1. Ancre disparue pendant un déplacement : 409 « La frise a changé : réessayez » (§ 2.3).
2. Message de session expirée affiché sur la page de connexion via un paramètre d'URL (§ 3.3).
3. L'origine des demi-journées (3 janvier 2000) et la représentation entière (§ 2.2).
