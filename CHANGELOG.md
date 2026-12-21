# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement sémantique.

## [Non publié]

### Ajouté

- Socle documentaire du projet (`CLAUDE.md`, `docs/`).
- Agents spécialisés Claude Code (`.claude/agents/`).
- Commandes de session, de fonctionnalité et d'ADR (`.claude/skills/`).
- Squelette Laravel 13.48.0 (PHP ^8.3, Vite 7, Tailwind CSS 4), sans kit de démarrage.
- Configuration : langue française, MySQL avec InnoDB imposé, tests sur la base MySQL `planification_test`.
- Authentification (branche `feat/authentification`, non fusionnée) : Laravel Fortify 1.45 ; connexion par e-mail et mot de passe (12 caractères minimum, 72 octets maximum) ; double authentification TOTP obligatoire avec codes de secours ; « Rester connecté » 30 jours contrôlé côté serveur ; expiration après 2 h d'inactivité ; mot de passe oublié à réponse unique ; limitation des tentatives (e-mail + IP, IP seule, TOTP par compte + IP et par compte).
- Gestion des comptes : trois rôles, création par un administrateur avec lien d'activation de 72 h, modification, désactivation, réactivation, changement de rôle, réinitialisation du TOTP (nouveau mot de passe imposé), fermeture des sessions à distance, règle des deux super administrateurs actifs.
- Journal d'audit consultable, purge à 12 mois, anonymisation des comptes désactivés depuis 12 mois, tâche quotidienne `cron/daily.php`.
- Installation : commande `app:create-super-admin`, page `/installation` protégée par jeton, commande de secours `app:reset-two-factor`.
- Interface aux couleurs de Damsteel (design system), police Montserrat embarquée, logo ; textes, e-mails et pages d'erreur en français.
- Planification, paramétrage (branche `feat/planification-parametrage`, non fusionnée) : types d'opérations (couleur de la palette, archivage, rétablissement, suppression), personnes (homonymes autorisés), machines (nom unique, descriptif facultatif) ; unicité insensible à la casse, aux accents et aux espaces ; dernier enregistrement l'emporte, élément supprimé entre-temps signalé ; limite de 60 écritures par minute et par utilisateur ; menu « Paramétrage » pour tous les rôles.
- Journal : modifications du paramétrage journalisées (anciennes et nouvelles valeurs), filtre par type d'événement, détails et valeurs affichés en français.
- En-têtes HTTP de sécurité (CSP stricte, X-Frame-Options, nosniff, Referrer-Policy, HSTS en HTTPS) sur toutes les réponses ; cookie de session `Secure` par défaut en production ; hôtes de confiance.

### Modifié

- `.gitignore` et `.gitattributes` fusionnés avec ceux de Laravel.
- `.env.example` remplacé par celui de Laravel, adapté au projet.
- Fuseau : stockage et calculs en UTC, affichage en Europe/Paris (`APP_DISPLAY_TIMEZONE`).
- Table `users` : `name` et `email_verified_at` remplacés par nom, prénom, rôle, dates d'activation, de désactivation et d'anonymisation.

- Middlewares de compte actif et de double authentification exécutés avant la liaison des routes aux modèles.
- Tests de migrations rendus indépendants des migrations futures.

### Supprimé

- Page d'accueil par défaut de Laravel (`welcome.blade.php`) et tests d'exemple.
- Route `storage/{path}` fournie par défaut par Laravel.
