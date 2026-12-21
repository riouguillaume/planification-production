# 0002 — Commandes personnalisées sous forme de skills

- Date : 2026-12-21
- Statut : Acceptée (validée par l'utilisateur le 2026-12-21, session 002)

## Contexte

Le cadrage initial prévoyait un dossier `.claude/commands/` pour les commandes personnalisées.

## Problème

La documentation de Claude Code indique que les commandes personnalisées ont été fusionnées dans les skills. Les fichiers de `.claude/commands/` fonctionnent encore, mais c'est l'ancien format.

## Solutions envisagées

1. `.claude/commands/<nom>.md` (ancien format, toujours pris en charge).
2. `.claude/skills/<nom>/SKILL.md` (format actuel).

## Solution retenue

Solution 2. Les commandes s'invoquent de la même façon (`/debut-session`).

## Raisons du choix

- Format recommandé pour tout nouveau travail.
- Permet d'ajouter plus tard des fichiers d'appui à côté de la commande.
- Évite une migration ultérieure.

## Conséquences

- Pas de dossier `.claude/commands/` dans le dépôt.
- Les commandes de session portent `disable-model-invocation: true` : elles ne se lancent que sur demande explicite.

Source : https://code.claude.com/docs/en/slash-commands

## Vérification

Session 002 (2026-12-21) : `/debut-session` s'exécute bien comme skill dans Claude Code sur le poste de l'utilisateur.
