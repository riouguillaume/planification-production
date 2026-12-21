# État du projet

Dernière mise à jour : 2026-12-21 (Claude Code, création du squelette Laravel)

## Phase courante

Phase 3 (environnement de développement local) presque terminée : squelette Laravel en place, reste le VirtualHost et la version de PHP servie par Apache. Première fonctionnalité choisie par l'utilisateur : authentification avec double authentification, en cours de spécification.

## Terminé

- Phase 0 : audit OVH (offre Perso, PHP 8.0 obsolète, 5 bases disponibles), WampServer 3.3.5 identifié.
- Phase 1 : **stack validée** le 2026-12-21, Laravel 13, PHP 8.4, MySQL, Blade, Tailwind CSS, Vue 3 pour la frise (ADR 0003).
- Phase 2 : socle documentaire, agents et commandes en place ; `/debut-session` vérifié dans Claude Code. Agents backend, frontend, base et QA complétés pour Laravel.
- Dépôt Git initialisé, premier commit `88477d3` ; documentation de cadrage commitée (`594f9c2`).
- Aperçu du besoin recueilli avec une première maquette.
- Authentification : trois décisions prises (comptes créés par un administrateur, TOTP, obligatoire pour tous), ADR 0004.
- Squelette Laravel 13.48.0 créé sur la branche `chore/squelette-laravel` (non commité) : bases `planification_dev` et `planification_test`, compte MySQL dédié, InnoDB imposé, français et Europe/Paris. Migrations, tests (2/2), Pint et build front réussis. Détail : `DEV_ENVIRONMENT.md`.

## En cours

- Spécification `specifications/001-authentification.md` validée pour développement (identifiant = e-mail 365, trois rôles, TOTP obligatoire, session longue optionnelle de 30 jours). Écran d'atelier : spécification séparée à rédiger.
- Relecture et commit du squelette Laravel.

## Restant

- Phase 3 : VirtualHost WampServer sur `public/` (`http://planification.test`), Apache sur PHP 8.3.6, vérification des extensions PHP côté Apache.
- Phase 4 : cahier des charges détaillé de la planification.
- Phase 5 : développement, en commençant par l'authentification.

## Fonctionnalités applicatives

Aucune. Le squelette ne contient que la page d'accueil par défaut de Laravel et les migrations par défaut (utilisateurs, cache, files d'attente).

## Blocages

- Spécification d'authentification non validée.

## Inconnues non bloquantes

- Offre OVH : rester en Perso ou passer en Pro (à trancher avant la mise en production).
- Version de MySQL des bases OVH ; domaine cible ; onglet « Mes sites ». Le poste est en MySQL 8.3.0, version « Innovation » qui n'est plus maintenue : l'alignement avec OVH reste à faire.
- Hypothèses H1 à H5 de l'aperçu du besoin non confirmées.

## Points de vigilance

- Deux intervenants écrivent dans ce dépôt : la conversation de cadrage et Claude Code sur le poste. Ne pas les faire travailler en même temps sur les mêmes fichiers.
- La branche `chore/squelette-laravel` part de `docs/mise-a-jour-etat-session-002` (qui porte `594f9c2`) ; `main` est encore à `88477d3`. Fusion dans `main` à décider par l'utilisateur.
- MySQL de WampServer : moteur par défaut MyISAM et `sql_mode` vide. Le projet impose InnoDB et le mode strict ; toute autre base locale créée hors Laravel serait en MyISAM.

## Prochaine action recommandée

1. Relire et commiter le squelette.
2. Créer le VirtualHost et basculer Apache sur PHP 8.3.6, puis vérifier la page d'accueil dans le navigateur.
3. Répondre aux questions de `specifications/001-authentification.md` et valider les propositions.
4. `/fonctionnalite` sur l'authentification.
