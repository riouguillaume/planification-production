# 0015 — Suppression d'un compte : suppression réelle ou anonymisation immédiate

- Date : 2026-12-23
- Statut : Acceptée par l'utilisateur le 2026-12-23 (plan validé avant développement)

## Contexte

Un compte pouvait seulement être désactivé (P9), puis était anonymisé après 12 mois (Q3). Rien ne permettait de retirer un compte créé par erreur, ni de répondre tout de suite à une demande d'effacement (RGPD).

## Problème

Comment supprimer un compte sans perdre l'historique des actions, ni les affectations du planning ?

## Solutions envisagées

1. **Toujours supprimer la ligne**, en vidant les références : le journal ne dirait plus qui a agi.
2. **Supprimer seulement un compte sans aucune entrée au journal** : presque jamais applicable, car créer un compte écrit déjà « Compte créé ».
3. **Supprimer un compte qui n'a jamais servi, anonymiser les autres.**

## Solution retenue

La solution 3. L'application choisit le mode ; l'utilisateur ne peut pas en imposer un autre.

| Situation du compte | Suite |
|---|---|
| Jamais activé, auteur d'aucune action, personne liée sans opération | Ligne supprimée |
| Tout autre cas, compte déjà désactivé compris | Anonymisation immédiate et définitive |

« Auteur d'aucune action » : aucune entrée du journal ni aucune désactivation à son nom.

**Personne liée** (ADR 0014) : sans opération, elle est supprimée. Avec des opérations, elle est conservée, inactive et sans nom ; aucune opération n'est modifiée. Elle impose l'anonymisation : son état « inactive » est déduit du compte, et sans la ligne du compte elle redeviendrait proposée.

**Entrées RH** (révision du 2026-12-31, décision de l'utilisateur, RH-M2) : supprimées à l'anonymisation, immédiate ou à 12 mois. Datées, elles permettaient de reconnaître la personne sans son nom. Une personne qui n'a que des entrées RH impose toujours l'anonymisation du compte ; sa fiche reste, inactive et sans nom.

**Anonymisation** : même effacement qu'à 12 mois (`AnonymizeAccount`). Le mot de passe et la double authentification sont effacés aussi, dans les deux cas. Le compte est en plus désactivé, ses sessions fermées et ses liens en cours supprimés.

## Garde-fous

- Super administrateur seulement, jamais sur son propre compte (`UserPolicy::remove`).
- Au moins deux super administrateurs actifs doivent rester (C7, M3), contrôle sous verrou.
- Page de confirmation qui annonce le mode et ses effets, adresse e-mail du compte à ressaisir, mot de passe demandé **à chaque suppression**. La route est donc hors du groupe `password.confirm` (ADR 0007), qui ne le demande qu'une fois par session. Six essais par minute, et blocage après 10 échecs en 15 minutes (`CurrentPasswordVerifier`).
- Droits de l'auteur et mode recalculés sous verrou à l'enregistrement. Si le mode a changé depuis l'affichage, rien n'est fait et la page est à relire ; si l'auteur n'a plus les droits, refus (403).

## Journal d'audit

- Deux événements : `user.deleted` (numéro et rôle) et `user.anonymized` (numéro). La suppression de la personne liée garde le sien, `person.deleted`. Ni nom ni adresse.
- Lors d'une suppression réelle, les entrées qui concernaient le compte sont conservées et désignent « Compte n° X ». C'est la **seule modification admise** d'un journal en ajout seul (`AuditLog::detachAccount`) : auteur, date, adresse IP et détails ne changent pas.
- Aucune migration. Les clés étrangères restent en `RESTRICT` : une suppression hors de cette procédure échoue.

## Conséquences

- L'anonymisation est irréversible. Pour un salarié encore présent, il faut désactiver le compte : son nom reste au planning.
- L'adresse e-mail libérée peut servir à un nouveau compte.
- Une activation, un renvoi de lien ou une réinitialisation du mot de passe simultanés relisent le compte sous verrou et ne font rien s'il a disparu, a été désactivé ou a changé d'adresse.
- Une demande « mot de passe oublié » reçue au même instant peut laisser l'ancienne adresse dans `password_reset_tokens` jusqu'au nettoyage quotidien ; le lien n'ouvre aucun compte.
- Une fiche saisie à la main au même nom, non fusionnée, n'est pas effacée : la supprimer ou la fusionner avant.
- L'effacement ne couvre pas les sauvegardes, les textes libres (commentaires d'opération) ni l'adresse IP et le navigateur des entrées du journal, purgées à 12 mois.
