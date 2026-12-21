# 0005 — Configuration MySQL : InnoDB imposé, compte dédié, tests sur MySQL

- Date : 2026-12-21
- Statut : Proposée (appliquée dans le squelette Laravel, non commitée, à valider par l'utilisateur)

## Contexte

Création du squelette Laravel 13 sous WampServer 3.3.5. Le serveur MySQL 8.3.0 de WampServer a pour moteur par défaut MyISAM (`default_storage_engine=MYISAM` dans `my.ini`) et un `sql_mode` vide. Le compte `root` n'a pas de mot de passe. Le serveur héberge aussi d'autres bases sans rapport avec le projet.

## Problème

La première migration a échoué (erreur 1071, clé de plus de 1000 octets, limite propre à MyISAM). Au-delà de cette erreur, MyISAM n'offre ni transactions ni clés étrangères, et il verrouille la table entière. C'est incompatible avec des modifications simultanées de la planification.

## Solutions envisagées

1. Modifier `my.ini` pour passer le serveur en InnoDB.
2. Imposer InnoDB dans la configuration de connexion du projet (`config/database.php`).
3. Raccourcir les colonnes indexées pour tenir dans la limite de MyISAM.

## Solution retenue

Solution 2, avec en complément :
- un compte MySQL dédié `planification`, limité aux bases `planification_dev` et `planification_test`, mot de passe aléatoire uniquement dans `.env` ;
- des tests exécutés sur MySQL (`planification_test`, valeur forcée dans `phpunit.xml`), et non sur SQLite en mémoire comme le propose Laravel par défaut.

## Raisons du choix

- Le projet ne dépend plus du moteur par défaut d'un serveur, ni de celui de WampServer, ni de celui d'OVH.
- `my.ini` s'applique à d'autres bases de l'utilisateur : le modifier dépasse le périmètre du projet.
- La solution 3 laisse le projet sans transactions.
- Le compte dédié limite les conséquences d'une fuite du `.env` ; `root` sans mot de passe n'est jamais utilisé par l'application.
- Tester sur le même moteur que la production évite les écarts de comportement entre SQLite et MySQL (verrous, contraintes, types).

## Conséquences

- Ne pas retirer `'engine' => 'InnoDB'` ni `'strict' => true` de `config/database.php`.
- Toute base créée hors Laravel sur ce serveur local serait en MyISAM.
- Les tests sont un peu plus lents qu'avec SQLite en mémoire.
- Les tests qui utilisent `RefreshDatabase` vident `planification_test`, et seulement elle.
