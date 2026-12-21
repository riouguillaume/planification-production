# 0003 — Stack technique

- Date : 2026-12-21
- Statut : Acceptée (validée par l'utilisateur le 2026-12-21)

## Contexte

Application de planification d'ordres de fabrication, hébergée sur un mutualisé OVHcloud (offre Perso, sans SSH), développée sous WampServer par une personne avec Claude Code.

## Problème

Choisir une stack réellement déployable sur cet hébergement, sûre par défaut, et maintenable plusieurs années.

## Solutions envisagées

1. A — Laravel 13 monolithe, pages Blade, composant Vue 3 pour la frise.
2. B — Symfony 7.4 LTS en API et application Vue séparée.
3. C — CodeIgniter 4.7 monolithe léger, composant Vue 3 pour la frise.

Comparatif détaillé et notes : `docs/TECH_STACK.md`.

## Solution retenue

Solution 1 : Laravel 13, PHP 8.4, MySQL, pages Blade, Tailwind CSS, composant Vue 3 pour la frise.

## Raisons du choix

Voir `docs/TECH_STACK.md`, section 5.

## Conséquences

- PHP 8.4 à ajouter à WampServer ; hébergement OVH à relever de 8.0 à 8.4.
- Node.js et Composer à installer sur le poste de développement.
- Montée de version majeure du framework à prévoir chaque année.
- Passage à l'offre Pro recommandé avant la mise en production (décision de coût séparée).
- Agents backend, frontend, base, QA et DevOps à compléter avec les consignes propres à la stack.
