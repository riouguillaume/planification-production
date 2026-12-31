# Règles métier

- Statut : **résumé des règles validées par l'utilisateur**, rédigé le 2026-12-21 (session 006, accord de l'utilisateur pour remplir ce fichier).
- Sources de référence : `specifications/001-authentification.md`, `specifications/002-planification.md` et `specifications/003-import-altior.md`. **En cas d'écart, la spécification prévaut** : ce fichier n'ajoute aucune règle, il les regroupe.
- Identifiants : ceux des spécifications, préfixés du numéro de spécification quand ils existent dans les deux (`001-E1` ≠ `002-E1`). Les choix par défaut non encore validés sont signalés comme tels.

Une règle qui ne figure ni ici ni dans les spécifications n'existe pas : elle ne doit être ni supposée ni implémentée.

## 1. Comptes, authentification, sessions (spécification 001)

### Comptes et rôles

- Les comptes sont créés par un administrateur ; pas d'inscription libre (001-E1, critère 1).
- Trois rôles : super administrateur, administrateur, utilisateur (4 bis). Droits (P12) : les trois utilisent la planification ; administrateur et super administrateur gèrent les comptes « utilisateur » et consultent le journal ; seul le super administrateur gère les administrateurs ; seul le super administrateur change un rôle (C6).
- Données d'un compte : nom, prénom, adresse e-mail unique, rôle (C9). Identifiant de connexion : l'adresse e-mail (P1).
- Activation par lien envoyé par e-mail, valable 72 heures, à usage unique, renvoyable par un administrateur ; l'administrateur ne connaît jamais le mot de passe (P2, C2).
- Un super administrateur peut supprimer un compte, jamais le sien : jamais activé, sans action et sans opération, il disparaît ; sinon il est anonymisé immédiatement et définitivement (P9 révisée, S1 à S5, ADR 0015). Sa personne liée est supprimée si elle n'a pas d'opération, sinon conservée, inactive et anonymisée (LR11). Ses entrées RH sont supprimées (LK7).
- Un compte se désactive (P9) ; il peut être réactivé par les mêmes rôles (Q8), sauf s'il a été anonymisé (D1). Nom, prénom et e-mail d'un compte désactivé sont anonymisés 12 mois après la désactivation (Q3).
- Nom, prénom et e-mail modifiables, avec les droits de la désactivation (R3). Se désactiver soi-même ou changer son propre rôle est interdit (R4).
- Au moins deux super administrateurs actifs (activés et TOTP confirmé) : toute désactivation, suppression, rétrogradation ou réinitialisation du TOTP qui en laisserait moins est refusée (C7, Q1, M3), sauf la commande serveur de dernier recours (M3).

### Mot de passe et double authentification

- Mot de passe : 12 caractères minimum, sans règle de composition (P3).
- Double authentification TOTP obligatoire pour tous, activée avant tout accès, avec codes de secours à usage unique (001-E2, 001-E3, P4).
- Perte du téléphone : code de secours, sinon réinitialisation du TOTP par un administrateur, qui impose aussi un nouveau mot de passe (P5, R5, M4). Dernier recours : commande serveur (P5 bis).
- Mot de passe oublié : lien de 60 minutes, à usage unique ; réponse identique que le compte existe ou non ; refusé (en silence) pour un compte non activé ou désactivé ; ne dispense pas du TOTP (P8, C3, Q2).
- Changer ou réinitialiser son mot de passe ferme les autres sessions et annule « Rester connecté » (M2). Changement de mot de passe et régénération des codes de secours après confirmation du mot de passe (R8).
- Limitation des tentatives : 5 échecs par minute par couple e-mail + IP (mot de passe et TOTP) (C4) ; 20 échecs de mot de passe par minute et par IP (R2) ; 10 codes TOTP erronés en 15 minutes par compte (D3). Limites techniques complémentaires : M5.

### Sessions

- Sans « Rester connecté », déconnexion après **2 heures d'inactivité** (4 bis, valeur en configuration).
- « Rester connecté sur cet appareil », décoché par défaut, valable 30 jours, contrôlé côté serveur ; chaque connexion qui le coche recrée le jeton et l'annule sur les autres appareils ; une déconnexion l'annule sur tous les appareils (P7 bis, D4, M1, Q7).
- Les actions sensibles (toute modification d'un compte, codes de secours, fermeture de ses autres sessions) demandent le mot de passe une fois par session ; consulter l'administration ne le demande jamais (C5, révisée le 2026-12-22).
- Fermeture des sessions d'un compte à distance, avec les droits de la désactivation ; chacun peut fermer ses autres sessions (R7).
- **L'actualisation automatique de la frise ne compte pas comme une activité** ; toute action de l'utilisateur (navigation, filtre, enregistrement) en est une (002-G9 et sa note, QC28, C-30).

### Journal

- Sont journalisés : connexions réussies et échouées, activation et réinitialisation du TOTP, création, désactivation, réactivation et modification de compte, changement de rôle (P10), et les événements de Q4, R8 ; la reconnexion par « Rester connecté » est une connexion réussie « session prolongée » (R9). Aucun secret dans le journal (P10) ; l'adresse saisie sur un compte inconnu n'est pas enregistrée (Q5).
- Journal en base, consultable par administrateurs et super administrateurs, qui voient tout (P12, R10) ; conservation 12 mois puis purge automatique (C8).

### Langue et dates

- Pages, messages et e-mails en français (C11). Dates stockées en UTC, affichées à l'heure de Paris (A2 de 001).

## 2. Planification : principes communs (spécification 002)

- Les trois rôles modifient le planning et le paramétrage (002-E17, G1).
- Modifications simultanées : refus d'un enregistrement fondé sur une version dépassée pour les **opérations et les OF** ; **le dernier enregistrement l'emporte** pour le paramétrage et pour l'ordre des lignes (E14 octies, G8).
- Les autres postes voient les changements par une actualisation automatique toutes les **60 secondes** (G9).
- Les modifications du planning et du paramétrage sont journalisées (qui, quoi, quand), dans le journal existant, réservé aux administrateurs (E16 ter, G4, A2) ; une action refusée ou sans changement n'est pas journalisée (QA14).

## 3. Paramétrage (lot A)

- Types d'opérations : ajout, modification, suppression (E15). Nom unique, 50 caractères au plus, y compris face à un type archivé (A3, A6). Couleur : une des 20 teintes prédéfinies ou une couleur personnalisée, texte noir ou blanc calculé (révisé le 2026-12-24, ADR 0016) ; plusieurs types peuvent partager une couleur ; pas de limite au nombre de types (E16 bis, A7).
- Supprimer un type jamais utilisé le supprime réellement ; supprimer un type **utilisé** (référencé par au moins une opération, même d'un OF terminé) l'archive : il n'est plus proposé, le planning existant est conservé ; un type archivé peut être rétabli (E16, A3, QA4, QC30, C-42).
- Les opérations affichent toujours le nom et la couleur **actuels** de leur type (QA6).
- Personnes : nom et prénom obligatoires, 100 caractères chacun ; homonymes autorisés (E14 ter, A4, A6, QA11).
- Créer un compte administrateur ou utilisateur crée une personne liée, à son nom ; aucune pour un super administrateur. La saisie manuelle reste possible (E14 bis révisée, LR1, ADR 0014).
- Doublons : créer un compte au nom d'une personne saisie à la main propose de la lier (par défaut) ou d'en créer une autre ; « Fusionner » réaffecte les opérations d'une fiche manuelle à une personne liée active, puis supprime la fiche. Jamais automatique, aucune opération supprimée (LR8 à LR10).
- Une personne liée est **inactive** si son compte est désactivé ou super administrateur : fiche et affectations conservées, plus proposée aux nouvelles affectations. Elle redevient active avec une réactivation ou une rétrogradation (LR2 à LR5).
- Le nom d'une personne liée suit son compte et ne se modifie pas dans le paramétrage ; elle ne se supprime qu'inactive et sans affectation ; l'anonymisation du compte efface aussi son nom et ses entrées RH (LR6, LR7, LK7).
- Machines : nom unique de 100 caractères, descriptif facultatif de 255 (E14 ter, A4, A6).
- Unicité insensible à la casse, aux accents et aux espaces de début et de fin (A5, QA12 modifiée). Saisie sur une ligne, sans caractère de contrôle, espaces de début et de fin retirés (QA12).
- Personnes et machines se suppriment, ne s'archivent pas ; suppression refusée tant qu'elles sont affectées à une opération, même d'un OF terminé (E14 septies, G3 ; vérifiable au lot E).
- Confirmation avant suppression ou archivage (QA8). Élément supprimé entre-temps : refus « cet élément n'existe plus » (QA9).
- Ordre des listes : types actifs par nom, archivés à part ; personnes par nom puis prénom ; machines par nom (QA10).
- Au plus 60 écritures par minute et par utilisateur sur le paramétrage (AS1).
- Journal : aucun nom de personne ; une personne du paramétrage y figure par son numéro (QA15 modifiée le 2026-12-22, demande de l'utilisateur).

## 4. OF, frise, ordre, recherche, actualisation (lot C)

### OF

- Un OF a un numéro (saisi librement, obligatoire, 50 caractères au plus), une description facultative (255 au plus), un client (facultatif, 100 au plus) et un délai (date de livraison, facultative, de 2000 à 2100) ; pas d'article (002-E1 et G5 révisées le 2026-12-22, E2 ter). Client et délai se saisissent dans la fenêtre de l'OF, avec les mêmes règles de refus concurrent et de journal que la description (003-R21).
- Les OF sont saisis à la main ou importés d'un export Excel d'Altior, sans liaison directe avec l'ERP (002-E2 révisée). Règles : appariement sur la référence ; OF connu mis à jour, inconnu créé, absent du fichier inchangé ; aperçu avant écriture ; résumé au journal ; aucune opération créée ; fichier non conservé (003-I1 à I9) ; import réservé aux administrateurs et super administrateurs (Q1) ; état terminé ou ouvert jamais modifié (Q6) ; écriture tout ou rien, et nouvel aperçu si un OF du fichier a changé entre-temps (R13, R14). Journal : une entrée « OF importés », avec des nombres seulement (R19).
- Deux OF ne portent pas le même numéro, terminés compris ; comparaison insensible à la casse, aux accents et aux espaces de début et de fin (E2 quater, G6, QC13, C-15).
- Les OF se gèrent depuis la frise (« Nouvel OF », actions sur la ligne), sans page séparée : création, modification, passage à terminé, réouverture, suppression (LC1, LC3).
- Un OF terminé est masqué avec ses opérations ; le filtre « OF terminés », une bascule, n'affiche que les OF terminés, avec la mention « Terminé », partout (liste, frise, ressources) ; tout utilisateur peut le rouvrir ; il garde sa place dans l'ordre ; il se modifie et se supprime sans être rouvert ; passage à terminé sans confirmation (E2 bis, QC18, QC19).
- Suppression d'un OF après confirmation rappelant son numéro, le nombre d'opérations supprimées et le caractère définitif ; ses opérations sont supprimées avec lui (E2 sexies, QC20, C-17).
- Refus concurrent (G8, QC25 modifiée, LC8) : si un autre utilisateur a modifié le numéro, la description, le client, le délai ou l'état terminé depuis l'affichage, l'enregistrement est refusé, l'OF est rechargé et **la saisie de l'utilisateur est conservée** à côté des nouvelles valeurs. Terminer, rouvrir ou supprimer un OF modifié entre-temps est refusé, sans relance automatique. Un déplacement dans l'ordre ne compte pas comme modification.
- Action sur un OF supprimé entre-temps : refus « Cet OF n'existe plus », rechargement (QC26, C-27).
- Journal : « OF créé », « OF modifié » (anciennes et nouvelles valeurs), « OF terminé », « OF rouvert », « OF supprimé » (une seule entrée avec le nombre d'opérations) (QC31 modifiée, C-31).
- Au plus 60 écritures par minute et par utilisateur sur les OF (QC32, LC11).

### Frise et temps

- Unité : la demi-journée (matin, après-midi), sans heure ; samedi et dimanche planifiables ; chaque jour compte deux demi-journées, y compris aux changements d'heure (E3, E5, QC5).
- Trois vues, toujours en demi-journées : jour, semaine (lundi à dimanche), mois civil, celui-ci par défaut ; navigation du pas de la vue, bouton « Aujourd'hui » (date de Paris), sans borne (E6, section 17). Remplacent les quatre semaines glissantes le 2026-12-22.
- Échelle : semaine ISO, jour et date, « M » / « A », week-ends distingués, jour courant mis en évidence, période en toutes lettres (QC6, QC7).
- Position de navigation, filtre et recherche propres à chaque utilisateur, non mémorisés entre deux visites (QC4, QC38). Vue choisie, largeur de la colonne des OF et hauteur du tableau des ressources mémorisées dans le navigateur, par utilisateur (V-5, D-21, D-22).
- Chevauchements empilés sur des pistes (la plus tôt d'abord, à début égal la plus longue) ; débordements signalés au bord ; OF sans opération affiché comme une ligne vide (LC2, E9, QC8 à QC11).
- Pas de pagination : tous les OF non terminés sur une frise ; volume indiqué : environ 30 OF ouverts, 80 au maximum ; seuils d'affichage : 2 s à l'ouverture, 1 s après navigation ou actualisation, 0,2 s par caractère de recherche (QC24, C-43).
- Données de démonstration jamais en production, interdiction assurée par l'application (QC12, LC12).
- La frise est la page d'arrivée après la connexion et l'activation du TOTP ; l'entrée « Accueil » disparaît ; une page protégée demandée avant la connexion reste la destination (LC15, C-59). *Choix par défaut à valider : adresse `/planning`.*
- Menu : « Planification », « Paramétrage », « Administration » (Comptes, Journal, selon les droits) à gauche ; menu du compte à droite ; jamais de barre de défilement ; repli derrière un bouton sur écran étroit (LC14, C-52 à C-54). La page de la frise ne défile jamais horizontalement ; seule la frise défile dans son cadre (C-55 à C-57). Largeur de référence de la tablette : 1024 px en paysage (LC13).

### Ordre des lignes

- Lignes triées par numéro en **tri naturel** (valeur numérique, zéros de tête compris ; insensible à la casse et aux accents) ; ordre manuel commun à tous ; un bouton « Rétablir le tri par numéro », avec confirmation, s'applique à tous les OF (E2 quinquies, QC17, QC22, C-20, C-58). *Choix par défaut à valider : à valeur égale, le numéro sans zéro de tête d'abord.*
- Tri personnel par l'en-tête « OF » (numéro croissant ou décroissant) : affichage de l'utilisateur seulement, mémorisé dans son navigateur, sans effet sur l'ordre commun ; réordonnancement impossible tant qu'il diffère de cet ordre (D-20).
- Réordonner : glisser la ligne, ou boutons « monter » / « descendre » utilisables au clavier et au toucher, d'un cran parmi les lignes affichées (LC4, QC21).
- Chaque action ne déplace qu'un OF par rapport à ses voisins dans l'ordre enregistré au moment de l'action ; si deux utilisateurs déplacent le même OF, le second l'emporte (QC23, C-25).
- Un OF créé ou renuméroté (au sens de G6) va **en fin de liste** ; un changement de casse, d'espaces ou de description ne le déplace pas (QC15, QC16, LC10).
- L'ordre n'est pas journalisé (QC31 modifiée). Au plus 300 déplacements par minute et par utilisateur (QC32).

### Recherche

- Barre au-dessus de la frise, filtrage au fil de la saisie dès le premier caractère, sur le numéro, la description et le client seulement (003-Q5) ; chaque mot saisi doit être contenu dans l'un d'eux ; insensible à la casse, aux accents, à la ponctuation et aux espaces (« OF12 » trouve « OF-12 ») (LC7, QC35 à QC37 modifiée, QC43).
- Cette normalisation ne change pas l'unicité des numéros : « OF12 » et « OF-12 » peuvent coexister (QC37).
- Combinée au filtre des OF terminés ; ne modifie pas l'ordre ; pendant une recherche, glisser, monter, descendre et « Rétablir le tri » sont désactivés ; bouton d'effacement ; message si rien ne correspond, qui signale les OF masqués par le filtre et correspondants (LC7, QC39, QC40, QC42).
- Un OF créé ou modifié qui ne correspond pas reste masqué ; le message de confirmation le signale (QC41).

### Actualisation

- Toutes les 60 secondes, sans action ; heure de la dernière actualisation affichée ; bouton « Actualiser maintenant » (G9, LC5, QC27).
- Différée pendant une fenêtre ouverte, un glisser ou une saisie conservée après refus ; fenêtre de temps, filtre, recherche, défilement et focus conservés (QC27, QC38, LC9).
- Échec : message discret, affichage conservé, nouvel essai au cycle suivant (QC29).

## 5. Opérations, affectations, ressources (lots D et E)

Résumé des sections 14 à 16 de la spécification 002. Recette non faite : les choix marqués **[défaut]** dans la spécification restent à valider.

- Création : déposer un type actif sur la ligne d'un OF, ou « Ajouter une opération… » ; durée initiale d'une demi-journée (LD2, LD7).
- Étirement et déplacement par demi-journée, sur la même ligne d'OF ; durée d'une demi-journée à 730 demi-journées **[défaut]** (LD3, LD4). Le type d'une opération ne se change pas **[défaut]** (LD5).
- Suppression toujours confirmée (LD6). Trois rôles, mêmes droits (G1, D-17).
- Opération modifiée entre-temps : refus, saisie conservée dans la fenêtre (LD8, LE2).
- Affectation : toute personne et toute machine à toute opération, en nombre quelconque dans la limite technique de 200 par liste **[défaut]** ; étiquettes et liste déroulante filtrable (LE1, demande de l'utilisateur du 2026-12-22).
- Double affectation (au moins une demi-journée commune) : signalée, jamais bloquée (LE4).
- Tableau des ressources : onglets « Machines » (par défaut) et « Ressources humaines » ; consultation seule ; suit la période et le filtre des OF terminés, pas la recherche **[défaut]** (LE3).
- Une personne ou une machine affectée ne peut pas être supprimée, même si l'OF est terminé (LE5). Supprimer une opération retire ses affectations (LE7).
- Commentaire libre et facultatif sur une opération, 500 caractères au plus, saisi dans la fenêtre « Opération » ; repère sur la barre, texte complet au survol et dans la fenêtre ; le journal signale le changement sans recopier le texte (LG1 à LG5, demande du client du 2026-12-22).
- Journal : opération créée, modifiée, supprimée (LD9). Un changement d'affectations est signalé sans citer les personnes ; les machines sont nommées (LE6). Au plus 300 écritures d'opérations par minute et par utilisateur **[défaut]** (LD10).

## 6. Règles en attente

- Repère visuel d'un délai dépassé ou proche : souhaité plus tard, à spécifier (003-Q7).
- Écran d'atelier : spécification 004 à venir (question 1 de la section 4 bis de 002).
- Lot F (modifications simultanées et recette complète) : à instruire.
- Choix par défaut des lots D et E à valider : sections 14 et 15 de `specifications/002-planification.md`.
- Choix par défaut du lot C à valider : liste dans `sessions/2026-12-21-006-planification-consultation.md`.
