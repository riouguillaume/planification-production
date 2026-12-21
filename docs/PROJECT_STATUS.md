# État du projet

Dernière mise à jour : 2026-12-21 (session 006, Claude Code)

## Phase courante

Phase 5 (développement). **Authentification développée, 349 tests réussis, recette utilisateur en attente** (étape 14 de `/fonctionnalite` non faite), fusionnée dans `main` le 2026-12-21. **Planification, lot A (paramétrage) développé, 456 tests réussis, recette utilisateur en attente** (reportée par l'utilisateur), fusionné dans `main` le 2026-12-21. Dépôt distant GitHub privé en place. Lot B (choix de la frise) fait : frise maison en Vue 3 (ADR 0009).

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

- **Planification, lot A (paramétrage : types d'opérations, personnes, machines)** (session 005), développé, 456 tests réussis, recette utilisateur en attente. Étapes 1 à 13 de `/fonctionnalite` faites ; recette reportée par l'utilisateur, qui a autorisé la fusion dans `main` sans attendre (session 006, 2026-12-21) :
  - spécification validée (critères A-1 à A-27, décisions G1-G9, A1-A9, QA, AS1-AS3), conception (`specifications/002-lot-a-conception.md`), sous-lots A.1 à A.3, revue de code et contrôle de sécurité faits, corrections appliquées ;
  - vérifié le 2026-12-21 avant fusion : `php artisan test` **456 tests réussis (6523 assertions)** en exécution seule, Pint réussi ; 3 migrations appliquées en développement.
- Dépôt distant : GitHub, dépôt privé (remote `origin`). `main` poussée après la fusion du lot A ; branche `feat/planification-parametrage` supprimée en local et sur GitHub (session 006).

- **Planification, lot B** (session 005) : six options comparées, deux prototypes (vis-timeline et frise maison) sur la branche jetable `spike/frise` ; choix de l'utilisateur : frise maison en Vue 3, ADR 0009, avec trois conditions (tests du glisser et de l'empilement, défilement commun frise/ressources sur écran étroit, tablette vérifiée au lot D).

## En cours

- **Planification, lot C (gestion des OF et frise en consultation)** : `/fonctionnalite` lancée (session 006), à partir du prototype P2 de `spike/frise` ; étapes 1 et 2 (besoin, analyse fonctionnelle) en cours.
- Spécification 002 : lots D à F à instruire (découpage validé).

## Restant

- Phase 3 : vérification des extensions PHP côté Apache.
- Planification : lots C (frise en consultation et OF), D (édition sur la frise), E (affectations, tableau des ressources), F (modifications simultanées et recette complète).
- Phase 5 : écran d'atelier (spécification séparée), planification.
- Préparation de la mise en production : `DEPLOYMENT.md` (liste de contrôle issue de l'audit), paramètres SMTP, mesures sur OVH.

## Fonctionnalités applicatives

| Fonctionnalité | État |
|---|---|
| Authentification (mot de passe + TOTP obligatoire, rôles, gestion des comptes, journal, installation) | Développée, 349 tests réussis, **recette utilisateur en attente**. Dans `main`, non déployée |
| Planification — paramétrage (lot A : types d'opérations, personnes, machines) | Développé, 456 tests réussis, **recette utilisateur en attente** (reportée). Dans `main`, non déployé |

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
- Le dernier commit de `feat/planification-parametrage` (`ecfd4e8`) a pour message le nom de la branche, hors convention : déjà poussé, laissé tel quel (pas de réécriture de l'historique publié).
- Ne jamais exécuter deux suites de tests en même temps (base `planification_test` partagée) : constaté en session 005, 15 à 40 échecs aléatoires (`TESTING.md`).
- Branche jetable `spike/frise` (prototypes du lot B), présente dans un espace de travail Git temporaire (`git worktree list`) : ne pas la fusionner.

## Prochaine action recommandée

1. Lot C de la planification : poursuivre `/fonctionnalite` (cas particuliers et critères d'acceptation à valider) ; un outil de test JavaScript sera à justifier (condition de l'ADR 0009).
2. Recette utilisateur de l'authentification et du lot A (procédures des comptes rendus 004 et 005), reportée par l'utilisateur.
