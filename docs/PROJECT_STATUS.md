# État du projet

Dernière mise à jour : 2026-12-21 (session 004, Claude Code)

## Phase courante

Phase 5 (développement). **Authentification développée, 349 tests réussis, recette utilisateur en attente** (étape 14 de `/fonctionnalite` non faite), fusionnée dans `main` le 2026-12-21. Prochain sujet : spécification 002 (planification des OF), lot A.

## Terminé

- Phase 0 : audit OVH (offre Perso, PHP 8.0 obsolète, 5 bases disponibles), WampServer 3.3.5 identifié.
- Phase 1 : **stack validée** le 2026-12-21, Laravel 13, PHP 8.4, MySQL, Blade, Tailwind CSS, Vue 3 pour la frise (ADR 0003).
- Phase 2 : socle documentaire, agents et commandes en place et vérifiés dans Claude Code (ADR 0002).
- Phase 3 : squelette Laravel 13.48.0 dans `main` (`81273a5`), VirtualHost `planification.local` sur `public/`, Apache en PHP 8.3.6, bases `planification_dev` et `planification_test`, compte MySQL dédié, InnoDB imposé (ADR 0005). Fuseau : stockage UTC, affichage Europe/Paris.
- Aperçu du besoin et première maquette ; design system aux couleurs de Damsteel validé (ajusté le 2026-12-21 : bouton principal `#EC6608` / texte `#111111`).
- **Authentification** (session 004), développée, 349 tests réussis, recette utilisateur en attente. Étapes 1 à 13 de `/fonctionnalite` faites, fusionnée dans `main` le 2026-12-21 ; écarts 1 et 2 acceptés par l'utilisateur :
  - spécification 001 validée (critères 1 à 25, décisions C1-C11, Q1-Q9, R1-R11, D1-D5, M1-M5) ; conception, schéma, ADR 0006 et 0007 ;
  - lots 0 à 9 développés et commités ; corrections issues de la revue de code et de l'audit de sécurité ; décisions M1 à M4 ; ajustements de design ;
  - vérifié le 2026-12-21 : `php artisan test` **349 tests réussis (4871 assertions)**, Pint réussi, `npm run build` réussi, `composer audit` et `npm audit --omit=dev` sans vulnérabilité, en-têtes de sécurité présents sur `/login` et sur une 404 (`curl`).

## En cours

- Spécification 002 (planification des OF) rédigée par la conversation de cadrage (`bb02100`, fusionnée dans `main` avec l'authentification) : non relue par Claude Code.

## Restant

- Phase 3 : vérification des extensions PHP côté Apache.
- Phase 4 : cahier des charges de la planification (spécification 002 à instruire).
- Phase 5 : écran d'atelier (spécification séparée), planification.
- Préparation de la mise en production : `DEPLOYMENT.md` (liste de contrôle issue de l'audit), paramètres SMTP, mesures sur OVH.

## Fonctionnalités applicatives

| Fonctionnalité | État |
|---|---|
| Authentification (mot de passe + TOTP obligatoire, rôles, gestion des comptes, journal, installation) | Développée, 349 tests réussis, **recette utilisateur en attente**. Dans `main`, non déployée |

## Blocages

Aucun.

## Inconnues non bloquantes

- Offre OVH : Perso ou Pro (avant la mise en production).
- Version de MySQL d'OVH ; domaine cible ; onglet « Mes sites ». Écarts de versions locales : `TECHNICAL_DEBT.md` DT-001.
- Comportement réel sur OVH : adresse IP vue par PHP (`REMOTE_ADDR`) derrière la passerelle, détection du HTTPS, temps de hachage (voir `TECHNICAL_DEBT.md`).
- Hypothèses H1 à H5 de l'aperçu du besoin.

## Points de vigilance

- Deux intervenants écrivent dans ce dépôt : la conversation de cadrage et Claude Code. Pendant la session 004, la conversation de cadrage a commité sur `feat/authentification` (`bb02100`). Ne pas les faire travailler en même temps.
- Sans fichier `.env.testing`, une commande `--env=testing` vise la **base de développement** : un agent a lancé par erreur `migrate:fresh --env=testing`, bloquée avant exécution (session 004). Les tests passent uniquement par `phpunit.xml`.
- MySQL local : `root` sans mot de passe, écoute sur toutes les interfaces (`KNOWN_ISSUES.md` AN-001).
- Aucun dépôt distant : le code n'existe que sur le poste.

## Prochaine action recommandée

1. Décider du dépôt distant : le code n'existe que sur le poste.
3. Instruire la spécification 002 (planification des OF) avec `/fonctionnalite`.
4. Créer un second super administrateur dès la mise en service.
