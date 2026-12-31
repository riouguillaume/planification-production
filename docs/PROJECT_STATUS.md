# État du projet

Dernière mise à jour : 2026-12-31 (glisser-déposer des catégories RH ; lot RH fusionné dans `feat/import-altior`)

## Phase courante

Phase 5 (développement). **Authentification développée, 349 tests réussis, recette utilisateur en attente** (étape 14 de `/fonctionnalite` non faite), fusionnée dans `main` le 2026-12-21. **Planification, lot A (paramétrage) développé, 456 tests réussis, recette utilisateur en attente** (reportée par l'utilisateur), fusionné dans `main` le 2026-12-21. Dépôt distant GitHub privé en place. Lot B (choix de la frise) fait : frise maison en Vue 3 (ADR 0009). **Planification, lot C (frise en consultation, OF, recherche) développé, recette utilisateur en attente** (étapes 1 à 13 de `/fonctionnalite` faites, étape 14 non faite), **fusionné dans `main` le 2026-12-21** sur autorisation de l'utilisateur, sans attendre la recette (reportée, comme celles du lot A et de l'authentification). **Lots D (édition), E (affectations) et refonte visuelle développés, recettes utilisateur en attente, fusionnés dans `main` le 2026-12-22** sur autorisation de l'utilisateur, qui a relu la refonte.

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

- **Planification, lot D (édition sur la frise)** (session 007), développé, **recette utilisateur en attente**, fusionné dans `main` le 2026-12-22 :
  - spécification section 14 de `002-planification.md` (LD1 à LD14, critères D-1 à D-18), rédigée sur consigne de l'utilisateur avec des **choix par défaut à valider** ; conception `specifications/002-lots-d-e-conception.md` ;
  - D.0 refonte de la partie haute (barre d'outils d'une ligne, page sans défilement, notifications, bouton compact, bande de palette ; découpage de `PlanningApp.vue`) ; D.1 et D.2 palette, création par dépôt, étirement, déplacement, fenêtre « Opération », suppression confirmée, ajout au clavier ;
  - **Playwright** retenu pour les tests en navigateur (ADR 0011, proposée) ; base locale dédiée `planification_e2e` ;
  - barre « Traitement » de OF-2 : **défaut non reproduit** (fond violet et texte blanc relevés dans Chrome, test permanent ajouté) ; capture demandée si le défaut persiste ;
  - revue de code et contrôle de sécurité (une passe) : aucun bloquant, aucune vulnérabilité critique, élevée ou moyenne ; corrections commitées (`9dba657`) ;
  - vérifié au commit `9dba657` : `php artisan test` **665 tests réussis (8657 assertions)**, Pint réussi, **213 tests Vitest**, **22 tests Playwright** (bureau et tablette tactile), `npm run build` réussi, `npm audit` et `composer audit` sans vulnérabilité.

- **Planification, lot E (affectations, tableau des ressources, double affectation)** (2026-12-21 et 22), développé, **recette utilisateur en attente**, fusionné dans `main` le 2026-12-22 :
  - affectation de personnes et de machines dans la fenêtre « Opération » par étiquettes et liste déroulante filtrable (demande de l'utilisateur du 2026-12-22, à la place des listes à cocher) ; tableau des ressources en consultation sous la frise ; repère de double affectation ; refus de supprimer une ressource affectée ; journal ;
  - revue de code et audit de sécurité : aucun bloquant, aucun constat critique, élevé ou moyen ; deux défauts importants corrigés ; I-E3 à décider (`SECURITY.md`), F-E1 résolu depuis ; dette DT-014 et DT-015 ;
  - vérifié le 2026-12-22 : **699 tests PHP réussis (8906 assertions)**, Pint réussi, **249 tests Vitest**, **28 tests Playwright** (bureau et tablette tactile simulée), build réussi, `npm audit` et `composer audit` sans vulnérabilité (`league/commonmark` mise à jour) ;
  - mesure E-11 : ouverture environ 1,1 s (seuil 2 s), navigation 0,75 à 0,87 s (seuil 1 s) ; **cocher « Afficher les OF terminés » dépasse 1 s avec Xdebug** (environ 1,4 s ; 0,9 s sans), voir DT-013.

- **Ajustements et refonte visuelle** (2026-12-22), développés, **recette utilisateur en attente**, relus par l'utilisateur et fusionnés dans `main` le 2026-12-22 :
  - tableau des ressources en onglets « Machines » et « Ressources humaines » ; journal d'audit sans nom de personne (F-E1) ;
  - charte révisée sur tous les écrans, menu « Anthracite », connexion en deux panneaux, paramétrage avec recherche et tri (`DESIGN_SYSTEM.md`) ;
  - audit de sécurité et relecture : aucun bloquant, aucun constat critique, élevé ou moyen ; corrections appliquées ; R1, R3 et reliquat de F-E1 à décider (`SECURITY.md`) ;
  - vérifié : **704 tests PHP réussis (8939 assertions)**, Pint réussi, **257 tests Vitest**, **44 tests Playwright**, build réussi, `npm audit` et `composer audit` sans vulnérabilité ;
  - mot de passe demandé une fois par session, pour les seules modifications de comptes (C5 révisée, `5b5901d`) ; ce commit est postérieur à l'audit de sécurité de la refonte ;
  - vérifié avant la fusion, au commit `acdcdd7` : **706 tests PHP réussis (8998 assertions)**, Pint réussi, **257 tests Vitest**, **44 tests Playwright**, build réussi ;
  - non fait : essai sur tablette et téléphone réels, lecteur d'écran réel.

## En cours

- **Catégories et entrées RH** (demande de l'utilisateur, 2026-12-30 ; section 21 de `002-planification.md`, ADR 0018) : développé sur `feat/categories-rh`, **fusionné dans `feat/import-altior` le 2026-12-31** (`0103571`) ; fichiers publics de cette version constatés en production le même jour (dépôt à 8 h 03). Une migration additive (`2026_12_30_100000`), appliquée en développement ; **exécution en production non vérifiée**. Aucune dépendance. **Révision du 2026-12-31** (demande du client ; LK3, LK11, HR-12 à HR-15, révision de l'ADR 0018) : bulles des catégories à côté des onglets, glisser-déposer, étirement et déplacement des entrées, par un moteur de gestes commun avec les opérations. Vérifié pour cette révision : **986 tests PHP (10929 assertions)**, Pint, **435 tests Vitest**, **170 tests Playwright** (bureau et tablette simulée), build réussi ; relecture indépendante faite, un constat important (défilement automatique dans un tableau bas) corrigé, puis seconde passe sans constat bloquant ni important. Non fait : tablette réelle, étirement sous Firefox. Vérifié pour la première version, le 2026-12-31 : **986 tests PHP réussis (10929 assertions)**, Pint réussi, **423 tests Vitest**, **168 tests Playwright** (bureau et tablette simulée), build réussi, `composer audit` et `npm audit` sans vulnérabilité. Audit de sécurité du 2026-12-30 et relecture indépendante du 2026-12-31 : aucun constat bloquant ni important ; mineurs restants dans `TODO.md`. **RH-M1 et RH-M2 (`SECURITY.md`) toujours à décider : à trancher avant toute saisie réelle.** **Recette utilisateur en attente** (B6).
- **Client non répété et onglet « Ressources humaines » en premier** (demandes de l'utilisateur, 2026-12-30 ; LE3, E-4 et LP3 de `002-planification.md`) : client omis des barres du tableau des ressources et des cases du PDF s'il figure déjà dans l'intitulé. Développé sur `feat/libelles-ressources`, **fusionné dans `feat/import-altior` et déployé le 2026-12-30**. Ni migration, ni dépendance. Vérifié le 2026-12-30 : **950 tests PHP réussis (10464 assertions)**, Pint réussi, **404 tests Vitest**, **164 tests Playwright**, build réussi. Pas de relecture indépendante. **Recette utilisateur en attente** (B4-13).
- **Export PDF du planning des ressources humaines** (demande de l'utilisateur, 2026-12-29 ; section 20 de `002-planification.md`, ADR 0017) : jour en A4 portrait, semaine en A4 paysage, composé par dompdf. Développé sur `feat/export-pdf-ressources`, **fusionné dans `feat/import-altior` et déployé le 2026-12-30**. URL du PDF relative depuis le 2026-12-30 (PDF-9) ; blocage de Chrome en local : AN-011. Cinq dépendances vulnérables mises à jour le 2026-12-29 (`14ba637`), `composer audit` sans avis. Vérifié le 2026-12-30 avec ces versions : **939 tests PHP réussis (10448 assertions)**, Pint réussi, **392 tests Vitest**, **164 tests Playwright**, build réussi. Bouton « Exporter PDF » fonctionnel ; le design du PDF jour sera affiné plus tard (utilisateur, 2026-12-29). Aucune migration, une dépendance ajoutée. Vérifié le 2026-12-29 : **934 tests PHP réussis (10410 assertions)**, Pint réussi, **392 tests Vitest**, **164 tests Playwright** (bureau et tablette simulée), build réussi. **Recette utilisateur en attente**. Ni relecture indépendante, ni essai sur tablette réelle.
- **Défilement aux bords de la frise** (demande de l'utilisateur, plan validé le 2026-12-24 ; D-23 de `002-planification.md`) : développé sur `feat/frise-defilement-bords`, créée depuis `feat/import-altior`, **fusionné dans `feat/import-altior` et déployé le 2026-12-24**. Aucune migration, aucun changement serveur. Vérifié le 2026-12-24 : **899 tests PHP réussis (10118 assertions)**, Pint réussi, **365 tests Vitest**, **134 tests Playwright** (bureau et tablette simulée), build réussi. Relecture indépendante faite : un constat bloquant et deux importants corrigés, avec un test chacun. **Recette utilisateur en attente** ; tablette réelle non essayée.
- **Bandeau des mois, barres des ressources « OF · client · intitulé » et filtre « OF terminés » en bascule** (demandes de l'utilisateur, 2026-12-24 ; D-24, LE3 et E2 bis de `002-planification.md`) : développé sur `feat/frise-bandeau-mois`, créée depuis `feat/frise-defilement-bords`, **fusionné dans `feat/import-altior` et déployé le 2026-12-24**. Aucune migration, aucun changement serveur. Vérifié le 2026-12-24 : **899 tests PHP réussis (10118 assertions)** avec `XDEBUG_MODE=off`, Pint réussi, **373 tests Vitest**, **148 tests Playwright** (bureau et tablette simulée), build réussi. Avec Xdebug, deux lancements PHP ont échoué : fichier temporaire verrouillé par Windows (`unlink`, test d'import différent à chaque fois), puis mémoire de 128 Mo épuisée pour la suite complète. Pas de relecture indépendante. **Recette utilisateur en attente** (B4-11 à B4-14).
- **Couleurs des types d'opérations** (demande de l'utilisateur, plan validé le 2026-12-24 ; E16 bis révisé, ADR 0016) : 20 teintes ou couleur personnalisée, stockage « #RRGGBB », texte calculé. Développé sur `feat/couleurs-types-operations`, **fusionné dans `feat/import-altior` et déployé le 2026-12-24**. **Une migration** (`2026_12_24_100000`), appliquée en développement et en production (vérifié le 2026-12-31). Vérifié le 2026-12-24 : **915 tests PHP réussis (10228 assertions)**, Pint réussi, **383 tests Vitest**, **152 tests Playwright** (bureau et tablette simulée), build réussi. Pas de relecture indépendante consignée. **Recette utilisateur en attente** (B4-15 et B4-16).
- **Refonte du formulaire d'un type d'opération et de la page d'un compte** (demande de l'utilisateur, 2026-12-24 ; `DESIGN_SYSTEM.md` § 4 et 5) : développée sur `feat/refonte-types-comptes`, **fusionnée dans `feat/import-altior` et déployée le 2026-12-24**. Aucune migration propre, aucune dépendance, aucun changement de droits ni de la frise. Côté serveur, un seul changement : un refus de suppression mène toujours à la page de suppression. Vérifié le 2026-12-24 : **917 tests PHP réussis (10311 assertions)**, Pint réussi, **390 tests Vitest**, **156 tests Playwright** (bureau et tablette simulée), build réussi. Relecture indépendante faite : aucun constat bloquant ni important, quatre mineurs corrigés. Suites relancées après la fusion : mêmes nombres ; un test Playwright, en échec au premier passage (vues Blade compilées au même instant par PHPUnit et Playwright après `view:clear`, refus de renommage par Windows), réussi une fois rejoué seul. **Recette utilisateur en attente** (B4-17 et B4-18) ; tablette réelle et lecteur d'écran non essayés.
- **Ressource humaine liée au compte** (ADR 0014, section 19 de la spécification 002) : développée le 2026-12-23, **fusionnée dans `feat/import-altior`** (`f4dca94`) et **déployée en production** (indiqué par l'utilisateur le 2026-12-24). Première recette : doublon constaté, prévention et fusion ajoutées le même jour (LR9, LR10) ; **recette du doublon à refaire**. Deux migrations.
- **Suppression d'un compte** (ADR 0015, décisions S1 à S7 de la spécification 001) : développée le 2026-12-23, **fusionnée dans `feat/import-altior`** (`f4dca94`) et **déployée en production** (indiqué par l'utilisateur le 2026-12-24). Aucune migration. Audit de sécurité sans constat ouvert au-delà de deux informations (S6 et S7 de `SECURITY.md`) ; 898 tests PHP, 343 Vitest et 112 Playwright réussis. Recette commune (ressources humaines, doublons, suppression) : résultat non consigné.
- **Import des OF depuis Altior** : spécification 003 validée le 2026-12-22 ; **lot 1 (champs client et délai) développé, recette utilisateur en attente** : **719 tests PHP réussis (9063 assertions)**, Pint réussi, **265 tests Vitest**, **46 tests Playwright**, build réussi ; relecture faite (aucun bloquant, un constat important corrigé) ; migration appliquée en développement. **Lot 2 (lecture, contrôle du fichier, aperçu, aucune écriture) développé le 2026-12-22, recette utilisateur en attente** : lecteur interne (ADR 0012), relecture indépendante faite, constats bloquants et importants corrigés. Vérifié : **767 tests PHP réussis (9199 assertions)**, Pint réussi, **270 tests Vitest**, **66 tests Playwright**, build réussi ; export réel lu en entier (27 OF, aucune ligne ignorée). **Lot 3 (confirmation, écriture, journal) développé le 2026-12-22, recette utilisateur en attente** : relecture indépendante et audit de sécurité faits, constats importants et moyens corrigés ; imports simultanés éprouvés (36 manches, aucune incohérence). Menu principal de la frise verrouillé en haut de page (même branche). Vérifié : **788 tests PHP réussis (9364 assertions)**, Pint réussi, **277 tests Vitest**, **72 tests Playwright**, build réussi. Non fait : tablette réelle, lecteur d'écran. Branche `feat/import-altior`, non fusionnée. **Frise, 2026-12-22 (même branche)** : 10 OF au plus avec ascenseur propre, libellé d'OF cliquable, case « OF terminé » dans la fenêtre (D-16 bis, D-19), **recette utilisateur en attente** ; vérifié : 788 tests PHP, Pint, **282 tests Vitest**, **82 tests Playwright**, build réussi. Puis page « Sécurité du compte » refondue et tri personnel depuis l'en-tête « OF » (D-20) : 789 tests PHP, Pint, **287 tests Vitest**, **88 tests Playwright** ; ni relecture indépendante, ni tablette réelle. Puis tri personnel mémorisé dans le navigateur, par utilisateur (D-20) : 789 tests PHP (9370 assertions), Pint, **292 tests Vitest**, **90 tests Playwright**, build réussi ; relecture et audit de sécurité faits (aucun bloquant), constats mineurs corrigés ainsi que S1 et S2 ; S3 à S5 ouverts (`SECURITY.md`) ; recette en attente. Puis quatre semaines affichées au lieu de cinq (C-3 révisé) et largeur réglable de la colonne des OF (D-21) : 789 tests PHP (9370 assertions), Pint, **301 tests Vitest**, **96 tests Playwright**, build réussi ; ni relecture indépendante, ni recette, ni tablette réelle ; mesure C-43 à refaire.
- **Commentaire libre sur une opération** (demande du client, 2026-12-22, même branche ; section 16 de `002-planification.md`) : champ dans la fenêtre « Opération », repère sur la barre, journal sans le texte ; migration `2026_12_22_110000` appliquée en développement. Vérifié avec les corrections d'audit et de tri : **802 tests PHP réussis (9467 assertions)**, Pint réussi, **311 tests Vitest**, **98 tests Playwright** (bureau et tablette simulée), relecture indépendante faite (aucun constat bloquant ni important), build réussi. **Recette utilisateur en attente** ; tablette réelle et lecteur d'écran non essayés.
- **Vues jour, semaine et mois de la frise** (demande du client, 2026-12-22, même branche ; section 17 de `002-planification.md`) : remplacent les quatre semaines glissantes ; vue mémorisée par utilisateur ; aucune migration. Vérifié : **815 tests PHP réussis (9503 assertions)**, Pint réussi, **327 tests Vitest**, **106 tests Playwright** (bureau et tablette simulée), build réussi ; relecture indépendante faite, trois constats importants corrigés avec un test chacun. **Recette utilisateur en attente** ; tablette réelle et lecteur d'écran non essayés ; mesure C-43 à refaire.
- **Barres enrichies, client dans la colonne des OF et poignée de hauteur du tableau des ressources** (demandes de l'utilisateur, 2026-12-23, même branche ; section 18 et D-22 de `002-planification.md`) : retenus par l'utilisateur, bornes de D-22 validées ; aucune migration. Vérifié au commit `9c65ebb` : **815 tests PHP réussis (9503 assertions)**, Pint réussi, **339 tests Vitest**, **112 tests Playwright** (bureau et tablette simulée), build réussi. Ni relecture indépendante, ni tablette réelle ; **recette utilisateur en attente**.
- **Mise en production** : **première mise en production le 2026-12-23** (confirmée par l'utilisateur), sur `https://planification.damsteel.fr`, depuis `feat/import-altior`. **Commit en service : `69ca6a3`, vérifié sur le serveur OVH par l'utilisateur le 2026-12-31** (`HEAD` = `origin/feat/import-altior`), migration des couleurs (`2026_12_24_100000`) exécutée. Les dépôts antérieurs sont **déduits** des dates de dépôt (`Last-Modified`) des fichiers publics, rapprochées des pushs :

  | Dépôt (heure de Paris) | Commit | Indice |
  |---|---|---|
  | 2026-12-23 10:28 | `85a1580` (**premier dépôt**) | `robots.txt`, images et `css/erreurs.css`, 53 s après le push |
  | 2026-12-23 10:35 | `a0791c9` (premiers assets compilés, donc première version utilisable) | Police du build, 22 s après le push |
  | 2026-12-23 15:20 | `7083fcd` | Icône du site |
  | 2026-12-24 17:15 | `68f1b0f` | Assets compilés |
  | 2026-12-30 15:04 | `6d98fc6` | Feuille de style |
  | 2026-12-30 15:59 | `69ca6a3` (**version en service**) | **Vérifié sur le serveur** ; `manifest.json` identique à celui de `fd2034e`, fusionné dans `69ca6a3` |

  Liste peut-être incomplète : un dépôt remplacé par le suivant ne laisse pas de trace. Première version du lot RH : assets en ligne le 2026-12-31 à 8 h 03 (`Last-Modified`), `manifest.json` identique à celui de `0103571` ; commit et migration à vérifier sur le serveur. **Non consignés** : méthode de déploiement détaillée (le serveur contient un dépôt Git), sauvegarde préalable, résultats de la recette (étape 9). En place chez OVH selon l'utilisateur : base MySQL 8.4, PHP 8.4, certificat.
- **Lot C** : recette utilisateur (reportée) (procédure : `sessions/2026-12-21-006-planification-consultation.md`) et validation des **24 choix par défaut** listés dans ce compte rendu.
- Lot F à instruire.

## Restant

- Phase 3 : vérification des extensions PHP côté Apache.
- Planification : recette du lot C ; recette des lots D et E et de la refonte visuelle ; lot F (modifications simultanées et recette complète).
- Phase 5 : écran d'atelier (spécification séparée), planification.
- Mise en production : consigner la méthode et les contrôles (`TODO.md`, « Mise en production »).

## Fonctionnalités applicatives

| Fonctionnalité | État |
|---|---|
| Authentification (mot de passe + TOTP obligatoire, rôles, gestion des comptes, journal, installation) | Développée, 349 tests réussis, **recette utilisateur en attente**. Dans `main` |
| Planification — paramétrage (lot A : types d'opérations, personnes, machines) | Développé, 456 tests réussis, **recette utilisateur en attente** (reportée). Dans `main` |
| Planification — frise en consultation, OF, ordre, recherche, actualisation, inactivité (lot C) ; menu réorganisé, frise page d'arrivée | Développé, 617 tests PHP et 142 tests Vitest réussis au commit `39eb8a3`, **recette utilisateur en attente**. Dans `main` (fusion autorisée sans recette, session 007) |
| Planification — édition des opérations sur la frise (lot D) | Développé, **recette utilisateur en attente**. Dans `main` (2026-12-22) |
| Planification — affectations, tableau des ressources, double affectation (lot E) | Développé, 699 tests PHP, 249 Vitest, 28 Playwright réussis, **recette utilisateur en attente**. Dans `main` (2026-12-22) |
| Import des OF depuis Altior (003), client et délai | Développé, relu et audité, **recette utilisateur en attente**. Branche `feat/import-altior`, non fusionné |
| Planification — commentaire libre sur une opération | Développé, **recette utilisateur en attente**. Branche `feat/import-altior`, non fusionné |
| Planification — vues jour, semaine et mois ; barres enrichies ; hauteur du tableau des ressources | Développé, **recette utilisateur en attente**. Branche `feat/import-altior`, non fusionné |
| Planification — catégories et entrées RH | Développé, **recette utilisateur en attente**. Fusionné dans `feat/import-altior` (2026-12-31) |

## Blocages

Aucun pour le développement. Points de mise en production dont le résultat n'est pas consigné (application déployée, voir « En cours ») :

- **E-mails** : envoi par Microsoft Graph développé le 2026-12-23 (ADR 0013), testé avec une API simulée. Restent l'inscription de l'application dans Entra ID, la limite à la boîte expéditrice et un envoi réel.
- Recettes utilisateur, fusion de `feat/import-altior`, tests sous PHP 8.4. S3 corrigé et redirection HTTPS ajoutée le 2026-12-23 ; HTTPS et adresse IP à contrôler sur OVH.

## Inconnues non bloquantes

- Offre OVH : Perso ou Pro (avant la mise en production ; Pro recommandée pour le SSH).
- Autres sites déclarés dans « Mes sites » ; sortie HTTPS vers Microsoft Graph depuis OVH. Écarts de versions locales : `TECHNICAL_DEBT.md` DT-001.
- Comportement réel sur OVH : adresse IP vue par PHP (`REMOTE_ADDR`) derrière la passerelle, détection du HTTPS, temps de hachage (voir `TECHNICAL_DEBT.md`).
- Hypothèses H1 à H5 de l'aperçu du besoin.

## Points de vigilance

- Deux intervenants écrivent dans ce dépôt : la conversation de cadrage et Claude Code. Pendant la session 004, la conversation de cadrage a commité sur `feat/authentification` (`bb02100`). Ne pas les faire travailler en même temps.
- Sans fichier `.env.testing`, une commande `--env=testing` vise la **base de développement** : un agent a lancé par erreur `migrate:fresh --env=testing`, bloquée avant exécution (session 004). Les tests passent uniquement par `phpunit.xml`.
- MySQL local : `root` sans mot de passe, écoute sur toutes les interfaces (`KNOWN_ISSUES.md` AN-001).
- Le dernier commit de `feat/planification-parametrage` (`ecfd4e8`) a pour message le nom de la branche, hors convention : déjà poussé, laissé tel quel (pas de réécriture de l'historique publié).
- Ne jamais exécuter deux suites de tests en même temps (base `planification_test` partagée) : constaté en session 005, 15 à 40 échecs aléatoires (`TESTING.md`). Après `php artisan view:clear`, ne pas lancer non plus PHPUnit et Playwright ensemble : ils compilent les mêmes vues.
- Branche jetable `spike/frise` (prototypes du lot B), présente dans un espace de travail Git temporaire (`git worktree list`, dossier temporaire de Claude Code) : ne pas la fusionner.
- Lot C : fusionné dans `main` sans recette (autorisation de l'utilisateur, session 007).
- Constats de sécurité F1 à F3, I5, I6 du lot C à décider (`SECURITY.md`) ; dette DT-007 à DT-013 (`TECHNICAL_DEBT.md`).
- Aucun test automatisé de mise en page ni de mesure de temps : le menu et C-43 ont été mesurés une seule fois (DT-006, DT-013).
- Ne pas charger `PlanningVolumeSeeder` en développement sans nécessité : 160 OF « VOL- » impossibles à retirer d'un bloc (AN-008).
- Pour tester l'expiration de session, `SESSION_LIFETIME` peut être réduit temporairement dans `.env` : le **remettre à 120** ensuite.
- Tests JavaScript : `npm test`, à ajouter aux vérifications avant commit (`TESTING.md`).

## Prochaine action recommandée

Priorité donnée par l'utilisateur le 2026-12-22 : développer les lots 1 à 3 de la spécification 003 (import Altior) : fait, recette des trois lots en attente (procédure, avec la frise et « Sécurité du compte » : `specifications/003-recette.md`), puis fusion de `feat/import-altior` sur accord. Autres recettes en attente :

1. Recette du lot C (procédure et 24 choix par défaut : `sessions/2026-12-21-006-planification-consultation.md`).
2. Recette des lots D et E (procédure : `sessions/2026-12-22-007-planification-edition-affectations.md` ; choix marqués [défaut], sections 14 et 15 de `002-planification.md`), dont un essai sur tablette réelle, et recette de la refonte visuelle ; puis sort de `spike/frise`.
3. Recette utilisateur de l'authentification et du lot A (procédures des comptes rendus 004 et 005), reportée par l'utilisateur.
4. Lot F : instruire la spécification.
