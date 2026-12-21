---
name: adr
description: Enregistre une décision d'architecture (ADR) dans docs/decisions/ à partir du modèle du projet.
disable-model-invocation: true
argument-hint: [titre de la décision]
---

# Nouvelle décision d'architecture

Sujet : $ARGUMENTS

1. Lire `docs/decisions/README.md` pour connaître le dernier numéro utilisé.
2. Créer `docs/decisions/NNNN-titre-court.md` (numéro suivant, titre en minuscules avec tirets) à partir de `docs/decisions/0000-modele.md`.
3. Remplir toutes les rubriques à partir de la discussion en cours. Citer au moins deux solutions envisagées. Ne pas inventer de justification : demander à l'utilisateur ce qui manque.
4. Statut « Proposée » tant que l'utilisateur n'a pas validé, « Acceptée » ensuite.
5. Si la décision en remplace une autre, passer l'ancienne au statut « Remplacée par NNNN » sans en modifier le reste.
6. Ajouter la ligne correspondante au tableau de `docs/decisions/README.md`.
