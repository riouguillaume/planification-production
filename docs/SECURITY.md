# Sécurité

La sécurité est traitée dès la conception. Les mécanismes concrets seront décrits ici une fois la stack choisie.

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

## Journal des revues de sécurité

Aucune revue à ce jour.
