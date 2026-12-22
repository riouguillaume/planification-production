# Hébergement OVHcloud

Référence des contraintes d'hébergement. Toute proposition technique doit être vérifiée contre ce fichier.

Dernière mise à jour : 2026-12-21. Audit **presque complet** (voir « Inconnu »).

## Confirmé

| Élément | Valeur | Source |
|---|---|---|
| Type | Hébergement web mutualisé | Utilisateur |
| Service | damsteel.fr | Capture « Informations générales » |
| Offre | **PERSO** | Capture |
| Création / renouvellement | 14 juin 2024 / janvier 2027, automatique | Capture |
| Datacentre, cluster, filer | eu-west-gra, cluster129, filer 1570 | Capture |
| PHP global | **8.0, signalé obsolète par OVH** | Capture |
| Espace disque | 13 Mo utilisés sur 100 Go | Capture |
| Bases incluses | 0 créée sur 5 disponibles | Capture |
| Web Cloud Databases | Aucune | Capture |
| CDN | Non | Capture |
| Boost | Indisponible sur cette offre | Capture |
| E-mails | Service actif sur cet hébergement | Capture |
| Utilisateurs FTP | Un seul | Capture « FTP-SSH » |
| SFTP | Disponible mais désactivé | Capture « FTP-SSH » |
| Restauration de fichiers | Proposée par l'espace client | Capture « FTP-SSH » |

## Vérifié dans la documentation OVHcloud (2026-12-21)

- PHP 8.3, 8.4 et 8.5 disponibles sur l'environnement Stable64 ; fin de vie chez OVH le 30/06/2029 pour 8.4 et le 30/06/2030 pour 8.5.
- Renouvellement : Perso 86,26 € TTC/an, Pro 143,86 € TTC/an. La Pro inclut SSH, 1 vCore et 2 Go de RAM, 10 bases de 2 Go.
- Sauvegardes automatiques annoncées pour toutes les offres, conservation jusqu'à 30 jours.

## Probable, à confirmer

- **Pas d'accès SSH** : aucune colonne SSH dans l'onglet FTP-SSH, et la grille tarifaire OVHcloud ne mentionne l'accès SSH qu'à partir de l'offre Pro.
- Taille maximale de 1 Go par base incluse (grille tarifaire de l'offre Perso), à vérifier lors de la création de la base.

## Inconnu

- Version de MySQL proposée pour les bases incluses (visible à la création d'une base)
- Sites déclarés dans « Mes sites » et domaine ou sous-domaine cible de l'application
- Rétention des sauvegardes de fichiers et de base
- Extensions PHP `zip` et `xmlreader`, `upload_max_filesize` et `post_max_size` : nécessaires à l'import Altior (ADR 0012, 2 Mo au moins), à relever avant la mise en production
- Limites des tâches planifiées (une durée maximale de 60 minutes est évoquée sur le forum OVHcloud, à confirmer dans la documentation officielle)

## Conséquences

- PHP 8.0 ne reçoit plus de correctifs de sécurité : la version devra être relevée avant toute mise en ligne. La version cible sera fixée en phase 1 et reproduite à l'identique sous WampServer.
- Sans SSH, aucune commande ne peut être exécutée sur le serveur : dépendances et build préparés en local, puis transférés ; migrations de base à déclencher autrement qu'en ligne de commande serveur.
- Aucun processus persistant : pas de serveur applicatif permanent, de worker ni de WebSocket.
- Tâches planifiées uniquement via le planificateur de l'espace client.
- Ressources partagées, sans option Boost : la charge attendue (nombre d'utilisateurs simultanés) doit être estimée en phase 1.
- Le service porte aussi la messagerie du domaine : ne rien modifier côté e-mails ni DNS dans le cadre de ce projet.

## Décision ouverte

Rester sur l'offre Perso ou passer à l'offre Pro pour obtenir le SSH. Coût supplémentaire : décision de l'utilisateur, à instruire en phase 1.
