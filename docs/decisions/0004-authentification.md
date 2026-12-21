# 0004 — Authentification et double authentification

- Date : 2026-12-21
- Statut : Acceptée. Les trois décisions de l'utilisateur, puis le choix de Laravel Fortify comme moyen technique (confirmé par l'utilisateur le 2026-12-21, session 003).

## Contexte

Première fonctionnalité de l'application. L'application est interne, accessible depuis Internet (hébergement mutualisé), et pilote la planification de production.

## Problème

Définir comment les utilisateurs obtiennent un compte et prouvent leur identité, sans service externe payant.

## Décisions de l'utilisateur (2026-12-21)

1. Les comptes sont créés par un administrateur. Pas d'inscription libre.
2. Double authentification par application TOTP (code à 6 chiffres).
3. Double authentification obligatoire pour tous les utilisateurs.

## Solutions envisagées pour la mise en œuvre

1. Kit de démarrage Laravel (React, Vue ou Livewire) : authentification complète fournie, mais impose une technologie d'interface différente de celle retenue (pages Blade).
2. Laravel Fortify avec des vues Blade écrites pour le projet : Fortify fournit le serveur (connexion, réinitialisation, TOTP, codes de secours, limitation des tentatives) sans imposer d'interface.
3. Authentification écrite à la main sur les briques de base de Laravel.

## Solution retenue

Solution 2.

## Raisons du choix

- Cohérente avec l'architecture validée (pages Blade).
- Le code sensible (TOTP, codes de secours, limitation des tentatives) est maintenu par l'équipe Laravel plutôt qu'écrit pour le projet.
- Aucune dépendance à un service externe.

## Conséquences

- Fortify ne rend pas la double authentification obligatoire : un contrôle propre au projet doit interdire tout accès tant que l'utilisateur ne l'a pas activée et confirmée.
- L'inscription libre de Fortify doit être désactivée.
- L'activation d'un compte et la réinitialisation du mot de passe supposent l'envoi d'e-mails depuis l'hébergement.
- SMS et codes par e-mail écartés. Les clés d'accès (passkeys) restent possibles plus tard, Fortify les prenant en charge.

Source : documentation Laravel 13, page Fortify.
