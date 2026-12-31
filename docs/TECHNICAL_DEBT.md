# Dette technique

### DT-001 — Versions locales différentes de la production
- Créée le : 2026-12-21
- Description : le poste est en PHP 8.3.6 (cible de production : 8.4) et en MySQL 8.3.0, une version « Innovation » qui n'est plus maintenue. La base OVH est en MySQL 8.4 (indiqué par l'utilisateur le 2026-12-22).
- Raison du compromis : démarrer le développement avec les outils déjà installés (décision de l'utilisateur pour PHP).
- Risque si non traitée : un comportement validé en local diffère en production (fonctions PHP, syntaxe SQL, collations, optimiseur).
- Piste de résolution : aligner WampServer (addons PHP 8.4 et MySQL correspondants), relancer toute la suite de tests avant la première mise en production.

### DT-002 — Comportements de sécurité non vérifiables hors OVH
- Créée le : 2026-12-21
- Description : adresse IP vue par PHP derrière la passerelle OVH, détection du HTTPS, et temps de hachage bcrypt (risque d'énumération par le temps sur « mot de passe oublié » si le hachage dépasse la Timebox de 200 ms) n'ont pas pu être mesurés.
- Raison du compromis : pas d'environnement OVH disponible pendant le développement.
- Risque si non traitée : une IP commune bloquerait tout le monde via la limite par IP ; fuite d'existence de compte par le temps.
- Piste de résolution : mesures lors de la préparation de la mise en production (`DEPLOYMENT.md`). Détection du HTTPS prévue dans le code le 2026-12-23 (`NormalizeForwardedProto`), à confirmer sur OVH ; l'IP transmise par la passerelle n'est pas crue.

### DT-003 — Normalisation Unicode de l'e-mail de connexion
- Créée le : 2026-12-21
- Description : la collation `utf8mb4_unicode_ci` assimile des variantes Unicode d'une adresse que la clé du limiteur e-mail + IP ne normalise peut-être pas (constat supposé, non testé).
- Raison du compromis : impact limité par la limite par IP seule et par le TOTP.
- Risque si non traitée : contournement partiel du limiteur e-mail + IP.
- Piste de résolution : restreindre l'e-mail de connexion à l'ASCII, ou collation binaire sur `users.email`, avec test.

### DT-004 — Concurrence non testée automatiquement
- Créée le : 2026-12-21
- Description : la règle des deux super administrateurs (désactivation, rétrogradation, réinitialisation du TOTP) repose sur `lockForUpdate` ; non testable en PHPUnit mono-processus. Même limite pour l'interdiction de chevauchement des entrées RH (`HrEntryGuard`, HR-5) : l'ordre des requêtes est testé, la simultanéité a été essayée une fois à la main (2026-12-30, `DATABASE.md`).
- Raison du compromis : vérification par revue de code.
- Risque si non traitée : régression silencieuse si le verrou est retiré.
- Piste de résolution : test d'intégration à deux processus, ou vérification systématique en revue.

### DT-005 — Police Montserrat en TTF (745 Ko)
- Créée le : 2026-12-21
- Description : la police variable est embarquée au format TTF.
- Raison du compromis : pas d'outil de conversion sans dépendance.
- Risque si non traitée : premier chargement plus lent.
- Piste de résolution : conversion en WOFF2 (gain d'environ 60 %), éventuellement sous-ensemble latin.

### DT-006 — Pas de test d'intégration des écrans à plusieurs onglets
- Créée le : 2026-12-21
- Description : « dernier enregistrement l'emporte » et « élément supprimé entre-temps » sont testés au niveau des requêtes HTTP successives, pas dans un vrai navigateur à deux onglets.
- Raison du compromis : pas d'outil de test navigateur dans le projet.
- Risque si non traitée : régression d'affichage non détectée.
- Piste de résolution : recette manuelle ; outil de test navigateur à décider avec l'outil de test JavaScript du lot C.
- Mise à jour du 2026-12-21 (session 006) : le lot C a retenu Vitest avec jsdom, sans navigateur réel. Restent non automatisés : la mise en page (menu sans défilement à 1024 px, repli à 1023 px et 360 px, page sans défilement horizontal, C-54 à C-57), la mesure C-43 et le comportement à deux navigateurs (C-26, C-27). Le menu et C-43 ont été mesurés une fois dans Chrome sans interface, sans test rejouable. Ajouter Playwright ou Laravel Dusk : question posée à l'utilisateur (compte rendu de la session 006).
- Mise à jour du 2026-12-22 : Playwright en place (ADR 0011, à confirmer) ; mise en page de la frise, gestes et affectations automatisés. Restent manuels : le menu, les mesures de temps et le comportement à deux navigateurs.

### DT-007 — `PlanningApp.vue` trop gros
- Créée le : 2026-12-21 (revue du lot C, constat I1)
- Description : `resources/js/planning/PlanningApp.vue` compte 1 039 lignes, dont 881 de script, et porte six responsabilités (fenêtre et navigation, actions sur les OF, ordre et glisser, recherche, actualisation, messages).
- Raison du compromis : consigne d'accélération du lot C.
- Risque si non traitée : composant difficile à relire et à faire évoluer au lot D (édition des opérations sur la frise).
- Piste de résolution : découper en composables au début du lot D (proposition à valider par l'utilisateur).
- Mise à jour du 2026-12-22 : découpage fait au lot D (`c751ebc`) ; le fichier garde l'état partagé et l'assemblage (795 lignes).

### DT-008 — Ordres de verrouillage différents entre les actions sur les OF
- Créée le : 2026-12-21 (revue du lot C, constat M4)
- Description : selon la revue de code, les actions sur les OF ne prennent pas leurs verrous dans le même ordre. Les interblocages possibles sont rejoués 3 fois, puis la requête échoue en erreur 500.
- Raison du compromis : volume faible (une dizaine d'utilisateurs, 80 OF) ; probabilité jugée faible.
- Risque si non traitée : erreur 500 rare lors d'écritures simultanées.
- Piste de résolution : imposer un ordre de verrouillage unique dans `LockedManufacturingOrder` et `ManufacturingOrderPositions`.

### DT-009 — Repli N+1 dans `ManufacturingOrderResource`
- Créée le : 2026-12-21 (revue du lot C, constat M6)
- Description : selon la revue de code, si le nombre d'opérations n'est pas préchargé, la ressource le calcule par une requête par OF.
- Raison du compromis : la lecture de la fenêtre précharge le compte (`withCount('operations')` dans `PlanningWindowQuery`).
- Risque si non traitée : requêtes en nombre si un futur appelant oublie le préchargement.
- Piste de résolution : exiger le préchargement ou charger le compte dans les actions.

### DT-010 — Comparateur naturel des numéros dans `ManufacturingOrderPositions`
- Créée le : 2026-12-21 (revue du lot C, constat M7)
- Description : `ManufacturingOrderPositions::compareNumbers()` (tri naturel, C-20, C-58) vit dans le service de l'ordre et est réutilisé par `PlanningDemoSeeder`.
- Raison du compromis : un seul usage métier au lot C.
- Risque si non traitée : responsabilité mal placée, réutilisation peu lisible.
- Piste de résolution : l'extraire dans une classe dédiée (par exemple `app/Support`).

### DT-011 — Défilement automatique du glisser seulement au mouvement
- Créée le : 2026-12-21 (revue du lot C, constat M11)
- Description : pendant le glisser d'une ligne, la frise ne défile vers le haut ou le bas que lorsque le pointeur bouge près du bord, pas en le maintenant immobile.
- Raison du compromis : comportement suffisant pour 30 à 80 lignes.
- Risque si non traitée : glisser malcommode vers une ligne hors de vue.
- Piste de résolution : défilement continu par minuteur au lot D (glisser au doigt, condition 3 de l'ADR 0009).

### DT-012 — Fuseau `Europe/Paris` codé en dur dans `refresh.js`
- Créée le : 2026-12-21 (revue du lot C, constat M12)
- Description : l'heure « Actualisé à » est formatée avec `timeZone: 'Europe/Paris'` écrit dans `resources/js/planning/refresh.js`, au lieu de suivre `APP_DISPLAY_TIMEZONE`.
- Raison du compromis : fuseau unique du projet.
- Risque si non traitée : incohérence si le fuseau d'affichage change.
- Piste de résolution : transmettre le fuseau par un attribut `data-*` de la page.

### DT-013 — Marges faibles de performance : recherche et OF terminés
- Créée le : 2026-12-21 (mesure C-43, session 006)
- Description : la recherche reste sous 0,2 s par caractère, mais un retour arrière qui fait passer de 10 à 80 lignes coûte 127 à 150 ms ; cocher « Afficher les OF terminés » prend environ 0,79 s pour un seuil de 1 s. La réponse de lecture contient tous les OF terminés et grossit avec les années (constat de sécurité F1).
- Mise à jour du 2026-12-22 (mesure E-11) : avec le tableau des ressources, cocher « Afficher les OF terminés » prend environ 1,4 s avec Xdebug (seuil de 1 s dépassé) et 0,9 s sans.
- Raison du compromis : seuils respectés sur le poste local au volume maximal annoncé (80 OF ouverts), sauf ce cas avec Xdebug.
- Risque si non traitée : dépassement des seuils sur OVH, sur un poste plus lent, ou quand les OF terminés s'accumuleront.
- Piste de résolution : refaire la mesure par HTTP réel puis sur OVH ; si nécessaire, `v-memo` par ligne, cache de l'empilement par ligne, ou limitation des OF terminés renvoyés.

### DT-014 — Duplications du lot E
- Créée le : 2026-12-22 (revue du lot E, M-4)
- Description : `ResourceBar.vue` reprend d'`OperationBar.vue` le calcul de la période affichée, le texte de débordement et la classe de couleur ; `DeletePerson` et `DeleteMachine` sont presque identiques.
- Raison du compromis : code court et testé ; extraction reportée pour ne pas toucher aux gestes du lot D.
- Risque si non traitée : correction faite à un seul des deux endroits.
- Piste de résolution : module pur commun pour la description et la période d'une barre ; action commune de suppression d'une ressource.

### DT-015 — Focus après un refus dans la fenêtre « Opération »
- Créée le : 2026-12-22 (revue du lot E, M-1 et M-2)
- Description : les champs sont désactivés pendant l'enregistrement ; après un refus (422, 409), le focus n'est pas replacé et l'erreur affichée sous un champ n'est pas annoncée aux lecteurs d'écran.
- Raison du compromis : même comportement que les autres fenêtres de la frise (lots C et D) ; à traiter pour toutes à la fois.
- Risque si non traitée : perte de repère au clavier ou au lecteur d'écran.
- Piste de résolution : dans `ModalDialog`, après un refus, focus sur le premier champ en erreur ou sur l'alerte.

### DT-016 — Actions des catégories RH proches de celles des types d'opérations
- Créée le : 2026-12-30
- Description : les quatre actions `*HrCategory`, `UniqueHrCategoryName` et les deux contrôleurs suivent de près leurs équivalents des types d'opérations. Modèle, formulaire, validation des champs et vues sont déjà communs.
- Raison du compromis : deux cas seulement, dont les règles peuvent diverger ; une abstraction masquerait plus qu'elle ne simplifie.
- Risque si non traitée : une correction appliquée d'un seul côté.
- Piste de résolution : mettre en commun si un troisième élément du même genre apparaît.

## Format

```
### DT-001 — Titre
- Créée le :
- Description :
- Raison du compromis :
- Risque si non traitée :
- Piste de résolution :
```
