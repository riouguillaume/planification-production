# État du projet

Dernière mise à jour : 2026-12-21 (session 001, conversation de cadrage)

## Phase courante

Phase 3 (environnement de développement local) à réaliser. Première fonctionnalité choisie par l'utilisateur : authentification avec double authentification, en cours de spécification.

## Terminé

- Phase 0 : audit OVH (offre Perso, PHP 8.0 obsolète, 5 bases disponibles), WampServer 3.3.5 identifié.
- Phase 1 : **stack validée** le 2026-12-21, Laravel 13, PHP 8.4, MySQL, Blade, Tailwind CSS, Vue 3 pour la frise (ADR 0003).
- Phase 2 : socle documentaire, agents et commandes en place ; `/debut-session` vérifié dans Claude Code. Agents backend, frontend, base et QA complétés pour Laravel.
- Dépôt Git initialisé, premier commit `88477d3`.
- Aperçu du besoin recueilli avec une première maquette.
- Authentification : trois décisions prises (comptes créés par un administrateur, TOTP, obligatoire pour tous), ADR 0004.

## En cours

- Spécification `specifications/001-authentification.md` : propositions P1 à P11 et six questions en attente de validation.

## Restant

- Phase 3 : PHP 8.4 sous WampServer, Composer, Node.js, VirtualHost, création du squelette Laravel (`DEV_ENVIRONMENT.md`).
- Phase 4 : cahier des charges détaillé de la planification.
- Phase 5 : développement, en commençant par l'authentification.

## Fonctionnalités applicatives

Aucune. Aucun code applicatif n'existe.

## Blocages

- Squelette Laravel non créé. Outils prêts : PHP 8.3.6, Composer 2.11.4, Node.js 24, Git.
- Spécification d'authentification non validée.

## Inconnues non bloquantes

- Offre OVH : rester en Perso ou passer en Pro (à trancher avant la mise en production).
- Version de MySQL des bases OVH ; domaine cible ; onglet « Mes sites ».
- Hypothèses H1 à H5 de l'aperçu du besoin non confirmées.

## Point de vigilance

Deux intervenants écrivent dans ce dépôt : la conversation de cadrage et Claude Code sur le poste. Ne pas les faire travailler en même temps sur les mêmes fichiers.

## Prochaine action recommandée

1. Installer les prérequis de `DEV_ENVIRONMENT.md` et en donner les versions.
2. Répondre aux questions de `specifications/001-authentification.md` et valider les propositions.
3. Commiter la documentation.
4. Dans Claude Code : `/debut-session`, création du squelette Laravel, puis `/fonctionnalite` sur l'authentification.
