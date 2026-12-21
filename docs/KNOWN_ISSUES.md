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

## Format

```
### AN-001 — Titre
- Constatée le :
- Description :
- Impact :
- Contournement :
- Statut : ouverte | corrigée (commit) | abandonnée
```
