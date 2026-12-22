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
- **Variante compacte** (`.bouton-compact`, LD14, 2026-12-21) : à combiner avec `.bouton-principal` ou `.bouton-secondaire` ; hauteur 36 px, marge intérieure 8 px par 12 px, texte de 12 px (capitales, graisse 500 conservées), icône de 16 px. Réservée aux barres d'outils denses (frise de planification).
- **Bouton à icône** (`.bouton-icone`, LD14) : carré de 36 px, icône de 20 px, sans texte visible. Il garde **toujours** un libellé accessible (texte visuellement masqué `sr-only` dans le bouton, ou `aria-label`) **et** une info-bulle (`title`) reprenant ce libellé ; l'icône SVG porte `aria-hidden="true"`.
- **Écran tactile** : sur un pointeur grossier (`@media (pointer: coarse)`), les variantes compacte et à icône remontent à 40 px (§ 8). Les 36 px ne valent donc qu'à la souris.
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

### Frise de planification (lot C, 2026-12-21, session 006 ; partie haute refondue par LD14, sous-lot D.0, session 007)

Mise en œuvre : composants `resources/js/planning/*.vue`, styles `resources/css/planning.css`. Spécification 002, critères C-3 à C-59.

- **Hauteur (LD14, D-16, 2026-12-21)** : la page de la frise ne défile jamais à partir de 1024 px, ni verticalement ni horizontalement. Elle occupe la hauteur de la fenêtre (`100dvh`) : bandeau de navigation, barre d'outils, bande de la palette, puis le cadre de la frise, qui prend toute la hauteur restante. Le gabarit ne montre pas son titre sur cette page : « Planification » est dans la barre d'outils. Mise en œuvre : sections Blade `body-class` (`page-frise`), `main-spacing` (`page-frise__contenu`) et `hide-page-title` du gabarit `layouts/app.blade.php`, styles dans `planning.css`. Sous 1024 px, le menu principal déplié peut dépasser la fenêtre : la page peut alors défiler et le cadre garde 16rem de hauteur minimale.
- **Barre d'outils (LD14)** : une ligne d'environ 40 px sur grand écran, **deux au plus à 1024 px** (la partie droite passe à la ligne). De gauche à droite : titre « Planification » réduit (18 px, filet `marque` de 3 px) ; « + Nouvel OF » en bouton principal compact ; navigation : bouton à icône « Semaine précédente » (‹), « Aujourd'hui » en bouton secondaire compact, bouton à icône « Semaine suivante » (›) ; période en texte court (« 4 janv. – 7 févr. 2027 » ; l'année n'est écrite qu'une fois si les deux bornes sont dans la même année, sinon aux deux : « 28 déc. 2026 – 31 janv. 2027 » ; période en toutes lettres pour les lecteurs d'écran et en info-bulle, C-7) ; recherche ; puis, alignés à droite : case « OF terminés » (nom accessible « Afficher les OF terminés »), zone d'actualisation, bouton à icône « Autres actions » (⋮).
- **Zone d'actualisation** : bouton à icône « Actualiser maintenant » (flèche circulaire), puis « Actualisé à HH:MM » (heure de Paris) en 12 px `texte-discret` ; en cas d'échec, mention courte « Échec » en italique `alerte`, avec le message complet « Actualisation automatique impossible ; nouvelle tentative dans une minute. » en info-bulle et pour les lecteurs d'écran (région `role="status"`, C-38).
- **Menu « ⋮ » (Autres actions)** : même comportement que le menu « ⋯ » d'une ligne (`aria-expanded`, `aria-controls`, flèches, Échap qui rend le focus au bouton, fermeture au clic extérieur ou quand le focus le quitte). Il contient « Rétablir le tri par numéro », qui ouvre toujours sa confirmation (C-24) ; pendant une recherche, l'entrée reste visible mais `aria-disabled`, en `texte-discret`, avec l'explication reliée par `aria-describedby` et en info-bulle (C-47). Le bouton « ⋮ » n'est pas affiché si le rétablissement n'est pas disponible.
- **Recherche** : zone `role="search"` ; champ `type="search"` compact (36 px) avec loupe à gauche et indication « Rechercher un OF… » ; libellé « Rechercher un OF » conservé pour les lecteurs d'écran (visuellement masqué) ; aide « Numéro ou description, sans tenir compte des majuscules, accents ni tirets. » en info-bulle du champ et reliée par `aria-describedby`. Quand le champ n'est pas vide, un bouton à icône (×) « Effacer la recherche » apparaît dans le champ, à droite. Aucun résultat : « Aucun OF ne correspond à la recherche. », complété, si des OF terminés masqués correspondent, par une phrase invitant à cocher « OF terminés » (C-49).
- **Bande sous la barre d'outils (32 px)** : palette des types d'opération (lot D, LD1, `OperationPalette.vue`). À droite, pendant une recherche, l'explication « Effacez la recherche pour réordonner les lignes. » en 12 px italique `texte-discret` ; poignée de glisser, « monter », « descendre » et « Rétablir le tri par numéro » restent visibles mais désactivés (C-47). La hauteur est réservée : la frise ne bouge pas quand la palette ou l'explication apparaît.
- **Notifications (LD14)** : en haut à droite de la zone de la frise, sous la barre d'outils (elles ne masquent ni le menu principal ni les commandes de la barre, et ne défilent pas avec la frise). Fond blanc, bordure `bordure`, filet gauche de 4 px, légère ombre, bouton à icône « Fermer » (×). **Confirmation** (« OF-7 rouvert. ») : filet et coche `succes`, annoncée par la région `aria-live` de la frise, effacée seule après **5 s** (délai suspendu tant que le pointeur la survole ou que le focus y est). **Erreur** : texte et bordure `erreur`, `role="alert"`, reste affichée jusqu'à « Fermer » (ou jusqu'à une nouvelle action) ; l'échec de chargement de la frise y propose « Réessayer ».
- **Cadre de la frise** : seule zone qui défile, dans les deux sens ; échelle de temps fixe en haut, colonne des OF fixe à gauche (15rem). Les 70 colonnes de demi-journée se partagent la largeur disponible ; en dessous de **20 px par demi-journée** (choix par défaut à valider, C-57), la grille garde cette largeur minimale et défile dans le cadre.
- **Hauteur des lignes (LD14)** : 40 px pour une ligne d'une seule piste (au lieu de 48 px) ; pistes de 24 px ; numéro et description sur deux lignes de 18 px ; boutons « monter », « descendre » et « ⋯ » de 32 px de haut à la souris, 40 px sur écran tactile.
- **Mesure du 2026-12-21 (session 007, Chrome sans interface, données de démonstration, 40 OF)** : à 1440 × 900 et 1280 × 800, barre d'outils de 40 px sur une ligne ; à 1024 × 768, deux lignes (76 px ; 84 px avec écran tactile) ; dans les trois cas, aucune barre de défilement de page (`scrollHeight` et `scrollWidth` du document égaux à la fenêtre), cadre de la frise de 574 à 750 px de haut. Mesure ponctuelle, faite sur une page de test servant le build et des données simulées, pas sur l'application connectée : aucun test automatisé de mise en page (`TECHNICAL_DEBT.md` DT-006).
- **Échelle** : semaine ISO, jour abrégé et date, « M » / « A » ; samedis et dimanches sur fond `fond-alt` ; colonne du jour courant teintée et soulignée d'un filet `marque` de 3 px, sans repère de demi-journée (C-7).
- **Ligne d'OF** : poignée de glisser, numéro et description tronquée (complète dans l'info-bulle), mention « Terminé » pour un OF terminé affiché par le filtre, boutons « monter » / « descendre », puis un bouton **« ⋯ »** (trois points verticaux, libellé accessible « Actions de l'OF … ») qui ouvre le menu « Modifier… », « Marquer terminé » ou « Rouvrir », « Supprimer… » (ce dernier en couleur d'erreur). Choix par défaut à valider : actions regroupées derrière « ⋯ » plutôt que des boutons visibles.
- **Barres d'opération** : couleur de la palette du type (§ 7) et nom du type écrit dans la barre ; repère au bord quand l'opération continue hors de la fenêtre.
- **Palette des types d'opération (lot D, LD1, 2026-12-21)** : une pastille par type actif, triée par nom, de 24 px de haut (28 px sur écran tactile), angles de 2 px, fond de la couleur du type, nom en 12 px gras, curseur « saisir ». Les pastilles défilent horizontalement si elles dépassent la largeur. Elles ne sont pas focalisables : l'alternative clavier est « Ajouter une opération… » du menu « ⋯ » d'une ligne (LD7), rappelée aux lecteurs d'écran par un texte relié à la liste (`aria-describedby`) et dans l'info-bulle de chaque pastille.
- **Édition des barres (lot D, LD2 à LD6, LD13)** : une barre est un bouton focalisable (`role="button"`, `tabindex="0"`, `aria-keyshortcuts="Enter Delete"`) : Entrée (ou Espace) ouvre la fenêtre « Opération », Suppr la confirmation de suppression. Poignée d'étirement à chaque bord situé dans la période affichée : zone d'un quart de la barre au plus (4 à 8 px à la souris, 6 à 12 px sur écran tactile, légèrement assombrie), curseur ↔, assombrie au survol. Le corps se glisse pour déplacer ; un appui de moins de 4 px est un clic. `touch-action: none` sur barres, poignées et pastilles : le doigt pilote le geste (la frise se fait défiler hors des barres).
- **Retours visuels d'un geste (LD13)** : la barre est dessinée à sa future période, contour pointillé `encre` de 2 px, au-dessus des autres barres ; une info-bulle blanche (12 px gras, bordure `bordure`, légère ombre) suit le pointeur avec le type et la période (« Soudure · du mer. 6 janv. 2027 matin au sam. 9 janv. 2027 matin »). Glisser une pastille : la demi-journée visée est entourée d'un pointillé `encre` sur la ligne survolée, teinte du type à 60 % d'opacité ; l'info-bulle porte la couleur du type. Après relâchement, la barre reste à sa nouvelle place, estompée (70 %, curseur d'attente) jusqu'à la réponse, puis revient à sa place d'origine en cas de refus (message en notification d'erreur). Création, étirement et déplacement réussis sont annoncés par la région `aria-live`, sans notification visible (la barre elle-même est le retour) ; les enregistrements faits par une fenêtre (modification, suppression, ajout) affichent une notification de confirmation.
- **Fenêtre « Opération » (LD5)** : résumé en liste de définitions (type avec pastille de couleur, OF, période) ; début et fin en deux groupes `fieldset` « Début » et « Fin (dernière demi-journée incluse) », chacun avec un champ date et une liste « Matin / Après-midi » (libellés visuellement masqués « Date de début », « Créneau de début », etc.) ; actions « Supprimer… » (bouton secondaire en couleur `erreur`, aligné à gauche), « Annuler », « Enregistrer ». Refus pour modification concurrente : deux colonnes « Votre saisie » / « Valeurs enregistrées entre-temps », comme pour un OF.
- **Affectations dans la fenêtre « Opération » (lot E, LE1, LE2, 2026-12-22, `AssignmentList.vue`)** : sous la période, deux champs côte à côte (l'un sous l'autre si la place manque), « Personnes » et « Machines », chacun dans un `fieldset` dont la légende rappelle le nombre de ressources affectées (« Personnes (2 sélectionnées) »). **Étiquettes** : seules les ressources affectées sont affichées en permanence, au-dessus du champ, dans l'ordre du serveur ; 32 px de haut (40 px sur écran tactile), fond `fond-alt`, bordure `bordure`, croix « Retirer … » à droite, repère de double affectation à gauche ; une ressource supprimée du paramétrage entre-temps est étiquetée « Personne n° 12 (supprimée) » en `erreur`. **Liste déroulante** : le focus, un clic ou la saisie dans le champ de filtre (« Filtrer les personnes… », même normalisation que la recherche des OF) l'ouvre ; elle ne propose que les ressources non affectées (descriptif d'une machine en 12 px `texte-discret`), reste ouverte après un ajout (sélection multiple) et se ferme à la perte du focus. Sous le champ, ou au-dessus si la place manque ; 256 px de haut au plus ; bordure `encre`, ombre légère ; lignes de 32 px (40 px sur écran tactile). **Clavier** (modèle ARIA combobox à liste, le focus reste dans le champ) : flèches haut et bas, Entrée ajoute l'option active (la première dès qu'un filtre est saisi) et n'enregistre jamais la fenêtre, Échap ferme la liste puis la fenêtre ; option active entourée d'un filet `encre` de 2 px. Nombre de propositions, ajouts et retraits annoncés par une région `role="status"`. Après un retrait, le focus passe à l'étiquette voisine, sinon au champ sans ouvrir la liste. Erreur du serveur sous le champ. La fenêtre est large (48rem) et sa hauteur bornée à l'écran : titre, résumé et boutons restent visibles, la zone de saisie défile. Refus pour modification concurrente : la colonne « Valeurs enregistrées entre-temps » donne aussi les personnes et machines enregistrées, par leur nom (« Aucune » sinon).
- **Tableau des ressources (lot E, LE3, 2026-12-21)** : dans le cadre de défilement de la frise, sous les lignes d'OF, séparé d'elles par un filet `encre` de 2 px ; mêmes colonnes et même fond (demi-journées, week-ends, jour courant) ; il défile avec la frise dans les deux sens, l'échelle de temps restant fixe en haut. Deux onglets sur un bandeau `fond-alt`, fixes à gauche : « Machines » (actif par défaut) et « Ressources humaines », un seul affiché à la fois (demande de l'utilisateur, 2026-12-22) ; onglet actif souligné d'un filet `marque` de 3 px ; clavier : flèches, Origine et Fin ; une ligne par ressource, même sans opération, colonne des noms fixe à gauche (15rem, nom en gras, descriptif d'une machine en dessous en `texte-discret`). Barres de la couleur du type, libellé « numéro d'OF · type », empilées comme sur la frise, repères de débordement identiques. Consultation seule hors des onglets : ni focus, ni geste, ni fenêtre, curseur normal ; période, débordement et double affectation en info-bulle et pour les lecteurs d'écran. Pendant un geste sur la frise, la barre correspondante du tableau suit la période prévue (même contour pointillé) ; l'empilement et les repères sont recalculés à l'enregistrement. Tableau masqué tant qu'aucune personne ni machine n'est paramétrée ; onglet vide : « Aucune personne dans le paramétrage. » en italique `texte-discret`.
- **Repère de double affectation (lot E, LE4, 2026-12-21)** : pastille carrée de 14 px (18 px dans la colonne des noms), angles de 2 px, fond `alerte` (`#A16207`), point d'exclamation blanc (4,92 pour 1), cernée d'un liseré blanc de 1 px pour se détacher de la couleur du type. Elle se place au début des barres concernées (frise et tableau) et à droite du nom de la ressource ; dans la fenêtre « Opération », sur l'étiquette d'une ressource déjà occupée pendant la période en cours de saisie, donc avant l'enregistrement. Texte « double affectation : Nom Prénom » (plusieurs ressources séparées par des virgules sur une barre de la frise) en info-bulle et pour les lecteurs d'écran. Choix de l'`alerte` (ocre) : c'est un avertissement sans blocage, distinct de l'`erreur` et de la marque ; jamais la couleur seule (icône et texte).
- **Fenêtre « Ajouter une opération à l'OF … » (LD7)** : type d'opération (liste des types actifs), début (date et créneau, aujourd'hui matin par défaut s'il est affiché, sinon le début de la période), aide « L'opération dure une demi-journée ; étirez-la ensuite si besoin. ».
- **Fenêtres** : `<dialog>` natif modal (création, modification, confirmations) ; erreurs sous les champs.

**Écarts à valider par l'utilisateur** :

- **Limites à vérifier en recette (lot D)** : aucun défilement horizontal automatique pendant un geste (le défilement vertical automatique ne vaut que pour le glisser d'une pastille, après 300 ms près d'un bord) ; sur tablette, un glisser commencé sur une barre ou une pastille ne fait pas défiler la frise (`touch-action: none`).

- **Lot E, choix par défaut à valider** : tableau des ressources masqué quand aucune ressource n'est paramétrée ; barres du tableau non focalisables (consultation seule, information disponible par le texte accessible) ; pendant un geste, seule la barre déplacée suit dans le tableau (empilement et repère de double affectation mis à jour après l'enregistrement) ; sur une barre d'une demi-journée, la pastille de double affectation masque une partie du libellé.
- **Toucher d'une barre (correctif du lot E)** : au doigt, le clic que le navigateur envoie après un toucher bref, à l'endroit touché, est ignoré pendant 600 ms à 12 px près : sans cela, il tombait dans la fenêtre « Opération » tout juste ouverte et pouvait y activer un bouton.

- **Poignées d'étirement sur une barre d'une demi-journée (lot D)** : une barre d'une demi-journée mesure 20 px au minimum ; ses poignées font 5 px (6 px au doigt) et le corps restant 10 px (8 px au doigt), sous la cible de 40 px du § 8. La fenêtre « Opération » (dates et créneaux) est l'alternative ; à vérifier sur une tablette réelle à la recette (LD12).
- **Info-bulle d'un geste et contours pointillés** : contour `encre` et ombre légère, comme les notifications.

- **Boutons de 36 px (LD14)** : sous les 40 px du § 8 pour les écrans tactiles ; compensé par le retour à 40 px sur pointeur grossier.
- **Période courte** : l'exemple de la demande (« 21 déc. – 24 janv. 2027 ») n'écrit l'année qu'une fois alors que les deux bornes sont dans deux années différentes ; l'application écrit « 21 déc. 2026 – 24 janv. 2027 » dans ce cas, pour lever l'ambiguïté (choix par défaut à valider).
- **Notifications** : placées en haut à droite de la zone de la frise plutôt que de la fenêtre, pour ne pas masquer le menu du compte ni les commandes de la barre d'outils (choix par défaut à valider).
- **Explication du réordonnancement désactivé** : déplacée de sous le champ de recherche vers la bande de la palette, pour garder la barre sur une ligne.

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
- Zones cliquables de 40 px de côté au minimum sur écran tactile (règle appliquée par `@media (pointer: coarse)` aux variantes compactes, LD14).

## 9. Mise en œuvre

Les couleurs et la police sont déclarées une seule fois dans la configuration Tailwind CSS sous les noms de ce document. Aucun code de couleur n'est écrit en dur dans les vues.
