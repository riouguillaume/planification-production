# 0014 — Ressource humaine liée au compte, état « inactive » déduit

- Date : 2026-12-23
- Statut : Acceptée par l'utilisateur le 2026-12-23

## Contexte

Les comptes (`users`) et les ressources humaines (`people`) étaient indépendants (E14 bis). Il fallait donc ressaisir dans le paramétrage une personne qui avait déjà un compte.

## Problème

Comment faire apparaître dans le planning les titulaires d'un compte, sans perdre les personnes sans compte ni l'historique des affectations, et sans données contradictoires entre les deux tables ?

## Solutions envisagées

1. **Fusionner les deux tables** : impossible sans donner un compte à chaque personne planifiée, et le planning serait à réécrire.
2. **Lien, avec un indicateur « inactive » enregistré dans `people`** : à recopier à chaque désactivation, réactivation ou changement de rôle ; un oubli laisse les deux tables en désaccord.
3. **Lien, avec un état déduit du compte** : rien à recopier.

## Solution retenue

La solution 3. `people.user_id` est facultatif, unique, avec une clé étrangère `RESTRICT` vers `users`. `people` reste la seule source des ressources humaines du planning.

| Rôle | Personne liée |
|---|---|
| `super_admin` | Aucune |
| `admin`, `user` | Créée avec le compte, dans la même transaction, avant même son activation |

Une personne est **active** si elle n'a pas de compte, ou si son compte n'est ni désactivé ni super administrateur (`Person::isActive()`, seul endroit où la règle est écrite).

| Événement sur le compte | Effet sur la personne |
|---|---|
| Désactivation, promotion en super administrateur | Inactive. Fiche et affectations conservées, futures comprises |
| Réactivation, rétrogradation | De nouveau active ; créée si elle n'existe pas |
| Changement de nom | Même changement |
| Anonymisation (12 mois après la désactivation) | Nom remplacé par « Anonymisé Personne n° … » ; affectations conservées |
| Suppression | N'existe pas (P9) ; la clé étrangère l'interdirait |

Une personne inactive n'est plus proposée et le serveur refuse de l'ajouter à une opération. Déjà affectée, elle le reste et peut être retirée. Dans le paramétrage, le nom d'une personne liée n'est pas modifiable, et elle ne se supprime qu'une fois inactive et sans affectation.

## Raisons du choix

- Aucun état recopié, donc aucune désynchronisation possible entre le compte et la personne.
- Une promotion suivie d'une rétrogradation redonne la même personne, avec son historique.
- Le paramétrage est ouvert à tous les rôles : sans verrou sur le nom, un utilisateur pourrait renommer la fiche d'un collègue.
- Sans anonymisation de la personne, le nom effacé du compte resterait dans le planning.

## Doublons

**Aucune fusion ni détection automatique** : deux personnes de même nom peuvent être deux salariés différents (homonymes autorisés, A4). Si une personne avait déjà été saisie à la main, elle coexiste avec la personne liée. Pour résoudre le doublon :

1. dans le planning, remplacer la fiche manuelle par la personne liée sur chaque opération ;
2. supprimer la fiche manuelle dans le paramétrage : le refus indique le nombre d'opérations restantes.

La personne liée se reconnaît à la mention « Liée à un compte » du paramétrage. Dans la fenêtre « Opération », rien ne distingue deux homonymes : renommer d'abord la fiche manuelle, par exemple « Martin (ancienne fiche) ».

## Reprise de l'existant

Une migration crée la personne liée de chaque compte `admin` ou `user` qui n'en a pas. Un compte désactivé donne une personne inactive ; un compte anonymisé est ignoré. Elle peut être relancée sans créer de doublon. Ces créations ne sont pas inscrites au journal d'audit.

## Retour arrière

- Annuler la reprise ne supprime personne : ces fiches peuvent déjà être affectées.
- Annuler l'ajout de la colonne efface les liens : les personnes inactives redeviennent proposées, et **relancer ensuite les migrations crée une seconde personne par compte**. En production, préférer la restauration de la sauvegarde.

## Déploiement

Passer le code et les migrations ensemble, en maintenance : le nouveau code exige la colonne, et un compte créé par l'ancien code après la reprise n'aurait pas de personne.

## Conséquences

- Tout administrateur ou utilisateur figure dans la liste des ressources humaines, même s'il n'est jamais planifié.
- Tout compte connecté peut voir qu'une personne est liée à un compte, et qu'elle est inactive, puisque le paramétrage est ouvert à tous (E17). L'interface n'en dit pas la raison.
- Après anonymisation, l'historique du planning ne dit plus qui était affecté.
- Une affectation enregistrée au même instant qu'une désactivation peut passer : même résultat que si elle l'avait précédée.
