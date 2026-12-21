# Sécurité

La sécurité est traitée dès la conception. Mécanismes en place (authentification, branche `feat/authentification`) décrits ci-dessous ; détail dans `specifications/001-authentification.md` et `-conception.md`.

## Exigences

- Authentification sécurisée ; mots de passe hachés avec un algorithme adapté
- Rôles et permissions ; autorisations toujours contrôlées côté serveur
- Requêtes préparées (injection SQL), échappement en sortie (XSS), jetons anti-CSRF
- Sessions sécurisées (cookies `Secure`, `HttpOnly`, `SameSite`, régénération d'identifiant)
- Validation de toutes les entrées côté serveur
- Fichiers utilisateurs stockés hors de la racine web ou protégés, avec contrôle de type et de taille
- Secrets hors du dépôt (`.env`)
- Journalisation des événements importants, sans donnée sensible dans les journaux
- Erreurs détaillées masquées en production
- Protection des données personnelles
- Suivi des vulnérabilités des dépendances
- Sauvegardes et tests de restauration

## Points d'attention propres au mutualisé

- Transferts en SFTP, pas en FTP en clair.
- Vérifier que les fichiers de configuration et dossiers internes ne sont pas servis par le serveur web.

## Mécanismes en place (authentification)

- Mots de passe : 12 caractères minimum, 72 octets maximum (limite de bcrypt), hachage bcrypt du framework ; jamais connus de l'administrateur (lien d'activation 72 h).
- Double authentification TOTP obligatoire (`EnforceTwoFactor`), codes de secours à usage unique, remplacement du TOTP réservé à un administrateur.
- Limitation des tentatives : 5 échecs/min par e-mail + IP ; 20 échecs/min par IP ; TOTP 5/min par compte + IP et 10 en 15 min par compte ; mot de passe oublié 5/min par IP ; activation 6/min ; installation 5 échecs/min par IP ; changement de mot de passe 6/min. Un seul enregistrement de blocage par fenêtre dans le journal.
- Sessions en base : expiration après 2 h d'inactivité ; « Rester connecté » 30 jours contrôlé côté serveur (`remember_token_issued_at`, jeton recréé à chaque connexion qui coche la case) ; fermeture des sessions à la désactivation, à la réinitialisation du TOTP, au changement ou à la réinitialisation du mot de passe, et à distance.
- Réponses identiques, que le compte existe ou non (connexion, mot de passe oublié, formulaire de nouveau mot de passe).
- En-têtes HTTP sur toutes les réponses (ADR 0008) : CSP stricte (`'self'`, sans contenu en ligne), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy: same-origin`, Permissions-Policy, HSTS en HTTPS ; `X-Powered-By` retiré. Cookie de session `Secure` par défaut en production ; hôtes de confiance et liens fondés sur `APP_URL` en production.
- Journal d'audit sans secret (mot de passe, jeton, secret TOTP, code de secours, e-mail inconnu), purgé à 12 mois ; comptes désactivés anonymisés après 12 mois.
- Route `storage/{path}` désactivée ; `cron/` hors de `public/`.

## Mécanismes en place (paramétrage de la planification, lot A)

- Accès réservé aux utilisateurs connectés avec double authentification confirmée et compte actif ; les trois rôles modifient le paramétrage (décision G1/A9 de la spécification 002) ; journal réservé aux administrateurs.
- Limite technique de 60 écritures par minute et par utilisateur sur le paramétrage (AS1).
- Entrées validées côté serveur : longueurs, une seule ligne, caractères de contrôle et de mise en forme invisibles refusés, couleur limitée à la palette (énumération et contrainte en base).
- Chaque modification journalisée (auteur, date, anciennes et nouvelles valeurs), sans secret.

## Données personnelles

| Données | Où | Conservation | Effacement |
|---|---|---|---|
| Comptes : nom, prénom, e-mail, rôle | `users` | Vie du compte ; anonymisation 12 mois après désactivation (spécification 001, Q3) | Anonymisation automatique |
| Journal : IP, navigateur, auteur, cible | `audit_logs` | 12 mois, purge quotidienne | Purge automatique |
| Ressources humaines : nom, prénom de salariés, avec ou sans compte | `people` | Jusqu'à suppression (réelle) | Suppression par un utilisateur |
| Ressources humaines dans le journal : nom et prénom, anciennes valeurs | `audit_logs.metadata` | **Au plus 12 mois** après l'événement (QA15) | Purge automatique uniquement |

**Droit à l'effacement (AS2)** : aucun outil ne permet d'effacer avant 12 mois le nom et le prénom d'une personne dans le journal. Une demande d'effacement anticipé ne peut être traitée que par une intervention manuelle en base. Ce point est à inscrire au registre des traitements (responsable : l'utilisateur, commanditaire).

## Journal des revues de sécurité

| Date | Périmètre | Agent | Résultat |
|---|---|---|---|
| 2026-12-21 | Authentification, `83ae095..402a457` | `security-auditor` (lecture seule) | Aucun constat critique ni élevé. Moyens : en-têtes absents, sessions non fermées au changement de mot de passe, cookie `Secure` non forcé. Faibles : temps de réponse, en-tête Host, mots de passe > 72 octets, longueur du jeton d'installation, collation, limiteur du changement de mot de passe. Corrigés dans `61a6982`, `a8d94a1`, `c7b23c9`, `9299413` ; restants dans `TECHNICAL_DEBT.md`. `composer audit` et `npm audit --omit=dev` : aucune vulnérabilité. |
| 2026-12-21 | Planification, lot A (paramétrage), `b00f816..b3a590a` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faible : ordre des middlewares (oracle d'existence d'identifiants pour un compte sans TOTP, antérieur au lot). Information : absence de limite d'écriture (décision AS1), droit à l'effacement (AS2). `composer audit` et `npm audit --omit=dev` : aucune vulnérabilité. |
