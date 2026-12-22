# 0011 — Tests en navigateur : Playwright avec le Chrome installé

- Date : 2026-12-21
- Statut : Proposée — décidée par la session principale à la demande de l'utilisateur (session 007 : « Décide maintenant s'il faut un outil de test en navigateur (Playwright ou Dusk) pour le glisser-déposer »), à confirmer en fin de lot D.

## Contexte

Le lot D introduit des gestes à la souris et au doigt sur la frise (dépôt d'un type, étirement, déplacement). Vitest sous jsdom (ADR 0010) teste les calculs et les composants, mais jsdom n'a ni mise en page, ni dimensions, ni véritables événements de pointeur : il ne prouve pas qu'un geste réel aboutit, ni que la page tient sans défilement (C-54 à C-57, D-16). Les mesures de mise en page du lot C ont été faites une fois, à la main (DT-006). L'ADR 0009 impose de vérifier le glisser au doigt sur tablette (condition 3).

## Problème

Faut-il un outil de test en navigateur réel, et lequel, sans rien ajouter à l'hébergement OVH ?

## Solutions envisagées

1. **Aucun outil** : tests jsdom et recette manuelle. Gratuit, mais les gestes et la mise en page restent non couverts ; chaque régression se découvre en recette.
2. **Laravel Dusk** (Composer, PHP) : intégré à Laravel (`loginAs`), mais impose ChromeDriver (téléchargé et à maintenir au rythme de Chrome), un `.env.dusk.local`, et ne sait pas émuler le toucher.
3. **Playwright** (`@playwright/test`, npm) : piloté par le protocole de Chrome, pointeur et toucher émulés, attentes automatiques, traces en cas d'échec ; peut utiliser **le Chrome déjà installé** (`channel: 'chrome'`), donc aucun navigateur à télécharger.

## Solution retenue

Playwright (`@playwright/test` 1.66.1), dépendance **de développement** uniquement, avec le Chrome du poste.

- Tests dans `tests/e2e/`, commande `npm run test:e2e` (build puis tests).
- Serveur PHP intégré sur `127.0.0.1:8010`, base **`planification_e2e`**, dédiée (créée le 2026-12-21 avec les mêmes droits que les autres bases pour le compte `planification`), imposée par variable d'environnement ; `E2eSeeder` refuse toute base dont le nom ne se termine pas par `_e2e` et tout environnement autre que local ou test.
- Connexion réelle (mot de passe et TOTP) ; mot de passe et secret TOTP du compte de test tirés au hasard à chaque exécution, jamais écrits dans le dépôt ; session enregistrée dans `tests/e2e/.auth/` (ignoré par Git).
- Deux profils : bureau (1440 × 900) et tablette (1024 × 768, toucher).

## Raisons du choix

- Seul des deux à émuler le toucher (condition 3 de l'ADR 0009, D-15).
- Aucune dépendance PHP ni pilote externe ; rien n'est déployé : compatible OVH par construction (`HOSTING_OVH.md` : seul le build est publié).
- `npm audit` : 0 vulnérabilité après installation (2026-12-21).
- Projet maintenu (Microsoft), versions mensuelles.

## Conséquences

- Base distincte de PHPUnit : les deux suites peuvent tourner en même temps. `test:e2e` migre la base (migrations non destructives) et la réensemence sans rien supprimer ; les données de test s'y accumulent (OF « E2E-… »), sans effet sur les autres bases.
- Durée de l'ordre de la minute : `npm run test:e2e` s'ajoute aux vérifications de fin de sous-lot touchant la frise, pas à chaque commit.
- Une mise à jour de Chrome peut casser la compatibilité : mettre à jour `@playwright/test` en conséquence.
- Réduit la dette DT-006 (mise en page non testée) pour la frise.
