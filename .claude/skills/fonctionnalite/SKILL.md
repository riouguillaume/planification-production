---
name: fonctionnalite
description: Méthode en 14 étapes pour développer une nouvelle fonctionnalité, du besoin à la validation fonctionnelle.
disable-model-invocation: true
argument-hint: [description du besoin]
---

# Nouvelle fonctionnalité

Besoin exprimé : $ARGUMENTS

Préalable : si `docs/TECH_STACK.md` n'est pas au statut « Validée », s'arrêter aux étapes 1 à 4 et le signaler.

Avancer étape par étape. Les étapes marquées **[validation]** exigent l'accord explicite de l'utilisateur avant de continuer.

1. **Besoin** : reformuler la demande et lever les ambiguïtés par des questions.
2. **Analyse fonctionnelle** : agent `business-analyst`. Produit une spécification dans `docs/specifications/`.
3. **Cas particuliers** : les identifier avec l'utilisateur. Ne jamais les trancher à sa place.
4. **Critères d'acceptation** : vérifiables, ajoutés à la spécification. **[validation]**
5. **Impacts sur l'existant** : code, schéma de base, sécurité, autres modules.
6. **Proposition technique** : agents `software-architect` et `database-architect` si l'architecture ou le schéma sont touchés.
7. **Décisions importantes** : ADR dans `docs/decisions/`. **[validation]**
8. **Développement** : sur une branche `feat/<sujet>`. Agents `backend-developer` et `frontend-developer`, l'un après l'autre s'ils partagent des fichiers.
9. **Tests** : agent `qa-engineer`. Tests écrits et réellement exécutés.
10. **Revue de code** : agent `code-reviewer`.
11. **Vérification de sécurité** : agent `security-auditor` si la fonctionnalité touche l'authentification, les permissions, les fichiers, les entrées utilisateur ou des données personnelles.
12. **Documentation** : fichiers concernés de `docs/`, `CHANGELOG.md`.
13. **Git** : proposer le message de commit ; fusion dans `main` sur demande.
14. **Validation fonctionnelle** : indiquer à l'utilisateur comment vérifier lui-même le résultat. **[validation]**

Une fonctionnalité n'est notée terminée dans `docs/PROJECT_STATUS.md` qu'après l'étape 14.
