# Design system

- Statut : **validé** par l'utilisateur le 2026-12-21 (y compris les deux oranges et la palette des opérations)
- Date : 2026-12-21 ; **charte révisée le 2026-12-22** à la demande de l'utilisateur, d'après ses maquettes (coins arrondis, casse normale, cartes à ombre douce, icônes, menu « Anthracite », connexion en deux panneaux). Les maquettes n'ont pas été versées au dépôt : la description de la demande fait foi.
- Source de l'identité : site https://damsteel.fr/, relevé le 2026-12-21 (styles calculés par le navigateur). Aucune charte graphique officielle n'a été fournie ; si elle existe, elle prime sur ce document.

## 1. Principe

L'application reprend l'**identité** du site (orange, noir, Montserrat), pas sa mise en page ni, depuis le 2026-12-22, ses angles droits et ses capitales. Un outil de planification utilisé toute la journée demande de la sobriété : l'orange sert à désigner l'action principale et l'élément actif, jamais à décorer.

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
| `encre` | `#111111` | Titres, texte des boutons orange |
| `anthracite` | `#1B1D20` | Barre de navigation, pages d'erreur (orange lisible : plus de 4,5 pour 1) |
| `fond-page` | `#F7F7F8` | Fond des écrans connectés, derrière les cartes blanches |
| `texte` | `#333333` | Texte courant |
| `texte-discret` | `#6B7280` | Libellés secondaires, aides |
| `bordure` | `#D1D5DB` | Bordures de champs, séparateurs, grille de la frise |
| `fond` | `#FFFFFF` | Cartes, champs, boutons secondaires, formulaire de connexion |
| `fond-alt` | `#F3F4F6` | En-têtes de tableau, zones inactives, week-ends de la frise |

**Pourquoi deux oranges.** Le texte blanc sur `#EC6608` n'atteint qu'un contraste de 3,25 pour 1, sous le seuil de 4,5 exigé pour du texte de taille normale. `#C55305` atteint 4,55 pour 1 en restant visuellement dans la marque. L'orange d'origine reste utilisé là où il est lisible : sur fond sombre (5,82 pour 1 sur `#111111`) et pour les éléments non textuels.

**Modification du 2026-12-21 (décision de l'utilisateur, session 004)** : le bouton principal passe en fond `#EC6608` avec texte `#111111` (5,82 pour 1), survol `#D45A06` (4,73 pour 1), à la place de `#C55305` avec texte blanc. `#C55305` reste réservé aux liens sur fond blanc.

**Règle absolue (2026-12-22)** : un bouton orange `#EC6608` porte toujours un texte noir `#111111`, jamais blanc, sur tous les écrans (vérifié par `tests/e2e/charte.spec.js`).

**Texte sur fond gris** : `marque-fonce` n'atteint que 4,1 pour 1 sur `fond-alt` et 4,3 sur `fond-page` ; `texte-discret` 4,39 sur `fond-alt`. Un lien orange se place donc sur une carte blanche, et un texte sur `fond-alt` est en `texte` ou `encre`.

**Survol** : les liens restent en `marque-fonce` (`#C55305`) avec un soulignement de 2 px ; les boutons secondaires passent sur `fond-alt` avec un texte `encre`. `marque-survol` (`#D45A06`) n'atteindrait que 4 pour 1 en texte sur fond blanc. Quatre couleurs d'état ont aussi été nommées dans `resources/css/app.css` (`erreur`, `succes`, `alerte`, `info`) sans figurer dans ce document : à reporter ici après validation.

### Couleurs d'état

| État | Code | Contraste avec du blanc |
|---|---|---|
| Erreur, action destructive | `#B91C1C` | 6,47 |
| Succès | `#15803D` | 5,02 |
| Alerte | `#A16207` | 4,92 |
| Information | `#1D4ED8` | 6,70 |

Un état n'est jamais signalé par la couleur seule : toujours une icône ou un libellé en plus. L'alerte est en ocre et non en orange pour ne pas se confondre avec la marque. **Exception** (demande de l'utilisateur, 2026-12-31) : la double affectation d'une personne, dans l'onglet « Ressources humaines » seulement, est en orange : texte `chevauchement` (`#C2410C`) sur `chevauchement-fond` (`#FFF2E8`), 4,72 pour 1.

## 3. Typographie

| Usage | Police | Graisse | Remarque |
|---|---|---|---|
| Titres, navigation, boutons | Montserrat | 600 (titres, boutons), 500 (navigation) | Police du site |
| Texte courant, tableaux, frise | Pile système (`system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`) | 400 et 600 | Plus compacte et plus lisible en petite taille que Montserrat |

- **Casse normale partout** (titres, boutons, navigation, onglets), depuis le 2026-12-22. Seule exception : « Chaudronnerie industrielle » sur l'image de connexion, en petites majuscules espacées (demande de l'utilisateur).
- Taille de base 16 px ; 14 px minimum dans les tableaux et la frise.
- Montserrat est **embarquée dans l'application** (fichiers de police servis par le site), et non chargée depuis Google Fonts : pas de dépendance externe ni de transmission d'adresses IP à un tiers.

## 4. Formes et composants

- **Coins arrondis**, trois rayons déclarés dans `app.css` : `carte` 14 px (cartes, fenêtres, cadre de la frise), `champ` 8 px (boutons, champs, menus, étiquettes, alertes), `fin` 4 px (barres d'opération, repères). Les pastilles de la palette et le compteur sont en gélule.
- **Ombres douces**, deux niveaux : `shadow-carte` (cartes) et `shadow-flottant` (menus, fenêtres, notifications, listes déroulantes).
- **Carte** (`.carte`) : fond blanc, 20 px de marge intérieure, sur `fond-page`. Tout contenu d'un écran connecté est dans une carte.
- **Icônes** : tracés SVG intégrés, trait de 2 px, `x-icone` (Blade) et `LineIcon.vue` (frise) ; aucune bibliothèque ni service externe ; les plus récents (2026-12-24) reprennent des tracés de Lucide (licence ISC), de même grille et de même trait, sans dépendance ajoutée. Toujours décoratives (`aria-hidden`) et accompagnées d'un texte, visible ou accessible.
- **Bouton principal** : fond `marque` (`#EC6608`), texte `encre` (`#111111`, contraste 5,82 pour 1), survol `marque-survol`, casse normale, graisse 600, marge intérieure 10 px par 20 px. Un seul par écran.
- **Bouton secondaire** : fond blanc, bordure de 1 px et texte `marque-fonce` (repris des boutons de menu du site).
- **Bouton destructif** : fond `#B91C1C`, toujours précédé d'une confirmation.
- **Bouton neutre** (`.bouton-neutre`, 2026-12-24) : fond blanc, bordure `bordure`, texte `encre` ; « Annuler » et actions réversibles des lignes d'un compte.
- **Tuile à choix unique** (`.tuile`, 2026-12-24) : couleur d'un type, rôle d'un compte. Un bouton radio natif transparent couvre la tuile (clavier, lecteur d'écran et envoi sans JavaScript inchangés) ; choix signalé par une coche, un contour `marque-fonce` et un texte gras.
- **Badge** (`.badge`, 2026-12-24) : icône de la couleur d'état et texte `encre` sur teinte à 8 %.
- **Ligne d'action** (`x-action-row`, 2026-12-24) : icône, titre et courte description à gauche, action à droite ; action sous le texte sous 640 px.
- **Pied de formulaire** (`.pied-formulaire`, 2026-12-24) : filet, actions à droite, la principale en dernier.
- **Fenêtres de confirmation des pages Blade** (2026-12-24, `resources/js/dialogs.js`) : `ConfirmDialog` et `ModalDialog` de la frise, chargés à la première ouverture, pour un formulaire portant `data-confirm` et `data-confirm-title`. Sans `data-confirm-title` (paramétrage, « Sécurité du compte »), la fenêtre du navigateur reste utilisée.
- **Transitions** : 160 à 180 ms sur ces composants, supprimées si le système demande moins d'animations.
- **Variante compacte** (`.bouton-compact`, LD14, 2026-12-21) : à combiner avec `.bouton-principal` ou `.bouton-secondaire` ; hauteur 36 px, marge intérieure 8 px par 12 px, texte de 13 px, icône de 16 px. Réservée aux barres d'outils denses (frise de planification).
- **Bouton à icône** (`.bouton-icone`, LD14) : carré de 36 px, icône de 20 px, sans texte visible. Il garde **toujours** un libellé accessible (texte visuellement masqué `sr-only` dans le bouton, ou `aria-label`) **et** une info-bulle (`title`) reprenant ce libellé ; l'icône SVG porte `aria-hidden="true"`.
- **Écran tactile** : sur un pointeur grossier (`@media (pointer: coarse)`), les variantes compacte et à icône remontent à 40 px (§ 8). Les 36 px ne valent donc qu'à la souris.
- **Champs** : bordure `bordure`, libellé toujours visible au-dessus du champ, message d'erreur sous le champ en `#B91C1C` avec icône. Options de `x-form.field` : icône à gauche dans le champ (`icone`), œil « Afficher le mot de passe » (`reveal`), lien aligné à droite du libellé (contenu `action`, placé après le champ pour l'ordre de tabulation). L'œil est masqué sans JavaScript et la saisie est de nouveau masquée à l'envoi (`password-reveal.js`).
- **Bouton corbeille** (`.bouton-corbeille`, à combiner avec `.bouton-icone`) : icône `erreur` sur fond blanc, fond `erreur` et icône blanche au survol.
- **Focus clavier** : contour de 2 px en `marque` décalé de 2 px, visible sur tous les éléments interactifs.
- **Filet d'accent** : trait orange de 3 px sous les titres de section, repris du site.

## 5. Structure des écrans

- **Navigation** : barre `anthracite` sur toute la largeur ; détail dans « Menu principal » ci-dessous.
- **En-tête de page** (`.entete-page`) : titre, nombre d'éléments à côté du titre (section Blade `title-count`), bouton d'action en haut à droite (section `page-actions`).
- **Contenu** : cartes blanches sur `fond-page`, largeur pleine pour la frise, largeur limitée pour les formulaires.
- **Page de connexion** (2026-12-22, gabarit `layouts/guest.blade.php`, styles `accueil-*`), en deux panneaux à partir de 1024 px :
  - à gauche (45 %) : `public/images/login-atelier.jpg` en plein cadre (`object-fit: cover`) sous un voile sombre ; logo en haut ; en bas, filet `marque`, « Chaudronnerie industrielle » en petites majuscules espacées, « Planification de production » en blanc gras ;
  - à droite (55 %) : fond blanc, titre, formulaire de 28rem au plus ;
  - sous 1024 px, l'image devient un bandeau d'environ 210 px au-dessus du formulaire.
  - « Mot de passe oublié ? » est en `marque-fonce`, et non en `#EC6608` : ce dernier n'a que 3,25 pour 1 en texte sur blanc.
  - Même habillage pour le code à deux facteurs, sa configuration, le mot de passe oublié, la réinitialisation, l'activation, la confirmation du mot de passe et l'installation. Aucune logique d'authentification n'a changé.
- **Sécurité du compte** (2026-12-22) : trois cartes, en deux colonnes à partir de 1280 px (mot de passe à gauche sur toute la hauteur ; codes de secours puis autres sessions à droite), en une seule colonne de 42rem au plus en dessous, chacune avec une icône sur pastille orange pâle à gauche du titre (`.carte-entete`) : mot de passe (cadenas, œil sur les trois champs, bouton principal), codes de secours (clé, avertissement en `alerte`, bouton secondaire), autres sessions (ordinateur, bouton destructif). Confirmations inchangées.
- **Type d'opération** (création et modification, 2026-12-24, `type-editor.css`) : une carte en deux colonnes à partir de 1024 px ; à gauche, nom avec compteur de caractères, tuiles des 20 teintes puis « Personnalisée » ; à droite, panneau `anthracite` avec une poutrelle en volume (SVG) et une barre de planning, à la couleur et au nom saisis, et le contraste du texte. En dessous de 1024 px, l'aperçu passe sous le formulaire. Sans JavaScript, l'aperçu est masqué.
- **Compte** (2026-12-24, `account.css`) : bandeau `anthracite` (initiales, nom, adresse, rôle, état), puis une seule carte de réglages en lignes, sections « Profil » et « Accès et sécurité » ; carte séparée à bordure rouge « Actions sensibles » : désactivation en bouton neutre, suppression en bouton destructif. La suppression s'ouvre dans une fenêtre qui montre le formulaire de sa page (`/removal`), avec la même ressaisie et les mêmes limites d'essais ; un refus de saisie, ou l'absence de JavaScript, mène à cette page.
- **Paramétrage** (2026-12-22) : onglets avec icônes (Types d'opérations, Personnes, Machines ; onglet actif : filet et icône `marque`), puis une carte avec la recherche en haut et le tableau ; une icône par ligne (sur la couleur du type pour un type d'opération), en-têtes triables, crayon et corbeille à droite. Recherche et tri se font dans le navigateur sur les lignes déjà reçues (`settings-list.js`), avec la même normalisation que la recherche des OF ; pendant une recherche, le compteur affiche « 2 sur 14 ». Une seule recherche et un seul compteur pour les types actifs et archivés. Sans JavaScript, la liste complète reste affichée, triée par nom, sans recherche.
- **Adaptation** : formulaires et listes utilisables sur tablette et téléphone ; la frise de planification est conçue d'abord pour un écran large.

### Menu principal

Décisions LC14 et LC15 de l'utilisateur (spécification 002, C-52 à C-54, C-59). Mise en œuvre : `resources/views/layouts/partials/navigation.blade.php`, styles `menu-*` et `sous-menu` dans `resources/css/app.css`, comportement dans `resources/js/navigation.js`.

- **Style « Anthracite » (2026-12-22)** : barre `anthracite` pleine largeur ; entrées inactives en texte clair (`fond-alt`) avec icône ; entrée active avec texte, icône et fin contour `marque`, sans fond orange.
- **Structure** : logo à gauche, qui mène à la frise, séparateur, puis « Planification », « Paramétrage » et « Administration » ; à droite, pastille grise d'initiales et nom de l'utilisateur. Il n'y a plus d'entrée « Accueil » (LC15, C-59, 2026-12-21).
- **Page d'arrivée** : la frise (« Planification »), après la connexion comme après l'activation de la double authentification ; l'adresse `/` y renvoie un utilisateur connecté. L'ancienne page d'accueil est supprimée.
- **Administration** : sous-menu regroupant « Comptes » et « Journal ». Visible seulement si l'utilisateur a accès à au moins l'une de ces pages, et ne contient que celles auxquelles il a accès (mêmes autorisations serveur qu'auparavant). Quand la page courante est l'une d'elles, « Administration » prend le style d'une entrée active.
- **Menu du compte** : le nom de l'utilisateur (casse normale, tronqué par des points de suspension au-delà de 12rem, soit 192 px) ouvre un sous-menu contenant « Sécurité du compte » et « Se déconnecter » (formulaire POST protégé contre la falsification). Il prend le style actif quand la page courante est « Sécurité du compte ».
- **Sous-menus** : ouverts par un clic, un toucher ou le clavier (Entrée ou Espace sur le déclencheur, qui est un bouton marqué d'un chevron) ; un seul ouvert à la fois ; fermés par Échap (le focus revient au déclencheur), par un clic à l'extérieur ou quand le focus clavier les quitte. Sur écran large, ils se déroulent sous leur déclencheur dans un panneau `anthracite` arrondi à ombre douce, au-dessus de la frise ; le menu du compte s'aligne à droite.
- **Point de bascule : 1024 px** (64rem, inclus du côté écran large). À partir de 1024 px, toutes les entrées tiennent sur une seule ligne. En dessous, elles se replient derrière un bouton « Menu » (icône à trois traits) ; ouvert, il affiche les entrées en liste verticale sur toute la largeur, le menu du compte séparé par un filet, et les sous-menus se déplient en place, en retrait. La valeur n'est définie qu'à un endroit : la requête `@media (width >= 64rem)` de `app.css` ; le JavaScript n'en dépend pas.
- **Jamais de barre de défilement** dans le menu, de 360 px à un écran large : aucune zone du menu ne défile.
- **Mesure du 2026-12-21** (Chrome sans interface, cadres de largeur exacte, super administrateur au nom de 32 caractères) : à 1024 px, menu complet sur une ligne, sans défilement ni débordement, bouton « Menu » masqué ; à 1023 px, menu replié ; à 360 px, menu replié, ouvert en liste verticale. Depuis le 2026-12-22, `tests/e2e/charte.spec.js` vérifie le menu à 1440, 1024 et 360 px.
- **Accessibilité** : `<nav aria-label="Navigation principale">` ; déclencheurs et bouton « Menu » en `<button>` exposant `aria-expanded` et `aria-controls` ; la page courante porte `aria-current="page"` ; le bouton du compte est annoncé « Menu du compte : » suivi du nom. Zones cliquables de 40 px de haut au minimum.
- **Sans JavaScript** : le bouton « Menu » est masqué et toutes les entrées, sous-menus compris, restent affichées dépliées.
- **Repères de mesure** (attributs stables) : `data-nav-root` (bandeau), `data-nav` (élément `<nav>`), `data-nav-primary` (entrées de gauche), `data-nav-toggle` (bouton « Menu »), `data-nav-disclosure` (déclencheurs de sous-menus).

### Frise de planification (lot C, 2026-12-21, session 006 ; partie haute refondue par LD14, sous-lot D.0, session 007)

Mise en œuvre : composants `resources/js/planning/*.vue`, styles `resources/css/planning.css`. Spécification 002, critères C-3 à C-59.

- **Hauteur (LD14, D-16, 2026-12-21)** : la page de la frise ne défile jamais, ni verticalement ni horizontalement, **à toutes les tailles** (étendu sous 1024 px le 2026-12-22, demande de l'utilisateur). Elle occupe la hauteur de la fenêtre (`100dvh`) : bandeau de navigation, barre d'outils, bande de la palette, puis le cadre de la frise, qui prend toute la hauteur restante. Le gabarit ne montre pas son titre sur cette page : « Planification » est dans la barre d'outils. Mise en œuvre : sections Blade `body-class` (`page-frise`), `main-spacing` (`page-frise__contenu`) et `hide-page-title` du gabarit `layouts/app.blade.php`, styles dans `planning.css`. Sous 1024 px, le menu principal déplié se superpose à la frise et défile lui-même s'il dépasse la fenêtre. Le menu principal reste toujours visible : sur cette page, le corps n'a pas `min-h-screen` (100vh dépasse 100dvh quand une tablette montre sa barre d'adresse) et rogne tout ce qui dépasserait (`overflow: clip`). Test : `tests/e2e/frame-scroll.spec.js` (60 OF, de 1440 × 900 à 640 × 360, menu compris).
- **Barre d'outils (LD14)** : une ligne d'environ 40 px sur grand écran, **deux au plus à 1024 px** (la partie droite passe à la ligne). De gauche à droite : titre « Planification » réduit (18 px, filet `marque` de 3 px) ; « + Nouvel OF » en bouton principal compact ; sélecteur de vue « Jour », « Semaine », « Mois » (groupe « Affichage » de trois boutons secondaires accolés, vue active en `encre` sur texte blanc et `aria-pressed`, 2026-12-22) ; navigation : bouton à icône « précédent » (‹), « Aujourd'hui » en bouton secondaire compact, bouton à icône « suivant » (›), libellés selon la vue (« Mois suivant ») ; période en texte court (« 4 janv. – 7 févr. 2027 » ; l'année n'est écrite qu'une fois si les deux bornes sont dans la même année, sinon aux deux : « 28 déc. 2026 – 31 janv. 2027 » ; période en toutes lettres pour les lecteurs d'écran et en info-bulle, C-7) ; recherche ; puis, alignés à droite : case « OF terminés » (nom accessible « N'afficher que les OF terminés » ; bascule depuis le 2026-12-24), zone d'actualisation, bouton à icône « Autres actions » (⋮).
- **Zone d'actualisation** : bouton à icône « Actualiser maintenant » (flèche circulaire), puis « Actualisé à HH:MM » (heure de Paris) en 12 px `texte-discret` ; en cas d'échec, mention courte « Échec » en italique `alerte`, avec le message complet « Actualisation automatique impossible ; nouvelle tentative dans une minute. » en info-bulle et pour les lecteurs d'écran (région `role="status"`, C-38).
- **Menu « ⋮ » (Autres actions)** : même comportement que le menu « ⋯ » d'une ligne (`aria-expanded`, `aria-controls`, flèches, Échap qui rend le focus au bouton, fermeture au clic extérieur ou quand le focus le quitte). Il contient « Rétablir le tri par numéro », qui ouvre toujours sa confirmation (C-24) ; pendant une recherche, l'entrée reste visible mais `aria-disabled`, en `texte-discret`, avec l'explication reliée par `aria-describedby` et en info-bulle (C-47). Le bouton « ⋮ » n'est pas affiché si le rétablissement n'est pas disponible.
- **Recherche** : zone `role="search"` ; champ `type="search"` compact (36 px) avec loupe à gauche et indication « Rechercher un OF… » ; libellé « Rechercher un OF » conservé pour les lecteurs d'écran (visuellement masqué) ; aide « Numéro, description ou client, sans tenir compte des majuscules, accents ni tirets. » en info-bulle du champ et reliée par `aria-describedby`. Quand le champ n'est pas vide, un bouton à icône (×) « Effacer la recherche » apparaît dans le champ, à droite. Aucun résultat : « Aucun OF ne correspond à la recherche. », complété, si des OF terminés masqués correspondent, par une phrase invitant à cocher « OF terminés » (C-49).
- **Bande sous la barre d'outils (32 px)** : palette des types d'opération (lot D, LD1, `GesturePalette.vue`). À droite, pendant une recherche, l'explication « Effacez la recherche pour réordonner les lignes. » en 12 px italique `texte-discret` ; poignée de glisser, « monter », « descendre » et « Rétablir le tri par numéro » restent visibles mais désactivés (C-47). La hauteur est réservée : la frise ne bouge pas quand la palette ou l'explication apparaît.
- **Notifications (LD14)** : en haut à droite de la zone de la frise, sous la barre d'outils (elles ne masquent ni le menu principal ni les commandes de la barre, et ne défilent pas avec la frise). Fond blanc, bordure `bordure`, filet gauche de 4 px, légère ombre, bouton à icône « Fermer » (×). **Confirmation** (« OF-7 rouvert. ») : filet et coche `succes`, annoncée par la région `aria-live` de la frise, effacée seule après **5 s** (délai suspendu tant que le pointeur la survole ou que le focus y est). **Erreur** : texte et bordure `erreur`, `role="alert"`, reste affichée jusqu'à « Fermer » (ou jusqu'à une nouvelle action) ; l'échec de chargement de la frise y propose « Réessayer ».
- **Cadre de la frise** : échelle de temps fixe en haut, colonne des OF fixe à gauche (15rem par défaut ; 16rem sur écran tactile, où les boutons sont plus larges ; plus 14 px pour l'ascenseur et 8 px pour la poignée de largeur). **Poignée de largeur (D-21)** : bande `fond-alt` de 8 px entre l'ascenseur et la timeline, trait `texte-discret` au milieu de l'échelle, `marque` au survol et pendant le geste ; zone d'appui de 24 px dans l'échelle. **Poignée de hauteur (D-22, 2026-12-23)** : bande `fond-alt` de 8 px (16 px sur écran tactile) sur toute la largeur, entre la zone des OF et le tableau des ressources, trait `texte-discret` au milieu ; mêmes états que la poignée de largeur. **Zone des OF (D-16 bis, 2026-12-22)** : 10 lignes au plus, puis défilement propre ; ascenseur dessiné (`ScrollRail.vue`, 14 px, curseur `texte-discret`, `encre` au survol) à droite de la colonne des OF, toujours visible quand la zone défile, y compris sur tablette ; réservé au pointeur, le clavier faisant défiler par le focus. Fenêtre basse : la zone des OF rétrécit d'abord, le tableau des ressources gardant ses onglets et deux lignes ; sous environ 400 px de haut, il peut disparaître. Barre horizontale native en bas du cadre, commune (`useSyncedScroll.js`). **Libellé de l'OF (D-19)** : bouton sur toute la hauteur de la ligne, fond `fond-alt` et numéro souligné au survol. **En-tête « OF » (D-20)** : bouton de tri sur tout le coin, flèche ▲ ou ▼ en `marque-fonce`, ▲▼ en `texte-discret` pour l'ordre manuel. Menu « ⋮ » d'une ligne en position fixe, ouvert vers le haut si la place manque. Les 56 colonnes de demi-journée se partagent la largeur disponible ; en dessous de **20 px par demi-journée** (choix par défaut à valider, C-57), la grille garde cette largeur minimale et défile dans le cadre.
- **Hauteur des lignes (LD14 ; LI4, 2026-12-23)** : ligne d'OF de 56 px au moins (40 px auparavant), barres centrées en hauteur ; client en 12 px `texte` sur une troisième ligne de 16 px ; 40 px pour une ligne de ressource d'une seule piste ; pistes de 24 px ; numéro et description sur deux lignes de 18 px ; boutons « monter », « descendre » et « ⋯ » de 32 px de haut à la souris, 40 px sur écran tactile.
- **Mesure du 2026-12-21 (session 007, Chrome sans interface, données de démonstration, 40 OF)** : à 1440 × 900 et 1280 × 800, barre d'outils de 40 px sur une ligne ; à 1024 × 768, deux lignes (76 px ; 84 px avec écran tactile) ; dans les trois cas, aucune barre de défilement de page (`scrollHeight` et `scrollWidth` du document égaux à la fenêtre), cadre de la frise de 574 à 750 px de haut. Mesure ponctuelle, faite sur une page de test servant le build et des données simulées, pas sur l'application connectée : aucun test automatisé de mise en page (`TECHNICAL_DEBT.md` DT-006).
- **Échelle** (91 px ; 77 px, lignes resserrées, si la fenêtre fait moins de 400 px de haut) : bandeau des mois de 17 px sur `fond-alt`, texte `encre` de 11 px, filet `texte-discret` entre deux mois (D-24, 2026-12-24) ; semaine ISO (« S53 » quand la semaine entamée est trop étroite), jour abrégé et date, « M » / « A » ; samedis et dimanches sur fond `fond-alt` ; colonne du jour courant teintée et soulignée d'un filet `marque` de 3 px, sans repère de demi-journée (C-7).
- **Ligne d'OF** : poignée de glisser, numéro suivi du délai court (« 15/01/27 », 12 px, 003-Q7, 2026-12-22 ; le délai n'est jamais tronqué, un numéro trop long l'est) et description tronquée (info-bulle : numéro, description, client et délai complets), mention « Terminé » pour un OF terminé affiché par le filtre, boutons « monter » / « descendre », puis un bouton **« ⋯ »** (trois points verticaux, libellé accessible « Actions de l'OF … ») qui ouvre le menu « Modifier… », « Marquer terminé » ou « Rouvrir », « Supprimer… » (ce dernier en couleur d'erreur). Choix par défaut à valider : actions regroupées derrière « ⋯ » plutôt que des boutons visibles.
- **Barres d'opération** : couleur de la palette du type (§ 7) et nom du type écrit dans la barre ; repère au bord quand l'opération continue hors de la fenêtre.
- **Palette des types d'opération (lot D, LD1, 2026-12-21)** : une pastille par type actif, triée par nom, de 24 px de haut (28 px sur écran tactile), en gélule, fond de la couleur du type, nom en 12 px gras, curseur « saisir ». Les pastilles défilent horizontalement si elles dépassent la largeur. Elles ne sont pas focalisables : l'alternative clavier est « Ajouter une opération… » du menu « ⋯ » d'une ligne (LD7), rappelée aux lecteurs d'écran par un texte relié à la liste (`aria-describedby`) et dans l'info-bulle de chaque pastille.
- **Édition des barres (lot D, LD2 à LD6, LD13)** : une barre est un bouton focalisable (`role="button"`, `tabindex="0"`, `aria-keyshortcuts="Enter Delete"`) : Entrée (ou Espace) ouvre la fenêtre « Opération », Suppr la confirmation de suppression. Poignée d'étirement à chaque bord situé dans la période affichée : zone d'un quart de la barre au plus (4 à 8 px à la souris, 6 à 12 px sur écran tactile, légèrement assombrie), curseur ↔, assombrie au survol. Le corps se glisse pour déplacer ; un appui de moins de 4 px est un clic. `touch-action: none` sur barres, poignées et pastilles : le doigt pilote le geste (la frise se fait défiler hors des barres).
- **Retours visuels d'un geste (LD13)** : la barre est dessinée à sa future période, contour pointillé `encre` de 2 px, au-dessus des autres barres ; une info-bulle blanche (12 px gras, bordure `bordure`, légère ombre) suit le pointeur avec le type et la période (« Soudure · du mer. 6 janv. 2027 matin au sam. 9 janv. 2027 matin »). Glisser une pastille : la demi-journée visée est entourée d'un pointillé `encre` sur la ligne survolée, teinte du type à 60 % d'opacité ; l'info-bulle porte la couleur du type. Après relâchement, la barre reste à sa nouvelle place, estompée (70 %, curseur d'attente) jusqu'à la réponse, puis revient à sa place d'origine en cas de refus (message en notification d'erreur). Création, étirement et déplacement réussis sont annoncés par la région `aria-live`, sans notification visible (la barre elle-même est le retour) ; les enregistrements faits par une fenêtre (modification, suppression, ajout) affichent une notification de confirmation.
- **Fenêtre « Opération » (LD5)** : résumé en liste de définitions (type avec pastille de couleur, OF, période) ; début et fin en deux groupes `fieldset` « Début » et « Fin (dernière demi-journée incluse) », chacun avec un champ date et une liste « Matin / Après-midi » (libellés visuellement masqués « Date de début », « Créneau de début », etc.) ; actions « Supprimer… » (bouton secondaire en couleur `erreur` avec corbeille, aligné à gauche), « Annuler », « Enregistrer ». Refus pour modification concurrente : deux colonnes « Votre saisie » / « Valeurs enregistrées entre-temps », comme pour un OF.
- **Affectations dans la fenêtre « Opération » (lot E, LE1, LE2, 2026-12-22, `AssignmentList.vue`)** : sous la période, deux champs côte à côte (l'un sous l'autre si la place manque), « Personnes » et « Machines », chacun dans un `fieldset` dont la légende rappelle le nombre de ressources affectées (« Personnes (2 sélectionnées) »). **Étiquettes** : seules les ressources affectées sont affichées en permanence, au-dessus du champ, dans l'ordre du serveur ; 32 px de haut (40 px sur écran tactile), fond `fond-alt`, bordure `bordure`, croix « Retirer … » à droite, repère de double affectation à gauche ; une ressource supprimée du paramétrage entre-temps est étiquetée « Personne n° 12 (indisponible) » en `erreur`. **Liste déroulante** : le focus, un clic ou la saisie dans le champ de filtre (« Filtrer les personnes… », même normalisation que la recherche des OF) l'ouvre ; elle ne propose que les ressources non affectées (descriptif d'une machine en 12 px `texte-discret`), reste ouverte après un ajout (sélection multiple) et se ferme à la perte du focus. Sous le champ, ou au-dessus si la place manque ; 256 px de haut au plus ; bordure `encre`, ombre légère ; lignes de 32 px (40 px sur écran tactile). **Clavier** (modèle ARIA combobox à liste, le focus reste dans le champ) : flèches haut et bas, Entrée ajoute l'option active (la première dès qu'un filtre est saisi) et n'enregistre jamais la fenêtre, Échap ferme la liste puis la fenêtre ; option active entourée d'un filet `encre` de 2 px. Nombre de propositions, ajouts et retraits annoncés par une région `role="status"`. Après un retrait, le focus passe à l'étiquette voisine, sinon au champ sans ouvrir la liste. Erreur du serveur sous le champ. La fenêtre est large (48rem) et sa hauteur bornée à l'écran : titre, résumé et boutons restent visibles, la zone de saisie défile. Refus pour modification concurrente : la colonne « Valeurs enregistrées entre-temps » donne aussi les personnes et machines enregistrées, par leur nom (« Aucune » sinon).
- **Tableau des ressources (lot E, LE3, 2026-12-21)** : dans le cadre de la frise, sous la zone des OF, séparé d'elle par un filet `encre` de 2 px ; mêmes colonnes et même fond (demi-journées, week-ends, jour courant) ; il défile horizontalement avec la frise et verticalement seul (révisé le 2026-12-22), onglets toujours visibles. Deux onglets sur un bandeau blanc, fixes à gauche : « Ressources humaines » (actif par défaut, 2026-12-30) et « Machines », avec icône, un seul affiché à la fois (demande de l'utilisateur, 2026-12-22) ; onglet actif souligné d'un filet `marque` de 3 px ; clavier : flèches, Origine et Fin ; une ligne par ressource, même sans opération, colonne des noms fixe à gauche (15rem, nom en gras, descriptif d'une machine en dessous en `texte-discret`). Barres de la couleur du type, libellé « numéro d'OF · client · intitulé » (client non répété s'il figure dans l'intitulé) tronqué par « … » (type et libellé entier en info-bulle, 2026-12-24), empilées comme sur la frise, repères de débordement identiques. Opérations en consultation seule : ni focus, ni geste, ni fenêtre, curseur normal ; seules les entrées RH s'y saisissent (LK3, ci-dessous) ; période et débordement en info-bulle et pour les lecteurs d'écran, de même que la double affectation d'une machine ; celle d'une personne est annoncée aux lecteurs d'écran et passe par le badge cliquable de sa ligne (ci-dessous). Pendant un geste sur la frise, la barre correspondante du tableau suit la période prévue (même contour pointillé) ; l'empilement et les repères sont recalculés à l'enregistrement. Tableau masqué tant qu'aucune personne ni machine n'est paramétrée ; onglet vide : « Aucune personne dans le paramétrage. » en italique `texte-discret`.
- **Barres de l'onglet « Ressources humaines » (LE3, HR-17, 2026-12-31)** : opération sur fond opaque à 20 % de la couleur du type sur blanc (`color-mix`), bord gauche de 4 px de la couleur pleine, sans autre bord ; texte `encre`, 11 pour 1 au moins même pour un type noir ; 13 px, numéro d'OF en demi-gras, reste en graisse normale ; angles de 5 px. Hauteur 28 px pour une barre seule, 4 px entre deux barres ; empilées : 20 px + 8 px divisés par leur nombre, ce qui garde la hauteur de ligne. Débordement : bord pointillé et flèche. Police du système : Inter n'est pas chargée. Frise et onglet « Machines » : couleur pleine.
- **Bulles des catégories RH et bouton « + Entrée RH » (LK3, LK11, révisé le 2026-12-31)** : sur la ligne des onglets, toujours visibles pendant le défilement horizontal ; onglet « Ressources humaines » seulement. À droite, séparés des onglets : un bouton blanc par catégorie active, triés par nom, bordure `bordure`, angles de 6 px, icône « Calendar » de Lucide de la couleur de la catégorie, fond teinté à 10 % au survol (`GesturePalette.vue`, prop `icon` ; la palette des types garde ses gélules pleines) ; si la place manque, ils défilent et « + Entrée RH » reste visible. Non focalisables : l'alternative au clavier est le bouton.
- **Entrée RH dans le tableau (LK5, 2026-12-30)** : couleur pleine de la catégorie, texte noir ou blanc calculé, icône « Calendar » de 12 px, qui la distingue d'une opération avec le fond plein (hachures retirées le 2026-12-31). C'est un bouton focalisable. Poignées visibles au survol seulement ; au doigt, sur la barre tenue ou sélectionnée ; bande de la couleur du texte à 60 %, visible sur toute couleur. Curseurs, `touch-action`, contour pointillé et info-bulle des gestes : comme une barre de la frise (LK11, 2026-12-31). Dans le PDF : contour en pointillé.
- **Repère de double affectation (lot E, LE4, 2026-12-21)** : pastille carrée de 14 px (18 px dans la colonne des noms), angles de 4 px, fond `alerte` (`#A16207`), point d'exclamation blanc (4,92 pour 1), cernée d'un liseré blanc de 1 px pour se détacher de la couleur du type. Elle se place au début des barres concernées du tableau et à droite du nom de la ressource ; dans la fenêtre « Opération », sur l'étiquette d'une ressource déjà occupée pendant la période en cours de saisie, donc avant l'enregistrement. Texte « double affectation : Nom Prénom » en info-bulle et pour les lecteurs d'écran. Choix de l'`alerte` (ocre) : c'est un avertissement sans blocage, distinct de l'`erreur` et de la marque ; jamais la couleur seule (icône et texte). Depuis le 2026-12-31, il ne figure plus ni dans l'onglet « Ressources humaines », ni sur la frise des OF.
- **Double affectation d'une personne (LE4, révision du 2026-12-31, `DoubleAssignmentBadge.vue`)** : sous le nom, badge en gélule « Double affectation », icône « Copy » de Lucide de 12 px, police de 11 px, texte `chevauchement` (`#C2410C`) sur `chevauchement-fond` (`#FFF2E8`), contraste 4,7 pour 1 (AA). C'est un bouton : souligné au survol, zone d'appui de 24 px, 32 px au doigt (un peu moins sur la ligne pleine d'une personne inactive). Il ouvre `ConflictsDialog.vue` : une carte par chevauchement, période commune et durée sur `chevauchement-fond`, puis les deux OF. Seule fenêtre à se fermer aussi par un appui à l'extérieur (`dismissible` de `ModalDialog.vue`) : elle ne contient aucune saisie. Couleurs par classes, aucun style en ligne. Sur les barres, trait `chevauchement` de 2 px au bas de la seule période commune (3 pour 1 au moins sur tout fond à 20 %), position par variables CSS (ADR 0008).
- **Personnes sur une barre (LI1, LI2, 2026-12-23)** : après le nom du type, étiquette de 11 px au contour de 1 px, texte et contour de la couleur du texte de la barre, sans fond ; angles `fin`. Masquée sous 90 px de large environ (requête de conteneur CSS). Noms complets dans l'info-bulle.
- **Repère de commentaire (LG2, 2026-12-22)** : coin replié de 8 px en haut à droite de la barre, de la couleur du texte de la barre (contraste déjà vérifié pour chaque type). Superposé, il ne prend pas de place au nom et reste visible sur une demi-journée ; il ne reçoit pas le pointeur. Texte complet dans l'info-bulle ; mention « avec un commentaire » pour les lecteurs d'écran.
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
- Image de la page de connexion : `public/images/login-atelier.jpg` (JPEG 1254 × 1254 px, 218 Ko), fournie par l'utilisateur le 2026-12-22, servie par l'application.
- Icône du site (2026-12-23) : `public/favicon.svg`, `public/favicon.ico` (16, 32 et 48 px) et `public/apple-touch-icon.png` (180 px, fond `anthracite`). Symbole du logo (flamme et « D »), vectorisé à partir du PNG, sans ses filets décoratifs, invisibles à cette taille. Balises dans `layouts/partials/favicon.blade.php`. À remplacer si un logo vectoriel officiel est fourni.
- Une version vectorielle (SVG) et une version pour fond clair sont à demander si elles existent.

## 7. Couleurs des opérations dans la frise

Chaque type reçoit une des **20 teintes prédéfinies** ou une **couleur personnalisée** quelconque (demande de l'utilisateur, 2026-12-24 ; ADR 0016). Les 20 teintes évitent l'orange de la marque ; une couleur personnalisée peut s'en approcher, exception acceptée par l'utilisateur.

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
| Violet nuit | `#2C095C` | Blanc |
| Bleu vif | `#2828FB` | Blanc |
| Bleu-gris clair | `#AEB6CE` | Noir |
| Magenta | `#DF00C1` | Noir |
| Prune | `#6A0D42` | Blanc |
| Carmin | `#B62F45` | Blanc |
| Rose pâle | `#F6DBD3` | Noir |
| Bronze | `#776505` | Blanc |
| Abricot | `#F4BD6F` | Noir |
| Vert pomme | `#5F9E0A` | Noir |
| Vert sapin | `#1A5F2B` | Blanc |
| Vert sauge | `#A7BB9C` | Noir |

**Texte** : noir `#000000` ou blanc, calculé pour chaque fond ; au moins 4,58 pour 1 pour toute couleur (4,83 pour les 20 teintes). **Contour** : 1 px noir à 45 %, pour qu'une barre blanche ou très pâle reste visible. **Formulaire** : teintes en tuiles, puis « Personnalisée » avec sélecteur et champ hexadécimal synchronisés, et aperçu de la barre.

Le nom de l'opération est toujours écrit dans la barre : la couleur aide à repérer, elle ne porte pas l'information à elle seule.

## 8. Accessibilité

- Contraste minimal de 4,5 pour 1 pour le texte, 3 pour 1 pour les éléments graphiques.
- Toute action réalisable à la souris l'est aussi au clavier, glisser-déposer compris (solution à prévoir lors de la conception de la frise).
- Zones cliquables de 40 px de côté au minimum sur écran tactile (règle appliquée par `@media (pointer: coarse)` aux variantes compactes, LD14).

## 9. Mise en œuvre

Les couleurs et la police sont déclarées une seule fois dans la configuration Tailwind CSS sous les noms de ce document. Aucun code de couleur n'est écrit en dur dans les vues.
