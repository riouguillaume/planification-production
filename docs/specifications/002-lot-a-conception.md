# 002 — Lot A (paramétrage) : conception technique

- Statut : **proposition, à valider** (étapes 5 à 7 de la méthode). Aucune migration ni aucun code écrits.
- Date : 2026-12-21 (session 005). Auteur : agent `database-architect`.
- Sources : `002-planification.md` (sections 2, 3, 8, 9, 9 bis, 10 — lot A validé), `docs/DATABASE.md`, `docs/ARCHITECTURE.md`, ADR 0005 à 0008, code de la branche `feat/planification-parametrage`.
- Schéma détaillé : `docs/DATABASE.md`, section « Planification — lot A (prévu) ».

## 1. Impacts sur l'existant

| Sujet | Constat dans le code | Impact du lot A |
|---|---|---|
| Navigation | `resources/views/layouts/app.blade.php` : entrées Accueil, Comptes et Journal (sous `@can`), Sécurité du compte | Ajouter une entrée « Paramétrage » **sans `@can`** (tous les rôles, A9). Sous-navigation types / personnes / machines : à arbitrer par `ui-ux-designer`. |
| Routes | `routes/web.php` : groupe `auth` ; le groupe `admin.*` exige `can:viewAny,User` **et** `password.confirm` | Nouvelles routes dans le groupe `auth`, **hors** du groupe `admin` (sinon un utilisateur serait refusé, contraire à A9). Préfixe `settings`, noms `settings.*` (convention anglaise des URI du projet). Pas de `password.confirm` : la spécification ne le demande pas. |
| Double authentification, compte actif | `EnforceTwoFactor` et `EnsureAccountIsActive` sont dans le groupe `web`, à refus par défaut (ADR 0007) | Rien à ajouter : les nouvelles routes sont protégées d'office ; ne **pas** les ajouter à `ALLOWED_WITHOUT_TWO_FACTOR`. A-1 se teste sans code supplémentaire. |
| Autorisation | `UserPolicy`, `AuditLogPolicy` ; l'ADR 0007 impose une Policy aux routes **d'administration** | **Pas de Policy** : tous les rôles ont tous les droits (A9, G1). Une Policy qui répond toujours « oui » n'ajouterait que du code. Le middleware `auth` (+ les deux middlewares globaux) suffit. A-2 se couvre par un test par rôle. Si une restriction par rôle apparaît un jour, la Policy sera ajoutée à ce moment. |
| Journal : codes | `App\Enums\AuditEvent` + `label()` en français | Ajouter les codes du § 3 et leurs libellés (A-26). |
| Journal : écriture | `AuditLogger::record(event, actor, target, metadata)` ; `target` est un **compte** (`target_user_id`) ; métadonnées **scalaires** ; clés contenant `password`, `token`, `secret`, **`code`** refusées | `target` = `null` pour le paramétrage. Métadonnées à plat (§ 3). Ne jamais nommer une clé `color_code` : elle serait refusée. Aucune modification de `audit_logs`. |
| Journal : page | `AuditLogController::index` sans filtre ; la vue affiche `clé : valeur` des métadonnées | Ajouter un **filtre par type d'événement** (A2, A-24) : paramètre `event` validé par `Rule::enum(AuditEvent::class)`, liste déroulante des `AuditEvent::cases()` avec `label()`, `withQueryString()` sur la pagination. Requête servie par l'index existant `audit_logs_event_created_at_index` (`(event, created_at)`, l'`id` étant inclus dans l'index secondaire InnoDB, le tri secondaire `id DESC` aussi). Colonne « Compte concerné » : afficher `metadata.label` quand `target_user_id` est nul (à décider côté interface). |
| Journal : purge | `AuditLog::prunable()` : `created_at < now()->subMonths(12)` sur **toutes** les entrées ; lancée par `app:daily-maintenance` (`model:prune`, ADR 0006) | **Déjà assurée**, sans filtre par événement : les entrées du paramétrage (y compris nom et prénom des personnes) sont purgées à 12 mois. A-25 demande seulement un test. |
| CSP stricte (ADR 0008) | Aucun style ni script en ligne ; confirmation par `data-confirm` géré dans `resources/js/app.js` | Couleur des types : **classes CSS** par clé de palette dans `resources/css/app.css` (pas d'attribut `style`). Confirmation des suppressions et archivages (QA8) : réutiliser `data-confirm`. |
| Langue | `lang/fr`, `lang/fr.json` | Libellés, attributs de validation (`name`, `color`, `last_name`, `first_name`, `description`) et messages en français (A-26). |

## 2. Schéma

Détail des colonnes, contraintes et index : `docs/DATABASE.md`. Résumé :

| Table | Colonnes métier | Contraintes |
|---|---|---|
| `operation_types` | `name VARCHAR(50)`, `color VARCHAR(20)`, `archived_at TIMESTAMP NULL` | `UNIQUE (name)` ; `CHECK` sur `color` (8 clés) |
| `people` | `last_name VARCHAR(100)`, `first_name VARCHAR(100)` | aucune unicité (homonymes, A4) |
| `machines` | `name VARCHAR(100)`, `description VARCHAR(255) NULL` | `UNIQUE (name)` |

Toutes : `id BIGINT UNSIGNED`, `created_at`, `updated_at`, InnoDB, `utf8mb4_unicode_ci` (collation de la connexion, non surchargée).

### 2.1 Unicité insensible à la casse, aux accents et aux espaces (A3, A4, A5, QA12 modifiée)

Vérifié en lecture seule sur MySQL 8.3.0 local (`SELECT ... COLLATE utf8mb4_unicode_ci`, collation `PAD SPACE`) :

| Comparaison | Résultat | Conséquence |
|---|---|---|
| `Percage` = `Perçage` ; `usinage` = `Usinage` ; `é` composé = `e` + accent combinant | égal | Casse, accents et forme Unicode couverts par l'index `UNIQUE` |
| `usinage` = `Usinage  ` (espaces de fin) ; espace insécable de fin | égal | Couvert par `PAD SPACE` |
| ` usinage` = `usinage` (espace de début) ; tabulation de fin | **différent** | **L'application doit retirer les espaces** avant enregistrement |
| `Straße` = `Strasse` ; `œ` = `oe` ; `ﬁ` = `fi` ; `ａ` (pleine chasse) = `a` ; `x¹` = `x1` ; espace de largeur nulle ignoré | égal | Faux doublons possibles : le refus est **plus strict** que la règle, jamais plus laxiste |
| `æ` ≠ `ae` ; `ł` ≠ `l` ; `ø` ≠ `o` | différent | Ces lettres restent distinctes de leur équivalent sans signe (rarissime dans des noms de machines ou de types) |
| Deux émojis différents (`😀` = `😁`) | **égal** | La collation (UCA 4.0.0) donne le même poids à tous les caractères hors plan de base : « Presse 😀 » et « Presse 😁 » seraient des doublons |

Retrait des espaces : le middleware global `TrimStrings` de Laravel applique déjà `Str::trim`, qui retire les espaces ASCII, l'espace insécable, les espaces de largeur nulle et autres caractères invisibles en début et en fin. Les actions métier ne recevant pas toujours une requête HTTP (données de test, commandes), elles appliquent aussi `Str::trim` elles-mêmes (une seule fonction de normalisation par entité).

**Recommandation** : garder `utf8mb4_unicode_ci` et l'index `UNIQUE` comme **source de vérité**, avec trim applicatif. C'est fiable pour la règle demandée (« comme la collation de la base », 9 bis) ; les écarts constatés (ß, ligatures, émojis) ne produisent que des refus en trop, sans doublon accepté. La validation applicative (`Rule::unique`) interroge la même colonne, donc la même collation : message et contrainte disent toujours la même chose. Ne pas passer à `utf8mb4_0900_ai_ci` (`NO PAD`, absente avant MySQL 8.0, version OVH inconnue, mélange de collations dans les jointures).

Longueurs (A6, QA12) : `VARCHAR(n)` compte des caractères ; la règle Laravel `max:n` aussi (`mb_strlen`). Un index `UNIQUE` sur `VARCHAR(100)` utf8mb4 occupe 400 octets, sous toutes les limites InnoDB.

Caractères (QA12) : refuser les caractères de contrôle (`not_regex:/\p{Cc}/u`), ce qui interdit aussi le retour à la ligne et la tabulation.

### 2.2 Couleur (E16 bis, A7 modifiée)

> Remplacé le 2026-12-24 par l'ADR 0016 (code « #RRGGBB »). Texte d'origine conservé.

- Colonne `color VARCHAR(20)` contenant une **clé de palette** stable en anglais : `blue`, `green`, `pink`, `sky_blue`, `yellow`, `purple`, `teal`, `gray` (DESIGN_SYSTEM § 7, dans cet ordre).
- Énumération PHP `App\Enums\OperationColor` (cast Eloquent) : `label()` en français, classe CSS associée. Code hexadécimal et couleur du texte vivent dans `app.css` (CSP : pas de style en ligne).
- Pourquoi une clé plutôt qu'un code hexadécimal : la palette est fermée ; une retouche de teinte (accessibilité) ne demande alors aucune migration de données, et une valeur hors palette est impossible.
- `CHECK (color IN (...))` en défense en profondeur, comme `users_role_check` (appliquée à partir de MySQL 8.0.16, à confirmer côté OVH). Ajouter une couleur demandera une migration qui remplace la contrainte : acceptable pour une palette fermée.
- **Aucune** contrainte d'unicité sur `color` (A7 modifiée : couleurs partagées, pas de limite de types actifs).

### 2.3 Archivage et « utilisé » (A3, E16, QA4, QA5)

- `archived_at TIMESTAMP NULL` : nul = actif. Rétablir = remettre à `NULL`. Pas de booléen (convention du projet).
- L'index `UNIQUE (name)` couvre actifs **et** archivés : A3 et QA3 sans index partiel (que MySQL n'a pas).
- Un type archivé reste modifiable (QA5) ; l'unicité s'applique pareil.
- Au lot A, aucune table ne référence `operation_types` : la suppression est **toujours réelle** (QA4). Pas de colonne ni de code « utilisé » anticipé.
- Lot D : `operations.operation_type_id` → `operation_types.id` **`ON DELETE RESTRICT`**. L'action de suppression vérifiera l'usage (`EXISTS`) sous verrou, archivera si utilisé, supprimera sinon ; la contrainte `RESTRICT` reste le filet de sécurité si une opération est créée au même moment (l'erreur de clé étrangère se traduit alors en archivage ou en message). Même logique au lot E pour les tables d'affectation (`person_id`, `machine_id` en `RESTRICT`, G3, E14 septies).

### 2.4 Modifications simultanées (G8, A8, QA9)

- **Le dernier enregistrement l'emporte** : pas de colonne de version, pas de contrôle de `updated_at` pour le paramétrage.
- Chaque action d'écriture : `DB::transaction`, relecture de la ligne par `lockForUpdate()`, contrôle, écriture, journal. Le verrou (une ligne, quelques millisecondes) garantit que les « anciennes valeurs » du journal sont bien celles remplacées, même si deux enregistrements arrivent ensemble.
- **Élément supprimé entre-temps (QA9)** : deux moments possibles, un seul message (« Cet élément n'existe plus. ») et retour à la liste :
  1. à la résolution de la route (liaison implicite) : `->missing(...)` sur les routes du paramétrage, au lieu de la page 404 ;
  2. entre la liaison et l'écriture : la relecture sous verrou ne trouve plus la ligne → exception métier dédiée, rendue en redirection vers la liste avec le message.
  Cela vaut pour modifier, supprimer et rétablir.
- **Course sur l'unicité** : deux créations simultanées du même nom passent toutes deux la validation ; l'index `UNIQUE` refuse la seconde (erreur 1062). L'action capture `UniqueConstraintViolationException` et la traduit en `ValidationException` sur `name`, comme `App\Actions\Accounts\CreateAccount` le fait pour l'e-mail. Pour QA3 (message « un type archivé porte ce nom et peut être rétabli »), la validation recherche le type en conflit pour choisir le message ; sur le chemin de l'exception, un message générique de doublon suffit.

## 3. Journal (A2, QA13, QA14, QA15)

> Modifié le 2026-12-22 (demande de l'utilisateur) : aucun nom de personne dans le journal. Pour `person.*`, `label` vaut « Personne n° <id> » et `person.updated` ne porte que `fields` (champs modifiés), sans anciennes ni nouvelles valeurs. Le reste de cette section vaut pour les types et les machines.

Nouveaux codes (`App\Enums\AuditEvent`, libellés français) :

| Code | Libellé proposé | Lot |
|---|---|---|
| `operation_type.created` / `.updated` / `.deleted` / `.restored` | Type d'opération créé / modifié / supprimé / rétabli | A |
| `operation_type.archived` | Type d'opération archivé | **D** (aucun chemin d'archivage au lot A, QA4 ; à déclarer avec A-12) |
| `person.created` / `.updated` / `.deleted` | Personne créée / modifiée / supprimée | A |
| `machine.created` / `.updated` / `.deleted` | Machine créée / modifiée / supprimée | A |

Entrée : `actor_id` = auteur, `target_user_id` = `NULL`, `ip_address`, `user_agent`, `created_at` (existants). Métadonnées **à plat** (contrat actuel de `AuditLogger` : valeurs scalaires) :

| Clé | Contenu |
|---|---|
| `id` | Identifiant de l'élément |
| `label` | Libellé de l'élément : nom du type ou de la machine ; « Nom Prénom » pour une personne. Libellé **après** l'opération (avant, pour une suppression) |
| `<champ>.old`, `<champ>.new` | Pour `*.updated` seulement, et **seulement les champs réellement modifiés** (`getDirty()` avant `save()`) : `name`, `color` (clé de palette), `last_name`, `first_name`, `description` |

- Écriture dans la **même transaction** que la modification : pas d'entrée sans modification, ni l'inverse.
- Aucune entrée pour une tentative refusée (QA14), ni pour un enregistrement sans changement réel (rien de modifié). *Ce dernier point est une lecture de QA13/QA14 : à confirmer (question O3).*
- Pas de secret : aucune donnée sensible dans ces entités.
- Données personnelles (QA15) : nom et prénom des personnes figurent dans `label` et `*.old/new`, conservés 12 mois puis purgés par la purge existante. Après suppression réelle d'une personne, ils subsistent dans le journal jusqu'à cette purge, et dans les sauvegardes selon leur rétention (inconnue côté OVH).

## 4. Structure de fichiers prévue

Pages serveur Blade (pas de Vue au lot A). Une responsabilité par fichier, sur le modèle du module comptes.

| Dossier | Fichiers |
|---|---|
| `database/migrations` | `create_operation_types_table`, `create_people_table`, `create_machines_table` (une par table, `down()` = suppression de la table) |
| `app/Enums` | `OperationColor` ; `AuditEvent` (codes ajoutés) |
| `app/Models` | `OperationType` (cast `color`, `archived_at`, portées `active()` / `archived()`), `Person` (table `people`, déduite par Eloquent), `Machine` |
| `database/factories` | `OperationTypeFactory` (état `archived()` pour A-11), `PersonFactory`, `MachineFactory` |
| `app/Actions/Settings` | `CreateOperationType`, `UpdateOperationType`, `DeleteOperationType`, `RestoreOperationType`, `CreatePerson`, `UpdatePerson`, `DeletePerson`, `CreateMachine`, `UpdateMachine`, `DeleteMachine` ; une exception métier « élément disparu » (QA9) |
| `app/Http/Requests/Settings` | `OperationTypeRequest`, `PersonRequest`, `MachineRequest` (une par entité, création et modification ; l'unicité ignore l'élément modifié) |
| `app/Http/Controllers/Settings` | `OperationTypeController`, `PersonController`, `MachineController` (ressource sans `show`) ; `OperationTypeRestorationController` (`store`, sur le modèle de `AccountDeactivationController`) |
| `resources/views/settings` | `operation-types/`, `people/`, `machines/` : `index`, `create`, `edit` |
| Existant modifié | `routes/web.php`, `layouts/app.blade.php`, `AuditLogController` et sa vue (filtre), `resources/css/app.css` (classes de couleur), `lang/fr*` |

Ordre des listes (QA10) : types actifs par nom, archivés à part ; personnes par nom puis prénom ; machines par nom. Volumes de quelques dizaines de lignes : pas d'index de tri dédié (l'index `UNIQUE (name)` sert déjà les machines et les types).

## 5. Sous-lots de développement

| Ordre | Sous-lot | Contenu | Critères |
|---|---|---|---|
| A.1 | Socle et types d'opérations | Migration `operation_types`, `OperationColor`, codes `operation_type.*` (sauf `archived`), entrée de navigation, routes `settings.*` avec `missing()`, CRUD + rétablissement, gestion QA9 et course d'unicité | A-1, A-2 (types), A-3 à A-11, A-21 (types), A-23 (types), A-26 (types) |
| A.2 | Personnes et machines | Migrations `people` et `machines`, codes `person.*` et `machine.*`, CRUD | A-2 (personnes, machines), A-13 à A-20, A-21, A-23, A-26 |
| A.3 | Journal | Filtre par type d'événement dans la page Journal, affichage du libellé de l'élément, test de purge | A-24, A-25, A-26 (libellés du journal), A-27 (bilan) |

Reportés : **A-12** au lot D (archivage d'un type utilisé), **A-22** au lot E (refus de suppression d'une ressource affectée).

## 6. ADR, risques et questions ouvertes

ADR : **aucun nécessaire**. Les choix suivent ADR 0005 (InnoDB, strict), 0007 (refus par défaut ; pas de Policy faute de restriction) et 0008 (CSP). La stratégie « dernier enregistrement l'emporte » est une décision métier (G8) consignée dans la spécification ; l'ADR sur la concurrence de la planification (verrouillage optimiste) reste à écrire pour les lots D et F.

Risques et limites :

- Faux doublons de la collation (ß/ss, ligatures, émojis) : refus inattendus mais sans perte d'intégrité ; à mentionner dans le message ou la documentation utilisateur si besoin.
- `CHECK` sur `color` sans effet avant MySQL 8.0.16 (version OVH toujours inconnue, Q9 de 001).
- Clés de métadonnées affichées brutes (`name.old : …`) dans la page Journal actuelle : A-26 ne vise que les libellés d'événement, mais l'affichage reste peu lisible ; à traiter par le frontend (traduction des clés connues).

Questions ouvertes (aucune tranchée ici) :

- **O1** — Le descriptif de machine est-il sur une seule ligne (champ texte) ou multiligne (zone de texte) ? QA12 dit « sur une seule ligne » pour les caractères autorisés, E14 ter parle d'un « petit champ libre ».
- **O2** — Rétablir un type **déjà actif** (rétabli entre-temps par un autre utilisateur) : sans effet silencieux, ou message ? Non couvert par QA9.
- **O3** — Un enregistrement sans aucun changement réel produit-il une entrée `*.updated` ? Proposition technique : non (rien n'est modifié), à confirmer.
- **O4** — Caractères de format invisibles au milieu d'un nom (espace de largeur nulle, marques de direction) : QA12 n'exclut que les caractères de contrôle. Les exclure aussi (`\p{Cf}`) éviterait des noms d'apparence trompeuse (la collation ignore déjà l'espace de largeur nulle dans la comparaison), mais refuserait certains émojis composés. Décision à prendre.
- **O5** — Libellé et forme de l'entrée de navigation (une entrée « Paramétrage » avec trois onglets, ou trois entrées) : non spécifié, relève de `ui-ux-designer`.

## Réponses aux questions ouvertes O1 à O5 (chef de projet, 2026-12-21)

Interprétations fondées sur les décisions validées, sans nouvelle règle métier :

- **O1** — Le descriptif de machine tient sur une seule ligne : QA12 (acceptée) vaut pour tous les champs du lot A (« tout caractère imprimable, sur une seule ligne »).
- **O2** — Rétablir un type déjà rétabli par quelqu'un d'autre : opération sans effet, réponse de succès, aucune entrée de journal (cohérent avec « le dernier enregistrement l'emporte » et QA14).
- **O3** — Un enregistrement sans aucun changement ne produit pas d'entrée de journal (QA13 : « anciennes et nouvelles valeurs des champs modifiés » ; QA14 : seules les modifications effectivement enregistrées sont journalisées).
- **O4** — Les caractères invisibles de mise en forme (catégories Unicode Cc et Cf, dont les espaces de largeur nulle) sont refusés : QA12 n'autorise que des caractères imprimables, sans caractère de contrôle.
- **O5** — Navigation : une entrée « Paramétrage » dans la barre du layout applicatif, visible par tous les utilisateurs connectés, avec trois pages (types d'opérations, personnes, machines), selon le design system.
