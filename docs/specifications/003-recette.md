# Recette utilisateur : import Altior, frise, « Sécurité du compte »

- Statut : **à faire**. Procédure rédigée le 2026-12-22, branche `feat/import-altior`.
- Critères : `003-import-altior.md` (section 7) ; D-16 bis, D-19 et D-20 de `002-planification.md`.
- Chaque étape : noter **OK** ou **KO** dans la dernière colonne. Pour un KO : numéro de l'étape, ce qui s'affiche, capture sans nom de client.

## Préparation

| # | Action | Résultat attendu | OK / KO |
|---|---|---|---|
| P1 | Démarrer WampServer, ouvrir `http://planification.local` avec un compte administrateur ou super administrateur, puis Ctrl+F5 sur `/planning` | Une flèche (▲, ▼ ou ▲▼) à côté de « OF », en haut à gauche de la frise | |
| P2 | Sauvegarder la base (commande ci-dessous) : **un import ne s'annule pas** | Fichier `.sql` créé, de taille non nulle | |
| P3 | Vérifier la présence des cinq classeurs fictifs dans `storage/app/recette/` | Fichiers `recette-1` à `recette-5` | |

Sauvegarde, dans PowerShell (le mot de passe est celui de `DB_PASSWORD` dans `.env`, à saisir à l'invite) :

```powershell
& "C:\wamp64\bin\mysql\mysql8.3.0\bin\mysqldump.exe" -h 127.0.0.1 -P 3306 -u planification -p --single-transaction --no-tablespaces --result-file="$env:LOCALAPPDATA\planification_dev-avant-recette.sql" planification_dev
```

Ce fichier contient des noms de clients et les données des comptes : le garder hors du dépôt et le supprimer après la recette.

Les classeurs fictifs sont ignorés par Git. Leur contenu utile (feuille « Altior », titre en ligne 1, en-têtes en ligne 2) :

| Fichier | Ligne | Désignation | Référence | Client | Délai |
|---|---|---|---|---|---|
| `recette-1-creation` | 3 | Châssis de recette | REC-2601 | Client Recette A | 15/01/2027 (texte) |
| | 4 | Capot de recette | REC-2602 | Client Recette B | 20/01/2027 (date Excel) |
| | 5 | Support de recette | REC-2603 | | |
| | 6 | Ligne sans référence | | Client Recette A | 15/01/2027 |
| | 7 | Date impossible | REC-2604 | Client Recette A | 31/02/2027 |
| | 8 | Doublon | rec-2601 | Client Recette B | 16/01/2027 |
| `recette-2-mise-a-jour` | 3 | Châssis de recette modifié | rec - 2601 | | 22/01/2027 |
| | 4 | Capot de recette | REC-2602 | Client Recette B | 20/01/2027 (date Excel) |

`recette-3` n'a pas de colonne « Délai », la feuille de `recette-4` s'appelle « Feuil1 », `recette-5` est un fichier texte renommé.

## A. Import Altior

Au plus 10 envois par minute, un aperçu et une confirmation comptant chacun pour un. Au-delà, un message demande de patienter : ce n'est pas un défaut.

### A1. Fichiers refusés

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 1 | « Importer », choisir `recette-3-en-tete-manquant.xlsx` | « En-tête manquant : Délai. » ; pas de bouton « Confirmer l'import » | I-2 | |
| 2 | Dans la même fenêtre, choisir `recette-4-feuille-absente.xlsx` | « La feuille « Altior » est absente du fichier. » | I-2 | |
| 3 | Choisir `recette-5-faux-classeur.xlsx` | « Le fichier n'est pas un classeur Excel .xlsx lisible. » | I-13 | |

### A2. Création

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 4 | Choisir `recette-1-creation.xlsx` | À créer **3**, à mettre à jour **0**, inchangés **0**, lignes ignorées **3** : ligne 6 « Référence vide », ligne 7 « Date illisible », ligne 8 « Doublon de la ligne 3 » | I-3, I-5, I-10 | |
| 5 | « Annuler », puis rechercher `REC-` | Aucun OF trouvé : l'aperçu n'a rien enregistré | I-3 | |
| 6 | Effacer la recherche, recommencer l'étape 4, puis « Confirmer l'import » | « Import terminé : 3 OF créés, 0 mis à jour, 0 inchangé, 3 lignes ignorées. » | I-3 | |
| 7 | Aller en bas de la liste (sans tri personnel) | REC-2601, REC-2602, REC-2603, dans cet ordre, en fin de liste ; délais 15/01/27 et 20/01/27, aucun pour REC-2603 ; aucune opération | I-5, I-7, I-8, I-9 | |
| 8 | Rechercher `Client Recette B` | REC-2602 seul | Q5 | |
| 9 | Effacer la recherche, choisir de nouveau `recette-1-creation.xlsx` | 0, 0, **3 inchangés**, 3 ignorées ; « Rien à importer : aucun OF à créer ni à mettre à jour. » ; pas de confirmation possible | I-18 | |

### A3. Mise à jour et modification simultanée

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 10 | Marquer REC-2601 terminé (menu « ⋮ » de sa ligne) | Il disparaît de la vue normale (« OF terminés » décoché) | — | |
| 11 | Choisir `recette-2-mise-a-jour.xlsx` ; **ne pas confirmer** | 0 à créer, **1** à mettre à jour, **1** inchangé, 0 ignorée | I-4 | |
| 12 | Dans un **second onglet**, changer la description de REC-2602 et enregistrer | Modification enregistrée | — | |
| 13 | Revenir au premier onglet, « Confirmer l'import » | « Des OF ou le fichier ont changé depuis l'aperçu : rien n'a été importé… » et nouvel aperçu : **2** à mettre à jour | I-12 | |
| 14 | Confirmer de nouveau | « Import terminé : 0 OF créé, 2 mis à jour, 0 inchangé, 0 ligne ignorée. » | I-12 | |
| 15 | Cocher « OF terminés », ouvrir REC-2601 | Toujours terminé ; numéro toujours écrit « REC-2601 » ; description « Châssis de recette modifié », délai 22/01/2027 ; **client « Client Recette A » conservé**, car la cellule était vide | I-4, I-8, I-9 | |
| 16 | Décocher « OF terminés », ouvrir REC-2602, puis REC-2603 | REC-2602 : description du fichier rétablie (Altior l'emporte sur une correction manuelle, R9). REC-2603, absent du fichier : inchangé | I-6 | |
| 17 | Administration > Journal, filtrer « OF importés » | Deux entrées (étapes 6 et 14), avec des nombres seulement : ni numéro, ni client, ni nom de fichier | I-16 | |

### A4. Export réel

À faire après P2. Le fichier l'emporte sur les descriptions, clients et délais corrigés à la main.

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 18 | Choisir un export récent d'Altior ; comparer l'aperçu au fichier **avant** de confirmer | À créer + à mettre à jour + inchangés + ignorées = nombre de lignes non vides du fichier ; chaque ligne ignorée s'explique | I-1, I-3 | |
| 19 | Si l'aperçu est juste, confirmer, puis comparer trois OF avec Altior | Description, client et délai identiques, sans décalage d'un jour | I-5 | |
| 20 | Vérifier un OF planifié avant l'import | Opérations et affectations inchangées | I-7 | |
| 21 | Choisir de nouveau le même export | 0 à créer, 0 à mettre à jour ; tous les OF « inchangés » | I-18 | |

### A5. Droits (facultatif)

Demande un compte de rôle utilisateur ; la base locale n'en a pas. En local, les courriels sont écrits dans `storage/logs/laravel.log` : le lien d'activation s'y trouve. Le cas est couvert par les tests automatisés.

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 22 | Ouvrir la frise avec un compte utilisateur | « Nouvel OF » présent, **« Importer » absent** | I-15 | |

## B. Frise

Prérequis : plus de 10 OF affichés, « OF terminés » décoché, recherche vide.

### B1. Dix OF au plus

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 23 | Regarder la frise en plein écran | 10 OF au plus (moins si des opérations empilées agrandissent des lignes ou si la fenêtre est basse) ; barre grise **juste à droite de la colonne des OF** | D-16 bis | |
| 24 | Défiler à la molette, puis en tirant la barre grise | Colonne des OF et barres d'opération défilent ensemble ; l'échelle de temps reste en haut | D-16 bis | |
| 25 | Défiler horizontalement avec la barre du bas | Colonne des OF fixe ; frise et tableau des ressources alignés | D-16 bis | |
| 26 | Réduire la hauteur de la fenêtre | Moins d'OF visibles, la **page** ne défile pas | D-16 | |

### B2. Libellé cliquable

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 27 | Survoler, puis cliquer le libellé de REC-2602 | Curseur main, numéro souligné ; fenêtre avec Numéro, Description, Client, Délai et « OF terminé », la même que « Modifier… » | D-19 | |
| 28 | Changer la description, cocher « OF terminé », « Enregistrer » | Description enregistrée ; l'OF disparaît si « OF terminés » est décoché | D-19 | |
| 29 | Cocher « OF terminés », rouvrir REC-2602, décocher « OF terminé », « Enregistrer » | L'OF est de nouveau en cours : il quitte la vue « OF terminés » et revient une fois la case décochée | D-19 | |
| 30 | Rechercher `REC-2603`, cliquer son libellé, « Annuler » | La fenêtre s'ouvre aussi pendant une recherche ; rien n'est modifié | D-19 | |
| 31 | Effacer la recherche ; utiliser la poignée, une flèche, « ⋮ », puis une barre d'opération | Aucun n'ouvre la fenêtre de l'OF ; chacun garde son effet. Remettre ensuite la ligne à sa place | D-19 | |
| 32 | Au clavier : Tab jusqu'à un libellé, Entrée, Échap, puis Espace | La fenêtre s'ouvre avec les deux touches ; contour de focus visible | D-19 | |

### B3. Tri dans l'en-tête « OF »

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| 33 | Descendre le premier OF d'un cran (flèche de sa ligne), si l'en-tête n'affiche pas déjà ▲▼ | L'en-tête affiche ▲▼ en gris : l'ordre manuel ne suit pas les numéros | D-20 | |
| 34 | Défiler vers le bas, cliquer l'en-tête « OF » | ▲, numéros croissants, liste revenue en haut | D-20 | |
| 35 | Cliquer de nouveau | ▼, du plus récent au plus ancien | D-20 | |
| 36 | Survoler une flèche ou la poignée d'une ligne, puis cliquer la flèche | « Revenez à l'ordre manuel (menu ⋮ de la barre d'outils) pour réordonner les lignes » ; rien ne bouge | D-20 | |
| 37 | Pendant le tri, recharger la page (F5), puis attendre une actualisation automatique (60 s) | Le tri est conservé dans les deux cas | D-20 | |
| 38 | Menu « ⋮ » de la barre d'outils, « Revenir à l'ordre manuel » | Ordre de l'étape 33 ; flèches de nouveau actives | D-20 | |
| 39 | Recharger la page (F5) | Toujours l'ordre manuel : le retour a effacé le tri mémorisé | D-20 | |
| 40 | Rechercher `REC-`, « OF terminés » décoché, cliquer l'en-tête jusqu'à ▼ ; puis cocher « OF terminés » | REC-2603 puis REC-2602 ; puis REC-2601 seul, terminé à l'étape 10 | D-20 | |
| 41 | Effacer la recherche ; « ⋮ », « Rétablir le tri par numéro », puis **Annuler** | Confirmation annonçant la perte de l'ordre manuel pour tous ; annuler ne change rien | C-24 | |
| 42 | Revenir à l'ordre manuel et annuler l'étape 33 (flèche « monter ») | Ordre de départ retrouvé | — | |

Ne confirmer « Rétablir le tri par numéro » que si l'ordre manuel actuel peut être perdu.

### B4. Vues de la frise et largeur de la colonne des OF

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| B4-1 | Ouvrir la frise, puis « Mois suivant » et « Aujourd'hui » | Mois en cours, du 1er au dernier jour, jour courant visible ; navigation d'un mois à la fois | V-1, V-3, V-6 | |
| B4-1a | Cliquer « Semaine », puis « Jour » ; dans chaque vue, précédent, suivant, « Aujourd'hui » | Une semaine puis une journée, en matin et après-midi ; navigation du pas de la vue | V-1, V-3 | |
| B4-1b | En vue « Jour », avancer de quelques jours, puis cliquer « Semaine » | Semaine contenant le jour regardé | V-4 | |
| B4-1c | Recharger la page (F5) | Vue conservée ; période du jour courant | V-5 | |
| B4-1d | En vue « Semaine », puis « Jour », glisser une opération | Déplacement par demi-journée | V-7 | |
| B4-2 | Tirer vers la droite la poignée entre la colonne des OF et la timeline | Numéros et descriptions plus longs ; timeline resserrée, puis défilante ; barres alignées sur les jours ; tableau des ressources aligné | D-21 | |
| B4-3 | Tirer au plus large, puis au plus étroit | La colonne s'arrête à la moitié de la frise au plus, et à une largeur minimale | D-21 | |
| B4-4 | Recharger la page (F5) | Largeur conservée | D-21 | |
| B4-5 | Au clavier : Tab jusqu'à la poignée, flèches gauche et droite | Largeur modifiée pas à pas ; contour de focus visible | D-21 | |
| B4-6 | Tirer vers le haut, puis vers le bas, la poignée entre les OF et le tableau des ressources (au moins une ressource paramétrée) | Tableau plus ou moins haut ; moins d'OF affichés, ascenseur actif ; ni la frise ni le tableau ne disparaît | D-22 | |
| B4-7 | Recharger la page (F5), puis Tab jusqu'à cette poignée, flèches haut et bas | Hauteur conservée, puis modifiée pas à pas ; contour de focus visible | D-22 | |
| B4-8 | En vue « Mois », tenir une opération de fin de mois contre le bord droit, sans bouger, puis la relâcher dans le mois suivant | La frise défile, plus vite près du bord, puis le mois suivant s'accole ; au relâchement, seul le mois où la barre est tenue reste affiché, barre visible | D-23 | |
| B4-9 | Même chose vers la gauche ; puis en étirant un bord ; puis en vue « Semaine » | Même comportement ; deux périodes ajoutées au plus | D-23 | |
| B4-10 | Recommencer et appuyer sur Échap une fois le mois voisin affiché | Retour au mois et à la place de départ ; rien n'est modifié | D-23 | |
| B4-11 | En vue « Semaine », aller à la semaine du 28 décembre 2026 | Bandeau en deux segments, « Décembre 2026 » puis « Janvier 2027 », la coupure tombant sur le vendredi 1er | D-24 | |
| B4-12 | En vue « Mois », défiler vers la droite (élargir la colonne des OF si besoin), puis refaire B4-8 | Le bandeau suit les jours, le nom du mois reste visible ; le mois ajouté porte son propre nom | D-24 | |
| B4-13 | Affecter une machine et une personne à une opération d'un OF ayant client et description ; regarder les deux onglets du tableau des ressources, puis survoler une barre étroite | « Ressources humaines » en premier et ouvert ; « N° OF · client · intitulé » dans les deux onglets, sans répéter un client déjà cité dans l'intitulé ; texte coupé par « … » si la barre est étroite, entier au survol | LE3 | |
| B4-14 | Cocher « OF terminés », puis décocher | Coché : OF terminés seuls dans la liste, la frise et le tableau des ressources. Décoché : OF en cours seuls | E2 bis, E-10 | |
| B4-15 | « Paramétrage », modifier un type : choisir une nouvelle teinte, enregistrer, ouvrir la frise | Couleur changée sur la pastille, les barres et le tableau des ressources ; texte lisible | E16 bis | |
| B4-16 | Même type, « Personnalisée » : utiliser le sélecteur, puis saisir un code ; essayer `#ABC` ; remettre la couleur d'origine | Sélecteur, code et aperçu synchronisés ; `#ABC` refusé avec un message ; la liste affiche le code | A-5 | |
| B4-17 | « Paramétrage », créer un type : saisir un nom, choisir plusieurs couleurs, réduire la fenêtre | Compteur, poutrelle et barre suivent la saisie ; l'aperçu passe sous le formulaire quand la place manque | Refonte 2026-12-24 | |
| B4-18 | « Administration », « Comptes », ouvrir un compte d'essai : changer le rôle, désactiver puis réactiver, « Supprimer… » avec un mauvais mot de passe, puis annuler | Fenêtres de l'application ; mauvais mot de passe refusé avec un message sous le champ ; rien n'est supprimé | Refonte 2026-12-24 | |
| B4-19 | Affecter une personne à deux OF qui se chevauchent ; onglet « Ressources humaines » : cliquer sur « Double affectation », sous son nom ; fermer par Échap, puis rouvrir et appuyer à côté | Fenêtre : les deux OF, leurs périodes, la période commune et sa durée ; trait orange fin sur la seule période commune des deux barres ; aucun « ! » dans cet onglet ni sur la frise des OF ; repère inchangé dans « Machines » | E-6, E-6 bis | |

### B5. Commentaire d'une opération

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| B5-1 | Cliquer une barre, saisir deux lignes dans « Commentaire », « Enregistrer » | Petit coin en haut à droite de la barre | CO-1, CO-2 | |
| B5-2 | Survoler la barre, puis recharger la page (F5) et rouvrir la fenêtre | Texte complet au survol et dans la fenêtre | CO-1, CO-2 | |
| B5-3 | Déplacer la barre | Commentaire conservé | CO-1 | |
| B5-4 | Vider le champ, « Enregistrer » | Le coin disparaît | CO-1 | |
| B5-5 | Administration > Journal, « Opération modifiée » | « Commentaire : modifié », sans le texte | CO-5 | |

### B6. Catégories et entrées RH

| # | Action | Résultat attendu | Critères | OK / KO |
|---|---|---|---|---|
| B6-1 | « Paramétrage », « Catégories RH » : créer « Absence » et « Formation », de couleurs différentes | Rappel sur les libellés neutres ; catégories dans la liste | HR-1, HR-11 | |
| B6-2 | Ouvrir la frise, onglet « Ressources humaines », puis « Machines » | Boutons blancs des catégories, à icône colorée, puis « + Entrée RH », à droite sur la ligne des onglets ; barres d'OF sur fond clair, bord gauche coloré ; absents dans « Machines » | HR-12, HR-17 | |
| B6-3 | Cliquer sur une case vide d'une personne, choisir « Absence », « Ajouter » | Personne et demi-journée préremplies ; barre à la couleur de la catégorie, avec une icône de calendrier ; poignées au survol, ou au doigt après un appui | HR-3 | |
| B6-4 | « + Entrée RH » : même personne, même jour | Refus sous la date de début, saisie conservée | HR-5 | |
| B6-5 | Affecter la personne à une opération du même jour, puis cocher « OF terminés » | Barres l'une sous l'autre, sans « ! » ; l'entrée RH reste affichée | HR-7 | |
| B6-6 | Cliquer sur l'entrée : changer la fin, enregistrer ; la rouvrir, « Supprimer… » | Barre allongée, puis supprimée après confirmation ; personne non modifiable | HR-3 | |
| B6-7 | Vue « Semaine », « Exporter PDF », avec une entrée RH | Entrée en pointillé, catégorie dans la légende | HR-8 | |
| B6-8 | Administration > Journal | « Entrée RH créée » : période seulement, ni personne ni catégorie | HR-10 | |
| B6-9 | Glisser la bulle « Absence » sur une case vide d'une personne ; recommencer et appuyer sur Échap | Entrée d'une demi-journée à l'endroit du dépôt, encore là après rechargement ; Échap ne crée rien | HR-13 | |
| B6-10 | Tirer le bord droit de l'entrée, puis glisser son corps ; cliquer dessus | Allongée, puis déplacée à durée égale, sans fenêtre ; le clic ouvre la fenêtre | HR-14 | |
| B6-11 | Déposer une bulle, puis déplacer une entrée, sur une période déjà prise par une autre entrée de la personne | Refus avec un message ; rien de créé, l'entrée déplacée revient à sa place | HR-15 | |
| B6-12 | **Tablette réelle** : refaire B6-9 et B6-10 au doigt | Mêmes résultats | HR-13, HR-14 | |
| B6-13 | Compte de test avec une opération et une entrée RH : « Supprimer » le compte, lire la page, confirmer | La page annonce l'opération conservée et l'entrée supprimée ; ensuite, opération sous « Anonymisé Personne n° … », plus d'entrée RH | HR-9 | |
| B6-14 | Sur le serveur : `php artisan app:purge-hr-entries --dry-run` | Date limite et liste des entrées (numéro, période), sans nom ; rien n'est supprimé | HR-16 | |

## C. « Sécurité du compte »

À faire en dernier : ces étapes changent le mot de passe, remplacent les codes de secours et annulent « Rester connecté ». Garder le téléphone de l'application d'authentification à portée. Page : menu du compte, en haut à droite.

| # | Action | Résultat attendu | OK / KO |
|---|---|---|---|
| 43 | Ouvrir la page sur grand écran (1280 px et plus) | Deux colonnes : « Changer de mot de passe » à gauche ; « Codes de secours » et « Autres sessions » à droite | |
| 44 | Réduire la fenêtre sous 1280 px | Une seule colonne, sans défilement horizontal | |
| 45 | Vérifier les boutons | « Modifier le mot de passe » orange à texte noir ; « Générer de nouveaux codes » blanc à contour orange ; « Fermer les autres sessions » rouge | |
| 46 | Changer de mot de passe avec un mot de passe actuel **faux** | Refus, message en français ; mot de passe inchangé | |
| 47 | Recommencer avec un nouveau mot de passe de moins de 12 caractères | Refus | |
| 48 | Se connecter aussi dans une **fenêtre privée**. Dans la fenêtre principale, « Générer de nouveaux codes », **annuler** la demande de confirmation | Rien ne change | |
| 49 | Recommencer et accepter ; saisir le mot de passe s'il est demandé | Après la saisie du mot de passe : « L'action n'a pas encore été exécutée : validez-la de nouveau. » ; valider de nouveau. Nouveaux codes affichés. Sans demande de mot de passe, les codes s'affichent directement | |
| 50 | Enregistrer les codes en lieu sûr, puis recharger la page | Les codes ne sont plus affichés | |
| 50 bis | Générer de nouveau des codes et les enregistrer, se déconnecter, puis cliquer « Précédent » dans le navigateur | Page de connexion : les codes ne réapparaissent pas | |
| 51 | « Fermer les autres sessions », accepter | « Vos autres sessions ont été fermées. » ; la fenêtre principale reste connectée | |
| 52 | Recharger la fenêtre privée | Retour à la page de connexion | |
| 53 | S'y reconnecter ; dans la fenêtre principale, changer le mot de passe (données valides) | « Votre mot de passe a été modifié. » ; fenêtre principale toujours connectée, fenêtre privée déconnectée à son rechargement | |
| 54 | Dans la fenêtre privée, se connecter avec le nouveau mot de passe et un **ancien** code de secours, puis avec un **nouveau** | Ancien refusé, nouveau accepté (ce code est alors consommé) | |
| 55 | Administration > Journal | « Codes de secours régénérés », « Sessions fermées », « Mot de passe modifié » et « Code de secours utilisé » ; aucun code ni mot de passe | |

## D. Tablette réelle

**Impossible en l'état** : le site local n'accepte que ce poste (`Require local` dans le `VirtualHost` Apache) et son nom n'existe que dans le fichier `hosts` du poste. À décider : ouvrir temporairement l'accès à la seule adresse de la tablette, ou reporter l'essai à une préproduction. Points à vérifier alors : ascenseur des OF au doigt, tri et libellé au toucher, choix d'un fichier à l'import, menu fixe avec la barre d'adresse visible, défilement de la frise en tenant une opération contre un bord (D-23).

En attendant, les outils de développement du navigateur (F12, mode appareil, 1024 × 768) donnent un aperçu qui **ne remplace pas** cet essai.

## Remise en état

1. Supprimer REC-2601, REC-2602 et REC-2603 (« ⋮ », « Supprimer… ») : les OF terminés avec « OF terminés » coché, les autres une fois la case décochée. **Ne supprimer aucun autre OF.**
2. Recette acceptée : supprimer la sauvegarde `planification_dev-avant-recette.sql`.
3. En cas de problème sur les données, **ne rien restaurer sans vérifier** : la restauration remplace toute la base, donc aussi les saisies, le mot de passe et les codes de secours modifiés depuis la sauvegarde.

## Bilan

| Partie | Résultat | Date | Remarques |
|---|---|---|---|
| A. Import | | | |
| B. Frise | | | |
| C. Sécurité du compte | | | |
| D. Tablette réelle | | | |
