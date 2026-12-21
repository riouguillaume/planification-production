# Tâches

## À faire maintenant

- [ ] **Recette utilisateur de l'authentification** (procédure : `sessions/2026-12-21-004-authentification.md`) — non faite au 2026-12-21
- [ ] **Recette utilisateur du lot A de la planification** (procédure : `sessions/2026-12-21-005-planification-parametrage.md`) — reportée par l'utilisateur ; lot A déjà fusionné dans `main`
- [ ] Planification, lot C (gestion des OF, frise en consultation) : `/fonctionnalite` en cours (session 006), à partir du prototype P2 ; outil de test JavaScript à justifier (ADR 0009)
- [ ] Poste : bloquer les ports 3306 et 3307 au pare-feu, ou `bind-address=127.0.0.1` (AN-001)

## Ensuite

- [ ] Planification, lots D, E, F (vérification tablette au lot D)
- [ ] Inscrire au registre des traitements RGPD les ressources humaines (nom, prénom) et la limite du droit à l'effacement (`SECURITY.md`, AS2) — utilisateur
- [ ] Décider du sort de la branche `spike/frise` après le lot C (jetable, non fusionnée)
- [ ] Fournir les paramètres SMTP de `contact@damsteel.fr` (dans `.env` uniquement) et tester un envoi réel
- [ ] Préparer la mise en production : liste de contrôle de `DEPLOYMENT.md` (agent `devops-ovh`), mesures sur OVH (IP vue par PHP, HTTPS, temps de hachage)
- [ ] Avant la mise en production : installer PHP 8.4 en local, relancer les tests, puis relever l'hébergement
- [ ] Spécification de l'écran d'atelier (accès dédié en lecture seule)
- [ ] Confirmer ou corriger les hypothèses H1 à H5 de `specifications/000-apercu-du-besoin.md`
- [ ] OVH : trancher Perso ou Pro ; relever la version de MySQL ; capture « Mes sites » ; domaine cible
- [ ] OVH : relever PHP 8.0 vers 8.4 après vérification des sites existants ; activer SFTP
- [ ] Compléter l'agent `devops-ovh` avec la procédure de déploiement Laravel
- [ ] Dette technique : voir `TECHNICAL_DEBT.md`

## Terminé

- [x] Socle documentaire, agents et commandes
- [x] Dépôt Git et premier commit `88477d3`
- [x] Vérification de `/debut-session` dans Claude Code
- [x] Audit OVH (onglets « Informations générales » et « FTP-SSH »)
- [x] Première maquette et aperçu du besoin
- [x] Phase 1 : comparatif et validation de la stack (Laravel 13)
- [x] Agents backend, frontend, base et QA complétés pour Laravel
- [x] WampServer : VirtualHost `planification.local` sur `public/`, Apache en PHP 8.3.6
- [x] Squelette Laravel 13.48.0, bases `planification_dev` et `planification_test`, compte MySQL dédié (`81273a5`)
- [x] Design system validé, puis ajusté (bouton principal, page de connexion)
- [x] Branches fusionnées supprimées : `chore/squelette-laravel`, `docs/fin-session-002`, `docs/mise-a-jour-etat-session-002`
- [x] Authentification : spécification validée (critères 1 à 25), conception, ADR 0006 et 0007 (session 004)
- [x] Authentification : lots 0 à 9, revue de code, audit de sécurité, corrections, décisions M1 à M4 (session 004 ; 349 tests réussis)
- [x] Authentification : développée, 349 tests réussis, recette utilisateur en attente ; écarts acceptés ; fusion dans `main` (2026-12-21)
- [x] ADR 0008 (en-têtes de sécurité) acceptée ; branche `feat/authentification` supprimée (session 005)
- [x] Planification : découpage A à F validé ; lot B, frise maison en Vue 3 (ADR 0009) (session 005)
- [x] Planification, lot A : spécification, conception, développement, revue, contrôle de sécurité, corrections (session 005 ; 456 tests réussis)
- [x] Dépôt distant GitHub privé ; branches poussées (session 006)
- [x] Planification, lot A : fusion dans `main` autorisée sans attendre la recette (session 006, 2026-12-21)
