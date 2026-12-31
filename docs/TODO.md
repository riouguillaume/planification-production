# Tâches

## À faire maintenant

Procédure des recettes de l'import, de la frise et de « Sécurité du compte » : `specifications/003-recette.md`.

- [ ] **Recette : catégories et entrées RH** (section 21 de `002-planification.md`, `003-recette.md` B6), sur `feat/categories-rh` ; à trancher en même temps : nom presque invisible sur une entrée d'une demi-journée en vue « Mois », et prolongation d'une entrée d'une personne inactive, aujourd'hui acceptée
- [ ] Entrées RH, mineur : deux entrées identiques réunies par une fusion s'empilent dans un ordre différent à l'écran et dans le PDF
- [x] Entrées RH supprimées à l'anonymisation d'un compte (RH-M2, HR-9) et commande de purge (RH-M1, HR-16), fusionnés dans `feat/import-altior` ; au déploiement, compter les entrées RH de comptes déjà anonymisés (`SECURITY.md`)
- [ ] **Entrées RH** : valider la durée de conservation (18 mois proposés), puis activer la purge (`HOSTING_OVH.md`, étape 7) ; compléter le registre des traitements, informer les salariés (`SECURITY.md`)
- [x] Entrées RH : bulles des catégories à côté des onglets et glisser-déposer, passés en première version (LK3, LK11, 2026-12-31) ; recette B6-2 et B6-9 à B6-12
- [ ] **Recette utilisateur du lot 1 de l'import** (champs client et délai, développé le 2026-12-22), dont un essai sur tablette réelle
- [ ] **Recette utilisateur du lot 2 de l'import** (aperçu d'un export réel)
- [ ] **Recette utilisateur du lot 3 de l'import** (import confirmé, puis réimport du même fichier : tout « inchangé »)
- [ ] **Recette : 10 OF au plus et ascenseur, libellé d'OF cliquable, case « OF terminé »** (D-16 bis, D-19), dont le doigt sur l'ascenseur d'une tablette réelle
- [ ] **Recette de la page « Sécurité du compte » refondue**
- [ ] **Recette : tri personnel depuis l'en-tête « OF », conservé au rechargement** (D-20)
- [ ] **Recette : vues jour, semaine et mois** (section 17 de `002-planification.md`, `003-recette.md` B4), dont les choix par défaut : mois civil exact, vue « Mois » à la première ouverture
- [ ] **Recette : défilement aux bords de la frise** (D-23, `003-recette.md` B4-8 à B4-10), sur `feat/import-altior`, puis déploiement groupé sur accord
- [ ] **Recette : bandeau des mois, barres des ressources, filtre « OF terminés »** (D-24, LE3, E2 bis ; `003-recette.md` B4-11 à B4-14), sur `feat/import-altior`, puis déploiement groupé sur accord
- [ ] **Recette : couleurs des types d'opérations** (E16 bis, ADR 0016 ; `003-recette.md` B4-15 et B4-16), sur `feat/import-altior`
- [ ] **Recette : refonte du formulaire d'un type et de la page d'un compte** (`003-recette.md` B4-17 et B4-18), sur `feat/import-altior`
- [ ] **Recette : double affectation** (E-6, E-6 bis, `003-recette.md` B4-19) ; **affinage visuel du planning RH** (HR-17, B6-2, B6-3), sur `feat/design-planning-v2`
- [ ] **Recette : export PDF des ressources humaines** (section 20 de `002-planification.md`, choix [défaut] à valider), sur `feat/import-altior` ; mesurer la durée et la mémoire sur OVH après déploiement
- [x] Dépendances signalées par `composer audit` le 2026-12-29 (7 avis, 5 paquets, dont `egulias/email-validator` en gravité élevée) : mises à jour (`14ba637`), à déployer
- [ ] Décider d'étendre les fenêtres de confirmation de l'application aux types, personnes, machines et à « Sécurité du compte » (encore celles du navigateur)
- [x] **Déploiement de la migration des couleurs** (`2026_12_24_100000`), exécutée en production (vérifié par l'utilisateur le 2026-12-31). Consignes d'origine : sauvegarder la base avant ; retour arrière avec perte (ADR 0016) ; demander aux utilisateurs de recharger la frise
- [ ] **Recette : largeur de la colonne des OF** (D-21)
- [ ] **Recette : hauteur du tableau des ressources** (D-22)
- [ ] **Recette : ressource humaine liée au compte** (critères RH-1 à RH-12, dont le doublon à refaire, section 19 de `002-planification.md`) ; lot fusionné (`f4dca94`) et déployé en production
- [ ] **Recette : suppression d'un compte** (critères 26 à 34 de `001-authentification.md`, RH-13), d'un seul tenant avec les ressources humaines et les doublons ; lot fusionné (`f4dca94`) et déployé en production
- [ ] **Recette : barres enrichies et client sous la description** (section 18 de `002-planification.md`)
- [ ] **Recette : commentaire d'une opération** (section 16 de `002-planification.md`, `003-recette.md` B5)
- [ ] Refaire la mesure C-43 : la fenêtre a changé (mois civil, jusqu'à 62 demi-journées, 2026-12-22) ; le jeu de volume couvre quatre semaines à partir de la semaine en cours, donc se placer sur un mois qui les contient
- [ ] Essais sur tablette réelle : décider comment y accéder, le site local étant réservé au poste (`Require local`)
- [ ] Menu fixe de la frise : à confirmer sur tablette réelle, barre d'adresse du navigateur visible
- [x] S4 (échecs de mot de passe journalisés et plafonnés) et S5 (limiteurs) : corrigés le 2026-12-23 (`SECURITY.md`)
- [ ] Décider de S6 (plafond par compte sur la connexion) ; vérifier S7 (`zend.exception_ignore_args`) au déploiement (`SECURITY.md`)
- [ ] Audit du 2026-12-22, F2 : liste d'autorisation pour la saisie gardée en session par `ConfirmPassword` (`SECURITY.md`)
- [ ] Fermeture, réouverture et suppression d'un OF : ajouter une relance en cas d'interblocage, comme les autres écritures (relecture du lot 3, supposé, non reproduit)
- [ ] **Recette utilisateur de l'authentification** (procédure : `sessions/2026-12-21-004-authentification.md`) — non faite au 2026-12-21
- [ ] **Recette utilisateur du lot A de la planification** (procédure : `sessions/2026-12-21-005-planification-parametrage.md`) — reportée par l'utilisateur ; lot A déjà fusionné dans `main`
- [ ] **Recette utilisateur du lot C** (procédure : `sessions/2026-12-21-006-planification-consultation.md`) — reportée par l'utilisateur ; lot C déjà fusionné dans `main`
- [ ] Lot C : faire valider par l'utilisateur les 24 choix par défaut (même compte rendu)
- [ ] Lot C : décider des constats de sécurité F1 (limiteur de lecture), F2 (journaliser « Rétablir le tri »), F3 (second verrou des seeders), I6 (description d'OF dans le journal) (`SECURITY.md`)
- [ ] Poste : bloquer les ports 3306 et 3307 au pare-feu, ou `bind-address=127.0.0.1` (AN-001)

## Mise en production

Mode d'emploi : `HOSTING_OVH.md`, « Déploiement en production ». **Application déployée sur OVH**, lots ressources humaines et suppression de compte compris (indiqué par l'utilisateur le 2026-12-24). Les cases ci-dessous restent à cocher par l'utilisateur : leur résultat n'est pas consigné.

- [x] Consigner les commits déployés et leurs dates (2026-12-31, `PROJECT_STATUS.md`, « Mise en production »)
- [ ] Consigner la méthode de déploiement suivie et les résultats de l'étape 9
- [ ] Poser un tag par mise en production (`GIT_WORKFLOW.md`) : aucun n'existe

- [x] Rédiger le mode d'emploi du déploiement (2026-12-22)
- [x] OVH : sous-domaine, base MySQL 8.4, PHP 8.4 et certificat en place (indiqué par l'utilisateur le 2026-12-22)

Décisions de l'utilisateur :

- [ ] Trancher l'offre Perso ou Pro (Pro recommandée : SSH)
- [x] E-mails : envoi par Microsoft Graph à la place de SMTP (ADR 0013, 2026-12-23)
- [x] Accord explicite pour le déploiement (application déployée)

Avant le déploiement :

- [ ] Recettes utilisateur, puis fusion de `feat/import-altior` dans `main` et tag `v0.1.0`
- [x] Renouveler l'identifiant de la session conservée après un changement de mot de passe ou la fermeture des autres sessions (S3, `SECURITY.md`)
- [ ] Installer PHP 8.4 en local et relancer toute la suite de tests
- [x] Redirection HTTPS dans `public/.htaccess` et détection du HTTPS derrière la passerelle (2026-12-23), à contrôler sur OVH (étape 8)
- [ ] OVH : vérifier la portée de PHP 8.4 et les dossiers racines dans « Mes sites » ; activer SFTP
- [ ] OVH : relever les extensions `zip` et `xmlreader` et les limites d'envoi (ADR 0012)
- [ ] Microsoft 365 : inscrire l'application, créer le secret, limiter l'envoi à `contact@damsteel.fr` (`HOSTING_OVH.md`, étape 2) et planifier le renouvellement du secret
- [ ] Générer `APP_KEY` et les autres secrets, les ranger dans le coffre

Pendant et après :

- [ ] Dérouler la recette de production (15 contrôles, étape 9), dont un e-mail réellement reçu
- [ ] Mesures sur OVH : C-43 en HTTP réel, IP vue par PHP, HTTPS, temps de hachage
- [ ] Tester une restauration de la base
- [ ] Redirection 301 des autres noms d'hôte vers l'hôte canonique (constat I5)

## Ensuite

- [ ] **Recette utilisateur du lot D** (procédure : `sessions/2026-12-22-007-planification-edition-affectations.md`) et validation de ses choix par défaut (section 14 de `002-planification.md`, marqués [défaut]), dont un essai sur tablette réelle
- [ ] **Recette utilisateur du lot E** (même procédure) et validation de ses choix par défaut (section 15 de `002-planification.md`, marqués [défaut]), dont un essai de la liste déroulante sur tablette réelle
- [x] F-E1 : aucun nom de personne dans le journal (2026-12-22)
- [ ] **Recette utilisateur de la refonte visuelle** (relue par l'utilisateur et déjà fusionnée dans `main` ; comparaison avec les maquettes, tablette et téléphone réels)
- [ ] Décider de R3 (exemple d'adresse sur la connexion) et du reliquat de F-E1 (longueur de la liste des machines dans le journal) (`SECURITY.md`)
- [ ] Lot E : décider de I-E3 (`SECURITY.md`) ; compléter le registre des traitements (affectations nominatives)
- [ ] Performance du filtre « Afficher les OF terminés » avec le tableau des ressources (DT-013)
- [ ] Planification, lot F à instruire
- [ ] Confirmer l'ADR 0011 (Playwright)
- [ ] Refaire la mesure C-43 par HTTP réel en local (connexion et TOTP) (`TESTING.md`)
- [ ] Inscrire au registre des traitements RGPD les ressources humaines et leurs affectations (éléments prêts dans `SECURITY.md`, « Registre des traitements ») — utilisateur
- [ ] Décider du sort de la branche `spike/frise` après le lot C (jetable, non fusionnée)
- [ ] Plus tard : repère visuel d'un délai dépassé ou proche (003-Q7), à spécifier
- [ ] Spécification 004 : écran d'atelier (accès dédié en lecture seule)
- [ ] Confirmer ou corriger les hypothèses H1 à H5 de `specifications/000-apercu-du-besoin.md`
- [ ] Compléter l'agent `devops-ovh` avec la procédure de déploiement Laravel
- [ ] Dette technique : voir `TECHNICAL_DEBT.md`

## Terminé

- [x] Lots D et E et refonte visuelle : fusion dans `main` autorisée sans attendre la recette (2026-12-22)
- [x] Planification, lot E : affectations, tableau des ressources, double affectation, liste déroulante filtrable, revue, audit de sécurité, mesure E-11 (2026-12-22 ; 699 PHP, 249 Vitest, 28 Playwright)
- [x] Planification, lot D : spécification (choix par défaut à valider), conception, D.0 à D.2, Playwright (ADR 0011), revue et contrôle de sécurité, corrections (session 007 ; 665 PHP, 213 Vitest, 22 Playwright)

- [x] Planification, lot C : fusion dans `main` autorisée sans attendre la recette (session 007, 2026-12-21)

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
- [x] Planification, lot C : spécification validée (C-1 à C-59), conception, ADR 0010, sous-lots C.1 à C.6, menu réorganisé, frise page d'arrivée, revue de code et contrôle de sécurité, mesure C-43 (session 006 ; 617 tests PHP et 142 tests Vitest réussis au commit `39eb8a3`)
