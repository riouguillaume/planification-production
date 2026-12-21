# État du projet

Dernière mise à jour : 2026-12-21 (session 006, Claude Code)

## Phase courante

Phase 5 (développement). **Authentification développée, 349 tests réussis, recette utilisateur en attente** (étape 14 de `/fonctionnalite` non faite), fusionnée dans `main` le 2026-12-21. **Planification, lot A (paramétrage) développé, 456 tests réussis, recette utilisateur en attente** (reportée par l'utilisateur), fusionné dans `main` le 2026-12-21. Dépôt distant GitHub privé en place. Lot B (choix de la frise) fait : frise maison en Vue 3 (ADR 0009). **Planification, lot C (frise en consultation, OF, recherche) développé, recette utilisateur en attente** (étapes 1 à 13 de `/fonctionnalite` faites, étape 14 non faite), sur la branche `feat/planification-consultation`, **non fusionnée** ; 6 commits locaux non poussés (seul `7756783` est sur GitHub).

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

- **Planification, lot C (frise en consultation, gestion des OF, ordre, recherche, actualisation, session)** (session 006), développé, **recette utilisateur en attente** :
  - spécification validée (LC1 à LC15, QC1 à QC43, critères C-1 à C-59 ; `7756783`, poussé) ; conception (`specifications/002-lot-c-conception.md`) ; ADR 0010 (Vitest) ;
  - sous-lots C.1 à C.6 commités en local : `d1b598d`, `70c0b3b`, `29b309c`, `ff7f340`, `39eb8a3`, puis corrections de revue `c7ccc5f` ; menu réorganisé et frise devenue page d'arrivée (LC14, LC15) ;
  - revue de code et contrôle de sécurité faits (une passe) : aucun bloquant, aucune vulnérabilité critique, élevée ou moyenne ; corrections de revue commitées dans `c7ccc5f` ;
  - vérifié au commit `39eb8a3` : `php artisan test` **617 tests réussis (8028 assertions)**, Pint réussi, **142 tests Vitest réussis**, `npm run build` réussi, `npm audit` et `composer audit` sans vulnérabilité. Au commit `c7ccc5f` (corrections de revue), exécution réelle par la session principale : **617 tests PHP réussis (8028 assertions)**, Pint réussi, **142 tests Vitest réussis**, `npm run build` réussi ;
  - mesure C-43 (volume maximal, poste local) : **les trois seuils sont respectés** (ouverture environ 0,75 s pour 2 s ; navigation et actualisation 0,39 à 0,79 s pour 1 s ; recherche 33 ms en médiane, 150 ms au maximum par caractère pour 0,2 s), marges faibles sur la recherche et le filtre des OF terminés ; à refaire par HTTP réel puis sur OVH (`TESTING.md`) ;
  - menu mesuré dans Chrome sans interface à 1024, 1023 et 360 px (conforme), sans test automatisé.

## En cours

- **Lot C** : confirmation de la suite complète après les corrections de revue (`c7ccc5f`), commit de la documentation de fin de lot, puis recette utilisateur (procédure : `sessions/2026-12-21-006-planification-consultation.md`) et validation des **24 choix par défaut** listés dans ce compte rendu.
- Spécification 002 : lots D à F à instruire (découpage validé).

## Restant

- Phase 3 : vérification des extensions PHP côté Apache.
- Planification : recette et fusion du lot C ; lots D (édition sur la frise ; découpage de `PlanningApp.vue` proposé en début de lot), E (affectations, tableau des ressources), F (modifications simultanées et recette complète).
- Phase 5 : écran d'atelier (spécification séparée), planification.
- Préparation de la mise en production : `DEPLOYMENT.md` (liste de contrôle issue de l'audit), paramètres SMTP, mesures sur OVH.

## Fonctionnalités applicatives

| Fonctionnalité | État |
|---|---|
| Authentification (mot de passe + TOTP obligatoire, rôles, gestion des comptes, journal, installation) | Développée, 349 tests réussis, **recette utilisateur en attente**. Dans `main`, non déployée |
| Planification — paramétrage (lot A : types d'opérations, personnes, machines) | Développé, 456 tests réussis, **recette utilisateur en attente** (reportée). Dans `main`, non déployé |
| Planification — frise en consultation, OF, ordre, recherche, actualisation, inactivité (lot C) ; menu réorganisé, frise page d'arrivée | Développé, 617 tests PHP et 142 tests Vitest réussis au commit `39eb8a3`, **recette utilisateur en attente**. Branche `feat/planification-consultation`, non fusionnée, non déployé |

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
- Branche jetable `spike/frise` (prototypes du lot B), présente dans un espace de travail Git temporaire (`git worktree list`, dossier temporaire de Claude Code) : ne pas la fusionner.
- Lot C : 6 commits locaux non poussés (consigne de l'utilisateur : rien sur GitHub avant la fin du lot) ; documentation de fin de lot non commitée.
- Constats de sécurité F1 à F3, I5, I6 du lot C à décider (`SECURITY.md`) ; dette DT-007 à DT-013 (`TECHNICAL_DEBT.md`).
- Aucun test automatisé de mise en page ni de mesure de temps : le menu et C-43 ont été mesurés une seule fois (DT-006, DT-013).
- Ne pas charger `PlanningVolumeSeeder` en développement sans nécessité : 160 OF « VOL- » impossibles à retirer d'un bloc (AN-008).
- Pour tester l'expiration de session, `SESSION_LIFETIME` peut être réduit temporairement dans `.env` : le **remettre à 120** ensuite.
- Tests JavaScript : `npm test`, à ajouter aux vérifications avant commit (`TESTING.md`).

## Prochaine action recommandée

1. Lot C : confirmer la suite complète au commit `c7ccc5f` (`php artisan test`, `pint --test`, `npm test`, `npm run build`), commiter la documentation, puis recette utilisateur (procédure et 24 choix par défaut : `sessions/2026-12-21-006-planification-consultation.md`).
2. Après recette : pousser la branche, fusionner dans `main` sur autorisation, décider du sort de `spike/frise`.
3. Recette utilisateur de l'authentification et du lot A (procédures des comptes rendus 004 et 005), reportée par l'utilisateur.
4. Lot D : instruire la spécification ; découper `PlanningApp.vue` en début de lot si l'utilisateur l'accepte.
