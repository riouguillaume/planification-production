# 0017 — Export PDF composé sur le serveur avec dompdf

- Date : 2026-12-29
- Statut : Acceptée (dompdf désigné par l'utilisateur dans sa demande du 2026-12-29)

## Contexte

Le planning des ressources humaines doit s'exporter en PDF, généré côté serveur (spécification 002, section 20). Hébergement mutualisé OVHcloud : ni processus persistant, ni navigateur installé sur le serveur. Aucune bibliothèque PDF n'était présente.

## Solutions envisagées

1. **dompdf** : PHP pur, HTML et CSS 2.1.
2. **Paquet `barryvdh/laravel-dompdf`** : même moteur, plus une couche d'intégration dont l'unique usage ici n'a pas besoin.
3. **Navigateur sans interface** (Browsershot) : rendu plus fidèle, mais Node.js et Chrome sont nécessaires sur le serveur, donc incompatible avec l'hébergement.

## Solution retenue

`dompdf/dompdf` 3.1, appelé directement par `App\Services\Planning\PeopleSchedulePdf`. Quatre dépendances indirectes : `dompdf/php-font-lib`, `dompdf/php-svg-lib`, `masterminds/html5`, `sabberworm/php-css-parser`. Aucun avis de sécurité signalé par Composer sur ces cinq paquets le 2026-12-29.

## Sécurité

- Accès réseau, PHP et JavaScript désactivés dans le document ; lecture de fichiers limitée à `resources/pdf` (logo et police).
- Les textes saisis (client, description, noms) sont échappés par Blade avant d'arriver à dompdf.
- Rien n'est conservé sur le serveur, hors mesures de la police dans `storage/framework/cache/dompdf`.

## Conséquences

- Extensions `dom` et `mbstring` requises, déjà nécessaires à Laravel. Le logo est un PNG sans transparence : `gd` n'est pas requis. `storage/framework/cache` doit être accessible en écriture, comme aujourd'hui.
- CSS limité (ni flex, ni grille) : la mise en page repose sur des tableaux.
- dompdf ne lit pas les polices variables : `resources/pdf/Montserrat-SemiBold.ttf` est une instance fixe (graisse 600, caractères latins) tirée de la police du projet, sous la même licence OFL.
- Composition mesurée en local avec un jeu volontairement chargé (66 personnes, 21 pages) : 4,4 s et 90 Mo. À mesurer sur OVH. Limite de 20 exports par minute et par utilisateur.
