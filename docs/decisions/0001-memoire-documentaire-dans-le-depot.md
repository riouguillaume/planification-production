# 0001 — Mémoire documentaire dans le dépôt

- Date : 2026-12-21
- Statut : Acceptée (exigence exprimée par l'utilisateur dans le cadrage initial)

## Contexte

Le projet s'étend sur plusieurs semaines ou mois et sur de nombreuses conversations avec Claude.

## Problème

La mémoire des conversations n'est ni garantie ni vérifiable. Une décision peut se perdre d'une session à l'autre.

## Solutions envisagées

1. S'appuyer sur la mémoire des conversations Claude.
2. Tenir la documentation dans un outil externe (wiki, Notion).
3. Tenir la mémoire dans le dépôt Git, à côté du code.

## Solution retenue

Solution 3 : `CLAUDE.md` et le dossier `docs/` font foi.

## Raisons du choix

- Versionnée avec le code : on sait ce qui était vrai à chaque commit.
- Lisible par Claude Code sans connecteur ni service externe.
- Reprise possible par un développeur humain sans accès à l'historique des conversations.

## Conséquences

- La documentation doit être mise à jour à chaque fin de session (`/fin-session`).
- `CLAUDE.md` doit rester court ; le détail est réparti dans `docs/`.
- La documentation peut diverger du code : en cas de doute, le code fait foi et la documentation est corrigée.
