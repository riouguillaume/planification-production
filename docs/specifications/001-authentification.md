# 001 — Authentification et double authentification

- Statut : **brouillon, à valider** (les sections 1 et 2 sont acquises ; la section 3 est une proposition ; la section 4 attend des réponses)
- Date : 2026-12-21
- Décision associée : `docs/decisions/0004-authentification.md`

## 1. Objectif

Seules les personnes disposant d'un compte créé par un administrateur accèdent à l'application, après avoir prouvé leur identité par un mot de passe et un code TOTP.

## 2. Exigences validées par l'utilisateur

- **E1** — Les comptes sont créés par un administrateur. Il n'existe pas d'inscription libre.
- **E2** — La double authentification repose sur une application TOTP (code à 6 chiffres).
- **E3** — La double authentification est obligatoire pour tous les utilisateurs.

## 3. Propositions de l'architecte (aucune n'est acquise)

| # | Proposition | Motif |
|---|---|---|
| P1 | L'identifiant de connexion est l'adresse e-mail. | Unique, connu de l'utilisateur, nécessaire pour l'activation. |
| P2 | À la création d'un compte, l'utilisateur reçoit par e-mail un lien d'activation à durée limitée pour choisir son mot de passe. L'administrateur ne connaît jamais le mot de passe. | Évite la circulation de mots de passe provisoires. |
| P3 | Mot de passe : 12 caractères minimum, sans règle de composition imposée, haché par le mécanisme standard du framework. | Recommandations actuelles : la longueur prime sur la complexité. |
| P4 | À la première connexion, l'activation du TOTP est imposée avant tout accès : affichage d'un QR code, confirmation par un premier code, puis remise de codes de secours à usage unique. | Applique E3 sans exception. |
| P5 | En cas de perte du téléphone : utilisation d'un code de secours ; à défaut, un administrateur réinitialise la double authentification du compte, qui devra la reconfigurer à la connexion suivante. | Évite le blocage définitif sans affaiblir E3. |
| P6 | Limitation des tentatives sur le mot de passe et sur le code TOTP (blocage temporaire après plusieurs échecs, par compte et par adresse IP). | Protection contre la force brute. |
| P7 | Session : cookie `Secure`, `HttpOnly`, `SameSite` ; identifiant régénéré à la connexion ; expiration après inactivité ; bouton de déconnexion. | Bonnes pratiques de gestion de session. |
| P8 | Mot de passe oublié : lien de réinitialisation par e-mail, à durée limitée. Le message affiché ne révèle pas si le compte existe. La réinitialisation ne dispense pas du code TOTP. | Évite l'énumération de comptes et le contournement de E3. |
| P9 | Un compte se désactive, il ne se supprime pas. | Conserve l'historique des actions. |
| P10 | Journalisation : connexions réussies et échouées, activation et réinitialisation du TOTP, création et désactivation de compte, changement de rôle. Aucun secret dans les journaux. | Traçabilité. |
| P11 | Messages d'erreur de connexion génériques (« identifiants incorrects »). | Ne pas aider un attaquant. |

## 4. Questions ouvertes

1. **Rôles** : quels profils faut-il distinguer, et que peut faire chacun ? (Par exemple : qui modifie le planning, qui le consulte, qui gère les comptes.)
2. **Envoi d'e-mails** : depuis quelle adresse l'application envoie-t-elle les liens d'activation et de réinitialisation ? Une boîte de l'hébergement OVH peut servir.
3. **Écran d'atelier** : l'affichage en lecture seule doit-il fonctionner sans personne pour saisir un code TOTP ? Si oui, il lui faut un mode d'accès dédié, à concevoir à part.
4. **Durée d'inactivité** avant déconnexion automatique.
5. **Comptes Microsoft** : les utilisateurs ont-ils tous un compte Microsoft 365 professionnel ? Si oui, une connexion « avec Microsoft » pourrait remplacer mot de passe et TOTP locaux. C'est une alternative à E2, à examiner avant de développer.
6. **Dernier administrateur bloqué** : quelle procédure de secours si le seul administrateur perd son téléphone et ses codes ?

## 5. Critères d'acceptation (brouillon, à ajuster après validation de la section 3)

1. La page d'inscription n'existe pas ; aucune requête ne permet de créer un compte sans être administrateur connecté.
2. Un utilisateur sans TOTP confirmé ne peut atteindre aucune page autre que l'activation du TOTP et la déconnexion.
3. Un mot de passe correct sans code TOTP valide ne donne accès à aucune donnée.
4. Un code de secours fonctionne une seule fois.
5. Après plusieurs échecs consécutifs, de nouvelles tentatives sont temporairement refusées, sur le mot de passe comme sur le code.
6. Un compte désactivé ne peut plus se connecter, et ses sessions ouvertes sont fermées.
7. Les réponses aux formulaires de connexion et de mot de passe oublié sont identiques que le compte existe ou non.
8. Chaque événement de la proposition P10 produit une entrée de journal.
9. Tous les formulaires sont protégés contre le CSRF ; les cookies de session portent les attributs attendus.
10. Chaque critère est couvert par un test automatisé réellement exécuté.

## 6. Hors périmètre

- Codes par SMS ou par e-mail.
- Clés d'accès (passkeys), envisageables plus tard.
