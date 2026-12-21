# Base de données

**Statut : schéma de l'authentification migré le 2026-12-21 (lot 1)** sur `planification_dev` et `planification_test` par les trois migrations `2026_12_21_10000x` (voir « Migrations écrites »). **Schéma du lot A de la planification (paramétrage) : migré le 2026-12-21** sur `planification_dev` (et recréé par les tests sur `planification_test`) par les trois migrations `2026_12_21_11000x` (section « Planification — lot A », conception `specifications/002-lot-a-conception.md`). Lots C à F à concevoir.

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
| `anonymized_at` | `TIMESTAMP` | oui | `NULL` | Date d'anonymisation du nom, du prénom et de l'e-mail, 12 mois après la désactivation (décision Q3). Nulle = non anonymisé |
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
| `users_deactivated_by_foreign` | `FOREIGN KEY (deactivated_by) REFERENCES users(id) ON DELETE RESTRICT` | Les comptes ne se suppriment pas (P9) ; `RESTRICT` empêche qu'une suppression accidentelle efface la trace de l'auteur. |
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

Clés étrangères : `actor_id` et `target_user_id` → `users.id`, `ON DELETE RESTRICT` (les comptes ne se suppriment pas, P9).

Purge à 12 mois (C8, critère 21) : tâche planifiée qui supprime **par lots** (`DELETE ... WHERE created_at < :limite ORDER BY id LIMIT 1000`, répété jusqu'à 0 ligne), pour ne pas tenir de verrous longs ni gonfler le journal de transactions sur l'hébergement mutualisé. Elle passe par l'index `created_at`. C'est la seule suppression de données prévue par ce schéma, autorisée par la spécification validée. Le déclenchement sans SSH (tâche planifiée OVH) relève de `devops-ovh`.

## Planification — lot A

**Statut : migré le 2026-12-21** (sous-lots A.1 et A.2, branche `feat/planification-parametrage`) sur `planification_dev` ; schéma conforme à la proposition ci-dessous. Production : non déployé. Source fonctionnelle : `specifications/002-planification.md` (lot A validé : A1-A9, QA1-QA17, critères A-1 à A-27). Conception : `specifications/002-lot-a-conception.md`.

Vue d'ensemble (relations futures en pointillé, lots D et E) :

```
operation_types ···< operations.operation_type_id          (lot D, ON DELETE RESTRICT)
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
| `color` | `VARCHAR(20)` | non | aucun | Clé de palette : `blue`, `green`, `pink`, `sky_blue`, `yellow`, `purple`, `teal`, `gray` (DESIGN_SYSTEM § 7, E16 bis). Énumération PHP `App\Enums\OperationColor` |
| `archived_at` | `TIMESTAMP` | oui | `NULL` | Date d'archivage (E16). Nulle = actif. Rétablir = remettre à `NULL` (A3) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | `NULL` | Horodatages Eloquent |

| Élément | Définition | Justification |
|---|---|---|
| `operation_types_name_unique` | `UNIQUE (name)` | A3, A5, QA12 modifiée. Sert aussi le tri par nom (QA10) |
| `operation_types_color_check` | `CHECK (color IN ('blue','green','pink','sky_blue','yellow','purple','teal','gray'))` | Défense en profondeur, comme `users_role_check` (MySQL ≥ 8.0.16, `DB::statement`, MySQL seulement) |

Pas d'unicité ni d'index sur `color` : couleurs partagées autorisées, pas de limite de types actifs (A7 modifiée). Pas d'index sur `archived_at` : quelques dizaines de lignes.

### Table `people`

| Colonne | Type MySQL | Null | Rôle |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | non | Clé primaire |
| `last_name` | `VARCHAR(100)` | non | Nom (E14 ter, A6, QA11) |
| `first_name` | `VARCHAR(100)` | non | Prénom (E14 ter, A6, QA11) |
| `created_at`, `updated_at` | `TIMESTAMP` | oui | Horodatages Eloquent |

Aucune contrainte d'unicité : homonymes autorisés (A4). Aucun lien avec `users` (E14 bis). Pas d'index de tri (volume faible). Nom de table `people` : pluriel déduit par Eloquent du modèle `Person`.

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

Aucune modification de `audit_logs`. Codes prévus : `operation_type.created`, `.updated`, `.deleted`, `.restored` (lot A), `operation_type.archived` (lot D) ; `person.created`, `.updated`, `.deleted` ; `machine.created`, `.updated`, `.deleted`. `target_user_id` nul ; `metadata` à plat : `id`, `label`, et pour une modification `<champ>.old` / `<champ>.new` des seuls champs modifiés. Filtre de la page Journal par `event` servi par l'index existant `(event, created_at)`. Purge à 12 mois : la purge existante (`AuditLog::prunable`, sans filtre d'événement) couvre ces entrées.

### Migrations écrites (lot A)

| Ordre | Fichier | `down()` |
|---|---|---|
| 1 | `2026_12_21_110000_create_operation_types_table.php` (index `operation_types_name_unique`, contrainte `operation_types_color_check`, MySQL seulement) | Suppression de la table |
| 2 | `2026_12_21_110001_create_people_table.php` | Suppression de la table |
| 3 | `2026_12_21_110002_create_machines_table.php` (index `machines_name_unique`) | Suppression de la table |

Créations de tables uniquement : aucune opération destructive sur des données existantes. Réversibilité vérifiée par `tests/Feature/Database/SettingsMigrationsTest.php` (retour arrière et rejeu, base de test). Contraintes vérifiées par les tests : refus d'une couleur hors palette par la base, refus par l'index `UNIQUE` des variantes de casse, d'accents et d'espaces de fin (`OperationTypeTest`, `MachineTest`).

Écarts de mise en œuvre par rapport à la conception : aucun sur le schéma. Côté application, le refus des caractères invisibles de mise en forme (`\p{Cf}`, réponse O4) et du texte non UTF-8 s'ajoute à celui des caractères de contrôle (règle `App\Rules\SingleLinePrintableText`) ; le retrait des espaces est appliqué par les modèles (mutateurs `Str::trim`) en plus du middleware `TrimStrings`.

## Données personnelles (RGPD)

| Table | Colonnes concernées | Conservation |
|---|---|---|
| `users` | `last_name`, `first_name`, `email` ; indirectement `role`, dates d'activation et de désactivation | Pendant la vie du compte. Comptes désactivés conservés (P9) : **durée non fixée** (Q3) |
| `audit_logs` | `actor_id`, `target_user_id` (liens vers une personne), `ip_address`, `user_agent`, éventuellement une adresse e-mail saisie (Q5) ; à partir du lot A, nom et prénom des personnes du planning dans `metadata` (`label`, `last_name.old/new`, `first_name.old/new`) | **12 mois**, puis purge automatique (C8, validé ; QA15 pour les personnes) |
| `people` (lot A) | `last_name`, `first_name` de salariés sans compte (E14 bis) | Jusqu'à la suppression réelle (QA15), elle-même impossible tant que la personne est affectée (G3). Base légale et inscription au registre des traitements : à confirmer par l'utilisateur (QA15) |
| `sessions` | `user_id`, `ip_address`, `user_agent`, `payload` | Jusqu'à expiration : suppression par le ramasse-miettes de Laravel après la durée d'inactivité ; recréée par le cookie « Rester connecté » au plus 30 jours |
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

- Schéma de la planification, lots C à F (OF, opérations, affectations, ordre des lignes, verrouillage optimiste des opérations et des OF, G8)
- Procédure de sauvegarde et de restauration
