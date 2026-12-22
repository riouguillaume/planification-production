# 0009 — Frise de planification développée en Vue 3, sans bibliothèque spécialisée

- Date : 2026-12-21
- Statut : Acceptée (choix de l'utilisateur du 2026-12-21, session 005, après essai des prototypes)

## Contexte

L'ADR 0003 prévoit un composant Vue 3 pour la frise et renvoie le choix de la bibliothèque à un prototype comparatif (lot B de la spécification 002). La frise doit afficher des OF sur cinq semaines en demi-journées (samedi et dimanche compris), accepter le dépôt d'un type d'opération depuis une palette externe, l'allongement et le déplacement aimantés à la demi-journée, l'empilement des chevauchements, le réordonnancement des lignes, un tableau des ressources synchronisé, une actualisation toutes les 60 secondes, et rester compatible avec la CSP stricte de l'ADR 0008 (`style-src 'self'`, aucun style ni script en ligne).

## Problème

Quelle base technique pour la frise : une bibliothèque spécialisée ou un composant écrit pour le projet ?

## Solutions envisagées

1. **vis-timeline 8.6.3** (Apache-2.0/MIT) — prototypée (P1).
2. **Frise maison en Vue 3** (grille CSS, Pointer Events, positions posées par CSSOM) — prototypée (P2).
3. FullCalendar « resource timeline » — écartée : licence commerciale payante.
4. DHTMLX Gantt — écartée : positionnement par styles en ligne incompatible avec la CSP ; plusieurs barres par ligne et ressources réservées à la version payante.
5. Frappe Gantt — écartée : une seule barre par ligne, pas de dépôt depuis une palette externe.
6. vue-ganttastic — écartée : plus maintenue depuis mars 2024.

Comparatif détaillé : rapport de l'agent `software-architect` (session 005) ; prototypes sur la branche jetable `spike/frise` (`prototypes/frise/`).

## Solution retenue

Solution 2 : frise maison en Vue 3, sans bibliothèque de frise.

Constats des prototypes (build mesuré le 2026-12-21) :

| | P1 vis-timeline | P2 maison |
|---|---|---|
| JavaScript propre (minifié / gzip) | 679 ko / 210 ko | 11 ko / 4 ko |
| Dépendances ajoutées | 11 (dont moment, en fin de vie) | Aucune hors Vue |
| Clavier | Partiel, fragile | Complet (création, déplacement, réordonnancement) |
| Demi-journée | Contournement (pas de 12 h) | Native (index de demi-journée) |
| `npm audit` | 0 vulnérabilité | 0 vulnérabilité |

## Raisons du choix

- Poids et surface de dépendances minimaux, aucun composant en fin de vie.
- CSP stricte respectée sans HTML injecté (positions par variables CSS via CSSOM, `:style` en objet uniquement).
- Accessibilité clavier exigée par le design system (§ 8).
- Modèle de temps naturel : date + créneau matin/après-midi, sans horodatage ni piège du changement d'heure.

## Conséquences

Conditions posées par l'utilisateur, à respecter dans les lots C et D :

1. Le code de glisser-déposer et d'empilement est **couvert par des tests automatisés** (logique de calcul séparée des composants, testable unitairement).
2. La frise et le tableau des ressources **défilent ensemble** sur écran étroit (défaut constaté sur le prototype P2).
3. Le **fonctionnement au doigt sur tablette** est vérifié au lot D.

Autres conséquences :

- Environ 300 lignes de code de glisser et d'empilement à maintenir par le projet.
- Dépendances à ajouter au lot C : `vue` et `@vitejs/plugin-vue` (déjà prévues par l'ADR 0003), à consigner dans `TECH_STACK.md` § 8 lors de l'installation. Un outil de test JavaScript sera nécessaire pour la condition 1 : son choix sera justifié au lot C.
- Pas de zoom ni de défilement libre : la fenêtre reste de cinq semaines (quatre depuis le 2026-12-22) avec navigation par semaine (E6). Un besoin de zoom demanderait un nouvel ADR.
- Le prototype P2 sert de point de départ ; la branche `spike/frise` n'est pas fusionnée.
- La CSP ne se vérifie que sur le build : tout développement de la frise est contrôlé sur `npm run build`, pas seulement en mode développement.
