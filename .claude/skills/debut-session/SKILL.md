---
name: debut-session
description: Protocole de début de session. Recharge le contexte du projet depuis la documentation et l'état Git, puis propose la prochaine étape.
disable-model-invocation: true
---

# Début de session

Dérouler les étapes dans l'ordre. Ne rien modifier pendant ce protocole.

1. Relire `CLAUDE.md` (déjà chargé : s'assurer que ses règles sont prises en compte).
2. Lire `docs/PROJECT_CONTEXT.md`.
3. Lire `docs/PROJECT_STATUS.md`.
4. Lire `docs/TODO.md`.
5. Lire le compte rendu le plus récent de `docs/sessions/` (numéro le plus élevé, hors `0000-modele.md`).
6. Examiner l'état du dépôt : `git status`, `git branch --show-current`, `git log --oneline -10`.
7. Lire uniquement la documentation complémentaire utile à la prochaine action annoncée.
8. Relever les incohérences : entre documents, entre la documentation et Git (modifications non commitées, branche inattendue), entre la documentation et le code. Une fonctionnalité notée terminée n'est pas présumée opérationnelle : vérifier le code en cas de doute.
9. Résumer la situation en dix lignes au plus : phase, dernier travail, état Git, blocages, incohérences.
10. Proposer la prochaine étape logique et attendre l'accord de l'utilisateur avant de commencer.

Si l'utilisateur a précisé un sujet après la commande, orienter les étapes 7 et 10 vers ce sujet : $ARGUMENTS
