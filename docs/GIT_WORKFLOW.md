# Gestion des versions

Stratégie volontairement simple, adaptée à un projet maintenu par une personne.

## Branches

- `main` : branche principale, toujours dans un état cohérent et déployable.
- Branches de travail courtes, créées depuis `main` et fusionnées dans `main` :
  - `feat/<sujet>` : nouvelle fonctionnalité
  - `fix/<sujet>` : correction
  - `docs/<sujet>` : documentation
  - `chore/<sujet>` : outillage, configuration

## Commits

Format Conventional Commits, en français :

```
<type>(<portée facultative>): <résumé à l'impératif>
```

Types : `feat`, `fix`, `docs`, `refactor`, `test`, `chore`, `perf`, `security`.

Exemple : `feat(auth): ajouter la connexion par identifiant et mot de passe`

## Versions

Versionnement sémantique `MAJEUR.MINEUR.CORRECTIF`. Chaque mise en production correspond à un tag annoté (`v0.1.0`) et à une entrée dans `CHANGELOG.md`.

## Retour arrière

- Annuler un commit publié : `git revert <commit>` (crée un commit inverse, sans réécrire l'historique).
- Revenir à une version en production : redéployer le tag précédent, selon `DEPLOYMENT.md`.

## Interdits sans autorisation explicite

- Suppression de branche
- Réécriture de l'historique publié (`push --force`, `rebase` d'une branche poussée, `reset --hard` sur `main`)
- Déploiement en production

## Dépôt distant

GitHub, dépôt **privé**, remote `origin` (mis en place le 2026-12-21, session 006).

- Pousser `main` après chaque fusion, et la branche de travail en fin de lot, sans redemander (autorisation permanente de l'utilisateur, 2026-12-21, session 006). Tout autre push reste sur demande.
- Une branche fusionnée dans `main` peut être supprimée en local et sur GitHub, sur accord de l'utilisateur.
- Jamais de `push --force` sur une branche poussée (voir « Interdits »).
- Aucun secret dans le dépôt, même privé : `.env` reste hors suivi (`.gitignore`).
- Le dépôt distant sert de sauvegarde du code, pas des données : la sauvegarde de la base relève de `DEPLOYMENT.md`.
