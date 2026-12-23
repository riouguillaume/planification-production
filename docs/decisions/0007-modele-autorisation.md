# 0007 — Modèle d'autorisation

- Date : 2026-12-21
- Statut : Acceptée (accord de l'utilisateur donné d'avance le 2026-12-21, session 004, sur la description de `specifications/001-authentification-conception.md` § 2.8, § 3 et § 5.1)

## Contexte

Trois rôles (super administrateur, administrateur, utilisateur) avec la hiérarchie de la proposition P12 de la spécification 001. Le TOTP est obligatoire pour tous, et un compte désactivé ne doit plus rien atteindre. Les droits détaillés de la planification viendront plus tard et devront s'appuyer sur le même modèle.

## Problème

Où et comment contrôler les droits, de façon lisible, vérifiable et sans oubli possible ?

## Solutions envisagées

1. Contrôles dispersés dans les contrôleurs et les vues.
2. Paquet de rôles et permissions (par exemple spatie/laravel-permission).
3. Briques natives de Laravel : énumération de rôles, Policies, middlewares globaux à refus par défaut.

## Solution retenue

Solution 3.

- **Rôle** : énumération PHP `App\Enums\Role` (`super_admin`, `admin`, `user`), stockée dans `users.role`.
- **Policies** : `UserPolicy` (consulter, créer selon le rôle visé, modifier, désactiver, réactiver, changer de rôle, réinitialiser le TOTP, renvoyer l'activation, fermer les sessions) et `AuditLogPolicy` (consulter). Toute action d'administration passe par `authorize()` ou `can`.
- **Middlewares globaux du groupe `web`, à refus par défaut** :
  - `EnsureAccountIsActive` : un compte désactivé est déconnecté à la requête suivante ;
  - `EnforceTwoFactor` : un compte connecté sans TOTP confirmé n'atteint que l'enrôlement, la confirmation du mot de passe et la déconnexion ; la désactivation du TOTP par l'utilisateur est refusée.
- **Confirmation du mot de passe** (`password.confirm`) sur les routes d'écriture de l'administration et sur les actions sensibles de son propre compte, une fois par session (révision ci-dessous ; à l'origine : 15 minutes, sur tout le groupe d'administration).
- **Règles transverses** dans les actions métier, sous transaction : au moins deux super administrateurs actifs (activés et TOTP confirmé), interdiction d'agir sur son propre rôle ou sa propre désactivation.

## Révision du 2026-12-22 (demande de l'utilisateur)

La ré-authentification était trop fréquente à l'usage. La consultation de l'administration ne la demande plus ; elle vaut pour toute la session ; la connexion ne vaut plus confirmation. Conséquence, acceptée par l'utilisateur le 2026-12-22 : un poste laissé ouvert après une confirmation reste habilité jusqu'à la fin de la session (`SECURITY.md`).

## Raisons du choix

- Mécanismes natifs, documentés et testables : pas de dépendance supplémentaire.
- Un paquet de permissions apporterait une gestion fine dont la spécification n'a pas besoin.
- Le refus par défaut protège les routes futures sans configuration supplémentaire.

## Conséquences

- Chaque nouvelle route d'administration doit avoir sa Policy, la confirmation du mot de passe si elle écrit (ou sa saisie dans le formulaire, ADR 0015), et un test de la matrice rôle × action.
- Les droits de la planification s'ajouteront par de nouvelles Policies. Un besoin de permissions configurables par l'utilisateur demanderait un nouvel ADR.
- Toute nouvelle route accessible sans TOTP doit être ajoutée explicitement à la liste blanche d'`EnforceTwoFactor`.
