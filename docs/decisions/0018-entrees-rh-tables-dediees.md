# 0018 — Entrées de planning RH : tables dédiées, hors des opérations

- Date : 2026-12-30
- Statut : Acceptée par l'utilisateur le 2026-12-30 (plan validé avant développement)

## Contexte

L'utilisateur veut poser sur le planning d'une personne des périodes sans OF : congés, absence, formation. Jusqu'ici, tout élément du planning est une opération d'un OF (spécification 002, E7).

## Problème

Où enregistrer ces entrées sans fragiliser la frise, ses filtres et l'import des OF, qui supposent tous un OF ?

## Solutions envisagées

1. **Opération sans OF** : `operations.manufacturing_order_id` devient facultatif. Une seule table, mais chaque lecture, filtre, comptage, journal et import doit traiter l'absence d'OF, et la migration modifie la table principale.
2. **OF fictif** (« CONGÉS ») : aucun changement de schéma, mais un faux OF dans la frise, la recherche, le compteur et l'import.
3. **Deux tables dédiées**, `hr_categories` et `hr_entries`.

## Solution retenue

La solution 3.

- `hr_entries` porte une personne, une catégorie, une période en demi-journées et une version (concurrence optimiste, comme les opérations).
- La lecture de la fenêtre renvoie deux listes de plus ; le navigateur empile opérations et entrées RH sur la ligne de la personne.
- Le non-chevauchement des entrées d'une personne n'est pas exprimable par une contrainte MySQL : il est vérifié sous verrou exclusif de la ligne de la personne, qui sérialise les écritures concurrentes.

## Raisons du choix

- Aucune ligne ni table existante n'est modifiée ; les règles des opérations restent intactes.
- Les données RH, plus sensibles, restent séparées : journal, conservation et droits peuvent évoluer seuls.

## Conséquences

- **Migration** `2026_12_30_100000` additive. Son retour arrière supprime les catégories et les entrées RH, rien d'autre.
- Tout ce qui demandait « cette personne a-t-elle des opérations ? » doit aussi compter ses entrées RH : suppression, fusion, suppression de compte, export PDF.
- Deux éléments de tables différentes peuvent avoir le même identifiant : le navigateur les distingue avant de les empiler.
- La fusion de deux fiches peut créer un chevauchement, toléré (LK4).
- Le navigateur utilise un seul moteur de gestes pour les deux tables (révision du 2026-12-31).
- Aucune règle ne relie une absence aux opérations : affecter une personne absente reste possible, sans avertissement.
- Conservation (2026-12-31, LK7 et LK12) : les entrées sont supprimées à l'anonymisation du compte ; `app:purge-hr-entries` purge les anciennes. Aucune migration : la purge s'appuie sur l'index `(start_half_day, end_half_day)`.

## Révision du 2026-12-31 : glisser-déposer dès la première version

- **Demande** : changement de design validé par le client. Les bulles des catégories reviennent à côté des onglets et se glissent sur la ligne d'une personne, « en réutilisant exactement le même mécanisme » que la palette des types d'opérations. Le glisser-déposer, prévu en seconde version, passe donc en première.
- **Contrainte** : ce mécanisme était écrit pour les seules opérations (`useOperationGestures.js`).
- **Écarté** : le copier pour les entrées RH (environ 600 lignes en double, à corriger deux fois).
- **Retenu** : le séparer en un moteur commun, `useTimelineGestures.js`, et un adaptateur par sorte d'élément, `useOperationGestures.js` et `useHrEntryGestures.js`. L'adaptateur dit où déposer, comment lire, créer et enregistrer, et quels messages afficher ; le moteur garde pointeur, défilement, aperçu, mise à jour optimiste et retour en cas de refus.
- **Conséquences** : une évolution du moteur vaut pour les deux, donc les tests des deux sont à relancer ensemble. Ni le schéma, ni les routes, ni les règles du serveur ne changent : le chevauchement reste jugé sous verrou.
