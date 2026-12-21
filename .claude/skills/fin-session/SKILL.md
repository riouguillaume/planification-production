---
name: fin-session
description: Protocole de fin de session. Met à jour la documentation, rédige le compte rendu de session et propose un message de commit.
disable-model-invocation: true
---

# Fin de session

Règle d'or : n'écrire que ce qui a réellement été fait. Un test non exécuté est noté « non exécuté ».

1. Lister les changements réels : `git status` et `git diff --stat`.
2. Mettre à jour `docs/PROJECT_STATUS.md` : terminé, en cours, restant, blocages, prochaine action, date.
3. Mettre à jour `docs/TODO.md`.
4. Mettre à jour `CHANGELOG.md`, section « Non publié ».
5. Mettre à jour la documentation concernée par le travail du jour (architecture, base, sécurité, tests, déploiement).
6. Enregistrer chaque décision technique nouvelle dans `docs/decisions/` (modèle `0000-modele.md`) et l'ajouter au tableau de `docs/decisions/README.md`.
7. Consigner les anomalies restantes dans `docs/KNOWN_ISSUES.md` et la dette créée dans `docs/TECHNICAL_DEBT.md`.
8. Créer le compte rendu `docs/sessions/AAAA-MM-JJ-NNN-sujet.md` à partir de `docs/sessions/0000-modele.md`. `NNN` suit le dernier numéro existant. Le compte rendu doit suffire à reprendre le travail dans une conversation vierge.
9. Relire `git status` et `git diff --stat` pour vérifier que rien d'inattendu n'a été modifié et qu'aucun secret n'est sur le point d'être versionné.
10. Proposer un message de commit au format Conventional Commits. Ne pas commiter ni pousser sans demande de l'utilisateur.

Précision éventuelle de l'utilisateur : $ARGUMENTS
