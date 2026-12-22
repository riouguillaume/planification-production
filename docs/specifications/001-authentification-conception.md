# 001 — Authentification : conception technique

- Statut : **proposition** de l'architecte logiciel, à valider par l'utilisateur. Aucun code écrit, aucune dépendance installée.
- Date : 2026-12-21
- Spécification fonctionnelle : `001-authentification.md` (validée, critères 1 à 23)
- Décisions liées : ADR 0003 (stack), ADR 0004 (Fortify), ADR 0005 (MySQL InnoDB)
- Schéma de données : conçu en parallèle par l'architecte base de données dans `docs/DATABASE.md`. Ce document n'exprime que des **besoins en données** (section 7), à réconcilier.

Conventions de lecture : « Fortify » désigne `laravel/fortify` ; « projet » désigne le code à écrire dans ce dépôt. Les noms de classes sont des propositions.

---

## 1. Impacts sur l'existant

### 1.1 Code

| Fichier existant | Impact |
|---|---|
| `app/Models/User.php` | Ajout du trait `Laravel\Fortify\TwoFactorAuthenticatable`, des casts (rôle en enum, dates de désactivation et de confirmation du TOTP, secrets TOTP chiffrés par Fortify), de petites méthodes de lecture (`isActive()`, `hasConfirmedTwoFactor()`, `isSuperAdmin()`). Remplacement de `name` par nom et prénom (C9). Attributs `Fillable` revus : le rôle et les dates ne doivent **pas** être assignables en masse. |
| `bootstrap/app.php` | Déclaration des middlewares projet dans le groupe `web` (section 3.3) et alias éventuels. |
| `bootstrap/providers.php` | Ajout de `App\Providers\FortifyServiceProvider` (publié par `fortify:install`). |
| `app/Providers/AppServiceProvider.php` | Règle de mot de passe par défaut (`Password::defaults()` : 12 caractères min., sans `uncompromised()` conformément à C10). |
| `routes/web.php` | Remplacement de la route d'accueil `welcome` par des routes protégées ; routes de gestion des comptes, du journal, de l'activation et de l'installation. |
| `routes/console.php` | Suppression de la commande d'exemple `inspire` (facultatif). Pas de planification déclarée ici (voir 2.4). |
| `database/factories/UserFactory.php` | États : super administrateur, administrateur, désactivé, non activé, TOTP confirmé. |

### 1.2 Configuration

| Fichier | Modification proposée | Motif |
|---|---|---|
| `config/fortify.php` (publié) | `features` : uniquement `resetPasswords()` et `twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])`. **Pas** de `registration`, `emailVerification`, `updateProfileInformation`, `updatePasswords`, `passkeys`. `views => true`, `lowercase_usernames => true`, `home => '/'`, `limiters.login => null` (voir 2.2), `limiters.two-factor => 'two-factor'`. | Crit. 1, 3, 5, 17 |
| `config/auth.php` | `guards.web.remember => 43200` (30 jours en minutes). `password_timeout` : défaut porté à `900` (`2592000` depuis le 2026-12-22). Nouveau broker `activations` (table dédiée, `expire => 4320`, `throttle` court). Broker `users` : `expire => 60` (déjà la valeur). | Crit. 11, 15, 16, 18 |
| `config/session.php` | Inchangé. Valeurs portées par `.env` : `SESSION_LIFETIME=120`, `SESSION_SECURE_COOKIE=true` en production, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_EXPIRE_ON_CLOSE=false`. | Crit. 9, 11 |
| `config/installation.php` (nouveau, une clé) | `token => env('INSTALLATION_TOKEN')`. | Crit. 14 |
| `.env.example` | Ajouter `INSTALLATION_TOKEN=` (vide), `AUTH_PASSWORD_TIMEOUT=900` (`2592000` depuis le 2026-12-22), `SESSION_SECURE_COOKIE=` (commenté : `true` en production), `MAIL_FROM_ADDRESS` = `contact@damsteel.fr` (valeur non secrète), et **`QUEUE_CONNECTION=sync`** (voir 1.4). | |

Vérifié dans le code Laravel 13 (`AuthManager::createSessionDriver`) : la clé `remember` de la garde est lue et passée à `setRememberDuration()`. Sans elle, le cookie « rester connecté » dure 576 000 minutes (environ 400 jours, valeur par défaut de `SessionGuard`). La durée de 30 jours est absolue (fixée à la connexion), pas glissante.

### 1.3 Schéma

Modifications de `users`, nouvelle table de jetons d'activation, nouvelle table de journal. Détail en section 7. Les tables `sessions`, `password_reset_tokens` et `cache` existantes sont réutilisées telles quelles (la table `cache` sert au limiteur de tentatives et à l'anti-rejeu des codes TOTP de Fortify).

### 1.4 Sécurité et exploitation (points transverses)

1. **Pas de file d'attente exploitable sur OVH Perso** : `.env.example` porte `QUEUE_CONNECTION=database`, mais aucun worker ne peut tourner. Toute notification « en file » ne partirait jamais. Proposition : notifications **non** mises en file, `QUEUE_CONNECTION=sync`, et envoi des e-mails sensibles à l'énumération **après l'envoi de la réponse** via `Illuminate\Support\defer()` (fourni par Laravel, aucune dépendance) pour ne pas trahir l'existence d'un compte par le temps de réponse. Décision transverse : ADR proposé (section 5).
2. **`APP_KEY`** chiffre les secrets TOTP et les codes de secours. Sa perte rend tous les TOTP inutilisables ; sa rotation impose `APP_PREVIOUS_KEYS`. À consigner dans `SECURITY.md` / `DEPLOYMENT.md` (hors de mon périmètre de modification).
3. **HTTPS obligatoire en production** pour que `SESSION_SECURE_COOKIE=true` fonctionne. L'activation du certificat SSL OVH n'est pas confirmée dans `HOSTING_OVH.md`.
4. **E-mails** : expéditeur `contact@damsteel.fr`, serveur SMTP OVH, paramètres dans `.env`. Validation à faire par `devops-ovh`.

### 1.5 Modules à venir

- Tout module futur hérite du contrôle « refus par défaut » : les middlewares du groupe `web` (3.3) s'appliquent à toute nouvelle route sans action particulière.
- **Interrogation périodique** (écran de planification, `TECH_STACK.md` §7) : chaque requête de rafraîchissement prolonge la session. Un onglet ouvert sur la planification ne serait donc **jamais** déconnecté pour inactivité. À traiter dans la spécification de la planification (par exemple : requêtes de rafraîchissement exclues du renouvellement de session, ou accepté explicitement).
- L'écran d'atelier (spécification 002) aura besoin d'un mode d'accès distinct : la conception actuelle ne le préjuge pas, mais le middleware d'obligation TOTP devra l'exclure explicitement.

---

## 2. Couverture Fortify / code projet, critère par critère

### 2.1 Tableau de couverture

| # | Critère | Mécanisme | Fournit | Fichier / classe prévu |
|---|---|---|---|---|
| 1 | Pas d'inscription | Fonction `registration` absente de `features` : les routes `/register` ne sont pas déclarées. Création de compte uniquement par route protégée (`auth` + policy). Suppression de l'action publiée `CreateNewUser`. | Fortify + projet | `config/fortify.php`, `Admin\AccountController@store`, `UserPolicy::create` |
| 2 | Sans TOTP confirmé, seules activation TOTP et déconnexion | Middleware global du groupe `web` avec liste blanche de noms de routes | Projet | `App\Http\Middleware\EnforceTwoFactor` |
| 3 | Mot de passe seul ne donne accès à rien | Fortify : si TOTP confirmé, redirection vers `/two-factor-challenge` **sans** ouvrir de session authentifiée (`RedirectIfTwoFactorAuthenticatable`). Si TOTP non confirmé, session ouverte mais bridée par le critère 2. | Fortify + projet | idem 2 |
| 4 | Code de secours à usage unique | Fortify remplace le code utilisé (`RecoveryCodeReplaced`) | Fortify | — (test seulement) |
| 5 | Blocage temporaire après échecs | Voir 2.2 | Fortify + config | `FortifyServiceProvider` |
| 6 | Compte désactivé : connexion refusée, sessions fermées | Refus dans `Fortify::authenticateUsing` ; à la désactivation : suppression des lignes `sessions` du compte + renouvellement de `remember_token` ; middleware de contrôle à chaque requête (couvre aussi le cookie « rester connecté ») | Projet | `Actions\Accounts\DeactivateAccount`, `Actions\Accounts\CloseAccountSessions`, `Http\Middleware\EnsureAccountIsActive` |
| 7 | Réponses identiques compte existant ou non | Connexion : message générique `auth.failed` (Fortify ≥ 1.44 corrige la fuite par le temps de réponse ; la fermeture `authenticateUsing` du projet doit préserver ce temps constant). Mot de passe oublié : Fortify répond **différemment** par défaut (`passwords.user`, `passwords.throttled`) → lier une même réponse aux deux contrats `SuccessfulPasswordResetLinkRequestResponse` et `FailedPasswordResetLinkRequestResponse`, envoi différé (`defer`) | Projet | `Http\Responses\PasswordResetLinkRequestedResponse` |
| 8 | Chaque événement P10 journalisé | Écouteurs sur événements Laravel/Fortify + appels explicites dans les actions de gestion de comptes (section 2.5) | Projet | `Services\AuditLogger`, `Listeners\RecordAuthenticationEvents`, `Enums\AuditEvent` |
| 9 | CSRF ; attributs de cookies | CSRF natif du groupe `web` ; attributs via `config/session.php` (le cookie « rester connecté » hérite des mêmes réglages `secure`/`same_site`) | Laravel | `.env` production |
| 10 | Administrateur limité aux comptes utilisateur ; utilisateur exclu de la gestion | Policies + validation du rôle soumis | Projet | `Policies\UserPolicy`, `Http\Requests\Admin\StoreAccountRequest` |
| 11 | Rester connecté : décoché par défaut, 30 jours ; sinon inactivité | Case `remember` (Fortify la transmet aussi à travers l'étape TOTP) ; `guards.web.remember = 43200` ; `SESSION_LIFETIME=120` (expiration glissante sur `last_activity`) | Laravel + config | `auth/login.blade.php`, `config/auth.php` |
| 12 | Gestion des comptes redemande le mot de passe | Middleware `password.confirm` sur les routes d'écriture de l'administration (révisé le 2026-12-22) | Laravel + Fortify (vue de confirmation) | `routes/web.php` |
| 13 | Couverture par tests | Section 6 | Projet | `tests/Feature/Auth/*`, `tests/Feature/Admin/*` |
| 14 | Commande + page d'installation à jeton | Commande artisan ; page : 404 si aucun jeton configuré, si jeton différent (`hash_equals`) ou si un super administrateur existe ; création sous transaction avec verrou | Projet | `Console\Commands\CreateSuperAdmin`, `Http\Controllers\InstallationController`, `Actions\Accounts\CreateSuperAdmin` |
| 15 | Activation 72 h, usage unique, renvoi invalide l'ancien | Broker de jetons `activations` dédié (voir 2.3) | Laravel + projet | `Actions\Accounts\SendActivationLink`, `Actions\Accounts\ActivateAccount`, `Http\Controllers\Auth\AccountActivationController`, `Notifications\ActivateAccountNotification` |
| 16 | Réinitialisation 60 min, usage unique | Broker `users` (`expire => 60`), jeton supprimé après usage par le broker | Fortify + Laravel | `Actions\Fortify\ResetUserPassword` (publié), `Notifications\ResetPasswordNotification` (texte français) |
| 17 | 6e échec refusé dans la minute, e-mail + IP, mot de passe et TOTP | Voir 2.2 | Fortify + config | `FortifyServiceProvider` |
| 18 | Confirmation du mot de passe : une par session (révisé le 2026-12-22) | `auth.password_timeout = 2592000` | Laravel | `config/auth.php` |
| 19 | Changement de rôle réservé au super administrateur | `UserPolicy::changeRole` ; champ absent de la vue pour l'administrateur ; requête refusée (403) | Projet | `Admin\AccountRoleController`, `Actions\Accounts\ChangeAccountRole` |
| 20 | Au moins 2 super administrateurs actifs | Transaction + verrou de lignes (voir 2.6) | Projet | `Actions\Accounts\EnsureSuperAdminQuorum` appelée par `DeactivateAccount` et `ChangeAccountRole` |
| 21 | Purge du journal à 12 mois | Modèle `AuditLog` avec `MassPrunable` + commande native `model:prune`, déclenchée par la tâche planifiée OVH (voir 2.4) | Laravel + projet | `Models\AuditLog`, `cron/daily.php` |
| 22 | Création : nom, prénom, e-mail unique, rôle | Requête de formulaire ; aucun autre champ | Projet | `Http\Requests\Admin\StoreAccountRequest` |
| 23 | Tout en français | `lang/fr/*.php` + `lang/fr.json`, notifications rédigées en français (voir 2.7) | Projet | `lang/fr/` |

### 2.2 Limitation des tentatives (crit. 5 et 17)

- **Mot de passe** : laisser `fortify.limiters.login = null`. Fortify applique alors `EnsureLoginIsNotThrottled` + `LoginRateLimiter` : seuls les **échecs** sont comptés, clé = e-mail en minuscules translittéré + `|` + IP, 5 échecs puis refus pendant 60 s, message de validation traduisible (`auth.throttle`) et événement `Lockout`. C'est exactement C4. Exiger **Fortify ≥ 1.45.0** : l'avis GHSA-j2hx-42rj-gx4f (contournement du limiteur par des caractères ignorés par la collation) est corrigé dans cette version, et notre collation `utf8mb4_unicode_ci` est concernée par ce type de contournement.
- **Code TOTP** : Fortify ne propose que le limiteur nommé `two-factor` (middleware `throttle`), dont la clé par défaut est `session('login.id')`. Proposition : `Limit::perMinute(5)->by(session('login.id').'|'.$request->ip())` avec une réponse personnalisée (redirection vers le formulaire avec un message français plutôt qu'une page 429 brute). Le compteur porte sur toutes les soumissions ; une réussite terminant le parcours, l'écart avec « tentatives échouées » est sans effet pratique. La clé est l'identifiant du compte (équivalent de l'e-mail) + IP.
- Anti-rejeu : Fortify mémorise en cache les codes TOTP déjà utilisés (store `database`, existant).

### 2.3 Activation de compte (crit. 15) — faisabilité sur le broker de réinitialisation

Vérifié faisable sans code d'infrastructure :

- Laravel accepte plusieurs brokers dans `config/auth.php` (`passwords.users`, `passwords.activations`), chacun avec sa table, sa durée (`expire` en minutes : 4320) et son délai anti-rafale (`throttle`).
- `Password::broker('activations')->createToken($user)` : le dépôt de jetons **supprime les jetons existants du compte avant d'en créer un nouveau** → un renvoi invalide l'ancien lien. Le jeton est stocké haché.
- `Password::broker('activations')->reset([...], fn)` : vérifie le jeton et l'expiration, exécute le rappel (enregistrer le mot de passe, marquer le compte activé, renouveler `remember_token`, journaliser), puis **supprime le jeton** → usage unique.
- Le projet n'utilise pas `sendResetLink()` (qui enverrait l'e-mail de réinitialisation) : il crée le jeton et envoie sa propre `ActivateAccountNotification`.

**Table dédiée obligatoire** (`account_activation_tokens`, même structure que `password_reset_tokens`). Partager `password_reset_tokens` poserait deux problèmes : une demande « mot de passe oublié » écraserait le jeton d'activation (clé primaire = e-mail), et un jeton de réinitialisation (60 min) deviendrait utilisable sur la page d'activation pendant 72 h. Alternative écartée : le dépôt de jetons en cache (`driver => cache`), perdu à chaque `cache:clear` lors d'un déploiement.

Après activation : redirection vers la connexion (pas de connexion automatique), puis enrôlement TOTP imposé.

Délai anti-rafale du broker `activations` : proposer 60 s (évite le double clic sur « Renvoyer »). Un renvoi refusé pour ce motif doit afficher un message explicite à l'administrateur.

### 2.4 Purge du journal et tâche planifiée OVH (crit. 21)

Vérifié dans la documentation OVHcloud (« Créer des tâches automatisées (CRON) ») :
- la tâche exécute **un fichier PHP désigné par son chemin** relatif à la racine de l'hébergement (exemple `www/jobs/cron.php`), avec la version de PHP choisie dans le champ « Langage » ;
- **aucun argument** ne peut être passé ;
- fréquence minimale : **une fois par heure**, et la minute n'est pas réglable ;
- durée maximale 60 minutes ; rapport d'erreur par e-mail une fois par jour ; tâche désactivée après 10 échecs.

Conséquence importante : `php artisan schedule:run` déclenché une fois par heure à une minute imprévisible **ne lancerait pas** les tâches déclarées `->daily()` ou `->hourly()` (expressions calées sur la minute 0). Proposition :

- un script `cron/daily.php` à la racine du projet, **hors de `public/`** (donc non accessible par le web), qui démarre le noyau console de Laravel et appelle `model:prune` pour `App\Models\AuditLog`, puis se termine avec le code retour de la commande ;
- planification OVH « quotidienne » pointant sur ce fichier ;
- la purge est idempotente : une exécution manquée ou doublée est sans effet.
- en local : même commande lancée à la main ou par le planificateur Windows, sans différence de code.

Si d'autres tâches apparaissent, le même script pourra les appeler, ou une décision `schedule:run` avec des expressions tolérantes à la minute sera prise par ADR.

### 2.5 Journal d'audit (crit. 8)

| Événement P10 | Source |
|---|---|
| Connexion réussie | `Illuminate\Auth\Events\Login` (après l'étape TOTP). Le même événement est émis lors d'une reconnexion par cookie « rester connecté » (paramètre `remember`) : voir question Q9. |
| Connexion échouée (mot de passe) | `Illuminate\Auth\Events\Failed` |
| Connexion échouée (code TOTP / code de secours) | `Laravel\Fortify\Events\TwoFactorAuthenticationFailed` |
| Blocage temporaire | `Illuminate\Auth\Events\Lockout` (utile, non exigé par P10) |
| Activation du TOTP | `Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed` |
| Réinitialisation du TOTP par un administrateur | Appel explicite dans `ResetAccountTwoFactor` |
| Création de compte | Appel explicite dans `CreateAccount`, `CreateSuperAdmin` |
| Désactivation de compte | Appel explicite dans `DeactivateAccount` |
| Changement de rôle | Appel explicite dans `ChangeAccountRole` (ancien et nouveau rôle en contexte) |

Événements complémentaires proposés (non exigés, à valider) : activation du compte, renvoi du lien d'activation, fermeture de sessions à distance, utilisation d'un code de secours.

Règles : jamais de mot de passe, de jeton, de secret TOTP ni de code de secours. Pour un échec de connexion, l'e-mail saisi est conservé tel que soumis (tronqué à la taille de la colonne), car il peut ne correspondre à aucun compte. Risque connu : un utilisateur qui tape son mot de passe dans le champ e-mail le verra journalisé ; atténuation proposée : ne journaliser la saisie que si elle a la forme d'une adresse e-mail.

Écriture : `AuditLogger::record(AuditEvent $event, ?User $actor, ?User $target, array $context = [])` lit l'IP depuis la requête. Écriture synchrone (pas de file).

### 2.6 Règle des deux super administrateurs (crit. 20)

Dans `DB::transaction()` :
1. `User::where('role', super_admin)->whereNull('deactivated_at')->lockForUpdate()->get()` — verrou exclusif InnoDB sur les lignes des super administrateurs actifs (et sur le compte cible) ;
2. si l'opération retire un super administrateur actif et que le compte restant serait inférieur à 2 → exception métier traduite (« Au moins deux super administrateurs actifs sont requis. ») ;
3. sinon appliquer la désactivation ou la rétrogradation, journaliser, valider.

Deux désactivations simultanées : la seconde transaction attend la libération du verrou, relit l'état à jour et est refusée. Prérequis : InnoDB (ADR 0005, déjà imposé). Un index sur `role` limite l'étendue du verrou ; sur une table de quelques dizaines de comptes, l'enjeu est faible. Test : non reproductible de façon déterministe en PHPUnit mono-processus ; tester la règle, et vérifier par revue de code la présence du verrou (limite à consigner).

### 2.7 Traductions (crit. 23)

- `php artisan lang:publish` produit `lang/en/{auth,pagination,passwords,validation}.php` ; création de `lang/fr/` par traduction manuelle, sans paquet tiers (C11).
- `lang/fr.json` : chaînes de Fortify (ex. « The provided two factor authentication code was invalid. »), du gabarit d'e-mail par défaut (« Regards, », texte du lien de secours), des pages d'erreur par défaut (403, 404, 419, 429, 500).
- Notifications d'activation et de réinitialisation écrites pour le projet (l'activation doit demander un mot de passe distinct de celui de Microsoft 365, spécification §4 bis).
- Test : parcours des pages et e-mails avec recherche de chaînes anglaises connues.

### 2.8 Obligation du TOTP (crit. 2 et 3) — détail

Middleware `EnforceTwoFactor`, ajouté au groupe `web` (refus par défaut) :
- invité : laisse passer ;
- connecté sans `two_factor_confirmed_at` : seules passent les routes nommées de la liste blanche (page d'enrôlement du projet, routes Fortify `two-factor.enable`, `two-factor.confirm`, `two-factor.qr-code`, `two-factor.secret-key`, confirmation du mot de passe, `logout`) ; sinon redirection vers l'enrôlement (ou 403 pour une requête JSON) ;
- connecté avec TOTP confirmé : refuse la route Fortify `two-factor.disable` (DELETE `/user/two-factor-authentication`). Sans ce blocage, un utilisateur pourrait désactiver lui-même son TOTP, contraire à E3. Sont refusées aussi `two-factor.enable`, `two-factor.qr-code`, `two-factor.secret-key` et, depuis le 2026-12-22, `two-factor.recovery-codes` (relecture des codes de secours).

**Révisé le 2026-12-22 : `LoginResponse` ne marque plus la session comme confirmée, l'enrôlement demande le mot de passe.** Conception d'origine — Confirmation du mot de passe pendant l'enrôlement : les routes TOTP de Fortify exigent `password.confirm`. Pour éviter de redemander un mot de passe tout juste saisi, la réponse de connexion du projet (`LoginResponse`, utilisée par Fortify uniquement quand aucune étape TOTP n'a eu lieu, donc pour un compte non enrôlé) marque la session comme confirmée (`session()->passwordConfirmed()`). Les comptes enrôlés ne sont pas concernés.

À vérifier au développement : l'appel `POST /user/two-factor-authentication` avec `force=true` par un compte déjà enrôlé régénère le secret ; le comportement exact vis-à-vis de `two_factor_confirmed_at` est à tester.

---

## 3. Structure de fichiers prévue

Uniquement ce qui répond à un besoin de la spécification. Identifiants de code et de schéma en anglais (convention Laravel), textes affichés en français.

```
app/
  Enums/
    Role.php                     enum string : super_admin, admin, user ; libellé français
    AuditEvent.php               enum string des événements journalisés
  Models/
    User.php                     (modifié)
    AuditLog.php                 MassPrunable : created_at < now - 12 mois
  Actions/
    Fortify/                     publiées par fortify:install
      ResetUserPassword.php      (conservée, adaptée)
      PasswordValidationRules.php
      (CreateNewUser, UpdateUserPassword, UpdateUserProfileInformation : supprimées, fonctions désactivées)
    Accounts/
      CreateAccount.php          crée le compte non activé + SendActivationLink
      SendActivationLink.php     jeton broker « activations » + notification (différée)
      ActivateAccount.php        consomme le jeton, fixe le mot de passe
      CreateSuperAdmin.php       partagée par la commande et la page d'installation
      DeactivateAccount.php
      ChangeAccountRole.php
      EnsureSuperAdminQuorum.php règle C7, appelée sous verrou
      ResetAccountTwoFactor.php  efface secret/codes/confirmation + ferme les sessions
      CloseAccountSessions.php   supprime les lignes sessions + renouvelle remember_token
  Services/
    AuditLogger.php
  Listeners/
    RecordAuthenticationEvents.php   abonné : Login, Failed, Lockout, événements Fortify
  Policies/
    UserPolicy.php               viewAny, create(role), deactivate, changeRole, resetTwoFactor,
                                 resendActivation, closeSessions (hiérarchie P12)
    AuditLogPolicy.php           viewAny
  Http/
    Middleware/
      EnforceTwoFactor.php
      EnsureAccountIsActive.php
    Responses/
      LoginResponse.php
      PasswordResetLinkRequestedResponse.php
    Requests/
      Admin/StoreAccountRequest.php
      Admin/ChangeAccountRoleRequest.php
      Auth/ActivateAccountRequest.php
      InstallationRequest.php
    Controllers/
      DashboardController.php            page d'accueil provisoire après connexion
                                         (supprimé le 2026-12-21 : la frise devient
                                         la page d'arrivée, spécification 002, LC15)
      Auth/TwoFactorSetupController.php  page d'enrôlement (QR, confirmation, codes de secours)
      Auth/AccountActivationController.php
      InstallationController.php
      Admin/AccountController.php        index, create, store, show
      Admin/AccountDeactivationController.php
      Admin/AccountRoleController.php
      Admin/AccountTwoFactorResetController.php
      Admin/AccountSessionsController.php
      Admin/AccountActivationLinkController.php
      Admin/AuditLogController.php
  Notifications/
    ActivateAccountNotification.php
    ResetPasswordNotification.php
  Console/Commands/
    CreateSuperAdmin.php                 app:create-super-admin
    ResetTwoFactor.php                   app:reset-two-factor {email} (P5 bis)
  Providers/
    FortifyServiceProvider.php           vues, authenticateUsing, limiteurs, liaisons de réponses
config/
  fortify.php, installation.php (nouveaux) ; auth.php (modifié)
cron/
  daily.php                              point d'entrée de la tâche planifiée OVH
lang/
  fr/auth.php, passwords.php, validation.php, pagination.php ; fr.json
resources/views/
  layouts/guest.blade.php, layouts/app.blade.php
  auth/login, two-factor-challenge, forgot-password, reset-password, confirm-password,
       activate-account, two-factor-setup
  admin/accounts/index, create, show ; admin/audit-log/index
  installation/create
  mail/ (si personnalisation du gabarit nécessaire)
tests/Feature/
  Auth/ (LoginTest, TwoFactorChallengeTest, TwoFactorEnforcementTest, ThrottlingTest,
         PasswordResetTest, AccountActivationTest, SessionTest, PasswordConfirmationTest)
  Admin/ (AccountManagementTest, RoleChangeTest, SuperAdminQuorumTest, AuditLogTest)
  Installation/ (InstallationPageTest, CreateSuperAdminCommandTest)
  Localization/FrenchTranslationTest
tests/Unit/ (RoleTest, UserPolicyTest)
```

Choix de simplicité : une action par opération métier (lisible, testable, réutilisée par contrôleur et commande) ; pas de couche « repository » ni de service générique ; contrôleurs à action unique pour les opérations sensibles, afin que chaque route corresponde à une autorisation lisible.

---

## 4. Dépendances

**Limite de vérification** : je n'ai pas pu exécuter `composer` (aucun outil d'exécution de commande disponible dans cette session). Les informations ci-dessous proviennent des **métadonnées Packagist** (`repo.packagist.org/p2/…json`) et de la documentation officielle, consultées le 2026-12-21. À confirmer par `composer why-not laravel/fortify 1.45.0` puis `composer require laravel/fortify:^1.45 --dry-run` avant installation.

| Paquet | Version | Exigences | Rôle |
|---|---|---|---|
| `laravel/fortify` | **v1.45.0** (2026-12-08) | `php ^8.2`, `ext-json`, `illuminate/console` et `illuminate/support` `^12.0\|^13.0`, `bacon/bacon-qr-code ^3.0`, `pragmarx/google2fa ^9.0`, **`laravel/passkeys ^0.3.0`** | Authentification |
| `pragmarx/google2fa` | v9.1.0 | `php ^7.1\|^8.0`, `paragonie/constant_time_encoding` | TOTP |
| `bacon/bacon-qr-code` | v3.1.1 | `php ^8.1`, **`ext-iconv`**, `dasprid/enum` ; `ext-imagick` seulement suggéré (Fortify produit du SVG, Imagick inutile) | QR code |
| `laravel/passkeys` | v0.3.1 (2026-12-18) | `php ^8.2`, `illuminate/* ^12\|^13`, `web-auth/webauthn-lib ~5.3.18` | Clés d'accès (non utilisées) |
| `web-auth/webauthn-lib` | 5.3.19 | `ext-json`, `ext-openssl`, `symfony/serializer`, `property-access`, `property-info`, `uid`, `clock` (6.4\|7\|8), `phpdocumentor/reflection-docblock`, `spomky-labs/cbor-php`, `spomky-labs/pki-framework`, `web-auth/cose-lib`, `psr/clock`, `psr/event-dispatcher`, `psr/log` | WebAuthn |
| `spomky-labs/cbor-php` 3.5.0, `spomky-labs/pki-framework` 1.6.4, `web-auth/cose-lib` 4.9.0 | | **`ext-mbstring`**, `ext-openssl`, `brick/math`, `spomky-labs/aes-key-wrap` | Cryptographie WebAuthn |

Constats :

1. **Fortify 1.45 entraîne `laravel/passkeys` et environ une quinzaine de paquets transitifs** (composants Symfony, WebAuthn, CBOR, PKI), même si la fonction `passkeys` reste désactivée. Ce n'était pas mentionné dans l'ADR 0004. Le code n'est pas exécuté (routes passkeys déclarées seulement si la fonction est activée, vérifié dans `routes/routes.php` de Fortify), mais il alourdit `vendor/` et la surface de mises à jour de sécurité à surveiller (`composer audit`). Alternatives : Fortify < 1.45 (refusé : deux avis de sécurité corrigés en 1.44 et 1.45) ; écrire l'authentification soi-même (refusé par ADR 0004). **Recommandation : accepter**, consigner dans `TECH_STACK.md`.
2. À vérifier à l'installation : si `laravel/passkeys` charge automatiquement une migration (table de clés d'accès). Contrôle : `php artisan migrate:status` après installation. Si c'est le cas, décider de l'accepter ou de l'ignorer.
3. **Compatibilité OVH** : tout est en PHP pur, sans service externe ni processus persistant. Extensions requises : `json`, `openssl`, `mbstring`, `iconv` — extensions standard de PHP, normalement présentes sur l'environnement Stable64 d'OVH, mais **non listées dans `HOSTING_OVH.md`** : à confirmer par `devops-ovh` (par exemple via une page `phpinfo()` temporaire, retirée aussitôt). `ext-gmp`/`ext-bcmath`, simplement suggérées, sont sans objet tant que les clés d'accès sont désactivées. Localement, PHP 8.3.6 satisfait toutes les contraintes `php`.
4. Avis de sécurité Fortify connus (Packagist) : GHSA-72pr-vgpx-x986 (énumération par le temps, < 1.44.0), GHSA-j2hx-42rj-gx4f (contournement du limiteur, < 1.45.0), CVE-2022-25838 (< 1.11.1). **Contrainte proposée : `^1.45`.**
5. Aucune autre dépendance : traductions, rôles, journal, purge et installation utilisent uniquement Laravel.

---

## 5. Risques, points ouverts et ADR

### 5.1 ADR recommandés

| ADR proposé | Objet | Recommandation |
|---|---|---|
| 0006 — Traitements différés et planifiés sans processus persistant | `QUEUE_CONNECTION=sync`, envoi d'e-mails après réponse (`defer`), tâche planifiée OVH = script PHP dédié hors `public/`, pas de `schedule:run` calé sur la minute | Structurant pour tous les modules : à rédiger avant le lot 4 |
| 0007 — Modèle d'autorisation | Enum `Role`, policies, middlewares globaux « refus par défaut » (`EnforceTwoFactor`, `EnsureAccountIsActive`), confirmation du mot de passe sur l'administration | À rédiger avant le lot 6 ; servira de référence aux droits de la planification |
| Complément à l'ADR 0004 (nouvel ADR ou mention dans `TECH_STACK.md`) | Dépendances transitives de Fortify 1.45 (passkeys, WebAuthn) | Mention dans `TECH_STACK.md` suffisante si l'utilisateur l'accepte |

L'activation par broker dédié est un choix d'implémentation local : la présente conception suffit, pas d'ADR.

### 5.2 Risques techniques

| Risque | Niveau | Atténuation |
|---|---|---|
| **Fenêtre d'enrôlement** : entre l'activation (ou une réinitialisation TOTP par un administrateur) et l'enrôlement, quiconque connaît le mot de passe peut enrôler **son propre** TOTP. | Moyen | Après activation : enrôlement immédiat dans la foulée. Après réinitialisation TOTP : voir question Q4. |
| `remember_token` unique par compte : une déconnexion sur un appareil (Laravel renouvelle le jeton) annule « rester connecté » sur **tous** les appareils du compte. | Faible (confort) | Comportement natif ; à accepter et à signaler aux utilisateurs. |
| Interrogation périodique de la future planification qui empêche l'expiration pour inactivité. | Moyen | À traiter dans la spécification de la planification (1.5). |
| Mots de passe > 72 octets tronqués par bcrypt. | Faible | Vérifier au développement le comportement du hacheur de Laravel 13 ; au besoin, limiter la longueur maximale par validation. |
| Commande `app:reset-two-factor` (P5 bis) inutilisable en production sans SSH ; base OVH probablement non joignable depuis l'extérieur. | Moyen | Repose sur la règle des 2 super administrateurs + coffre-fort. Rappel : décision Perso/Pro ouverte. |
| Page d'installation : jeton exposé s'il est passé dans l'URL (journaux Apache, en-tête Referer). | Moyen | Jeton saisi dans un **champ de formulaire** POST, jamais dans l'URL ; limitation des tentatives sur la route ; vider `INSTALLATION_TOKEN` après usage. |
| Course sur la page d'installation (deux soumissions simultanées). | Faible | Création sous transaction avec verrou et re-vérification « aucun super administrateur ». |
| Remplissage du journal par des échecs en masse (base de 1 Go sur Perso). | Faible | Limiteur de tentatives ; colonnes de taille bornée ; purge à 12 mois. |
| Test de concurrence C7 non automatisable de façon fiable. | Faible | Revue de code ciblée + test de la règle. |

### 5.3 Questions ouvertes pour l'utilisateur (règles non écrites dans la spécification)

> **État au 2026-12-21 (session 004)** : Q1 (réactivation), Q5 (mot de passe oublié pour un compte non activé ou désactivé) et Q11 (événements complémentaires) sont tranchées par les décisions Q8, Q2 et Q4 de la spécification 001, section 4 quater. Q12 (2 h) est couverte par la validation globale de la spécification (§ 4 bis). Restent ouvertes : Q2, Q3, Q4, Q6, Q7, Q8, Q9, Q10.

- **Q1** — Un compte désactivé peut-il être **réactivé** ? Par qui ?
- **Q2** — Le critère 10 parle de « modifier » un compte : la modification du nom, du prénom ou de l'e-mail fait-elle partie du périmètre ? (Aucune action de ce type n'est décrite en P12.)
- **Q3** — Peut-on **se désactiver soi-même** ou modifier son propre rôle ? Recommandation : non.
- **Q4** — Après une réinitialisation du TOTP par un administrateur (P5), faut-il aussi imposer un nouveau mot de passe (envoi d'un lien) pour fermer la fenêtre d'enrôlement ? Recommandation : oui.
- **Q5** — « Mot de passe oublié » pour un compte **non activé ou désactivé** : recommandation, aucun e-mail envoyé, réponse identique (crit. 7 respecté).
- **Q6** — Page d'installation (C1) : la personne saisit-elle directement son mot de passe (recommandé : l'envoi d'e-mails peut ne pas être encore configuré) ou reçoit-elle un lien d'activation ?
- **Q7** — Fermeture de sessions à distance (P7 bis) : mêmes droits que la désactivation selon P12 (l'administrateur sur les seuls utilisateurs) ? Un utilisateur peut-il fermer ses propres autres sessions ?
- **Q8** — Un utilisateur connecté peut-il **changer son mot de passe** ou **régénérer ses codes de secours** ? Non spécifié : fonctions désactivées par défaut dans cette conception.
- **Q9** — La reconnexion automatique par le cookie « rester connecté » doit-elle être journalisée comme « connexion réussie » ? Recommandation : oui, avec la mention « session prolongée ».
- **Q10** — Le journal est-il entièrement visible par un administrateur, y compris les événements des super administrateurs ? (P12 : « consulter le journal des connexions », sans restriction.)
- **Q11** — Les événements complémentaires proposés en 2.5 (activation du compte, renvoi de lien, fermeture de sessions, usage d'un code de secours) sont-ils à journaliser ?
- **Q12** — Durée d'inactivité de 2 h : valeur suggérée par Claude, non commentée (spécification §4 bis). Confirmer.

---

## 6. Découpage en lots

Chaque lot se termine par des tests réellement exécutés (`php artisan test`, base `planification_test`). Les lots backend utilisent des vues Blade minimales sans mise en forme ; le lot frontend les habille selon `DESIGN_SYSTEM.md` (validé).

| Lot | Contenu | Critères et tests |
|---|---|---|
| **0 — Installation de Fortify** | `composer require laravel/fortify:^1.45` (après accord explicite), `fortify:install`, retrait des actions inutiles, `config/fortify.php` (fonctions), provider. Mise à jour de `TECH_STACK.md` (dépendances). | Crit. 1 : `/register` répond 404 ; aucune route `register` dans la table de routage. `composer audit` sans avis. |
| **1 — Modèle de données** | Migrations (définies par database-architect), enum `Role`, modèle `User`, modèle `AuditLog`, fabriques. | Tests unitaires de l'enum et des méthodes de `User` ; migrations rejouables (`migrate:fresh`). |
| **2 — Connexion et étape TOTP** | `FortifyServiceProvider` : vues minimales, `authenticateUsing` (refus des comptes non activés/désactivés, temps constant), limiteurs ; garde `remember = 43200` ; `EnsureAccountIsActive`. | Crit. 3, 4, 5, 7 (connexion), 9, 11, 17 : échec générique identique compte connu/inconnu ; 6e échec refusé (mot de passe et TOTP) ; code de secours réutilisé refusé ; cookie de session `HttpOnly`/`SameSite`, `Secure` quand configuré ; expiration après 2 h (`travel`) sans « rester connecté », maintien avec, perte après 30 jours. |
| **3 — Obligation du TOTP** | `EnforceTwoFactor` (liste blanche, blocage de `two-factor.disable`), `TwoFactorSetupController`, `LoginResponse`. | Crit. 2 : compte non enrôlé redirigé depuis toute autre route ; enrôlement complet possible ; DELETE de désactivation refusé. |
| **4 — Mot de passe oublié** | Réponse unique, notification française, envoi différé, broker 60 min. ADR 0006 rédigé avant. | Crit. 7 (formulaire), 16 : même réponse et même message ; lien refusé après 60 min et au second usage ; aucun e-mail pour un compte inconnu (et selon Q5). Réinitialisation suivie d'une connexion qui exige le TOTP. |
| **5 — Journal d'audit** | `AuditEvent`, `AuditLogger`, `RecordAuthenticationEvents`, `MassPrunable`, `cron/daily.php`. | Crit. 8 (événements d'authentification), 21 : purge des entrées > 12 mois, conservation des récentes ; aucune donnée secrète dans les entrées. |
| **6 — Gestion des comptes** | Policies, contrôleurs d'administration, actions, broker `activations`, `password.confirm` sur le groupe, `EnsureSuperAdminQuorum`. ADR 0007 rédigé avant. | Crit. 6, 8 (événements de gestion), 10, 12, 15, 18, 19, 20, 22 : matrice rôle × action (403 attendus) ; lien d'activation valable 72 h, usage unique, invalidé par un renvoi ; désactivation → sessions supprimées et cookie « rester connecté » rejeté ; confirmation redemandée à 15 min + 1 s, pas à 14 min ; refus C7 avec message ; champs de création limités. |
| **7 — Installation** | Commandes `app:create-super-admin`, `app:reset-two-factor`, page d'installation. | Crit. 14 : 404 sans jeton configuré, avec mauvais jeton, et dès qu'un super administrateur existe ; création réussie sinon ; commande testée par `artisan()` dans PHPUnit. |
| **8 — Interface** | Gabarits Blade définitifs selon le design system (connexion, TOTP, enrôlement avec QR et codes de secours, mot de passe oublié, activation, confirmation, administration, journal, installation). | Tests de rendu (statut 200, présence des champs, case « rester connecté » décochée par défaut — crit. 11). Vérification visuelle manuelle. |
| **9 — Français et recette** | `lang/fr`, `fr.json`, relecture des e-mails ; passage complet des 23 critères. | Crit. 23 (absence de chaînes anglaises connues sur les pages, erreurs de validation et e-mails), crit. 13 (tableau critère → test). |

Ordre de dépendance : 0 → 1 → 2 → 3 → (4, 5 en parallèle possible, fichiers distincts) → 6 → 7 → 8 → 9.

---

## 7. Besoins en données (à réconcilier avec `docs/DATABASE.md`)

> **Réconciliation (session 004)** : le schéma de référence est celui de `docs/DATABASE.md`. Écarts tranchés en sa faveur : `activated_at` (et non `email_verified_at` réutilisé) ; journal `audit_logs` avec `target_user_id` et `metadata` ; **pas de colonne `email`** dans le journal pour un compte inconnu (décision Q5 de l'utilisateur). Les besoins listés ci-dessous restent la liste de contrôle côté application.

Exprimés en besoins ; noms, types et index définitifs relèvent de l'architecte base de données.

### Table `users` (modifiée)

| Besoin | Proposition | Source |
|---|---|---|
| Nom et prénom séparés | `last_name`, `first_name` (remplacent `name`) | C9 |
| E-mail unique, en minuscules | `email` unique (existant) ; normalisation en minuscules côté application | P1, crit. 22 |
| Rôle | `role` chaîne courte (`super_admin`, `admin`, `user`), non nul, index utile pour le verrou C7 | P12 |
| Compte activé | Date d'activation. Option simple : réutiliser `email_verified_at` (l'activation prouve la possession de l'adresse). Option explicite : `activated_at`. | C2 |
| Mot de passe avant activation | Soit `password` nullable (aucune connexion possible), soit hachage aléatoire inutilisable. Recommandation : nullable, plus lisible. | P2 |
| Désactivation | `deactivated_at` date nullable (préférée à un booléen : conserve la date) | P9 |
| TOTP (Fortify) | `two_factor_secret` (texte, chiffré), `two_factor_recovery_codes` (texte, chiffré), `two_factor_confirmed_at` (date) — migration fournie par Fortify | E2, P4 |
| Rester connecté | `remember_token` (existant) | P7 bis |

### Table `account_activation_tokens` (nouvelle)

Même structure que `password_reset_tokens` : `email` (clé primaire), `token` (haché), `created_at`. Voir 2.3 pour la justification d'une table dédiée.

### Table du journal (nouvelle, nom proposé `audit_logs`)

| Colonne | Besoin |
|---|---|
| identifiant | auto-incrément |
| `event` | code de l'événement (enum `AuditEvent`), chaîne courte |
| `actor_id` | compte à l'origine, nullable (échec de connexion, commande), clé étrangère vers `users` |
| `target_id` | compte concerné, nullable, clé étrangère vers `users` |
| `email` | adresse saisie lors d'un échec, nullable, bornée (ex. 255) |
| `ip_address` | 45 caractères (IPv6) |
| `context` | JSON nullable, données non sensibles (ex. ancien et nouveau rôle) |
| `created_at` | date de l'événement, **indexée** (purge et tri) |

Aucune suppression de compte n'existant (P9), les clés étrangères peuvent être en `restrict`. Pas de `updated_at` (entrée immuable).

### Tables existantes réutilisées sans modification

`sessions` (avec `user_id` indexé, nécessaire à la fermeture de sessions à distance), `password_reset_tokens`, `cache` (limiteurs de tentatives, anti-rejeu TOTP).
