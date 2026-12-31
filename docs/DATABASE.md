# Base de données

**Statut : schéma de l'authentification migré le 2026-12-21 (lot 1)** sur `planification_dev` et `planification_test` par les trois migrations `2026_12_21_10000x` (voir « Migrations écrites »). **Schéma du lot A de la planification (paramétrage) : migré le 2026-12-21** sur `planification_dev` (et recréé par les tests sur `planification_test`) par les trois migrations `2026_12_21_11000x` (section « Planification — lot A », conception `specifications/002-lot-a-conception.md`). **Schéma du lot C (OF et opérations) : migrations `2026_12_21_12000x` écrites et commitées le 2026-12-21**, dans `main` depuis le 2026-12-21 (section « Planification — lot C », conception `specifications/002-lot-c-conception.md`). Lots D et E : voir leur section ; lot F à concevoir.

Source fonctionnelle : `docs/specifications/001-authentification.md` (validée), `docs/decisions/0004-authentification.md` (Fortify), `docs/decisions/0005-configuration-mysql-locale.md` (InnoDB, strict).

## Règles

- MySQL, encodage `utf8mb4`.
- Clés primaires, clés étrangères et contraintes d'intégrité systématiques.
- Index justifiés par les requêtes réelles.
- Transactions pour toute opération touchant plusieurs tables.
- Toute modification du schéma passe par une migration versionnée.
- Aucune suppression destructive de données sans autorisation explicite.
- Gestion explicite des modifications simultanées de la planification (stratégie à décider par ADR).
- Une migration déjà exécutée sur une base (même de développement) n'est plus modifiée : on ajoute une nouvelle migration.

## Environnement constaté (lecture seule, 2026-12-21)

| Élément | Valeur |
|---|---|
| Serveur local | MySQL 8.3.0 (WampServer), `sql_mode` serveur vide, mais `strict => true` imposé par `config/database.php` |
| Moteur | InnoDB imposé par la connexion (`'engine' => 'InnoDB'`) |
| Jeu de caractères / collation | `utf8mb4` / `utf8mb4_unicode_ci` (insensible à la casse et aux accents) |
| Migrations exécutées sur `planification_dev` | `0001_01_01_000000_create_users_table`, `..._000001_create_cache_table`, `..._000002_create_jobs_table` (lot 1) |
| Lignes dans `users` | 0 |
| Pilotes | `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` (`.env.example`) |
| Fortify | Pas encore installé (absent de `composer.json`) |
| Production OVH | Version de MySQL inconnue (à relever à la création de la base, voir `HOSTING_OVH.md`), taille maximale probable 1 Go par base |

## Convention de nommage

- Tables : anglais, `snake_case`, au pluriel (`users`, `audit_logs`, `account_activation_tokens`). Cohérent avec Eloquent, qui déduit la table du nom du modèle.
- Colonnes : anglais, `snake_case`, au singulier. Les libellés français restent dans l'interface et les traductions.
- Clé primaire : `id`, `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`), sauf tables techniques de Laravel (`sessions`, `password_reset_tokens`, `cache`) qui gardent leur structure d'origine.
- Clé étrangère : `<entité au singulier>_id` (`user_id`), ou `<rôle>_id` / `<verbe>_by` quand une table référence plusieurs fois `users` (`actor_id`, `target_user_id`, `deactivated_by`).
- Dates d'événement : `<participe passé>_at`, `TIMESTAMP NULL` (`activated_at`, `deactivated_at`). Une valeur nulle signifie « pas encore arrivé ».
- Booléens : éviter quand une date porte la même information (une date nulle remplace `is_active`, et dit en plus quand).
- Noms de contraintes et d'index : ceux générés par Laravel (`<table>_<colonnes>_<type>`, par exemple `users_email_unique`, `users_role_deactivated_at_index`). Ne pas les nommer à la main sauf besoin.
- Valeurs codées (rôles, types d'événement) : chaînes courtes en anglais minuscule, stables, jamais traduites en base (`super_admin`, `user.deactivated`).
- Horodatages stockés en UTC (fuseau `UTC` de l'application) ; conversion à l'affichage.

## Schéma de l'authentification

Vue d'ensemble :

```
users ─┬─< sessions.user_id                 (pas de clé étrangère, structure Laravel)
       ├─< users.deactivated_by             (auto-référence)
       ├─< audit_logs.actor_id
       └─< audit_logs.target_user_id
users.email ··· password_reset_tokens.email   (lien logique, géré par le broker)
users.email ··· account_activation_tokens.email
```

### Table `users` (adaptée)

| Colonne | Type MySQL | Null | Défaut | Rôle |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | auto | Clé primaire |
| `last_name` | `VARCHAR(100)` | non | — | Nom (C9) |
| `first_name` | `VARCHAR(100)` | non | — | Prénom (C9) |
| `email` | `VARCHAR(255)` | non | — | Identifiant de connexion (P1), **unique** |
| `role` | `VARCHAR(20)` | non | aucun | `super_admin`, `admin` ou `user` (P12). Pas de valeur par défaut : la création exige un rôle (critère 22) |
| `password` | `VARCHAR(255)` | **oui** | `NULL` | Empreinte du mot de passe. Nulle tant que le compte n'est pas activé (P2) |
| `activated_at` | `TIMESTAMP` | oui | `NULL` | Date à laquelle l'utilisateur a choisi son mot de passe via le lien d'activation |
| `deactivated_at` | `TIMESTAMP` | oui | `NULL` | Date de désactivation (P9). Nulle = compte non désactivé |
| `deactivated_by` | `BIGINT UNSIGNED` | oui | `NULL` | Auteur de la désactivation, FK `users.id` |
| `anonymized_at` | `TIMESTAMP` | oui | `NULL` | Date d'anonymisation du nom, du prénom et de l'e-mail, 12 mois après la désactivation (décision Q3) ou immédiatement (ADR 0015). Nulle = non anonymisé |
| `two_factor_secret` | `TEXT` | oui | `NULL` | Secret TOTP, chiffré par Fortify (clé `APP_KEY`) |
| `two_factor_recovery_codes` | `TEXT` | oui | `NULL` | Codes de secours, liste JSON chiffrée par Fortify |
| `two_factor_confirmed_at` | `TIMESTAMP` | oui | `NULL` | Confirmation du TOTP par un premier code (P4). Nulle = accès limité à l'activation du TOTP (critère 2) |
| `remember_token` | `VARCHAR(100)` | oui | `NULL` | Jeton « Rester connecté » (P7 bis) |
| `remember_token_issued_at` | `TIMESTAMP` | oui | `NULL` | Date d'émission du jeton « Rester connecté » (D4, critère 25). Un jeton de plus de 30 jours, ou sans date, n'est plus reconnu par le serveur ; un nouveau jeton est émis à la connexion suivante avec « Rester connecté ». Ajoutée au lot 5 bis |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | `NULL` | Horodatages Eloquent |

Contraintes et index :

| Élément | Définition | Justification |
|---|---|---|
| `users_email_unique` | `UNIQUE (email)` | Unicité exigée (critère 22). Avec `utf8mb4_unicode_ci`, `Jean@X.fr` et `jean@x.fr` sont considérés égaux : c'est voulu. L'application enregistre l'adresse en minuscules pour l'affichage et la cohérence avec la clé de limitation de Fortify. |
| `users_role_deactivated_at_index` | `INDEX (role, deactivated_at)` | Comptage et verrouillage des super administrateurs actifs (critère 20), liste des comptes par rôle. Sert aussi à limiter la portée des verrous (voir Concurrence). |
| `users_deactivated_by_foreign` | `FOREIGN KEY (deactivated_by) REFERENCES users(id) ON DELETE RESTRICT` | Seul un compte sans historique se supprime (P9 révisée, ADR 0015) ; `RESTRICT` empêche qu'une suppression accidentelle efface la trace de l'auteur. |
| `users_role_check` | `CHECK (role IN ('super_admin','admin','user'))` | Défense en profondeur en plus de l'énumération PHP. **Appliquée par MySQL à partir de 8.0.16 seulement** (ignorée silencieusement avant) : à confirmer avec la version OVH. Ajoutée par `DB::statement`, Laravel n'ayant pas de méthode dédiée. |

Choix expliqués :

- **`role` en `VARCHAR` plutôt qu'`ENUM`** : ajouter un rôle à un `ENUM` MySQL impose un `ALTER TABLE` qui réécrit la colonne ; une chaîne courte avec une énumération PHP (`App\Enums\Role`, cast Eloquent) et une contrainte `CHECK` donne la même garantie, plus simple à faire évoluer. Une table `roles` séparée serait surdimensionnée pour trois valeurs fixes sans attributs.
- **Mot de passe nullable** : plutôt que de stocker un mot de passe aléatoire inconnu, `NULL` dit explicitement « pas encore activé ». Le vérificateur de mots de passe de Laravel répond « faux » sur une empreinte nulle ou vide : aucune connexion n'est possible avec un compte non activé. À couvrir par un test.
- **`activated_at` remplace `email_verified_at`** : l'activation par lien prouve déjà la possession de l'adresse ; le mécanisme `MustVerifyEmail` de Laravel n'est pas utilisé. Garder les deux colonnes créerait deux sources de vérité.
- **Pas de booléen `is_active`** : un compte est actif si `deactivated_at IS NULL`. Un booléen en plus pourrait contredire la date.
- **Pas de colonne « créé par »** : la spécification ne la demande pas ; l'auteur de la création est tracé dans le journal (`user.created`, `actor_id`). Voir questions ouvertes.
- **Colonnes Fortify** : ce sont celles de la migration fournie par Fortify (`add_two_factor_columns_to_users_table`). Les inclure dans notre migration et **ne pas publier** celle de Fortify, pour éviter un doublon. À vérifier à l'installation du paquet. Réinitialiser la double authentification d'un compte (P5) revient à remettre ces trois colonnes à `NULL`.

Définitions dérivées (à utiliser partout, dans une portée Eloquent unique) :

| État | Condition |
|---|---|
| En attente d'activation | `activated_at IS NULL AND deactivated_at IS NULL` |
| Actif | `deactivated_at IS NULL` (voir question ouverte Q1 sur les comptes non activés) |
| Désactivé | `deactivated_at IS NOT NULL` |
| Double authentification à configurer | `two_factor_confirmed_at IS NULL` |

### Jetons d'activation : table dédiée `account_activation_tokens`, second broker

Structure identique à `password_reset_tokens` :

| Colonne | Type | Null | Rôle |
|---|---|---|---|
| `email` | `VARCHAR(255)` | non | **Clé primaire** : un seul jeton par adresse |
| `token` | `VARCHAR(255)` | non | Empreinte du jeton (le jeton en clair n'existe que dans l'e-mail) |
| `created_at` | `TIMESTAMP` | oui | Départ du délai de 72 heures |

Configuration (`config/auth.php`, hors périmètre de cet agent) : un second broker `activations` (provider `users`, table `account_activation_tokens`, `expire` = 4320 minutes), à côté du broker `users` existant (table `password_reset_tokens`, `expire` = 60 minutes, C3).

Pourquoi ce choix :

- **Réutiliser le mécanisme des brokers Laravel** donne sans code propre au projet les garanties du critère 15 : jeton haché en base, expiration contrôlée, usage unique (le jeton est supprimé après usage), et **un nouvel envoi supprime le jeton précédent** (la clé primaire `email` n'en autorise qu'un, le dépôt supprime l'existant avant d'insérer).
- **Table dédiée plutôt que partage de `password_reset_tokens`** : avec une seule table, la clé primaire `email` ferait qu'un lien « mot de passe oublié » écraserait le lien d'activation (et inversement), et un jeton émis par un broker serait accepté par l'autre avec l'autre durée de validité (un jeton de réinitialisation deviendrait valable 72 heures). Deux tables séparent les durées et les usages.
- **Pas de table maison** : elle obligerait à réécrire hachage, expiration et usage unique, sans bénéfice.

Points à connaître :

- Pas de clé étrangère vers `users` : le broker travaille sur l'adresse e-mail, comme pour `password_reset_tokens`. Si un jour l'adresse d'un compte peut changer (non prévu par la spécification), les jetons en cours seraient à supprimer.
- Le paramètre `throttle` du broker (60 secondes par défaut) refuse un nouvel envoi dans la minute qui suit le précédent : à garder ou à mettre à 0, et à traduire dans l'écran de renvoi.
- Les jetons expirés ne sont pas supprimés automatiquement : planifier `auth:clear-resets` pour chacun des deux brokers (données personnelles inutiles).
- La désactivation d'un compte doit supprimer ses jetons en cours (activation et réinitialisation), dans la même transaction.

### Table `password_reset_tokens` (inchangée)

Structure Laravel par défaut, utilisée par le broker `users` pour « mot de passe oublié » (60 minutes, usage unique, C3 et critère 16). Voir question ouverte Q2 sur son usage par un compte non activé ou désactivé.

### Table `sessions` (inchangée)

Structure Laravel par défaut, vérifiée sur `planification_dev` : `user_id BIGINT UNSIGNED NULL` avec l'index `sessions_user_id_index`, `last_activity` indexé.

Fermeture à distance (P7 bis, critère 6) : la colonne et son index suffisent, **à une condition** :

1. `DELETE FROM sessions WHERE user_id = ?` ferme les sessions en cours (requête servie par l'index) ;
2. **et** renouveler `users.remember_token` dans la même transaction. Sans cela, le cookie « Rester connecté » (valable 30 jours) recrée une session dès la requête suivante, sans mot de passe ni TOTP.

Le contrôle « compte désactivé » à chaque requête (middleware) complète ce mécanisme ; il relève du backend.

Pas de clé étrangère sur `sessions.user_id` : la table est écrite par Laravel à chaque requête, y compris pour les visiteurs non connectés (`user_id` nul), et les comptes ne sont jamais supprimés. Une clé étrangère n'apporterait rien et ajouterait un contrôle à chaque écriture de session.

Limite à connaître : `remember_token` est **unique par compte**. Renouveler ce jeton (fermeture à distance, et aussi déconnexion volontaire, Laravel le renouvelant à la déconnexion) invalide « Rester connecté » **sur tous les appareils** du compte. C'est acceptable pour la fermeture à distance ; pour la déconnexion volontaire sur un seul appareil, c'est un effet de bord à valider avec l'utilisateur (Q7).

### Table `audit_logs` (nouvelle, C8 et P10)

| Colonne | Type | Null | Rôle |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | Clé primaire |
| `event` | `VARCHAR(64)` | non | Code de l'événement (liste ci-dessous) |
| `actor_id` | `BIGINT UNSIGNED` | oui | Qui a agi, FK `users.id`. Nul pour un échec de connexion sur une adresse inconnue, la page d'installation ou une tâche système |
| `target_user_id` | `BIGINT UNSIGNED` | oui | Compte concerné, FK `users.id` |
| `ip_address` | `VARCHAR(45)` | oui | Adresse IPv4 ou IPv6 de la requête |
| `user_agent` | `VARCHAR(255)` | oui | Navigateur, **tronqué à 255 caractères** par l'application avant écriture (le mode strict refuserait une valeur plus longue) |
| `metadata` | `JSON` | oui | Détails sans secret, par exemple `{"from":"admin","to":"user"}` pour un changement de rôle |
| `created_at` | `TIMESTAMP` | non | Horodatage, `DEFAULT CURRENT_TIMESTAMP` |

Pas de colonne `updated_at` : le journal est en ajout seul. Le modèle Eloquent désactive `UPDATED_AT` et n'expose aucune modification.

Codes d'événement issus de P10 (seuls ceux-là sont exigés par la spécification) :

| Code | Événement P10 |
|---|---|
| `auth.login_succeeded` | Connexion réussie |
| `auth.login_failed` | Connexion échouée (mot de passe ou TOTP ; le motif peut aller dans `metadata.reason`) |
| `two_factor.enabled` | Activation (confirmation) du TOTP |
| `two_factor.reset` | Réinitialisation du TOTP par un administrateur |
| `user.created` | Création de compte |
| `user.deactivated` | Désactivation de compte |
| `user.role_changed` | Changement de rôle |

Codes ajoutés après les décisions Q4, R3, R5, R8 et Q8 (liste complète dans `App\Enums\AuditEvent`) : `user.activated`, `auth.password_reset`, `two_factor.recovery_code_used`, `user.sessions_closed` (R7, à distance ou ses propres autres sessions), `installation.completed`, `user.activation_link_resent`, `user.updated` (R3), `user.password_invalidated` (R5), `auth.password_changed` et `two_factor.recovery_codes_regenerated` (R8), `user.reactivated` (Q8), `auth.lockout` (blocage temporaire après trop d'échecs ; `metadata.reason` : `password` pour le formulaire de connexion, `two_factor` pour la limite compte + IP, `two_factor_account` pour la limite par compte seul de la décision D3). La reconnexion par « Rester connecté » (R9) utilise `auth.login_succeeded` avec `metadata.remembered = true`.

Interdit dans `metadata`, `user_agent` et tout champ du journal : mot de passe (même erroné), jeton d'activation ou de réinitialisation, secret ou code TOTP, code de secours, contenu de session, `remember_token`.

Index :

| Index | Requête servie |
|---|---|
| `INDEX (created_at)` | Consultation chronologique (tri décroissant, pagination) et purge `WHERE created_at < ?` |
| `INDEX (target_user_id, created_at)` | Historique d'un compte. Sert aussi d'index à la clé étrangère |
| `INDEX (actor_id, created_at)` | Actions d'un administrateur. Sert aussi d'index à la clé étrangère |
| `INDEX (event, created_at)` | Filtre par type (par exemple les échecs de connexion récents) |

Ces index correspondent aux filtres probables de l'écran de consultation (P12) ; l'écran n'étant pas encore spécifié, l'index `(event, created_at)` est à confirmer quand il le sera.

Clés étrangères : `actor_id` et `target_user_id` → `users.id`, `ON DELETE RESTRICT`. Avant de supprimer un compte sans historique, `AuditLog::detachAccount` remplace `target_user_id` par `metadata.label` (« Compte n° X ») : seule modification admise d'une entrée (ADR 0015).

Purge à 12 mois (C8, critère 21) : tâche planifiée qui supprime **par lots** (`DELETE ... WHERE created_at < :limite ORDER BY id LIMIT 1000`, répété jusqu'à 0 ligne), pour ne pas tenir de verrous longs ni gonfler le journal de transactions sur l'hébergement mutualisé. Elle passe par l'index `created_at`. C'est la seule suppression de données prévue par le schéma d'authentification (entrées RH : voir « Données personnelles »), autorisée par la spécification validée. Le déclenchement sans SSH (tâche planifiée OVH) relève de `devops-ovh`.

## Planification — lot A

**Statut : migré le 2026-12-21** (sous-lots A.1 et A.2, branche `feat/planification-parametrage`) sur `planification_dev` ; schéma conforme à la proposition ci-dessous. Production : code déployé depuis le 2026-12-23 (`PROJECT_STATUS.md`). Source fonctionnelle : `specifications/002-planification.md` (lot A validé : A1-A9, QA1-QA17, critères A-1 à A-27). Conception : `specifications/002-lot-a-conception.md`.

Vue d'ensemble (relations futures en pointillé, lots D et E) :

```
operation_types ───< operations.operation_type_id          (créée au lot C, ON DELETE RESTRICT)
users ─0..1 people.user_id     (lien facultatif et unique, ADR 0014, ON DELETE RESTRICT)
people          ···< affectations personnes.person_id      (lot E, ON DELETE RESTRICT)
machines        ···< affectations machines.machine_id      (lot E, ON DELETE RESTRICT)
users ─< audit_logs.actor_id   (auteur des modifications du paramétrage)
```

Les trois tables : InnoDB, `utf8mb4` / `utf8mb4_unicode_ci` (collation de la connexion, non surchargée par colonne), `id BIGINT UNSIGNED AUTO_INCREMENT`, `created_at` et `updated_at` `TIMESTAMP NULL` (Eloquent). Pas de colonne « créé par » : l'auteur est dans le journal.

### Table `operation_types`

| Colonne | Type MySQL | Null | Défaut | Rôle |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | auto | Clé primaire |
| `name` | `VARCHAR(50)` | non | — | Nom (A6), **unique**, actifs et archivés confondus (A3) |
| `color` | `VARCHAR(7)` | non | aucun | Code « #RRGGBB » en majuscules, teinte prédéfinie (`App\Enums\OperationColor`) ou non (ADR 0016 ; clé de palette avant le 2026-12-24) |
| `archived_at` | `TIMESTAMP` | oui | `NULL` | Date d'archivage (E16). Nulle = actif. Rétablir = remettre à `NULL` (A3) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | `NULL` | Horodatages Eloquent |

| Élément | Définition | Justification |
|---|---|---|
| `operation_types_name_unique` | `UNIQUE (name)` | A3, A5, QA12 modifiée. Sert aussi le tri par nom (QA10) |
| `operation_types_color_check` | `CHECK (REGEXP_LIKE(color, '^#[0-9A-F]{6}$', 'c'))` | Défense en profondeur, comme `users_role_check` (MySQL ≥ 8.0.16, `DB::statement`, MySQL seulement) |

Pas d'unicité ni d'index sur `color` : couleurs partagées autorisées, pas de limite de types actifs (A7 modifiée). Pas d'index sur `archived_at` : quelques dizaines de lignes.

### Table `people`

| Colonne | Type MySQL | Null | Rôle |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | Clé primaire |
| `user_id` | `BIGINT UNSIGNED` | oui | Compte lié (E14 bis révisée, ADR 0014). Nul : personne saisie à la main. `UNIQUE`, clé étrangère vers `users.id`, `ON DELETE RESTRICT` (P9) |
| `last_name` | `VARCHAR(100)` | non | Nom (E14 ter, A6, QA11) |
| `first_name` | `VARCHAR(100)` | non | Prénom (E14 ter, A6, QA11) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | Horodatages Eloquent |

Aucune contrainte d'unicité sur le nom : homonymes autorisés (A4). L'état « inactive » n'est pas une colonne : il se déduit du compte (`Person::isActive()`). Migrations du 2026-12-23 : colonne `user_id`, puis reprise des comptes existants, dont le retour arrière ne supprime personne. Pas d'index de tri (volume faible). Nom de table `people` : pluriel déduit par Eloquent du modèle `Person`.

### Table `machines`

| Colonne | Type MySQL | Null | Rôle |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | Clé primaire |
| `name` | `VARCHAR(100)` | non | Nom (A6), **unique** (A4) |
| `description` | `VARCHAR(255)` | oui | Descriptif libre facultatif (E14 ter, A6). Vide = `NULL` (middleware `ConvertEmptyStringsToNull`) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | Horodatages Eloquent |

Index : `machines_name_unique` (`UNIQUE (name)`), qui sert aussi le tri par nom (QA10).

### Unicité insensible à la casse, aux accents et aux espaces

Vérifié en lecture seule sur MySQL 8.3.0 local, collation `utf8mb4_unicode_ci` (`PAD SPACE`) :

- **Couverts par l'index `UNIQUE`** : casse, accents (`Percage` = `Perçage`), formes Unicode composée et décomposée, espaces de fin (y compris insécable).
- **Non couverts** : espaces de **début**, tabulation de fin. L'application retire les espaces de début et de fin (`Str::trim`, déjà appliqué par le middleware global `TrimStrings`, et répété dans les actions métier) et refuse les caractères de contrôle.
- **Équivalences surprenantes de la collation** (faux doublons, refus plus stricts que la règle, jamais de doublon accepté) : `ß` = `ss`, `œ` = `oe`, ligatures (`ﬁ` = `fi`), pleine chasse, exposants, espace de largeur nulle ignoré, et **tous les émojis égaux entre eux** (UCA 4.0.0). À l'inverse, `æ`, `ł`, `ø` restent distincts de `ae`, `l`, `o`.
- Conclusion : fiable pour la règle validée (« comme la collation de la base », QA12 modifiée). Ne pas changer de collation.

### Concurrence du paramétrage (G8, A8, QA9)

- **Dernier enregistrement l'emporte** : aucune colonne de version.
- Écriture = transaction + relecture de la ligne `FOR UPDATE` (une ligne, durée de quelques millisecondes) + écriture + entrée de journal. Le verrou rend exactes les « anciennes valeurs » journalisées.
- Ligne absente à la relecture ou à la liaison de route : refus « cet élément n'existe plus » (QA9), pas d'erreur 404 ni 500.
- Unicité : la contrainte `UNIQUE` tranche la course entre deux créations ou renommages simultanés (erreur 1062) ; l'application traduit `UniqueConstraintViolationException` en message de validation (même schéma que l'e-mail des comptes).
- Lots D et E : les clés étrangères `RESTRICT` vers ces tables empêcheront, en base, de supprimer un type utilisé ou une ressource affectée, même en cas de course avec une création d'opération ou d'affectation.

### Journal du paramétrage

Aucune modification de `audit_logs`. Codes prévus : `operation_type.created`, `.updated`, `.deleted`, `.restored` (lot A), `operation_type.archived` (avancé au lot C, QC30) ; `person.created`, `.updated`, `.deleted`, `.linked`, `.merged` (ADR 0014 ; fusion : `merged_into`, `moved_operations`) ; `machine.created`, `.updated`, `.deleted`. `target_user_id` nul ; `metadata` à plat : `id`, `label`, et pour une modification `<champ>.old` / `<champ>.new` des seuls champs modifiés. Filtre de la page Journal par `event` servi par l'index existant `(event, created_at)`. Purge à 12 mois : la purge existante (`AuditLog::prunable`, sans filtre d'événement) couvre ces entrées.

### Migrations écrites (lot A)

| Ordre | Fichier | `down()` |
|---|---|---|
| 1 | `2026_12_21_110000_create_operation_types_table.php` (index `operation_types_name_unique`, contrainte `operation_types_color_check`, MySQL seulement) | Suppression de la table |
| 2 | `2026_12_21_110001_create_people_table.php` | Suppression de la table |
| 3 | `2026_12_21_110002_create_machines_table.php` (index `machines_name_unique`) | Suppression de la table |

Créations de tables uniquement : aucune opération destructive sur des données existantes. Réversibilité vérifiée par `tests/Feature/Database/SettingsMigrationsTest.php` (retour arrière et rejeu, base de test). Contraintes vérifiées par les tests : refus d'une couleur hors palette par la base, refus par l'index `UNIQUE` des variantes de casse, d'accents et d'espaces de fin (`OperationTypeTest`, `MachineTest`).

Écarts de mise en œuvre par rapport à la conception : aucun sur le schéma. Côté application, le refus des caractères invisibles de mise en forme (`\p{Cf}`, réponse O4) et du texte non UTF-8 s'ajoute à celui des caractères de contrôle (règle `App\Rules\SingleLinePrintableText`) ; le retrait des espaces est appliqué par les modèles (mutateurs `Str::trim`) en plus du middleware `TrimStrings`.

## Planification — lot C

**Statut : migrations écrites et commitées le 2026-12-21** (sous-lot C.1, `d1b598d`), dans `main` depuis le 2026-12-21. Production : code déployé depuis le 2026-12-23 (`PROJECT_STATUS.md`). Source fonctionnelle : `specifications/002-planification.md` (sections 11 à 13 : LC1 à LC15, QC1 à QC43, critères C-1 à C-59). Conception : `specifications/002-lot-c-conception.md`, § 2.

Vue d'ensemble :

```
manufacturing_orders ─< operations.manufacturing_order_id   (ON DELETE CASCADE)
operation_types      ─< operations.operation_type_id        (ON DELETE RESTRICT)
users ─< audit_logs.actor_id   (auteur des modifications des OF)
```

### Table `manufacturing_orders` (modèle `ManufacturingOrder`)

| Colonne | Type MySQL | Null | Défaut | Rôle |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | auto | Clé primaire |
| `number` | `VARCHAR(50)` | non | — | Numéro d'OF (E1, G5), **unique**, OF terminés compris (E2 quater, G6) |
| `description` | `VARCHAR(255)` | oui | `NULL` | Description facultative (G5). Vide = `NULL` |
| `customer` | `VARCHAR(100)` | oui | `NULL` | Client facultatif (003, R6). Migration `2026_12_22_100000` |
| `delivery_date` | `DATE` | oui | `NULL` | Délai : date civile, sans heure ni fuseau, années 2000 à 2100 contrôlées par l'application (003, R4). Même migration |
| `completed_at` | `TIMESTAMP` | oui | `NULL` | Date de passage à terminé (E2 bis). Nulle = non terminé |
| `position` | `BIGINT` (signé) | non | — | Ordre manuel commun des lignes (E2 quinquies) : entiers espacés de 1 024 (`ManufacturingOrder::POSITION_STEP`) |
| `version` | `INT UNSIGNED` | non | 1 | Concurrence optimiste (G8) : incrémentée seulement quand `number`, `description`, `customer`, `delivery_date` ou `completed_at` changent ; un déplacement ne la modifie pas (C-26) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | `NULL` | Horodatages Eloquent |

| Élément | Définition | Justification |
|---|---|---|
| `manufacturing_orders_number_unique` | `UNIQUE (number)` | G6, C-15 : la collation `utf8mb4_unicode_ci` rend la comparaison insensible à la casse, aux accents et aux espaces de fin ; les espaces de début sont retirés par l'application. La ponctuation reste significative : « OF12 » et « OF-12 » peuvent coexister (QC37 modifiée, C-44) |
| `manufacturing_orders_position_index` | `INDEX (position)` | Lecture dans l'ordre d'affichage (`ORDER BY position, id`). Pas d'unicité : départage par `id` |
| `manufacturing_orders_version_check` | `CHECK (version >= 1)` | Défense en profondeur (MySQL ≥ 8.0.16, `DB::statement`, MySQL seulement) |

### Table `operations` (modèle `Operation`)

| Colonne | Type MySQL | Null | Défaut | Rôle |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | auto | Clé primaire |
| `manufacturing_order_id` | `BIGINT UNSIGNED` | non | — | OF porteur, FK `manufacturing_orders.id` **ON DELETE CASCADE** (C-17) |
| `operation_type_id` | `BIGINT UNSIGNED` | non | — | Type, FK `operation_types.id` **ON DELETE RESTRICT** (filet de l'archivage d'un type utilisé, C-42) |
| `start_half_day` | `INT` (signé) | non | — | Première demi-journée occupée |
| `end_half_day` | `INT` (signé) | non | — | Demi-journée qui suit la dernière (borne **exclusive**) |
| `comment` | `VARCHAR(500)` | oui | `NULL` | Commentaire libre, sur plusieurs lignes (LG1), en texte brut. Migration `2026_12_22_110000_add_comment_to_operations_table`, `down()` : suppression de la colonne et des commentaires |
| `version` | `INT UNSIGNED` | non | 1 | Concurrence optimiste des opérations (LD8, LE2, LG5) : incrémentée quand la période, les affectations ou le commentaire changent |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | `NULL` | Horodatages Eloquent |

| Élément | Définition | Justification |
|---|---|---|
| `operations_start_half_day_end_half_day_index` | `INDEX (start_half_day, end_half_day)` | Lecture d'une fenêtre : `start_half_day < fin AND end_half_day > début` |
| Index des deux clés étrangères | créés par Laravel | Jointures, cascade, contrôle `RESTRICT` |
| `operations_half_days_check` | `CHECK (end_half_day > start_half_day)` | Une opération dure au moins une demi-journée (MySQL ≥ 8.0.16, MySQL seulement) |
| `operations_version_check` | `CHECK (version >= 1)` | Idem |

La durée maximale d'une opération (G7, un an) est de 730 demi-journées (LD3), contrôlée par l'application (`Operation::MAX_HALF_DAYS`), pas par la base.

### Demi-journées en index entier

- Une demi-journée est un entier : **0 = matin du lundi 3 janvier 2000** ; `index = 2 × (jours écoulés depuis cette date) + créneau` (0 matin, 1 après-midi). Index négatifs admis (navigation sans borne, QC3). Un index est un lundi matin si et seulement s'il est multiple de 14.
- Aucune heure ni aucun fuseau dans la conversion : les changements d'heure sont sans effet (QC5, C-6). Seul « aujourd'hui » dépend du fuseau d'affichage (Paris, C-4), calculé par le serveur.
- Implémentations : `App\Support\HalfDay` (PHP) et `resources/js/planning/time.js` (JavaScript), testées sur les mêmes exemples (`tests/Unit/HalfDayTest.php`, `tests/js/time.test.js`).
- Inconvénient accepté : les valeurs ne sont pas lisibles en base sans conversion. Origine du 3 janvier 2000 : **choix par défaut à valider par l'utilisateur** (compte rendu de la session 006).

### Concurrence des OF et de l'ordre

- **OF (G8, QC25, LC8)** : toute écriture (modifier, terminer, rouvrir, supprimer) relit l'OF `FOR UPDATE` dans une transaction et compare la `version` envoyée par le client. Écart : 409 avec l'OF actuel ; OF absent : 404 « Cet OF n'existe plus. » ; doublon de numéro en course : la contrainte `UNIQUE` tranche, traduite en erreur de validation.
- **Ordre (G8, QC23)** : chaque écriture d'ordre (création, renumérotation, déplacement, rétablissement du tri) verrouille **toutes** les lignes de `manufacturing_orders` (`SELECT ... ORDER BY position, id FOR UPDATE`) : les écritures d'ordre sont sérialisées. Un déplacement désigne une ancre (`before` / `after`) dans l'ordre enregistré au moment de l'action ; la nouvelle position est le milieu entier entre l'ancre et son voisin, avec renumérotation complète (`k × 1 024`) quand l'écart est épuisé. Ancre disparue : 409 « La frise a changé : réessayez ».
- Transactions rejouées jusqu'à 3 fois en cas d'interblocage ; au-delà, erreur 500. Les actions ne prennent pas leurs verrous dans le même ordre (constat M4 de la revue, `TECHNICAL_DEBT.md` DT-008).
- Lecture de la fenêtre : huit requêtes au plus (OF, opérations, affectations des personnes et des machines, types, personnes, leurs comptes, machines) dans une même transaction en lecture, donc un même instantané InnoDB.

### Journal des OF

Aucune modification de `audit_logs`. Codes : `manufacturing_order.created`, `.updated`, `.completed`, `.reopened`, `.deleted` (libellés « OF créé », « OF modifié », « OF terminé », « OF rouvert », « OF supprimé ») et `operation_type.archived` (archivage d'un type utilisé, C-42). La suppression produit une seule entrée, avec le nombre d'opérations supprimées. **Aucune entrée** pour les déplacements de lignes ni le rétablissement du tri (QC31 modifiée).

### Données de démonstration et de volume

- `Database\Seeders\PlanningDemoSeeder` : 9 OF (« OF-2 », « OF-10 », « of-3 », « OF-4 » sans opération, « OF-12 », « OF-0125 », « OF-21 », et deux OF terminés « OF-7 » et « OF-8 »), opérations placées autour de la semaine courante. Refusé hors des environnements `local` et `testing` (liste blanche, LC12, C-41) et refusé si l'un de ses numéros existe déjà. Non appelé par `DatabaseSeeder`.
- `Database\Seeders\PlanningVolumeSeeder` (mesure C-43) : 80 OF ouverts `VOL-001` à `VOL-080` (dont 8 sans opération) et 80 OF terminés `VOL-101` à `VOL-180` ; même garde d'environnement ; refusé si des OF « VOL-… » existent. **Aucun moyen de retirer ce jeu prévu par l'application** autrement qu'en supprimant les OF un par un depuis la frise.

### Migrations écrites (lot C)

| Ordre | Fichier | `down()` |
|---|---|---|
| 1 | `2026_12_21_120000_create_manufacturing_orders_table.php` (index `UNIQUE` sur `number`, index sur `position`, contrainte `version`) | Suppression de la table |
| 2 | `2026_12_21_120001_create_operations_table.php` (clés étrangères `CASCADE` et `RESTRICT`, index de fenêtre, deux contraintes `CHECK`) | Suppression de la table |

Créations de tables uniquement. Réversibilité et contraintes vérifiées par `tests/Feature/Database/PlanningMigrationsTest.php` et `PlanningRollbackTest.php` (base de test).

### Volumétrie (lot C)

Volume indiqué par l'utilisateur : environ 30 OF ouverts, 80 au maximum (QC24). Tailles négligeables pour une base de 1 Go. La réponse de lecture de la fenêtre contient **tous** les OF, terminés compris : elle grossit avec les années (constat F1 du contrôle de sécurité, à décider, `SECURITY.md`).

Mesure C-43 (session 006, détail dans `TESTING.md`) : jeu `PlanningVolumeSeeder` chargé dans la base de test, dans une transaction annulée ; 160 OF dont 80 ouverts (8 sans opération), 1 080 opérations visibles (1 880 avec les OF terminés). Réponse JSON de la fenêtre : **128 ko** (202 ko avec les OF terminés), au lieu des 60 ko estimés par la conception. Temps serveur (requête et sérialisation, médiane sur 10 répétitions) : 343 ms avec Xdebug, 85 ms sans ; 555 ms et 131 ms avec les OF terminés.

## Planification — lots D et E

Lot D : aucune table ni migration (la table `operations` du lot C suffit). Lot E : deux tables pivots, sans horodatage.

| Table | Colonnes | Contraintes |
|---|---|---|
| `operation_person` | `operation_id`, `person_id` | Clé primaire (`operation_id`, `person_id`) ; FK `operation_id` **ON DELETE CASCADE** (LE7) ; FK `person_id` vers `people` **ON DELETE RESTRICT** (filet de LE5) ; index `person_id` |
| `machine_operation` | `machine_id`, `operation_id` | Clé primaire (`operation_id`, `machine_id`) ; FK `operation_id` **CASCADE** ; FK `machine_id` **RESTRICT** ; index `machine_id` |

- Migrations : `2026_12_21_130000_create_operation_person_table`, `2026_12_21_130001_create_machine_operation_table`, appliquées en développement (constaté le 2026-12-22).
- **Concurrence des opérations** : l'opération est relue `FOR UPDATE` et sa `version` comparée (409 avec l'opération actuelle, 404 si elle n'existe plus). La version de l'OF ne change pas (D-11).
- **Affectation contre suppression d'une ressource** : `UpdateOperation` verrouille les ressources demandées en partage ; `DeletePerson` et `DeleteMachine` verrouillent la ressource, puis comptent ses opérations. Non testé avec deux processus réels (DT-004).
- **Lecture** : identifiants d'affectation lus directement dans les tables pivots, sans modèle Eloquent (mesure E-11, `TESTING.md`).

## Catégories et entrées RH

Section 21 de `002-planification.md`, ADR 0018. Migration `2026_12_30_100000_create_hr_tables`, additive ; retour arrière : suppression des deux tables, donc des entrées saisies.

| Table | Colonnes | Contraintes |
|---|---|---|
| `hr_categories` (`HrCategory`) | `name` (50), `color` (7), `archived_at`, horodatage | `UNIQUE (name)` ; `hr_categories_color_check` (comme `operation_types`) |
| `hr_entries` (`HrEntry`) | `person_id`, `hr_category_id`, `start_half_day`, `end_half_day` (index entiers, fin exclusive), `version`, horodatage | FK `person_id` et `hr_category_id` **ON DELETE RESTRICT** ; fin après le début et `version >= 1` (CHECK) ; index (`person_id`, `start_half_day`) et (`start_half_day`, `end_half_day`) |

- **Chevauchement interdit (LK4)** : MySQL n'a pas de contrainte d'exclusion ; `HrEntryGuard` verrouille la personne (`FOR UPDATE`), ce qui met en file les écritures de ses entrées, puis cherche un chevauchement en lecture courante. Ordre des verrous : personne, entrée, catégorie. Vérifié le 2026-12-30 avec deux processus réels : 60 créations simultanées du même créneau, 60 entrées, aucun interblocage.
- **Fusion de personnes** : seule voie qui peut réunir deux entrées qui se chevauchent ; elles sont conservées.
- **Volumétrie** : quelques milliers de lignes par an au plus, moins de 1 Mo.

## Données personnelles (RGPD)

| Table | Colonnes concernées | Conservation |
|---|---|---|
| `users` | `last_name`, `first_name`, `email` ; indirectement `role`, dates d'activation et de désactivation | Pendant la vie du compte. Comptes désactivés conservés (P9) : **durée non fixée** (Q3) |
| `audit_logs` | `actor_id`, `target_user_id` (liens vers une personne), `ip_address`, `user_agent`, éventuellement une adresse e-mail saisie (Q5) ; numéro des personnes du planning dans `metadata` (`label` « Personne n° … »), sans nom depuis le 2026-12-22 ; les entrées plus anciennes gardent nom et prénom jusqu'à leur purge | **12 mois**, puis purge automatique (C8, validé ; QA15 pour les personnes) |
| `people` (lot A) | `last_name`, `first_name` de salariés, avec ou sans compte ; `user_id` (lien vers le compte) | Personne liée : nom anonymisé avec le compte, 12 mois après sa désactivation (ADR 0014). Sinon, jusqu'à la suppression réelle (QA15), elle-même impossible tant que la personne est affectée (G3). Base légale et inscription au registre des traitements : à confirmer par l'utilisateur (QA15) |
| `operations` (commentaire, LG1) | `comment` : texte libre, qui peut contenir un nom. Jamais recopié dans `audit_logs` (LG3) | Jusqu'au retrait du commentaire ou à la suppression de l'opération |
| `operation_person` (lot E) | Salarié relié à une opération datée | Jusqu'au retrait de l'affectation ou à la suppression de l'opération |
| `hr_entries` | Salarié relié à une catégorie (congé, absence…) et à une période : peut révéler l'état de santé selon le nom de la catégorie (LK9) | Jusqu'à la suppression de l'entrée ; supprimées à l'anonymisation du compte lié ; purge à 18 mois par `app:purge-hr-entries`, **non activée, durée à valider** (LK12, `SECURITY.md`) |
| `manufacturing_orders` (lot C ; client et délai, 003) | `customer` : nom du client ; `number`, `description` : texte libre, qui peut contenir un nom de client ou de personne. Recopiés dans `audit_logs.metadata` (libellé, anciennes et nouvelles valeurs) | Table : jusqu'à suppression de l'OF. Journal : 12 mois (constat I6 du contrôle de sécurité, à décider, `SECURITY.md`) |
| `sessions` | `user_id`, `ip_address`, `user_agent`, `payload` (dont `last_user_activity_at`, lot C) | Jusqu'à expiration : suppression par le ramasse-miettes de Laravel après la durée d'inactivité ; recréée par le cookie « Rester connecté » au plus 30 jours |
| `account_activation_tokens`, `password_reset_tokens` | `email` | Jusqu'à usage, nouvel envoi ou purge des jetons expirés (`auth:clear-resets`) |
| `cache` | Clés de limitation des tentatives de Fortify, construites à partir de l'e-mail et de l'adresse IP | Quelques minutes (durée du blocage, C4) |
| `users` (secrets) | `password`, `two_factor_secret`, `two_factor_recovery_codes`, `remember_token` | Secrets d'authentification, pas des données à communiquer. Empreinte ou chiffrement ; ne quittent jamais la base |

Les sauvegardes de la base contiennent toutes ces données : leur durée de rétention (inconnue côté OVH, voir `HOSTING_OVH.md`) prolonge de fait la conservation.

## Concurrence

### Au moins deux super administrateurs actifs (C7, critère 20)

Problème : deux super administrateurs rétrogradent ou désactivent chacun un autre super administrateur au même moment. Chaque requête compte 3 actifs, accepte, et il en reste 1. Un simple `COUNT(*)` puis `UPDATE` ne suffit pas.

Stratégie retenue : transaction InnoDB et verrou exclusif sur **toutes** les lignes des super administrateurs actifs, avant le contrôle.

```sql
START TRANSACTION;
SELECT id FROM users
 WHERE role = 'super_admin' AND deactivated_at IS NULL
 FOR UPDATE;                         -- verrouille ces lignes (index role, deactivated_at)
-- l'application vérifie : la cible est-elle dans la liste ? si oui, reste-t-il >= 2 après l'action ?
UPDATE users SET role = ? ...        -- ou deactivated_at = NOW(), deactivated_by = ?
-- suppression des sessions, renouvellement du remember_token, écriture du journal
COMMIT;
```

- La seconde transaction attend sur le `SELECT ... FOR UPDATE` jusqu'à la validation de la première, puis relit la liste à jour et refuse avec le message explicite du critère 20.
- Le verrou porte sur quelques lignes (les super administrateurs) et dure quelques millisecondes : pas d'effet visible sur les autres utilisateurs.
- L'index `(role, deactivated_at)` borne le verrou à ces lignes ; sans lui, InnoDB verrouillerait toute la table parcourue.
- En `REPEATABLE READ` (défaut InnoDB), le verrou de plage bloque aussi la promotion simultanée d'un nouveau super administrateur jusqu'à la fin de la transaction : comportement sûr.
- Côté Laravel : `DB::transaction(fn () => ..., attempts: 3)` et `lockForUpdate()`. En cas d'interblocage (erreur 1213), la transaction est rejouée.
- La règle est appliquée côté serveur dans une seule classe d'action, jamais déduite de l'affichage.

### Création du premier super administrateur (C1, critère 14)

Deux requêtes simultanées sur la page d'installation pourraient chacune constater « aucun super administrateur » et en créer deux. Proposition : verrou nommé `GET_LOCK('install_super_admin', 5)` (ou `Cache::lock`, la table `cache_locks` existant déjà), puis contrôle de l'absence de super administrateur et création dans une transaction, puis `RELEASE_LOCK`. Un `SELECT ... FOR UPDATE` sur une plage vide pose des verrous de plage compatibles entre eux et aboutit à un interblocage : sûr mais moins lisible.

### Autres cas

- **Unicité de l'e-mail** : deux créations simultanées de la même adresse passent la validation, la contrainte `UNIQUE` refuse la seconde (erreur 1062). L'application la traduit en message de validation au lieu d'une erreur 500.
- **Double clic sur un lien d'activation** : deux requêtes peuvent valider le jeton avant sa suppression ; l'effet est d'enregistrer deux fois un mot de passe choisi par la même personne. Sans conséquence de sécurité ; acceptable.
- **Désactivation pendant une connexion en cours** : couverte par le contrôle « compte désactivé » à chaque requête, qui ne dépend pas de l'ordre des opérations.

## Volumétrie et impact sur la base OVH

Hypothèses (le nombre d'utilisateurs n'est pas documenté, Q6) : 50 comptes, 10 événements journalisés par compte et par jour ouvré.

| Table | Lignes | Taille estimée (données + index) |
|---|---|---|
| `users` | 50 | < 100 Ko |
| `account_activation_tokens`, `password_reset_tokens` | quelques-unes | négligeable |
| `sessions` | quelques centaines (dont visiteurs et robots, supprimées après la durée d'inactivité) | < 2 Mo |
| `audit_logs` | environ 125 000 lignes par an, plafonnées à 12 mois | environ 50 à 80 Mo (environ 500 octets par ligne avec quatre index) |

| `operation_types`, `people`, `machines` (lot A) | quelques dizaines à quelques centaines | négligeable |

Usage normal : moins de 10 % d'une base de 1 Go.

**Risque** : les échecs de connexion sont journalisés. La limitation C4 s'applique par couple e-mail + adresse IP ; une attaque distribuée (adresses et e-mails variés) n'est pas plafonnée. Un million de tentatives représenterait environ 500 Mo, soit la moitié du quota, conservés 12 mois. Pistes, à décider hors de cet agent : limitation globale par adresse IP sur la page de connexion, surveillance de la taille de `audit_logs`, alerte ou purge anticipée des seuls échecs anonymes (ce dernier point touche à la règle des 12 mois et exige une décision de l'utilisateur).

## Migrations écrites (lot 1, 2026-12-21)

| Fichier | Contenu |
|---|---|
| `2026_12_21_100000_adapt_users_table_for_authentication.php` | Supprime `name` et `email_verified_at` (autorisé par l'utilisateur, table vide) ; ajoute `last_name`, `first_name`, `role`, les trois colonnes TOTP, `activated_at`, `deactivated_at`, `deactivated_by` (FK `RESTRICT`), `anonymized_at` ; `password` rendu nullable ; index `(role, deactivated_at)` ; contrainte `users_role_check` (MySQL seulement). `down()` : inverse, `name` recréée nullable. |
| `2026_12_21_100001_create_account_activation_tokens_table.php` | Table des jetons d'activation. |
| `2026_12_21_100002_create_audit_logs_table.php` | Journal d'audit, quatre index et deux FK `RESTRICT`, sans colonne e-mail (Q5). |
| `2026_12_21_100003_add_remember_token_issued_at_to_users_table.php` | Lot 5 bis (D4) : ajout de `users.remember_token_issued_at`, nullable, sans perte de données. `down()` : suppression de la colonne. Limite : le jeton étant commun à tous les appareils d'un compte (Q7), les 30 jours courent depuis l'émission du jeton, pas depuis la pose de chaque cookie ; un cookie posé plus tard sur un second appareil expire donc plus tôt. |

La migration des colonnes TOTP de Fortify et celle de la table des passkeys n'ont pas été publiées. Réactivation (Q8) : aucune colonne dédiée, `deactivated_at` et `deactivated_by` sont remis à `NULL` ; l'historique reste dans le journal. Réversibilité vérifiée par le test `tests/Feature/Database/AuthenticationMigrationsTest.php` (base de test).

## Migrations à prévoir (texte d'origine de la conception)

Choix pour la table `users` : **ajouter une migration**, ne pas modifier `0001_01_01_000000_create_users_table`.

- La migration par défaut a déjà été exécutée sur `planification_dev` (lot 1). La modifier imposerait `migrate:rollback`, `migrate:refresh` ou `migrate:fresh`, interdits sans autorisation, et toute base où elle est déjà passée garderait silencieusement l'ancien schéma.
- Une nouvelle migration s'applique de la même façon partout (développement, test, production) et garde l'historique lisible.
- Inconvénient accepté : le schéma de `users` se lit dans deux fichiers.

**Autorisation nécessaire** : cette migration supprime les colonnes `name` et `email_verified_at`. Une suppression de colonne est une opération destructive au sens des règles du projet, même si la table est vide (0 ligne constatée le 2026-12-21 sur `planification_dev`). Elle doit être autorisée explicitement par l'utilisateur avant écriture.

Ordre proposé :

1. `xxxx_adapt_users_table_for_authentication` : supprime `name` et `email_verified_at` ; ajoute `last_name`, `first_name`, `role`, `activated_at`, `deactivated_at`, `deactivated_by` (FK), les trois colonnes Fortify ; rend `password` nullable ; ajoute l'index `(role, deactivated_at)` et la contrainte `CHECK`. `down()` : opération inverse (`name` recréée nullable, car son contenu ne peut pas être reconstitué ; sans perte réelle tant que la table est vide).
2. `xxxx_create_account_activation_tokens_table` ; `down()` : suppression de la table.
3. `xxxx_create_audit_logs_table` ; `down()` : suppression de la table.

À l'installation de Fortify : ne pas publier sa migration des colonnes de double authentification (déjà couvertes par l'étape 1).

## Questions Q1 à Q9

**Tranchées par l'utilisateur le 2026-12-21** (session 004) : réponses dans `specifications/001-authentification.md`, section 4 quater. Q6 (nombre d'utilisateurs) reste sans réponse. Le texte ci-dessous est la formulation d'origine des questions ; le schéma doit être ajusté aux réponses (notamment Q3 anonymisation, Q8 réactivation, Q4 événements supplémentaires).

### Formulation d'origine

- **Q1** — Un super administrateur créé mais **pas encore activé** (ou sans TOTP confirmé) compte-t-il parmi les « 2 super administrateurs actifs » du critère 20 ? Proposition : non (`activated_at IS NOT NULL AND two_factor_confirmed_at IS NOT NULL`), sinon la règle ne protège pas réellement contre le blocage. Décision de l'utilisateur requise.
- **Q2** — Le lien « mot de passe oublié » doit-il fonctionner pour un compte non encore activé (il l'activerait de fait) ? Et pour un compte désactivé (il doit être refusé, la réponse affichée restant identique, critère 7) ?
- **Q3** — Durée de conservation des comptes désactivés et de leurs données personnelles (nom, prénom, e-mail). P9 interdit la suppression ; le RGPD demande une durée définie. Une anonymisation après départ est-elle souhaitée ?
- **Q4** — Faut-il journaliser aussi : activation du compte, réinitialisation du mot de passe, utilisation d'un code de secours, fermeture de sessions à distance, utilisation de la page d'installation, renvoi d'un lien d'activation ? P10 ne les cite pas.
- **Q5** — Pour un échec de connexion sur une adresse inconnue, faut-il enregistrer l'adresse saisie (dans `metadata`) ? Utile pour détecter une attaque, mais c'est une donnée personnelle et un utilisateur peut taper son mot de passe dans le champ e-mail.
- **Q6** — Nombre d'utilisateurs attendu, pour affiner la volumétrie.
- **Q7** — Accepter qu'une déconnexion volontaire sur un appareil invalide « Rester connecté » sur tous les appareils du compte (comportement de Laravel avec un `remember_token` unique) ?
- **Q8** — Réactivation d'un compte désactivé : prévue ou non ? Si oui, qui peut la faire et faut-il conserver l'historique des désactivations successives (aujourd'hui seule la dernière est dans `users`, les précédentes restent dans le journal pendant 12 mois) ?
- **Q9** — Version de MySQL sur OVH : conditionne la contrainte `CHECK` (8.0.16 minimum) et le type `JSON` (5.7.8 minimum).

## À documenter ici

- Procédure de sauvegarde et de restauration
