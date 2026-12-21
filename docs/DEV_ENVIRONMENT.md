# Environnement de développement

Poste Windows 11, WampServer 3.3.5. Le dépôt reste dans `C:\Projets\planification-production`.

## Prérequis

| Outil | Version cible | Vérification | État au 2026-12-21 |
|---|---|---|---|
| Git | 2.x | `git --version` | Installé (2.55.0) |
| PHP en ligne de commande | 8.4 | `php -v` | **8.3.6** dans le PATH (écart assumé, voir ci-dessous) ; Xdebug 3.3.2 actif |
| PHP servi par Apache | 8.4 | Menu WampServer > PHP > Version | Installés dans `C:\wamp64\bin\php` : 7.4.33, 8.0.30, 8.1.28, 8.2.18, 8.3.6. Addon 8.4 à ajouter |
| MySQL | Aligné sur OVH | Menu WampServer > MySQL | 8.3.0 installé (seule version présente) |
| Composer | 2.x | `composer --version` | Installé : 2.11.4, lié à PHP 8.3.6 |
| Node.js | Version LTS en cours | `node -v` et `npm -v` | Installé : Node 24.22.1, npm 11.19.1 |

Extensions PHP requises par Laravel (ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, pcre, pdo, pdo_mysql, session, tokenizer, xml) : toutes présentes en ligne de commande, vérifié par `php -m` le 2026-12-21. Également présentes : zip, intl, bcmath, gd. À revérifier côté Apache, dont le fichier de configuration est distinct.

## Écart de version PHP

Décision de l'utilisateur du 2026-12-21 : démarrer le développement local en PHP 8.3.6, déjà installé, plutôt que d'ajouter l'addon 8.4. La cible de production reste PHP 8.4.

- Laravel 13 accepte PHP 8.3 : aucun blocage pour développer.
- Ne pas utiliser de syntaxe ou de fonction propre à PHP 8.4 tant que le poste est en 8.3.
- Avant la première mise en production : installer PHP 8.4 en local, relancer toute la suite de tests, puis seulement relever l'hébergement.
- Dans `composer.json`, la contrainte PHP doit rester `^8.3` pour couvrir les deux versions.

## Points d'attention

- Le PHP du terminal et celui d'Apache peuvent différer sous WampServer : les deux doivent être sur la même version (8.3.6 actuellement).
- Xdebug est actif en ligne de commande : il ralentit Composer et les tests. À désactiver pour le terminal si la lenteur gêne.
- Utiliser MySQL et non MariaDB.
- Le site local est servi par un VirtualHost WampServer pointant sur le dossier `public/` du projet, jamais sur la racine du dépôt.
- Une base locale dédiée au développement et une base dédiée aux tests.
- Noms de fichiers : respecter strictement la casse (le serveur de production est sous Linux).

## À compléter

Commandes d'installation du projet, de lancement et de test, une fois le squelette Laravel créé.
