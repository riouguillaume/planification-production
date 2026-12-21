# Tâches

## À faire maintenant

- [ ] Authentification : valider la conception technique et les ADR (étape 7 de `/fonctionnalite`)
- [ ] Authentification : fournir les paramètres SMTP de `contact@damsteel.fr` (dans `.env` uniquement, avant les essais d'envoi réel)
- [ ] Poste : bloquer les ports 3306 et 3307 au pare-feu, ou `bind-address=127.0.0.1` (AN-001)

## Ensuite

- [ ] Avant la mise en production : installer PHP 8.4 en local, relancer les tests, puis relever l'hébergement

- [ ] Développer l'authentification selon la spécification 001
- [ ] Confirmer ou corriger les hypothèses H1 à H5 de `specifications/000-apercu-du-besoin.md`
- [ ] Phase 4 : cahier des charges de la planification
- [ ] Choisir la bibliothèque de frise par un prototype comparatif (ADR à rédiger)
- [ ] OVH : trancher Perso ou Pro ; relever la version de MySQL ; capture « Mes sites » ; domaine cible
- [ ] OVH : relever PHP 8.0 vers 8.4 après vérification des sites existants ; activer SFTP
- [ ] Décider du dépôt distant (GitHub privé ou autre)
- [ ] Compléter l'agent `devops-ovh` avec la procédure de déploiement Laravel

## Terminé

- [x] Socle documentaire, agents et commandes
- [x] Dépôt Git et premier commit `88477d3`
- [x] Vérification de `/debut-session` dans Claude Code
- [x] Audit OVH (onglets « Informations générales » et « FTP-SSH »)
- [x] Première maquette et aperçu du besoin
- [x] Phase 1 : comparatif et validation de la stack (Laravel 13)
- [x] Décisions d'authentification : comptes par administrateur, TOTP obligatoire pour tous
- [x] Authentification : cas particuliers C1 à C11 et choix de Fortify acceptés (session 003)
- [x] Authentification : critères d'acceptation 14 à 23 validés (session 004)
- [x] Design system validé (session 004)
- [x] Branches fusionnées supprimées : `chore/squelette-laravel`, `docs/fin-session-002`, `docs/mise-a-jour-etat-session-002` (session 004)
- [x] Agents backend, frontend, base et QA complétés pour Laravel
- [x] Documentation de cadrage commitée (`594f9c2`)
- [x] WampServer : VirtualHost `planification.local` sur `public/`, Apache en PHP 8.3.6 (constaté en session 003)
- [x] Squelette Laravel 13.48.0, bases `planification_dev` et `planification_test`, compte MySQL dédié (commit `81273a5`, fusionné dans `main`)
