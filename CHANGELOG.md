# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement sémantique.

## [Non publié]

### Ajouté

- Catégories RH (congés, absence, formation…) dans le paramétrage et entrées RH sans OF sur la ligne des personnes : saisie par « + Entrée RH » ou par un clic sur une case vide, chevauchement refusé, présence dans le PDF (section 21 de la spécification 002, ADR 0018 ; branche `feat/categories-rh`, une migration).
- Frise : bandeau du mois et de l'année au-dessus des semaines (D-24 ; branche `feat/frise-bandeau-mois`).
- Frise : défilement automatique quand une opération déplacée ou étirée est tenue contre un bord, puis ajout temporaire de la période voisine (D-23 ; branche `feat/frise-defilement-bords`).
- Ressource humaine créée automatiquement avec chaque compte administrateur ou utilisateur, et inactive quand le compte est désactivé ou super administrateur ; reprise des comptes existants (ADR 0014).
- Doublons de ressources humaines : la création d'un compte propose de lier la personne du même nom déjà saisie, et une action « Fusionner » réaffecte les opérations d'une fiche manuelle à la personne liée avant de la supprimer.
- Suppression d'un compte par un super administrateur : suppression réelle s'il n'a jamais servi, anonymisation immédiate sinon (ADR 0015).
- Mot de passe d'un compte connecté : blocage après 10 échecs en 15 minutes et échecs journalisés ; régénération des codes de secours et fermeture des autres sessions limitées à 6 par minute.
- Icône du site Damsteel (onglet du navigateur et écran d'accueil), sur toutes les pages.
- Envoi des e-mails par Microsoft Graph (mailer `microsoft-graph`), à la place du SMTP Microsoft 365 (ADR 0013).
- Socle documentaire du projet (`CLAUDE.md`, `docs/`).
- Agents spécialisés Claude Code (`.claude/agents/`).
- Commandes de session, de fonctionnalité et d'ADR (`.claude/skills/`).
- Squelette Laravel 13.48.0 (PHP ^8.3, Vite 7, Tailwind CSS 4), sans kit de démarrage.
- Configuration : langue française, MySQL avec InnoDB imposé, tests sur la base MySQL `planification_test`.
- Authentification : Laravel Fortify 1.45 ; connexion par e-mail et mot de passe (12 caractères minimum, 72 octets maximum) ; double authentification TOTP obligatoire avec codes de secours ; « Rester connecté » 30 jours contrôlé côté serveur ; expiration après 2 h d'inactivité ; mot de passe oublié à réponse unique ; limitation des tentatives (e-mail + IP, IP seule, TOTP par compte + IP et par compte).
- Gestion des comptes : trois rôles, création par un administrateur avec lien d'activation de 72 h, modification, désactivation, réactivation, changement de rôle, réinitialisation du TOTP (nouveau mot de passe imposé), fermeture des sessions à distance, règle des deux super administrateurs actifs.
- Journal d'audit consultable, purge à 12 mois, anonymisation des comptes désactivés depuis 12 mois, tâche quotidienne `cron/daily.php`.
- Installation : commande `app:create-super-admin`, page `/installation` protégée par jeton, commande de secours `app:reset-two-factor`.
- Interface aux couleurs de Damsteel (design system), police Montserrat embarquée, logo ; textes, e-mails et pages d'erreur en français.
- Planification, paramétrage (lot A) : types d'opérations (couleur de la palette, archivage, rétablissement, suppression), personnes (homonymes autorisés), machines (nom unique, descriptif facultatif) ; unicité insensible à la casse, aux accents et aux espaces ; dernier enregistrement l'emporte, élément supprimé entre-temps signalé ; limite de 60 écritures par minute et par utilisateur ; menu « Paramétrage » pour tous les rôles.
- Journal : modifications du paramétrage journalisées (anciennes et nouvelles valeurs), filtre par type d'événement, détails et valeurs affichés en français.
- En-têtes HTTP de sécurité (CSP stricte, X-Frame-Options, nosniff, Referrer-Policy, HSTS en HTTPS) sur toutes les réponses ; cookie de session `Secure` par défaut en production ; hôtes de confiance.
- Planification, lot C (dans `main` depuis le 2026-12-21) : tables `manufacturing_orders` et `operations` (demi-journées en index entier) ; frise Vue 3 de cinq semaines (navigation par semaine, « Aujourd'hui », jour courant, week-ends, empilement des opérations qui se chevauchent, repères de débordement, filtre « Afficher les OF terminés », colonne des OF fixe, largeur adaptative avec défilement limité au cadre de la frise).
- Gestion des OF depuis la frise : création (en fin de liste), modification, passage à terminé, réouverture, suppression avec ses opérations après confirmation ; numéro unique insensible à la casse, aux accents et aux espaces ; refus d'un OF modifié entre-temps avec saisie conservée ; « Cet OF n'existe plus » ; journal « OF créé », « OF modifié », « OF terminé », « OF rouvert », « OF supprimé » ; 60 écritures par minute et par utilisateur.
- Ordre manuel commun des lignes : glisser, boutons monter / descendre au clavier, « Rétablir le tri par numéro » (tri naturel par valeur numérique) ; 300 déplacements par minute et par utilisateur ; non journalisé.
- Barre de recherche des OF (numéro, description ; insensible à la casse, aux accents, à la ponctuation et aux espaces), qui désactive le réordonnancement.
- Actualisation automatique toutes les 60 secondes (différée pendant une fenêtre ou un glisser), heure affichée, bouton « Actualiser maintenant ».
- Expiration de la session après 2 heures sans action malgré l'actualisation automatique (middleware `TrackUserActivity`) ; message « Votre session a expiré » sur la page de connexion.
- Archivage d'un type d'opération utilisé (au lieu de sa suppression), journalisé.
- Données de démonstration (`PlanningDemoSeeder`) et jeu de volume (`PlanningVolumeSeeder`), refusés hors des environnements `local` et `testing`.
- Planification, lot D (dans `main` depuis le 2026-12-22) : palette des types d'opérations ; création par glisser-déposer ou au clavier, étirement, déplacement, fenêtre « Opération », suppression confirmée ; gestes au doigt ; refus d'une opération modifiée entre-temps ; opérations journalisées ; 300 écritures par minute et par utilisateur.
- Tests en navigateur avec Playwright et le Chrome installé (ADR 0011, à confirmer), script `npm run test:e2e`, base dédiée `planification_e2e`.
- Planification, lot E (dans `main` depuis le 2026-12-22) : affectation de personnes et de machines aux opérations (étiquettes et liste déroulante filtrable, clavier et tactile) ; tableau des ressources en consultation sous la frise ; repère de double affectation, sans blocage ; suppression refusée d'une ressource affectée ; affectations journalisées.
- Import Altior, lot 1 (branche `feat/import-altior`, non fusionnée) : client et délai (date de livraison) d'un OF, facultatifs, saisis dans la fenêtre de l'OF ; délai affiché à côté du numéro ; recherche étendue au client.
- Import Altior, lot 2 (branche `feat/import-altior`, non fusionnée) : bouton « Importer » réservé aux administrateurs ; lecture et contrôle d'un export `.xlsx` ; aperçu des OF à créer, à mettre à jour et inchangés, et des lignes ignorées avec leur raison.
- Import Altior, lot 3 (branche `feat/import-altior`, non fusionnée) : confirmation de l'import, tout ou rien ; nouvel aperçu si un OF a changé entre-temps ; état terminé jamais modifié, OF absents du fichier intacts ; une entrée de journal « OF importés », avec des nombres seulement.
- Frise : menu principal toujours visible ; la page n'a plus de plancher de 100vh et rogne ce qui dépasserait.
- Tests JavaScript avec Vitest et jsdom (ADR 0010), script `npm test`.
- Planification : initiales des personnes affectées sur les barres d'opération, noms complets au survol ; client de l'OF sous sa description ; lignes d'OF de 56 px.
- Planification : poignée réglant la hauteur du tableau des ressources, à la souris, au doigt ou au clavier, mémorisée dans le navigateur, par utilisateur (D-22).
- Planification : trois vues de la frise, « Jour », « Semaine » et « Mois », toujours en demi-journées, avec navigation du pas de la vue ; vue mémorisée dans le navigateur, par utilisateur. Remplacent les quatre semaines glissantes.

### Sécurité

- Changer son mot de passe ou fermer ses autres sessions renouvelle aussi l'identifiant de la session conservée (S3).
- Production : redirection HTTP vers HTTPS et détection du HTTPS derrière la passerelle OVHcloud, sans croire l'IP ni l'hôte transmis.
- Journal d'audit : plus aucun nom de personne planifiée ; un changement d'affectations est signalé sans citer les personnes (F-E1).
- `league/commonmark` mise à jour en 2.11.1 (GHSA-3jp3-hwvj-8g9p).

### Modifié

- Formulaire d'un type d'opération refondu : tuiles de couleur, compteur de caractères, aperçu en volume et dans le planning (branche `feat/refonte-types-comptes`).
- Page d'un compte refondue : bandeau, lignes d'action, rôle en tuiles, actions sensibles à part, fenêtres de confirmation de l'application ; contrôles de la suppression inchangés (même branche).
- Types d'opérations : 20 teintes prédéfinies au lieu de 8, ou couleur personnalisée ; couleur stockée en « #RRGGBB » et texte des barres noir ou blanc calculé (ADR 0016, migration `2026_12_24_100000`).
- Frise : le filtre « OF terminés » est une bascule ; coché, il n'affiche que les OF terminés, dans la liste, la frise et le tableau des ressources (E2 bis).
- Tableau des ressources : barres libellées « numéro d'OF · client · intitulé », type et libellé entier au survol (LE3).
- Administration : consultation sans mot de passe ; modification d'un compte confirmée par mot de passe une seule fois par session, avec conservation de la saisie interrompue (C5 révisée).
- Frise : la page ne défile plus à aucune taille d'écran ; sous 1024 px, le menu déplié se superpose à la frise. Seul le cadre défile.
- Refonte visuelle (dans `main` depuis le 2026-12-22) : coins arrondis, casse normale, cartes à ombre douce, icônes ; menu « Anthracite » ; connexion, double authentification et réinitialisation en deux panneaux avec l'image de l'atelier ; paramétrage avec recherche, tri et nombre d'éléments.
- Tableau des ressources en deux onglets, « Machines » et « Ressources humaines ».
- Partie haute de la frise refondue : barre d'outils d'une ligne, page sans défilement, notifications en haut à droite, boutons compacts (LD14).
- Lecture de la frise accélérée avec le tableau des ressources (affectations lues sans modèle Eloquent, lignes hors écran non dessinées).
- Menu principal réorganisé : « Planification », « Paramétrage », « Administration » (Comptes, Journal) ; menu du compte (« Sécurité du compte », « Se déconnecter ») sous le nom de l'utilisateur ; repli derrière un bouton « Menu » sous 1024 px ; jamais de barre de défilement.
- La frise devient la page d'arrivée : après la connexion et l'activation de la double authentification, et pour l'adresse `/` ; le logo mène à la frise.

- `.gitignore` et `.gitattributes` fusionnés avec ceux de Laravel.
- `.env.example` remplacé par celui de Laravel, adapté au projet.
- Fuseau : stockage et calculs en UTC, affichage en Europe/Paris (`APP_DISPLAY_TIMEZONE`).
- Table `users` : `name` et `email_verified_at` remplacés par nom, prénom, rôle, dates d'activation, de désactivation et d'anonymisation.

- Middlewares de compte actif et de double authentification exécutés avant la liaison des routes aux modèles.
- Tests de migrations rendus indépendants des migrations futures.

### Supprimé

- Page d'accueil par défaut de Laravel (`welcome.blade.php`) et tests d'exemple.
- Route `storage/{path}` fournie par défaut par Laravel.
- Page d'accueil après connexion (`DashboardController`, `dashboard.blade.php`) et entrée de menu « Accueil » (lot C, LC15).
