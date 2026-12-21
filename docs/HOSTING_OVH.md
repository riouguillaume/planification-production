# Hébergement OVHcloud

Référence des contraintes d'hébergement. Toute proposition technique doit être vérifiée contre ce fichier.

Dernière mise à jour : 2026-12-21. Audit **partiel**.

## Confirmé

| Élément | Valeur | Source |
|---|---|---|
| Type | Hébergement web mutualisé | Utilisateur |
| Service | damsteel.fr (cluster 029) | Capture espace client, onglet FTP-SSH |
| Renouvellement | Janvier 2027, automatique | Capture |
| Utilisateurs FTP | Un seul, pas d'utilisateur supplémentaire possible sur l'offre actuelle | Capture |
| SFTP | Disponible mais désactivé | Capture |
| Restauration de fichiers | Proposée par l'espace client | Capture |

## Probable, à confirmer

- **Pas d'accès SSH** : le tableau des utilisateurs n'affiche aucune colonne SSH.
- Offre d'entrée de gamme (inférieure à Pro), déduite de l'accès FTP unique.

## Inconnu

- Nom exact de l'offre
- Version de PHP, moteur et environnement d'exécution
- Type, version et taille de la base MySQL ; nombre de bases disponibles
- Espace disque utilisé et total
- Sites déjà hébergés sur ce service
- Domaine ou sous-domaine cible de l'application
- Rétention des sauvegardes de fichiers et de base
- Options actives (CDN, autres)
- Limites des tâches planifiées (une durée maximale de 60 minutes est évoquée sur le forum OVHcloud, à confirmer dans la documentation officielle)

## Conséquences à retenir tant que le SSH n'est pas confirmé

- Aucune commande ne peut être exécutée sur le serveur : dépendances et build préparés en local, puis transférés.
- Les migrations de base ne peuvent pas être lancées en ligne de commande côté serveur.
- Aucun processus persistant : pas de serveur applicatif permanent, de worker ni de WebSocket.
- Tâches planifiées uniquement via le planificateur de l'espace client.

## Décision ouverte

Rester sur l'offre actuelle ou passer à une offre incluant le SSH. Coût supplémentaire : décision de l'utilisateur, à instruire en phase 1.
