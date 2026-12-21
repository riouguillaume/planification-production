# 0010 — Outil de test JavaScript : Vitest

- Date : 2026-12-21
- Statut : Acceptée sous condition de `npm audit` sans vulnérabilité à l'installation (accord préalable de l'utilisateur du 2026-12-21, session 006)

## Contexte

La condition 1 de l'ADR 0009 et le critère C-35 de la spécification 002 imposent des tests automatisés pour l'empilement et le réordonnancement de la frise. Le projet n'a aucun outil de test JavaScript. Conditions de l'utilisateur : dépendance **de développement uniquement**, **maintenue**, `npm audit` sans alerte. Build : Vite 7 (`package.json`), modules ES (`"type": "module"`), composants Vue 3.

## Problème

Quel exécuteur de tests JavaScript, et quel environnement DOM, pour tester des modules ES et des composants Vue compilés par Vite ?

## Solutions envisagées

1. **Vitest** + **jsdom** + **@vue/test-utils**. Vitest réutilise la configuration et les transformations de Vite (ES modules, `.vue`) : pas de chaîne de compilation séparée. Vitest 5 (annoncé le 3 septembre 2026) exige Vite ≥ 6.4 et Node ≥ 22.12 ; dernière version stable relevée : 5.1.2 (25 novembre 2026), 5.2.0 en bêta le 16 décembre 2026.
2. **Jest 30** (juin 2025, 30.x maintenu). Le support des modules ES reste **expérimental** (`--experimental-vm-modules`) d'après sa documentation ; aucune intégration Vite officielle (le paquet communautaire `vite-jest` se dit en cours de développement). Il faudrait Babel ou `vue-jest` pour les `.vue` : davantage de dépendances et une seconde chaîne de transformation.
3. Environnement DOM : **jsdom** (référence, le plus complet) ou **happy-dom** (plus rapide, moins fidèle, historique de vulnérabilités plus chargé). Le volume de tests du projet rend la vitesse sans enjeu.

## Solution retenue

Vitest, en dépendance de développement (`devDependencies`), avec :

- `vitest` (5.1.x, ou 4.x si Node local < 22.12) pour les modules purs (`time.js`, `stacking.js`, `ordering.js`, `search.js`), en environnement `node` ;
- `jsdom` et `@vue/test-utils` (2.x) pour les quelques tests de composants (boutons monter / descendre désactivés, focus conservé), en environnement `jsdom` fichier par fichier.

Script `npm test` (`vitest run`). Aucun de ces paquets n'entre dans le build : rien n'est déployé sur OVH.

## Raisons du choix

- Même pipeline que le build (Vite 7) : les tests compilent le code comme en production.
- Modules ES natifs, sans configuration expérimentale ni Babel.
- Projet très actif (versions mensuelles en 2026), porté par l'équipe de Vite.
- jsdom plutôt que happy-dom : fidélité plutôt que vitesse.

## Conséquences

- **Vérification bloquante à l'installation** : `npm audit` doit répondre « 0 vulnerabilities » ; sinon l'installation est annulée et la question revient à l'utilisateur. Les versions exactes installées et le résultat sont consignés dans `TECH_STACK.md` § 8.
- Node ≥ 22.12 en local pour Vitest 5 : à vérifier (`node -v`) ; à défaut, Vitest 4 (compatible Vite 7).
- Versions de `jsdom` et `@vue/test-utils` non confirmées sur le registre npm lors de la rédaction (sources secondaires divergentes) : elles sont fixées par `npm install` et relevées à ce moment.
- Les tests JS s'ajoutent à `php artisan test` et `pint --test` avant chaque commit (`docs/TESTING.md`, à mettre à jour en fin de lot).
- **Note du 2026-12-21 (session 006, mise en œuvre ; la décision Vitest est inchangée)** : versions installées : `vitest` 5.1.2, `jsdom` 31.3.0, `@vitejs/plugin-vue` 6.1.2 (`devDependencies`), Node v24.22.1. `@vue/test-utils` 2.6.0 a été **retiré** : il apportait 5 vulnérabilités modérées (`glob`, `minimatch` via `js-beautify` / `editorconfig`), contraires à la condition « `npm audit` sans alerte ». Les tests de composants montent Vue directement sous jsdom. Choix par défaut à valider par l'utilisateur (compte rendu de la session 006). Résultat au commit `39eb8a3` : `npm audit` sans vulnérabilité, 142 tests Vitest réussis.
- Sources consultées le 2026-12-21 : annonce Vitest 5 (v5.cn.vitest.dev/blog/vitest-5) ; fiche npm de `vitest` relevée par OX Security (ox.security/ox-radar/npm/vitest, 16 décembre 2026) ; annonce Jest 30 (jestjs.io/blog/2025/06/04/jest-30) et documentation « ECMAScript Modules » de Jest ; dépôt `vuejs/test-utils` (dernier commit relevé en janvier 2026 par vue-plugins.org).
