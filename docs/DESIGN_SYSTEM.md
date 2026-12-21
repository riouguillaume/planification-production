# Design system

- Statut : **validé** par l'utilisateur le 2026-12-21 (y compris les deux oranges et la palette des opérations)
- Date : 2026-12-21
- Source de l'identité : site https://damsteel.fr/, relevé le 2026-12-21 (styles calculés par le navigateur). Aucune charte graphique officielle n'a été fournie ; si elle existe, elle prime sur ce document.

## 1. Principe

L'application reprend l'**identité** du site (orange, noir, Montserrat, angles droits, capitales), pas sa mise en page. Un outil de planification utilisé toute la journée demande de la sobriété : l'orange sert à désigner l'action principale et l'élément actif, jamais à décorer.

## 2. Couleurs

### Relevées sur le site

| Rôle sur le site | Code |
|---|---|
| Orange de marque (titres accentués, boutons, liens) | `#EC6608` |
| Noir des bandeaux | `#000000`, `#111111` |
| Texte courant | `#333333` |
| Fond de page | `#FFFFFF` |

### Palette de l'application (proposition)

| Nom | Code | Usage |
|---|---|---|
| `marque` | `#EC6608` | Logo, filets, élément actif du menu, icônes d'accent, texte sur fond sombre |
| `marque-fonce` | `#C55305` | Liens sur fond clair, bordure et texte des boutons secondaires |
| `marque-survol` | `#D45A06` | Survol et appui des boutons principaux (texte `encre` : 4,73 pour 1) |
| `encre` | `#111111` | Barre de navigation, en-tête, page de connexion |
| `texte` | `#333333` | Texte courant |
| `texte-discret` | `#6B7280` | Libellés secondaires, aides |
| `bordure` | `#D1D5DB` | Bordures de champs, séparateurs, grille de la frise |
| `fond` | `#FFFFFF` | Fond des écrans |
| `fond-alt` | `#F3F4F6` | Lignes alternées, zones inactives, week-ends de la frise |

**Pourquoi deux oranges.** Le texte blanc sur `#EC6608` n'atteint qu'un contraste de 3,25 pour 1, sous le seuil de 4,5 exigé pour du texte de taille normale. `#C55305` atteint 4,55 pour 1 en restant visuellement dans la marque. L'orange d'origine reste utilisé là où il est lisible : sur fond sombre (5,82 pour 1 sur `#111111`) et pour les éléments non textuels.

**Modification du 2026-12-21 (décision de l'utilisateur, session 004)** : le bouton principal passe en fond `#EC6608` avec texte `#111111` (5,82 pour 1), survol `#D45A06` (4,73 pour 1), à la place de `#C55305` avec texte blanc. `#C55305` reste réservé aux liens sur fond blanc.

**Écart d'implémentation accepté par l'utilisateur le 2026-12-21** : au survol, les liens et les boutons secondaires restent en `marque-fonce` (`#C55305`), avec un soulignement de 2 px pour les liens et un fond `fond-alt` pour les boutons secondaires. `marque-survol` (`#D45A06`) n'atteindrait que 4 pour 1 en texte sur fond blanc. Quatre couleurs d'état ont aussi été nommées dans `resources/css/app.css` (`erreur`, `succes`, `alerte`, `info`) sans figurer dans ce document : à reporter ici après validation.

### Couleurs d'état

| État | Code | Contraste avec du blanc |
|---|---|---|
| Erreur, action destructive | `#B91C1C` | 6,47 |
| Succès | `#15803D` | 5,02 |
| Alerte | `#A16207` | 4,92 |
| Information | `#1D4ED8` | 6,70 |

Un état n'est jamais signalé par la couleur seule : toujours une icône ou un libellé en plus. L'alerte est en ocre et non en orange pour ne pas se confondre avec la marque.

## 3. Typographie

| Usage | Police | Graisse | Remarque |
|---|---|---|---|
| Titres, navigation, boutons | Montserrat | 600 (titres), 500 (boutons) | Police du site |
| Texte courant, tableaux, frise | Pile système (`system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`) | 400 et 600 | Plus compacte et plus lisible en petite taille que Montserrat |

- Boutons et entrées de navigation en capitales, comme sur le site. Les titres d'écran restent en casse normale pour la lisibilité.
- Taille de base 16 px ; 14 px minimum dans les tableaux et la frise.
- Montserrat est **embarquée dans l'application** (fichiers de police servis par le site), et non chargée depuis Google Fonts : pas de dépendance externe ni de transmission d'adresses IP à un tiers.

## 4. Formes et composants

- **Angles** : droits, rayon de 2 px au plus. Pas d'ombres portées marquées.
- **Bouton principal** : fond `marque` (`#EC6608`), texte `encre` (`#111111`, contraste 5,82 pour 1), survol `marque-survol`, capitales, graisse 500, marge intérieure 12 px par 24 px. Un seul par écran.
- **Bouton secondaire** : fond transparent, bordure de 1 px et texte `marque-fonce` (repris des boutons de menu du site).
- **Bouton destructif** : fond `#B91C1C`, toujours précédé d'une confirmation.
- **Champs** : bordure `bordure`, libellé toujours visible au-dessus du champ, message d'erreur sous le champ en `#B91C1C` avec icône.
- **Focus clavier** : contour de 2 px en `marque` décalé de 2 px, visible sur tous les éléments interactifs.
- **Filet d'accent** : trait orange de 3 px sous les titres de section, repris du site.

## 5. Structure des écrans

- **Navigation** : barre sur fond `encre`, logo à gauche, entrée active soulignée en `marque` ; détail dans « Menu principal » ci-dessous.
- **Contenu** : fond blanc, largeur pleine pour la frise, largeur limitée pour les formulaires.
- **Page de connexion** : fond `encre`, bloc logo + carte centré verticalement avec une marge au-dessus du logo, mention « Planification de production » sous le logo, carte blanche, un champ par ligne, bouton principal sur toute la largeur de la carte. Le titre de l'onglet du navigateur contient « Planification de production ».
- **Adaptation** : formulaires et listes utilisables sur tablette et téléphone ; la frise de planification est conçue d'abord pour un écran large.

### Menu principal

Décisions LC14 et LC15 de l'utilisateur (spécification 002, C-52 à C-54, C-59). Mise en œuvre : `resources/views/layouts/partials/navigation.blade.php`, styles `menu-*` et `sous-menu` dans `resources/css/app.css`, comportement dans `resources/js/navigation.js`.

- **Structure** : logo à gauche, qui mène à la frise ; puis « Planification », « Paramétrage » et « Administration » ; à droite, le nom de l'utilisateur. Il n'y a plus d'entrée « Accueil » (LC15, C-59, 2026-12-21).
- **Page d'arrivée** : la frise (« Planification »), après la connexion comme après l'activation de la double authentification ; l'adresse `/` y renvoie un utilisateur connecté. L'ancienne page d'accueil est supprimée.
- **Administration** : sous-menu regroupant « Comptes » et « Journal ». Visible seulement si l'utilisateur a accès à au moins l'une de ces pages, et ne contient que celles auxquelles il a accès (mêmes autorisations serveur qu'auparavant). Quand la page courante est l'une d'elles, « Administration » est souligné en `marque` comme une entrée active.
- **Menu du compte** : le nom de l'utilisateur (casse normale, tronqué par des points de suspension au-delà de 12rem, soit 192 px) ouvre un sous-menu contenant « Sécurité du compte » et « Se déconnecter » (formulaire POST protégé contre la falsification). Il est souligné quand la page courante est « Sécurité du compte ».
- **Sous-menus** : ouverts par un clic, un toucher ou le clavier (Entrée ou Espace sur le déclencheur, qui est un bouton marqué d'un chevron) ; un seul ouvert à la fois ; fermés par Échap (le focus revient au déclencheur), par un clic à l'extérieur ou quand le focus clavier les quitte. Sur écran large, ils se déroulent sous leur déclencheur sur fond `encre`, avec un filet `marque` de 3 px en haut ; le menu du compte s'aligne à droite.
- **Point de bascule : 1024 px** (64rem, inclus du côté écran large). À partir de 1024 px, toutes les entrées tiennent sur une seule ligne. En dessous, elles se replient derrière un bouton « Menu » (icône à trois traits) ; ouvert, il affiche les entrées en liste verticale sur toute la largeur, le menu du compte séparé par un filet, et les sous-menus se déplient en place, en retrait. La valeur n'est définie qu'à un endroit : la requête `@media (width >= 64rem)` de `app.css` ; le JavaScript n'en dépend pas.
- **Jamais de barre de défilement** dans le menu, de 360 px à un écran large : aucune zone du menu ne défile.
- **Mesure du 2026-12-21** (Chrome sans interface, cadres de largeur exacte, super administrateur au nom de 32 caractères) : à 1024 px, menu complet sur une ligne, sans défilement ni débordement, bouton « Menu » masqué ; à 1023 px, menu replié ; à 360 px, menu replié, ouvert en liste verticale. Mesure ponctuelle : aucun test automatisé de mise en page (`TECHNICAL_DEBT.md` DT-006).
- **Accessibilité** : `<nav aria-label="Navigation principale">` ; déclencheurs et bouton « Menu » en `<button>` exposant `aria-expanded` et `aria-controls` ; la page courante porte `aria-current="page"` ; le bouton du compte est annoncé « Menu du compte : » suivi du nom. Zones cliquables de 40 px de haut au minimum.
- **Sans JavaScript** : le bouton « Menu » est masqué et toutes les entrées, sous-menus compris, restent affichées dépliées.
- **Repères de mesure** (attributs stables) : `data-nav-root` (bandeau), `data-nav` (élément `<nav>`), `data-nav-primary` (entrées de gauche), `data-nav-toggle` (bouton « Menu »), `data-nav-disclosure` (déclencheurs de sous-menus).

### Frise de planification (lot C, 2026-12-21, session 006)

Mise en œuvre : composants `resources/js/planning/*.vue`, styles `resources/css/planning.css`. Spécification 002, critères C-3 à C-59.

- **Disposition de haut en bas** : barre d'outils (« Nouvel OF » en bouton principal ; groupe de navigation « Semaine précédente », « Aujourd'hui », « Semaine suivante » ; période en toutes lettres ; case « Afficher les OF terminés » ; « Rétablir le tri par numéro » ; zone d'actualisation), puis barre de recherche, puis la frise dans son cadre. Les boutons passent à la ligne si la place manque ; la page ne défile jamais horizontalement (C-55).
- **Zone d'actualisation** : « Actualisé à HH:MM » (heure de Paris), bouton secondaire « Actualiser maintenant » ; en cas d'échec, message discret « Actualisation automatique impossible ; nouvelle tentative dans une minute. » (région `role="status"`, C-38).
- **Barre de recherche** : zone `role="search"` ; libellé visible « Rechercher un OF » ; aide « Numéro ou description, sans tenir compte des majuscules, accents ni tirets. » ; champ `type="search"` ; bouton secondaire « Effacer la recherche », affiché seulement quand le champ n'est pas vide. Pendant une recherche, l'aide « Effacez la recherche pour réordonner les lignes. » s'affiche ; poignée de glisser, « monter », « descendre » et « Rétablir le tri par numéro » restent visibles mais désactivés (C-47). Aucun résultat : « Aucun OF ne correspond à la recherche. », complété, si des OF terminés masqués correspondent, par une phrase invitant à cocher « Afficher les OF terminés » (C-49).
- **Cadre de la frise** : seule zone qui défile, dans les deux sens ; échelle de temps fixe en haut, colonne des OF fixe à gauche (15rem). Les 70 colonnes de demi-journée se partagent la largeur disponible ; en dessous de **20 px par demi-journée** (choix par défaut à valider, C-57), la grille garde cette largeur minimale et défile dans le cadre.
- **Échelle** : semaine ISO, jour abrégé et date, « M » / « A » ; samedis et dimanches sur fond `fond-alt` ; colonne du jour courant teintée et soulignée d'un filet `marque` de 3 px, sans repère de demi-journée (C-7).
- **Ligne d'OF** : poignée de glisser, numéro et description tronquée (complète dans l'info-bulle), mention « Terminé » pour un OF terminé affiché par le filtre, boutons « monter » / « descendre », puis un bouton **« ⋯ »** (trois points verticaux, libellé accessible « Actions de l'OF … ») qui ouvre le menu « Modifier… », « Marquer terminé » ou « Rouvrir », « Supprimer… » (ce dernier en couleur d'erreur). Choix par défaut à valider : actions regroupées derrière « ⋯ » plutôt que des boutons visibles.
- **Barres d'opération** : couleur de la palette du type (§ 7) et nom du type écrit dans la barre ; repère au bord quand l'opération continue hors de la fenêtre ; aucune action au clic ni au clavier au lot C.
- **Fenêtres** : `<dialog>` natif modal (création, modification, confirmations) ; erreurs sous les champs.

**Écarts à valider par l'utilisateur** :

- La colonne du jour courant est teintée d'un **orange clair** (`color-mix` de `marque` à 14 %, variable `--planning-today`), qui n'est pas une couleur de la palette ; or le § 1 réserve l'orange à l'action principale et à l'élément actif, et le § 7 exclut l'orange de la frise pour ne pas le confondre avec la marque.
- Le trait qui sépare le matin de l'après-midi utilise `#E5E7EB` (variable `--planning-line`), absent de la palette (la séparation des jours utilise bien `bordure`), ce qui s'écarte aussi du § 9 (« aucun code de couleur en dur »). Écart mineur, relevé par la documentation.

## 6. Logo

- Fichier relevé sur le site : `https://damsteel.fr/wp-content/uploads/2026/07/DAMSTEEL-logo-01.png` (1024 × 393 px).
- Copié dans le projet le 2026-12-21 : `public/images/damsteel-logo.png` (PNG 1182 × 454 px, 27 Ko ; dimensions réelles du fichier téléchargé). Placé dans `public/` plutôt que `resources/images/` : image statique servie telle quelle, sans passage par Vite. Aucun lien direct vers le site.
- Une version vectorielle (SVG) et une version pour fond clair sont à demander si elles existent.

## 7. Couleurs des opérations dans la frise

La liste des types d'opérations n'est pas encore définie. Principe proposé : chaque type d'opération reçoit une couleur choisie dans une palette fermée, distinguable par une personne daltonienne, et sans orange pour ne pas se confondre avec la marque ni avec les alertes.

| Nom | Code | Couleur du texte |
|---|---|---|
| Bleu | `#0072B2` | Blanc |
| Vert | `#009E73` | Noir |
| Rose | `#CC79A7` | Noir |
| Bleu ciel | `#56B4E9` | Noir |
| Jaune | `#F0E442` | Noir |
| Violet | `#6A4C93` | Blanc |
| Turquoise | `#00798C` | Blanc |
| Gris | `#6B7280` | Blanc |

Le nom de l'opération est toujours écrit dans la barre : la couleur aide à repérer, elle ne porte pas l'information à elle seule.

## 8. Accessibilité

- Contraste minimal de 4,5 pour 1 pour le texte, 3 pour 1 pour les éléments graphiques.
- Toute action réalisable à la souris l'est aussi au clavier, glisser-déposer compris (solution à prévoir lors de la conception de la frise).
- Zones cliquables de 40 px de côté au minimum sur écran tactile.

## 9. Mise en œuvre

Les couleurs et la police sont déclarées une seule fois dans la configuration Tailwind CSS sous les noms de ce document. Aucun code de couleur n'est écrit en dur dans les vues.
