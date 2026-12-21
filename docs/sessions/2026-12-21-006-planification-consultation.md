# Session 006 — Planification : lot C (frise en consultation, OF, ordre, recherche, actualisation)

- Date : 2026-12-21
- Intervenant : Claude Code (session principale et agents `business-analyst`, `software-architect`, `database-architect`, `backend-developer`, `frontend-developer`, `qa-engineer`, `code-reviewer`, `security-auditor`, `documentation-manager`).
- Objectif : spécifier, concevoir et développer le lot C de la planification (spécification 002) jusqu'à la procédure de recette ; en parallèle, fusionner le lot A et mettre en place le dépôt distant.

## Travail réalisé

1. **Début de session** : dépôt distant GitHub privé ; fusion du lot A dans `main` autorisée par l'utilisateur sans attendre sa recette (`b546a2d`, `d0c7126`).
2. **Spécification du lot C** (`business-analyst`) : décisions LC1 à LC13, cas particuliers QC1 à QC43, critères C-1 à C-51 validés par l'utilisateur ; ajout de la barre de recherche (LC7, C-44 à C-51) ; commit `7756783`, poussé.
3. **Conception** (`software-architect`, `database-architect`) : `specifications/002-lot-c-conception.md` (schéma, demi-journées en index entier, ordre en entiers espacés sous verrou, contrats JSON, inactivité) ; ADR 0010 (Vitest).
4. **Développement en six sous-lots**, backend et frontend en parallèle sur des fichiers distincts, un commit local par sous-lot (consigne d'accélération de l'utilisateur) :
   - C.1 frise en consultation (`d1b598d`) : jalon « frise visible à l'écran » annoncé à l'utilisateur ;
   - C.2 gestion des OF, concurrence, journal, archivage d'un type utilisé ; menu réorganisé et largeur adaptative après les retours de l'utilisateur (`70c0b3b`) ;
   - C.3 ordre manuel côté serveur ; page d'accueil supprimée, frise page d'arrivée (`29b309c`) ;
   - C.3 à C.5 côté client : glisser, monter / descendre, recherche, actualisation (`ff7f340`) ;
   - C.5 et C.6 : expiration de session sans activité, jeu de volume (`39eb8a3`).
5. **Retours de l'utilisateur sur la frise** intégrés en cours de lot : décision LC14 (menu, largeur, critères C-52 à C-58), défaut de tri « OF-0125 avant OF-2 » corrigé (C-58), décision LC15 (page d'arrivée, C-59).
6. **Revue de code et contrôle de sécurité** : une seule passe, en fin de lot (consigne de l'utilisateur). Corrections commitées dans `c7ccc5f`.
7. **Mesure de volume C-43** par la session principale (résultats ci-dessous).
8. **Documentation de fin de lot** (`documentation-manager`) : ce compte rendu, `BUSINESS_RULES.md` rempli (accord de l'utilisateur), `PROJECT_STATUS.md`, `TODO.md`, `CHANGELOG.md`, `DATABASE.md`, `ARCHITECTURE.md`, `TECH_STACK.md`, `TESTING.md`, `SECURITY.md`, `TECHNICAL_DEBT.md`, `KNOWN_ISSUES.md`, `DESIGN_SYSTEM.md`, note datée dans l'ADR 0010, index des ADR, statut de la conception du lot C.

## Commits

| Commit | Contenu | Poussé |
|---|---|---|
| `7756783` | Spécification du lot C validée | Oui (`origin/feat/planification-consultation`) |
| `d1b598d` | Lot C.1 : frise en consultation | Oui |
| `70c0b3b` | Lot C.2 : gestion des OF, menu | Oui |
| `29b309c` | Lot C.3 : ordre côté serveur, page d'arrivée | Oui |
| `ff7f340` | Lots C.3 à C.5, côté client | Oui |
| `39eb8a3` | Lots C.5 et C.6 : inactivité, jeu de volume | Oui |
| `c7ccc5f` | Corrections de la revue du lot C | Oui |
| `2cb6641` | Documentation de fin du lot C | Oui |

Branche `feat/planification-consultation`, non fusionnée. Consigne de l'utilisateur : rien sur GitHub avant la fin du lot ; branche poussée en fin de lot (le contrôle automatique de Claude Code a d'abord bloqué l'envoi, l'utilisateur l'a autorisé).

## Fichiers créés

Voir `git diff --stat b546a2d..HEAD` (129 fichiers, 13 375 lignes ajoutées). Principaux : migrations `2026_12_21_120000` et `120001` ; `app/Support/HalfDay.php` ; `app/Models/{ManufacturingOrder,Operation}.php` ; `app/Actions/Planning/*` ; `app/Services/Planning/*` ; `app/Exceptions/ManufacturingOrder*.php` ; `app/Http/{Controllers,Requests}/Planning/*` ; `app/Http/Resources/*` ; `app/Http/Middleware/TrackUserActivity.php` ; `app/Rules/UniqueManufacturingOrderNumber.php` ; `database/seeders/Planning{Demo,Volume}Seeder.php` ; `resources/js/planning/*` (17 fichiers) ; `resources/js/navigation.js` ; `resources/css/planning.css` ; `resources/views/planning/index.blade.php` ; `resources/views/layouts/partials/navigation.blade.php` ; `vitest.config.js` ; `tests/js/*` ; tests PHP `tests/Feature/Planning/*`, `Auth/InactivityTest`, `Auth/LandingPageTest`, `Ui/MainNavigationTest`, `Unit/HalfDayTest`, `Unit/ManufacturingOrderNaturalSortTest`. Documentation : `specifications/002-lot-c-conception.md`, ADR 0010, ce compte rendu.

## Fichiers modifiés

Code : `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Enums/AuditEvent.php`, `app/Actions/Settings/DeleteOperationType.php`, vues de connexion, d'enrôlement TOTP et du gabarit, `package.json`, `vite.config.js`, `resources/css/app.css`. Supprimés : `DashboardController.php`, `dashboard.blade.php`.

Corrections de revue (`c7ccc5f`) : `TrackUserActivity.php` (commentaire), `AppServiceProvider.php` (trois limiteurs regroupés, message commun), `bootstrap/app.php`, `ModalDialog.vue` (retrait d'un `role="dialog"` redondant), `PlanningApp.vue`, `routes/web.php`, et quatre fichiers de tests.

## Décisions prises

Décisions de l'utilisateur pendant la session :

- Volume : environ 30 OF ouverts en général, 80 au maximum (remplace un premier chiffrage de 20 / 50).
- Barre de recherche ajoutée au lot C (LC7) ; QC35 à QC43 acceptées, QC37 modifiée (ponctuation et espaces ignorés ; unicité des numéros inchangée).
- Seuils de C-43 : 2 s à l'ouverture, 1 s en navigation et actualisation, 0,2 s par caractère ; à refaire sur OVH.
- Six recommandations de l'analyste acceptées, dont 1024 px en paysage comme largeur de référence de la tablette (LC13) ; critères C-1 à C-51 validés.
- Outil de test JavaScript accepté d'avance s'il sert au développement seul, est maintenu et si `npm audit` ne signale rien (ADR 0010).
- Accélération du lot : rien sur GitHub avant la fin du lot, un commit local par sous-lot, conception lancée sans attendre la fin de l'analyse, développement parallèle, tests ciblés puis suite complète une fois par sous-lot, documentation en fin de lot, une seule passe de revue et de sécurité, choix les plus simples appliqués et notés pour validation.
- Retours sur la frise (LC14) : menu réorganisé sans barre de défilement, repli derrière un bouton sur écran étroit, page sans défilement horizontal, colonnes qui s'élargissent ; repli vérifié à 1024 px exactement.
- Page d'accueil supprimée ; la frise devient la page d'arrivée (LC15).
- Accord pour remplir `BUSINESS_RULES.md` par un résumé des règles validées.

## Choix par défaut à valider par l'utilisateur

Appliqués faute de règle, selon la consigne « proposition la plus simple, notée pour validation ». Chacun peut être changé.

1. **Origine des demi-journées** : les demi-journées sont comptées depuis le lundi 3 janvier 2000 (index entier ; invisible à l'écran).
2. **Déplacement dont l'ancre a disparu** (l'OF de référence a été supprimé entre-temps) : refus 409 « La frise a changé : réessayez. », puis rechargement.
3. **Session expirée** : message « Votre session a expiré. Reconnectez-vous. » affiché sur la page de connexion.
4. **Tri naturel à valeur égale** (« OF-125 » et « OF-0125 ») : le numéro sans zéro de tête d'abord, puis l'ordre de création.
5. **Retrait de `@vue/test-utils`** (5 vulnérabilités modérées) : les tests de composants montent Vue directement sous jsdom.
6. **Teinte orange du jour courant**, hors de la palette du design system (`DESIGN_SYSTEM.md`, écarts à valider).
7. **Second chargement des données de démonstration** refusé (message listant les OF existants).
8. **Largeur minimale d'une demi-journée** : 20 px ; en dessous, la frise défile dans son cadre.
9. **Adresse de la frise** : `/planning` (convention des adresses en anglais) et non `/planification`.
10. **Page de connexion ouverte en étant connecté** : renvoi vers la frise.
11. **Pages d'erreur** : le lien « Retour à l'accueil » mène désormais à la frise (l'adresse `/` y redirige) ; faut-il le renommer, par exemple « Retour à la planification » ?
12. **OF placé par rapport à lui-même** (ancre = OF déplacé) : refusé.
13. **Actions d'une ligne d'OF** (modifier, terminer ou rouvrir, supprimer) regroupées derrière un bouton « ⋯ ».
14. **Pas de contrôle de saisie côté client** : longueurs, caractères et doublons sont contrôlés par le serveur seul, les erreurs s'affichent sous les champs.
15. **Recherche** : une saisie faite seulement de ponctuation équivaut à aucune recherche ; un mot saisi doit être trouvé entièrement dans le numéro ou entièrement dans la description (il ne chevauche pas les deux).
16. **Actualisation non suspendue** quand l'onglet est en arrière-plan.
17. **« Rester connecté »** : une entrée « session prolongée » au journal toutes les 2 heures, soit jusqu'à environ 12 par jour et par poste laissé ouvert sur la frise.
18. **Écriture après expiration avec « Rester connecté »** : exécutée après reconnexion silencieuse par le cookie (l'expiration naturelle de Laravel aurait répondu 419).
19. **Constats de sécurité faibles** : F1, ajouter un limiteur sur la lecture de la frise ? F2, journaliser « Rétablir le tri » ? F3, ajouter un second verrou aux seeders de démonstration et de volume (en plus de `APP_ENV`) ?
20. **Découpage de `PlanningApp.vue`** (881 lignes de script) en composables au début du lot D.
21. **Outil de test en navigateur** (Playwright ou Laravel Dusk) pour automatiser les mesures de mise en page et de temps ? Nouvelle dépendance de développement, à justifier par ADR.
22. **Journal** : le champ « description » d'un OF est affiché avec le libellé « Descriptif » (libellé commun avec les machines).
23. **Déplacement réussi** annoncé aux seuls lecteurs d'écran, sans message visible.
24. **Message de dépassement de limite** commun au paramétrage, aux OF et aux déplacements : « Trop de modifications en peu de temps. Patientez quelques instants avant de réessayer. »

## Tests effectués et résultats

Vérifications exécutées par la session principale (rapportées ici, non réexécutées par `documentation-manager`) :

| Vérification | Résultat |
|---|---|
| `php artisan test` au commit `39eb8a3` (exécution seule) | 617 tests réussis, 8028 assertions |
| `vendor/bin/pint --test` | Réussi |
| `npm test` (Vitest) | 142 tests réussis |
| `npm run build` | Réussi |
| `npm audit`, `composer audit` | Aucune vulnérabilité |
| Suite complète au commit `c7ccc5f` (corrections de revue) | Exécuté par la session principale : 617 tests PHP réussis (8028 assertions), Pint réussi, 142 tests Vitest réussis, build réussi |
| Menu dans Chrome sans interface (cadres de largeur exacte, super administrateur au nom de 32 caractères) | 1024 px : menu complet sur une ligne, sans défilement ni débordement, bouton « Menu » masqué ; 1023 px : replié ; 360 px : replié, ouvert en liste verticale. Mesure ponctuelle, sans test automatisé |
| Revue de code | Aucun bloquant ; dette I1, M4, M6, M7, M11, M12 (`TECHNICAL_DEBT.md` DT-007 à DT-012) |
| Contrôle de sécurité | Aucune vulnérabilité critique, élevée ou moyenne ; F1 à F3, I5, I6 à décider (`SECURITY.md`) |
| Recette utilisateur | **Non faite** |

Vérifications exécutées par `documentation-manager` : commandes Git de consultation seulement (`git log`, `git diff --stat`, `git status`, `git rev-parse`, `git worktree list`).

### Mesure C-43

Verdict : **les trois seuils sont respectés sur le poste local**. À refaire par HTTP réel (connexion et TOTP), puis sur l'hébergement OVH avant la mise en production.

- Conditions : Windows 11 Pro, PHP 8.3.6 avec Xdebug en mode `develop` (comme l'Apache de WampServer), MySQL 8.3.0, Chrome 159 sans interface et sans GPU ; largeurs 1344, 1024 et 1002 px ; temps réel (le temps virtuel de Chrome faussait les chiffres et a été écarté).
- Données : `PlanningVolumeSeeder` chargé dans la base de test, dans une transaction annulée (base de développement non touchée) : 160 OF dont 80 ouverts (8 sans opération), 1 080 opérations visibles (1 880 avec les OF terminés) ; réponse JSON de 128 ko (202 ko avec les OF terminés).
- Serveur (requête et sérialisation, 10 répétitions, médiane / maximum) : avec Xdebug 343 / 349 ms sans les OF terminés, 555 / 566 ms avec ; sans Xdebug 85 / 87 ms et 131 / 135 ms.
- Total estimé (serveur avec Xdebug + rendu client) : ouverture environ 0,75 s (maximum environ 1 s) pour 2 s ; « Semaine suivante » et « Aujourd'hui » environ 0,5 s pour 1 s ; cocher « Afficher les OF terminés » environ 0,79 s pour 1 s (cas le plus serré) ; « Actualiser maintenant » environ 0,45 s et actualisation automatique environ 0,39 s pour 1 s ; recherche, par caractère : médiane 33 ms, maximum 150 ms pour 0,2 s (marge faible : le retour arrière de 10 à 80 lignes coûte 127 à 150 ms).
- Limites : total obtenu par addition (JSON statique côté client ; serveur mesuré séparément, sans HTTP, sans middlewares ni session) ; page de mesure sans le menu ; actualisation automatique déclenchée en appelant directement le rappel du minuteur. Marges faibles inscrites en DT-013 et AN-009.

## Problèmes rencontrés

- `@vue/test-utils` apportait 5 vulnérabilités modérées : retiré pour respecter la condition de l'utilisateur.
- Tri naturel : `strnatcmp` rangeait « OF-0125 » avant « OF-2 » (zéros de tête traités comme une partie décimale) ; comparateur réécrit (C-58).
- Session : le pilote `database` aurait prolongé la session à chaque actualisation ; middleware `TrackUserActivity` ajouté.
- Temps virtuel de Chrome inutilisable pour la mesure C-43 : mesure refaite en temps réel.

## Problèmes non résolus

- Recettes utilisateur de l'authentification, du lot A et du lot C.
- Suite complète au commit `c7ccc5f` confirmée (617 PHP, 142 Vitest) ; documentation de fin de lot commitée et branche poussée sur GitHub (autorisation permanente de fin de lot).
- 24 choix par défaut à valider ; constats de sécurité F1 à F3, I5, I6 à décider.
- Aucun test automatisé de mise en page ni de temps (DT-006, DT-013).
- Mesure C-43 à refaire par HTTP réel puis sur OVH.
- Ordre de démonstration éventuellement incorrect en base de développement (AN-010) : « Rétablir le tri par numéro » le corrige.

## Procédure de recette du lot C

À dérouler sous WampServer, sur `http://planification.local`, dans l'ordre. Aucune commande de cette procédure ne supprime de données. Cocher chaque ligne ; noter tout écart avec le numéro du critère.

### Prérequis

1. Branche `feat/planification-consultation` active (commit `c7ccc5f` ou postérieur), `npm run build` fait.
2. Migrations appliquées sur la base de développement : `php artisan migrate:status` (lecture seule) doit montrer `2026_12_21_120000` et `120001` comme exécutées (PHP : `C:\wamp64\bin\php\php8.3.6\php.exe`).
3. Données de démonstration chargées en développement (OF-2, of-3, OF-4, OF-10, OF-12, OF-21, OF-0125, et OF-7, OF-8 terminés). Si elles manquaient : `php artisan db:seed --class=PlanningDemoSeeder` (refusé s'il est déjà passé, ne supprime rien).
4. **Ne pas charger le jeu de volume** (`PlanningVolumeSeeder`) sauf pour refaire la mesure C-43 : il ajoute 160 OF « VOL-001 » à « VOL-180 » que l'application ne permet de retirer qu'en les supprimant un par un depuis la frise (AN-008).
5. Deux navigateurs (par exemple Chrome et Edge, ou Chrome et une fenêtre privée) et, si possible, trois comptes : un administrateur, un utilisateur, et un second compte quelconque. Dans le second navigateur, **ne pas cocher « Rester connecté »** si c'est le même compte que le premier : chaque connexion qui le coche annule « Rester connecté » sur les autres appareils (M1).
6. Pour les mesures de largeur : outils de développement du navigateur (F12), mode « appareil » (Ctrl+Maj+M), largeur saisie à la main.

### A. Page d'arrivée et menu

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| A1 | Se déconnecter, ouvrir `http://planification.local/`, se connecter (mot de passe, TOTP) | Renvoi vers la connexion, puis arrivée sur la frise (`/planning`) ; entrée « Planification » soulignée | C-59 (a, d, f) |
| A2 | Déconnecté, ouvrir `/settings/machines`, se connecter | Arrivée sur la liste des machines, pas sur la frise | C-59 (b) |
| A3 | Connecté, ouvrir `/login` | Renvoi vers la frise | C-59 (e), choix 10 |
| A4 | Regarder le menu ; cliquer sur le logo | Pas d'entrée « Accueil » ; « Planification », « Paramétrage », « Administration » à gauche, nom à droite ; le logo mène à la frise | C-52, C-59 (f), C-39 |
| A5 | Administrateur : ouvrir « Administration » à la souris, puis au clavier (Tab, Entrée), fermer par Échap, puis par un clic à l'extérieur | Sous-menu « Comptes », « Journal » ; fermeture par Échap avec retour du focus sur le bouton | C-52, C-53 |
| A6 | Ouvrir le menu du nom ; « Se déconnecter » | « Sécurité du compte » et « Se déconnecter » ; déconnexion effective | C-53 |
| A7 | Compte « utilisateur » | Pas d'entrée « Administration » ; « Planification » et « Paramétrage » visibles | C-52, C-39 |
| A8 | Largeur 1024 px exactement | Menu complet sur une ligne, sans barre de défilement ni bouton « Menu » | C-54 |
| A9 | Largeur 1023 px, puis 360 px ; ouvrir « Menu », puis « Administration » | Entrées repliées derrière « Menu » ; liste verticale ; sous-menu déplié en place ; jamais de barre de défilement | C-54 |

### B. Frise : affichage et navigation

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| B1 | Ouvrir la frise | Cinq semaines du lundi de la semaine en cours au dimanche de la cinquième ; 70 colonnes M / A ; semaines ISO ; week-ends grisés ; colonne du jour teintée ; période en toutes lettres | C-3, C-4, C-7 |
| B2 | « Semaine suivante », « Semaine précédente », « Aujourd'hui » | Décalage d'une semaine ; retour à la fenêtre de B1 | C-5 |
| B3 | Cliquer sur « Semaine suivante » jusqu'à afficher le 28 mars 2027, puis le 31 octobre 2027 | Ces jours ont deux demi-journées, sans décalage des jours suivants | C-6 |
| B4 | Ligne OF-2 | Trois opérations chevauchantes sur trois pistes ; la quatrième, qui commence quand la première finit, reprend la première piste | C-9 |
| B5 | Lignes OF-10 et OF-12 | Repères de débordement au bord gauche, droit, ou des deux côtés ; info-bulle avec les dates réelles | C-10 |
| B6 | Ligne OF-4 | Ligne vide | C-12 |
| B7 | Cliquer sur une barre, ou la sélectionner au clavier et appuyer sur Entrée | Aucun effet ; aucune création, modification ni déplacement d'opération possible | C-8, C-11 |
| B8 | Survoler une barre | Info-bulle : type, numéro d'OF, période | C-8 |
| B9 | Cocher « Afficher les OF terminés » | OF-7 et OF-8 apparaissent à leur place avec « Terminé », OF-7 avec ses opérations ; décocher les masque | C-18, C-19 |
| B10 | Dans le second navigateur, naviguer et cocher le filtre ; recharger la page du premier | Le premier n'est pas affecté ; au rechargement, fenêtre de B1 et filtre décoché | C-37 |
| B11 | Grand écran (au-delà de 1400 px) | Les colonnes occupent toute la largeur, sans défilement horizontal | C-57 |
| B12 | 1024 px | La page ne défile pas horizontalement ; titre, boutons et filtre visibles (les boutons passent à la ligne) ; seule la frise défile dans son cadre, échelle fixe en haut, colonne des OF fixe à gauche ; description longue de OF-10 tronquée, complète dans l'info-bulle | C-40, C-55, C-56 |

### C. Gestion des OF

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| C1 | « Nouvel OF » : numéro « OF-30 », description vide | Fenêtre fermée, message de confirmation, OF-30 en **fin de liste** | C-13, C-14 |
| C2 | « Nouvel OF » : « of-12 », puis «  OF-12  » | Refus « Un OF porte déjà ce numéro. » sous le champ, fenêtre ouverte | C-15 |
| C3 | « Nouvel OF » : numéro de 51 caractères | Refus avec message ; 50 caractères acceptés | C-14 |
| C4 | Bouton « ⋯ » de OF-21, « Modifier… » : changer la seule description | Enregistré ; OF-21 reste à sa place | C-16 |
| C5 | « Modifier… » de OF-30 : numéro « OF-31 » | OF-31 passe en fin de liste | C-16 |
| C6 | « Modifier… » de OF-31 : numéro « of-31 » | Enregistré ; place inchangée | C-16 |
| C7 | « ⋯ », « Marquer terminé » sur OF-21 | Pas de confirmation ; OF-21 disparaît ; visible avec le filtre ; « Rouvrir » le rend visible sans filtre, à sa place | C-18, C-19 |
| C8 | Filtre coché : « Modifier… » sur OF-7 (terminé) | Modification possible sans rouvrir | C-18 |
| C9 | « ⋯ », « Supprimer… » sur OF-10 ; annuler ; puis recommencer et confirmer | La confirmation rappelle « OF-10 », le nombre d'opérations et le caractère définitif ; annuler ne supprime rien ; confirmer supprime l'OF et ses opérations | C-17 |

### D. Modifications simultanées (deux navigateurs, A et B)

Les actions sans fenêtre doivent être faites dans B **moins de 60 secondes** après celles de A, avant l'actualisation automatique.

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| D1 | A et B ouvrent « Modifier… » de OF-12. A change la description et enregistre. B change aussi la description et enregistre | B : refus « Cet OF a été modifié par un autre utilisateur… » ; la saisie de B reste affichée à côté des nouvelles valeurs ; B enregistre à nouveau : accepté | C-26 |
| D2 | Pendant que la fenêtre de B est ouverte, attendre plus d'une minute | Pas d'actualisation tant que la fenêtre est ouverte ; elle a lieu à la fermeture | C-26 (LC9), C-29 |
| D3 | A modifie OF-2 ; B, sans actualiser, fait « Marquer terminé » sur OF-2 | Refus, OF rechargé, rien n'est relancé ; B relance « Marquer terminé » : accepté | C-26 (LC8) |
| D4 | A supprime OF-31 ; B, sans actualiser, fait « Modifier… » puis enregistre (ou « monter ») sur OF-31 | « Cet OF n'existe plus. », frise rechargée | C-27 |
| D5 | A déplace OF-4 ; B, sans actualiser, déplace OF-21 | Les deux déplacements sont conservés après actualisation | C-25 |

### E. Ordre des lignes

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| E1 | « Rétablir le tri par numéro » ; annuler ; recommencer et confirmer | Annuler ne change rien ; confirmer donne OF-2, of-3, OF-4, OF-10, OF-12, OF-21, OF-0125 (OF-2 avant OF-10 avant OF-0125) ; avec le filtre, OF-7 et OF-8 à leur place naturelle | C-20, C-24, C-58 |
| E2 | Glisser la ligne OF-0125 en tête ; recharger la page | Ordre conservé après rechargement | C-21 |
| E3 | Au clavier seul : Tab jusqu'à « monter » d'une ligne, Entrée, puis Espace | La ligne monte d'un cran à chaque appui ; le focus reste sur la ligne ; « monter » désactivé sur la première ligne, « descendre » sur la dernière | C-22 |
| E4 | Filtre décoché : « descendre » sur la ligne au-dessus d'un OF terminé masqué | Le cran ignore les OF masqués | C-22 |
| E5 | Second navigateur, sans action | Le nouvel ordre apparaît en moins de 60 secondes | C-23 |

### F. Recherche

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| F1 | Saisir « of12 », puis « OF 12 » | OF-12 affiché, au fil de la saisie | C-44 |
| F2 | Saisir « 12 » | OF-12 (« Bride 120 mm ») et OF-0125 | C-44 |
| F3 | Saisir « percage », puis « bride inox » | of-3 (« Perçage du bâti »), puis OF-2 (« Bride DN150 inox ») | C-44 |
| F4 | Saisir « carter » filtre décoché, puis cocher le filtre | « Aucun OF ne correspond à la recherche. » avec l'invitation à cocher le filtre ; puis OF-7 apparaît | C-45, C-49 |
| F5 | Saisir « zzz » | Aucune ligne, message « Aucun OF ne correspond à la recherche. » | C-49 |
| F6 | Recherche active : essayer de glisser une ligne, « monter », « descendre », « Rétablir le tri » | Impossible ; boutons visibles mais désactivés ; aide « Effacez la recherche pour réordonner les lignes. » | C-47 |
| F7 | Comparer l'ordre des lignes trouvées à l'ordre sans recherche | Même ordre relatif | C-46 |
| F8 | « Effacer la recherche » | Toutes les lignes reviennent, réordonnancement de nouveau possible | C-48 |
| F9 | Recherche « bride » : « Semaine suivante », attendre une actualisation ; recharger la page | Recherche conservée ; après rechargement, champ vide | C-50 |
| F10 | Recherche « bride » : créer « OF-40 » sans description | L'OF n'apparaît pas ; le message indique qu'il est masqué par la recherche et propose de l'effacer | C-51 |

### G. Actualisation

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| G1 | B crée un OF ; A ne touche à rien | L'OF apparaît chez A en moins de 60 secondes ; « Actualisé à HH:MM » mis à jour | C-28 |
| G2 | A clique sur « Actualiser maintenant » | Actualisation immédiate | C-28 |
| G3 | A fait défiler la frise et place le focus sur un bouton, puis attend une actualisation | Fenêtre, filtre, défilement et focus conservés | C-29 |
| G4 | (Facultatif) Arrêter Apache dans WampServer pendant plus d'une minute, puis le redémarrer | Message « Actualisation automatique impossible ; nouvelle tentative dans une minute. », affichage conservé ; reprise au cycle suivant | C-38 |

### H. Session (inactivité)

Le délai réel est de 2 heures. Pour le constater sans attendre :

1. Dans `.env`, remplacer `SESSION_LIFETIME=120` par `SESSION_LIFETIME=3`. Si la configuration a été mise en cache (`php artisan config:cache`), exécuter `php artisan config:clear`.
2. Se connecter **sans** « Rester connecté », ouvrir la frise, ne plus rien toucher pendant 4 à 5 minutes. Attendu : à l'actualisation suivante, renvoi vers la connexion avec « Votre session a expiré. Reconnectez-vous. » (C-30, choix 3).
3. Se reconnecter, puis cliquer sur « Semaine suivante » toutes les 2 minutes pendant 6 minutes. Attendu : toujours connecté (une action remet le délai à zéro, C-30).
4. (Facultatif) Se connecter **avec** « Rester connecté », attendre 4 à 5 minutes. Attendu : toujours connecté, la frise continue de s'actualiser ; le journal montre une connexion « session prolongée » (C-30, choix 17).
5. **Remettre `SESSION_LIFETIME=120`** dans `.env` (et `php artisan config:clear` si l'étape 1 l'a exigé). Ne pas oublier : à 3 minutes, toute pause déconnecte.

### I. Journal et paramétrage

| # | Action | Résultat attendu | Critères |
|---|---|---|---|
| I1 | Administrateur : « Administration », « Journal », filtrer par « OF créé », « OF modifié », « OF terminé », « OF rouvert », « OF supprimé » | Entrées des étapes C et D, avec auteur, date, numéro ; anciennes et nouvelles valeurs pour une modification ; une seule entrée par suppression, avec le nombre d'opérations | C-31, C-32, C-34 |
| I2 | Chercher une entrée liée à l'ordre | Aucune entrée pour les déplacements ni pour « Rétablir le tri » | C-31 |
| I3 | Compte « utilisateur » : ouvrir `/admin/audit-log` | Accès refusé | C-32 |
| I4 | « Paramétrage », types : renommer un type utilisé par la démonstration ; revenir à la frise | Les barres portent le nouveau nom | C-8 |
| I5 | Supprimer ce type utilisé | Message « archivé » ; listé parmi les archivés ; barres toujours affichées ; « Rétablir » le rend actif ; entrée « Type d'opération archivé » au journal | C-42 |
| I6 | Supprimer un type jamais utilisé | Supprimé réellement | C-42, A-10 |

### Critères non vérifiables à l'écran

Couverts par les tests automatisés : C-1 (accès refusé sans connexion), C-2 (trois rôles, en partie vérifiable avec les comptes disponibles), C-33 (limites de 60 et 300 écritures par minute), C-35, C-36, C-41 (refus en production). C-43 : mesuré par la session principale (ci-dessus). C-49 (annonce aux lecteurs d'écran) : vérifiable seulement avec un lecteur d'écran.

## Prochaine étape

1. Recette utilisateur du lot C (procédure ci-dessus) et validation des 24 choix par défaut.
2. Après recette : fusionner dans `main` sur autorisation (puis pousser `main`), décider du sort de `spike/frise`.
3. Lot D : instruire la spécification.

## Consignes de reprise

1. Lancer `/debut-session`.
2. PHP : `C:\wamp64\bin\php\php8.3.6\php.exe`, `XDEBUG_MODE=off`. Une seule suite PHP à la fois ; jamais `--env=testing`. Tests JavaScript : `npm test`.
3. Vérifier `git status` : la documentation de fin de lot était non commitée à la fin de la rédaction.
4. Ne noter ni l'authentification, ni le lot A, ni le lot C comme terminés avant la recette de l'utilisateur.
5. Vérifier que `SESSION_LIFETIME` vaut 120 dans `.env` si la procédure H a été suivie.
6. La branche `spike/frise` est dans un espace de travail Git temporaire (`git worktree list`) ; s'il a disparu, `git worktree prune`, la branche reste disponible.

## Message de commit proposé

```
docs(planification): clore le lot C (développé, recette en attente)
```
