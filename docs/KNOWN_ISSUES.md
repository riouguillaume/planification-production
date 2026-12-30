# Anomalies connues

### AN-001 — Serveur MySQL local exposé, compte root sans mot de passe
- Constatée le : 2026-12-21
- Description : sur le poste de développement, MySQL 8.3.0 (port 3306) et MariaDB 11.3.2 (port 3307) écoutent sur toutes les interfaces (`::` / `0.0.0.0`), et le compte `root` de MySQL n'a pas de mot de passe (configuration par défaut de WampServer).
- Impact : toute machine du réseau capable de joindre ces ports accède en administrateur à toutes les bases du poste, si le pare-feu Windows ne les bloque pas. Hors périmètre de l'application, qui utilise un compte dédié.
- Contournement : vérifier que le pare-feu Windows bloque 3306 et 3307 en entrée ; idéalement `bind-address=127.0.0.1` dans `my.ini` et mot de passe sur `root`.
- Statut : ouverte (action de l'utilisateur)

### AN-002 — Messages du framework en anglais
- Constatée le : 2026-12-21
- Description : `APP_LOCALE=fr`, mais Laravel ne fournit que des fichiers de traduction anglais. Les messages de validation et d'erreur s'afficheront en anglais.
- Impact : interface partiellement en anglais dès le premier formulaire.
- Contournement : aucun. À traiter avec l'authentification (question C11).
- Statut : ouverte

### AN-003 — Script d'installation d'esbuild non exécuté par npm
- Constatée le : 2026-12-21
- Description : npm 11 n'exécute pas le script `postinstall` d'`esbuild` (politique `allowScripts`).
- Impact : aucun constaté, `npm run build` réussit.
- Contournement : si un build échoue, examiner `npm install-scripts ls` avant d'approuver le script.
- Statut : ouverte (surveillance)

### AN-004 — Confirmation des actions destructives dépendante de JavaScript
- Constatée le : 2026-12-21
- Description : la confirmation avant désactivation, réinitialisation du TOTP, fermeture de sessions et régénération des codes de secours est une boîte `confirm()` du navigateur (`data-confirm`).
- Impact : sans JavaScript, l'action part sans confirmation (elle reste autorisée et journalisée).
- Contournement : aucun nécessaire en usage normal.
- Statut : ouverte

### AN-005 — En-tête `Server` d'Apache local révélant les versions
- Constatée le : 2026-12-21
- Description : Apache de WampServer annonce ses versions (et celle de PHP) dans l'en-tête `Server`. Ce réglage relève d'Apache, pas de l'application.
- Impact : poste de développement uniquement ; à vérifier sur OVH.
- Contournement : `ServerTokens Prod` dans la configuration Apache locale si souhaité.
- Statut : ouverte

### AN-006 — Faux doublons dus à la collation de la base
- Constatée le : 2026-12-21
- Description : l'unicité des noms (types d'opérations, machines) repose sur `utf8mb4_unicode_ci`, qui assimile aussi « ß » et « ss », « œ » et « oe », certaines ligatures, et tous les émojis entre eux.
- Impact : refus en trop, jamais un doublon accepté (vérifié sur MySQL 8.3).
- Contournement : choisir un nom légèrement différent.
- Statut : ouverte (accepté, conséquence de QA12)

### AN-007 — Commits intermédiaires incohérents sur la branche du lot A
- Constatée le : 2026-12-21
- Description : `0ca7a42` et `d1fe7b5` ne sont pas cohérents pris isolément (déplacement de `ChangedValues` commité avant la mise à jour de son espace de noms) ; `3e94999` rétablit l'ensemble.
- Impact : un `git bisect` ou un retour sur ces commits précis échouerait.
- Contournement : utiliser `3e94999` ou postérieur ; réécriture de l'historique possible seulement sur autorisation.
- Statut : ouverte

### AN-008 — Jeu de volume impossible à retirer d'un bloc
- Constatée le : 2026-12-21 (session 006)
- Description : `PlanningVolumeSeeder` ajoute 160 OF « VOL-001 » à « VOL-180 » et leurs opérations ; l'application ne prévoit aucun moyen de les retirer, sauf la suppression un par un depuis la frise.
- Impact : base de développement encombrée si le jeu y est chargé.
- Contournement : ne le charger que pour la mesure C-43 ; la mesure de la session 006 l'a chargé dans la base de test, dans une transaction annulée.
- Statut : ouverte

### AN-009 — Marges faibles de performance de la frise
- Constatée le : 2026-12-21 (mesure C-43, session 006)
- Description : seuils respectés sur le poste local, mais la recherche atteint 150 ms par caractère (seuil 200 ms) lors d'un retour arrière, et cocher « Afficher les OF terminés » environ 0,79 s (seuil 1 s).
- Mise à jour du 2026-12-22 (mesure E-11, lot E) : cocher « Afficher les OF terminés » **dépasse le seuil avec Xdebug** (environ 1,4 s pour 1 s ; 0,9 s sans Xdebug). Recherche : 85 ms au maximum.
- Impact : risque de dépassement sur OVH ou avec l'accumulation des OF terminés.
- Contournement : aucun ; mesure à refaire (`TECHNICAL_DEBT.md` DT-013).
- Statut : ouverte (seuil dépassé en développement ; à mesurer sur OVH)

### AN-010 — Ordre de démonstration incorrect en base de développement
- Constatée le : 2026-12-21 (session 006)
- Description : les données de démonstration chargées avant la correction du tri naturel (C-58) rangeaient « OF-0125 » avant « OF-2 ». Le code est corrigé, mais les positions déjà enregistrées ne changent pas d'elles-mêmes Vérifié le 2026-12-21 en fin de session : dans la base de développement, « OF-0125 » est déjà en dernière position (l'utilisateur a manipulé l'ordre) ; l'anomalie ne se présente plus sur ce poste, mais reste possible sur toute base chargée avant la correction.
- Impact : ordre surprenant à l'ouverture de la frise en développement.
- Contournement : bouton « Rétablir le tri par numéro ».
- Statut : ouverte

### AN-011 — Téléchargement du PDF bloqué par Chrome en local
- Constatée le : 2026-12-30
- Description : sur `http://planification.local`, Chrome bloque l'export PDF (« le site n'utilise pas une connexion sécurisée »). Ce n'est pas du contenu mixte : la page et le PDF sont tous deux en HTTP. Chrome avertit pour tout téléchargement hors TLS, sauf depuis une origine locale réputée sûre (`localhost`, `*.localhost`, `127.0.0.1`). Reproduit avec Chrome 159 et un serveur d'essai : bloqué sur `planification.local`, téléchargé sans avertissement sur `planification.localhost`.
- Impact : poste de développement uniquement. En production, page et PDF sont en HTTPS.
- Contournement : « Conserver » dans Chrome, ou servir le site local sous `planification.localhost` (`ServerAlias` dans `httpd-vhosts.conf`).
- Statut : ouverte (configuration du poste, à décider). L'URL du PDF est relative depuis le 2026-12-30, ce qui ne suffit pas à lever cet avertissement.

## Format

```
### AN-001 — Titre
- Constatée le :
- Description :
- Impact :
- Contournement :
- Statut : ouverte | corrigée (commit) | abandonnée
```
