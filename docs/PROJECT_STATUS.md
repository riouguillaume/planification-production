# État du projet

Dernière mise à jour : 2026-12-21 (session 004, Claude Code)

## Phase courante

Phase 3 (environnement local) terminée : squelette Laravel dans `main`, VirtualHost `planification.local` sur `public/`, Apache en PHP 8.3.6. Phase 5 : `/fonctionnalite` sur l'authentification aux étapes 5 et 6 (impacts et conception technique), branche `feat/authentification`. Spécification 001 entièrement validée (critères 1 à 23) le 2026-12-21.

## Terminé

- Phase 0 : audit OVH (offre Perso, PHP 8.0 obsolète, 5 bases disponibles), WampServer 3.3.5 identifié.
- Phase 1 : **stack validée** le 2026-12-21, Laravel 13, PHP 8.4, MySQL, Blade, Tailwind CSS, Vue 3 pour la frise (ADR 0003).
- Phase 2 : socle documentaire, agents et commandes en place et vérifiés dans Claude Code (ADR 0002 acceptée).
- Aperçu du besoin recueilli avec une première maquette.
- Authentification : trois décisions prises (comptes créés par un administrateur, TOTP, obligatoire pour tous), ADR 0004. Spécification 001 marquée « validée pour développement » par la conversation de cadrage.
- Design system aux couleurs de Damsteel (commit `2bfd046`), validé par l'utilisateur le 2026-12-21.
- Squelette Laravel 13.48.0 : commit `81273a5`, fusionné dans `main` (avance rapide). Bases `planification_dev` et `planification_test`, compte MySQL dédié, InnoDB imposé (ADR 0005, acceptée), français ; fuseau UTC en stockage, affichage Europe/Paris (décision du 2026-12-21, session 004). Migrations, tests (2/2), Pint et build front réussis le 2026-12-21. Détail : `DEV_ENVIRONMENT.md`.

## En cours

- Authentification (`/fonctionnalite`, spécification 001) : cas C1 à C11 tranchés (section 4 ter), Fortify confirmé (ADR 0004 acceptée). Critères 1 à 23 validés. Étapes 5 et 6 en cours : conception technique (`specifications/001-authentification-conception.md`) et schéma (`DATABASE.md`). Paramètres SMTP de `contact@damsteel.fr` non fournis (non bloquant en développement : e-mails écrits dans le journal).

## Restant

- Phase 3 : vérification des extensions PHP côté Apache.
- Phase 4 : cahier des charges détaillé de la planification.
- Phase 5 : authentification, puis écran d'atelier (spécification 002 à rédiger), puis planification.

## Fonctionnalités applicatives

Aucune. Le squelette ne contient que la page d'accueil par défaut de Laravel et les migrations par défaut (utilisateurs, cache, files d'attente).

## Blocages

- Développement de l'authentification : validation de la conception technique et des ADR associés (étape 7 de `/fonctionnalite`).

## Inconnues non bloquantes

- Offre OVH : rester en Perso ou passer en Pro (à trancher avant la mise en production).
- Version de MySQL des bases OVH ; domaine cible ; onglet « Mes sites ». Écarts de versions locales : `TECHNICAL_DEBT.md` DT-001.
- Hypothèses H1 à H5 de l'aperçu du besoin non confirmées.

## Points de vigilance

- Deux intervenants écrivent dans ce dépôt : la conversation de cadrage et Claude Code sur le poste. Pendant la session 002, des fichiers ont été modifiés et des commits faits pendant que Claude Code travaillait. Ne pas les faire travailler en même temps.
- MySQL local : moteur par défaut MyISAM, `root` sans mot de passe, écoute sur toutes les interfaces (`KNOWN_ISSUES.md` AN-001).
- Aucun dépôt distant : le code n'existe que sur le poste.

## Prochaine action recommandée

1. Valider la conception technique et les ADR de l'authentification (étape 7), puis développer sur `feat/authentification`.
3. Afficher `http://planification.local` dans le navigateur (le serveur répond déjà, vérifié par `curl`).
4. Vérifier le pare-feu Windows sur les ports 3306 et 3307 (AN-001).
