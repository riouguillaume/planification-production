# 0006 — Traitements différés et planifiés sans processus persistant

- Date : 2026-12-21
- Statut : Acceptée (accord de l'utilisateur donné d'avance le 2026-12-21, session 004, sur la description de `specifications/001-authentification-conception.md` § 2.4 et § 5.1)

## Contexte

L'hébergement OVH mutualisé (offre Perso) n'autorise aucun processus persistant : pas de worker de file d'attente, pas de démon. Les tâches planifiées OVH exécutent un fichier PHP désigné par son chemin, sans argument, au mieux une fois par heure, à une minute non réglable, pendant 60 minutes au plus (documentation OVHcloud « Créer des tâches automatisées (CRON) »).

L'authentification a besoin d'envoyer des e-mails (activation, réinitialisation) et de purger chaque jour le journal d'audit et les données à anonymiser.

## Problème

Comment exécuter les traitements différés (e-mails) et planifiés (purges) sans worker ni `cron` à la minute ?

## Solutions envisagées

1. Files d'attente `database` dépilées par `schedule:run` toutes les minutes : impossible, la fréquence minimale OVH est horaire.
2. `QUEUE_CONNECTION=sync` et envoi des e-mails après la réponse HTTP (`defer`), plus un script PHP de tâche quotidienne hors de `public/`, appelant les commandes de purge.
3. `schedule:run` lancé toutes les heures : les tâches `daily()` et `hourly()` calées sur la minute 0 ne se déclencheraient pas de façon fiable.

## Solution retenue

Solution 2.

- `QUEUE_CONNECTION=sync`. Les notifications ne sont pas mises en file d'attente ; leur envoi est différé après la réponse lorsque c'est possible, pour ne pas ralentir l'utilisateur.
- Script `cron/daily.php` à la racine du projet, hors de `public/` (inaccessible par le web). Il démarre le noyau console de Laravel, lance les commandes de maintenance (`model:prune` pour le journal et l'anonymisation, purge des jetons expirés) et se termine avec leur code retour.
- Tâche OVH quotidienne pointant sur ce fichier. Les traitements sont idempotents : une exécution manquée ou doublée est sans effet.
- En local : même script lancé à la main (`php cron/daily.php`).

## Raisons du choix

- Seule solution compatible avec l'offre Perso.
- Aucun service ni dépendance supplémentaire.
- Un point d'entrée unique et lisible pour toutes les tâches planifiées.

## Conséquences

- Un envoi d'e-mail en échec n'est pas relancé automatiquement : l'erreur est journalisée, et l'administrateur peut renvoyer un lien d'activation.
- Toute nouvelle tâche planifiée s'ajoute à `cron/daily.php`. Un besoin plus fréquent que quotidien demandera un nouvel ADR.
- Le serveur SMTP doit répondre vite, puisque l'envoi reste dans le processus de la requête.
