# 001 — Authentification et double authentification

- Statut : **validée pour développement** le 2026-12-21. L'utilisateur a répondu « ok » à la demande de validation des propositions P2 à P12, P5 bis et P7 bis ; Claude a compris cette réponse comme un accord global. Toute proposition peut encore être corrigée par l'utilisateur avant ou pendant le développement. Cas particuliers C1 à C11 acceptés explicitement le 2026-12-21 (section 4 ter) ; critères d'acceptation 1 à 23 validés explicitement le 2026-12-21 (session 004).
- Date : 2026-12-21
- Décision associée : `docs/decisions/0004-authentification.md`

## 1. Objectif

Seules les personnes disposant d'un compte créé par un administrateur accèdent à l'application, après avoir prouvé leur identité par un mot de passe et un code TOTP.

## 2. Exigences validées par l'utilisateur

- **E1** — Les comptes sont créés par un administrateur. Il n'existe pas d'inscription libre.
- **E2** — La double authentification repose sur une application TOTP (code à 6 chiffres).
- **E3** — La double authentification est obligatoire pour tous les utilisateurs.

## 3. Propositions de l'architecte (validées globalement le 2026-12-21)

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
| P9 | (révisée le 2026-12-23) Un compte se désactive. Un super administrateur peut aussi le supprimer : la ligne disparaît s'il n'a jamais servi, sinon il est anonymisé immédiatement (décisions S1 à S5, ADR 0015). | Conserve l'historique des actions, permet l'effacement (RGPD). |
| P10 | Journalisation : connexions réussies et échouées, activation et réinitialisation du TOTP, création et désactivation de compte, changement de rôle. Aucun secret dans les journaux. | Traçabilité. |
| P11 | Messages d'erreur de connexion génériques (« identifiants incorrects »). | Ne pas aider un attaquant. |

## 4. Questions ouvertes

1. **Rôles** : quels profils faut-il distinguer, et que peut faire chacun ? (Par exemple : qui modifie le planning, qui le consulte, qui gère les comptes.)
2. **Envoi d'e-mails** : depuis quelle adresse l'application envoie-t-elle les liens d'activation et de réinitialisation ? Une boîte de l'hébergement OVH peut servir.
3. **Écran d'atelier** : l'affichage en lecture seule doit-il fonctionner sans personne pour saisir un code TOTP ? Si oui, il lui faut un mode d'accès dédié, à concevoir à part.
4. **Durée d'inactivité** avant déconnexion automatique.
5. **Comptes Microsoft** : les utilisateurs ont-ils tous un compte Microsoft 365 professionnel ? Si oui, une connexion « avec Microsoft » pourrait remplacer mot de passe et TOTP locaux. C'est une alternative à E2, à examiner avant de développer.
6. **Dernier administrateur bloqué** : quelle procédure de secours si le seul administrateur perd son téléphone et ses codes ?

## 4 bis. Réponses de l'utilisateur du 2026-12-21

Retranscrites telles qu'exprimées. Les points marqués « à confirmer » sont des lectures de Claude, pas des décisions.

| Sujet | Réponse | Statut |
|---|---|---|
| Rôles | Trois rôles : **super administrateur, administrateur, utilisateur** (confirmé par l'utilisateur). | Acquis. Droits de chaque rôle : proposition P12, à valider. |
| Identifiant | « L'authentification se fera via adresse mail 365. » | Acquis (confirmé) : l'identifiant est l'adresse e-mail Microsoft 365 de l'utilisateur, avec un mot de passe et un TOTP propres à l'application. Aucun lien technique avec Microsoft. P1 est donc validée. |
| Expéditeur des e-mails | `contact@damsteel.fr` | Acquis. Adresse et serveur d'envoi à placer dans la configuration (`.env`), jamais dans le code, pour pouvoir en changer. |
| Durée de session | Possibilité de rester connecté pendant un mois. | Acquis sur le principe. Modalités proposées en P7 bis ci-dessous. |
| Administrateur bloqué | Un rôle super administrateur peut débloquer un administrateur qui a perdu son code. | Acquis. Reste à définir qui débloque le super administrateur (P5 bis). |
| Écran d'atelier | Affichage permanent, sans connexion quotidienne (confirmé). | Acquis sur le principe. Demande un accès dédié en lecture seule, **hors périmètre de cette spécification** : à spécifier à part (spécification 002 à venir). |

### Propositions complémentaires (validées globalement le 2026-12-21)

- **Durée d'inactivité** — Sans la case « Rester connecté », déconnexion après 2 heures d'inactivité. Valeur suggérée par Claude, non commentée par l'utilisateur : à placer en configuration pour être ajustable.

- **P7 bis** — Case « Rester connecté sur cet appareil » à la connexion, décochée par défaut, valable 30 jours. Sans cette case, la session expire après une période d'inactivité à fixer. Les actions sensibles (gestion des comptes, modification de sa double authentification) redemandent le mot de passe même en session longue. Un administrateur peut fermer à distance les sessions d'un compte.
- **P5 bis** — Au moins deux comptes super administrateur, et conservation des codes de secours du super administrateur dans un coffre-fort de mots de passe. En dernier recours, une commande d'administration exécutée sur le serveur réinitialise la double authentification d'un compte ; elle suppose un accès SSH, absent de l'offre OVH actuelle.

- **P12** — Répartition des droits :

  | Action | Super administrateur | Administrateur | Utilisateur |
  |---|---|---|---|
  | Utiliser la planification | Oui | Oui | Oui |
  | Créer, désactiver un utilisateur, réinitialiser sa double authentification | Oui | Oui | Non |
  | Créer, désactiver un administrateur, réinitialiser sa double authentification | Oui | Non | Non |
  | Consulter le journal des connexions | Oui | Oui | Non |

  Les droits détaillés sur la planification (qui modifie quoi) seront définis avec le cahier des charges de la planification.

### Points de sécurité à connaître

L'identifiant étant l'adresse Microsoft 365, certains utilisateurs réutiliseront leur mot de passe Microsoft. L'application ne peut pas l'empêcher ; la double authentification obligatoire en limite la conséquence, et le message d'activation du compte devra demander un mot de passe distinct.


Une session de 30 jours signifie que le code TOTP n'est redemandé qu'une fois par mois et par appareil. Sur un poste partagé en atelier, toute personne ayant accès au poste hérite de la session. La case doit donc rester un choix explicite, appareil par appareil.

## 4 ter. Cas particuliers tranchés par l'utilisateur (2026-12-21, session 003)

Propositions de Claude acceptées explicitement et en bloc par l'utilisateur (« Tout accepter »).

| # | Cas | Décision |
|---|---|---|
| C1 | Création du premier super administrateur, sans SSH en production | Commande `php artisan` en local. En production : page d'installation à usage unique, protégée par un jeton placé dans `.env`, inaccessible dès qu'un super administrateur existe. |
| C2 | Validité du lien d'activation | 72 heures. Un administrateur peut renvoyer le lien. |
| C3 | Validité du lien « mot de passe oublié » | 60 minutes. |
| C4 | Seuils de blocage (P6) | 5 échecs par minute pour un même couple e-mail + adresse IP, sur le mot de passe comme sur le code TOTP. |
| C5 | Re-confirmation du mot de passe pour les actions sensibles (P7 bis) | **Révisée le 2026-12-22 par l'utilisateur** : demandée à la première action sensible, puis valable toute la session ; jamais pour consulter l'administration. (Initialement : redemandée après 15 minutes.) |
| C6 | Changement de rôle | Réservé au super administrateur. |
| C7 | Nombre minimal de super administrateurs (P5 bis) | Toute désactivation ou rétrogradation qui laisserait moins de 2 super administrateurs actifs est refusée. |
| C8 | Journal (P10) | Table en base, consultable dans l'application (P12), conservation 12 mois puis purge automatique par tâche planifiée. |
| C9 | Données d'un compte | Nom, prénom, adresse e-mail, rôle. |
| C10 | Contrôle des mots de passe compromis (Have I Been Pwned) | Non activé : service externe. |
| C11 | Langue | Pages, messages et e-mails en français ; traductions écrites dans le projet, sans dépendance. |

## 4 quater. Décisions de l'utilisateur sur la conception (2026-12-21, session 004)

Réponses aux questions Q1 à Q9 posées lors de la conception du schéma (`docs/DATABASE.md`), et ajouts de l'utilisateur.

| # | Décision |
|---|---|
| Q1 | Un super administrateur ne compte comme actif pour la règle des deux (C7, critère 20) que s'il est activé **et** a confirmé son TOTP. |
| Q2 | « Mot de passe oublié » est refusé pour un compte non activé ou désactivé, avec une réponse affichée identique à celle d'un compte valide. |
| Q3 | Nom, prénom et e-mail d'un compte désactivé sont anonymisés 12 mois après la désactivation ; l'identifiant est conservé. Un super administrateur peut le faire sans attendre (S2, 2026-12-23). |
| Q4 | Sont aussi journalisés : activation du compte, réinitialisation du mot de passe, usage d'un code de secours, fermeture de sessions à distance, usage de la page d'installation, renvoi d'un lien d'activation. |
| Q5 | L'adresse saisie lors d'un échec sur un compte inconnu n'est pas enregistrée. |
| Q6 | Nombre d'utilisateurs : **non renseigné** (réponse laissée vide). |
| Q7 | Une déconnexion invalide « Rester connecté » sur tous les appareils du compte : accepté. |
| Q8 | Réactivation d'un compte possible, par les mêmes rôles que la désactivation, journalisée. |
| Q9 | Version MySQL d'OVH inconnue : ne pas bloquer dessus. |
| A1 | Limiter aussi les tentatives de connexion par adresse IP seule, pour qu'une attaque distribuée ne remplisse pas le journal. Seuil : **à fixer**. |
| A2 | Dates stockées et calculées en UTC, affichées en Europe/Paris. |

### Décisions complémentaires (2026-12-21, session 004)

Recommandations R1 à R11 acceptées explicitement par l'utilisateur.

| # | Décision |
|---|---|
| R1 | Environ **30 utilisateurs** (remplace la réponse vide à Q6). |
| R2 | Limitation par adresse IP seule (A1) : **20 échecs de connexion par minute et par IP**, tous comptes confondus. |
| R3 | Nom, prénom et e-mail d'un compte modifiables, avec les mêmes droits que la désactivation (P12), journalisé. |
| R4 | Se désactiver soi-même ou changer son propre rôle : interdit. |
| R5 | Après une réinitialisation du TOTP par un administrateur, un nouveau mot de passe est imposé : le mot de passe actuel est invalidé et un lien est envoyé. |
| R6 | Page d'installation : le premier super administrateur saisit directement son mot de passe ; le jeton est transmis par un champ de formulaire, jamais dans l'URL. |
| R7 | Fermeture des sessions d'un compte à distance : mêmes droits que la désactivation. Chacun peut fermer ses propres autres sessions. |
| R8 | Un utilisateur connecté peut changer son mot de passe et régénérer ses codes de secours, après confirmation de son mot de passe. Les deux actions sont journalisées. |
| R9 | La reconnexion par « Rester connecté » est journalisée comme connexion réussie, avec la mention « session prolongée ». |
| R10 | Un administrateur voit tout le journal, y compris les événements des super administrateurs. |
| R11 | Ajout de `laravel/fortify:^1.45` et de ses dépendances transitives (22 paquets, dont `laravel/passkeys`, non utilisé) : accepté. |

### Décisions pendant le développement (2026-12-21, session 004)

| # | Décision |
|---|---|
| D1 | Un compte **anonymisé** (Q3) ne peut pas être réactivé : il faut créer un nouveau compte ; l'ancien identifiant reste dans l'historique. La réactivation (Q8) ne vaut que pour un compte désactivé non anonymisé. |
| D2 | Écarts de développement acceptés : remplacement du TOTP bloqué pour un compte déjà enrôlé (seul un administrateur réinitialise, P5) ; la limite par IP seule (R2) ne compte que les échecs de mot de passe ; un seul code de journal par fermeture de sessions. |
| D3 | Limite supplémentaire des échecs de code TOTP **par compte seul**, indépendante de l'adresse IP : **10 échecs en 15 minutes**, puis blocage temporaire, journalisé. |
| D4 | Expiration de « Rester connecté » contrôlée **côté serveur** : un cookie de plus de 30 jours est refusé, même si le navigateur le présente encore. |
| D5 | La route `storage/{path}` fournie par défaut par Laravel est désactivée. |

### Décisions après revue et audit (2026-12-21, session 004)

| # | Décision |
|---|---|
| M1 | Chaque connexion avec « Rester connecté » coché recrée le jeton : les 30 jours partent de cette connexion. Effet accepté : « Rester connecté » est annulé sur les autres appareils du compte. |
| M2 | Changer ou réinitialiser son mot de passe ferme toutes les autres sessions du compte et annule « Rester connecté ». |
| M3 | La règle des deux super administrateurs actifs (C7, Q1) s'applique aussi à la réinitialisation du TOTP d'un super administrateur par un autre. Exception : la commande serveur de dernier recours `app:reset-two-factor` (P5 bis). |
| M4 | La commande serveur `app:reset-two-factor` impose aussi un nouveau mot de passe (alignement sur R5). |
| M5 | Limites techniques consignées (hors règles métier) : « mot de passe oublié » 5 demandes par minute et par IP ; activation 6 par minute ; installation 5 échecs par minute et par IP ; changement de mot de passe 6 par minute. |

Décisions M1 à M5 acceptées par l'utilisateur le 2026-12-21 (session 004), après la revue de code et l'audit de sécurité.

Critères ajoutés, rédigés par Claude à partir des décisions D3 et D4 de l'utilisateur :

- **24** (D3) — Après 10 codes TOTP erronés en 15 minutes sur un même compte, quelle que soit l'adresse IP, les nouvelles tentatives sont refusées temporairement et l'événement est journalisé.
- **25** (D4) — Un cookie « Rester connecté » émis il y a plus de 30 jours ne rouvre pas de session, même s'il est encore présenté par le navigateur (complète le critère 11).

### Suppression d'un compte (2026-12-23)

Demande et plan validés par l'utilisateur le 2026-12-23 ; révise P9. Décision technique : ADR 0015.

| # | Décision |
|---|---|
| S1 | **Suppression réelle** seulement pour un compte sans historique : jamais activé et auteur d'aucune action. Si sa personne liée a des opérations, S2 s'applique. |
| S2 | **Anonymisation immédiate**, définitive, pour tout autre compte, y compris déjà désactivé, sans attendre 12 mois. La ligne et l'historique restent. |
| S3 | Réservée au super administrateur, jamais sur son propre compte ; la règle des deux super administrateurs actifs s'applique (C7, M3). |
| S4 | Page de confirmation annonçant ce qui sera fait, adresse e-mail du compte à ressaisir, mot de passe demandé à chaque fois. Tout est revérifié à l'enregistrement. |
| S5 | Action journalisée sans nom ni adresse. Les entrées existantes d'un compte supprimé sont conservées et désignent « Compte n° X ». |

### Échecs de mot de passe d'un compte connecté (2026-12-23)

| # | Décision |
|---|---|
| S6 | Confirmation du mot de passe (donc changement de rôle et toute écriture d'administration), changement de mot de passe et suppression d'un compte : **10 échecs en 15 minutes** par compte, limite commune, puis blocage temporaire. Chaque échec et le blocage sont journalisés, sans la valeur saisie. |
| S7 | Régénération des codes de secours et fermeture de ses autres sessions : 6 par minute chacune. |

Critères d'acceptation :

- **26** (S3) — Seul un super administrateur voit et peut lancer la suppression ; personne ne supprime son propre compte.
- **27** (S4) — Une adresse différente ou un mot de passe erroné est refusé, même si le mot de passe a déjà été confirmé dans la session.
- **28** (S3) — La suppression est refusée, avec un message explicite, si elle laisse moins de deux super administrateurs actifs.
- **29** (S1, S5) — Un compte jamais activé et sans action disparaît avec ses liens en cours ; ses entrées du journal restent.
- **30** (S2) — Tout autre compte est désactivé, déconnecté et privé de son nom, de son prénom et de son adresse ; il ne peut être ni réactivé ni supprimé de nouveau. Le journal est intact.
- **31** (S4) — Si la situation a changé depuis l'affichage de la page, rien n'est fait et l'utilisateur est invité à vérifier.
- **32** (S6) — Après 10 échecs en 15 minutes, répartis ou non entre les trois usages et quelle que soit l'adresse IP, même le bon mot de passe est refusé jusqu'à la fin de la fenêtre. Un succès ne remet pas le compteur à zéro.
- **33** (S6) — Le journal montre chaque échec et son origine, et une seule entrée de blocage par fenêtre ; jamais la valeur saisie.
- **34** (S7) — Une septième demande dans la minute est refusée.

### Recette (2026-12-21, session 004)

Fonctionnalité développée, 349 tests réussis, recette utilisateur en attente (étape 14 de `/fonctionnalite` non faite ; correction de l'utilisateur du 2026-12-21, session 005). Écarts acceptés par l'utilisateur : la commande `app:reset-two-factor` refuse un compte désactivé ou non activé (comme la réinitialisation par un administrateur, M4) ; au survol, liens et boutons secondaires restent en `#C55305` (contraste).

## 5. Critères d'acceptation

1. La page d'inscription n'existe pas ; aucune requête ne permet de créer un compte sans être administrateur connecté.
2. Un utilisateur sans TOTP confirmé ne peut atteindre aucune page autre que l'activation du TOTP et la déconnexion.
3. Un mot de passe correct sans code TOTP valide ne donne accès à aucune donnée.
4. Un code de secours fonctionne une seule fois.
5. Après plusieurs échecs consécutifs, de nouvelles tentatives sont temporairement refusées, sur le mot de passe comme sur le code.
6. Un compte désactivé ne peut plus se connecter, et ses sessions ouvertes sont fermées.
7. Les réponses aux formulaires de connexion et de mot de passe oublié sont identiques que le compte existe ou non.
8. Chaque événement de la proposition P10 produit une entrée de journal.
9. Tous les formulaires sont protégés contre le CSRF ; les cookies de session portent les attributs attendus.
10. Un administrateur ne peut ni créer, ni désactiver, ni modifier un compte administrateur ou super administrateur ; un utilisateur n'accède à aucune page de gestion des comptes.
11. La case « Rester connecté » est décochée par défaut ; cochée, la session survit 30 jours ; décochée, elle expire après la durée d'inactivité configurée.
12. (révisé le 2026-12-22) Une modification de compte demande le mot de passe s'il n'a pas été confirmé dans la session ; consulter les comptes et le journal ne le demande pas.
13. Chaque critère est couvert par un test automatisé réellement exécuté.

Critères ajoutés après les cas particuliers C1 à C11 (validés par l'utilisateur le 2026-12-21) :

14. (C1) La commande d'administration crée un super administrateur. La page d'installation ne répond que si aucun super administrateur n'existe **et** si le jeton fourni correspond à celui de `.env` ; sinon elle répond « page introuvable ». Sans jeton configuré, elle est inaccessible.
15. (C2) Un lien d'activation fonctionne pendant 72 heures et une seule fois ; passé ce délai, il est refusé. Un administrateur peut en envoyer un nouveau, ce qui invalide le précédent.
16. (C3) Un lien de réinitialisation fonctionne pendant 60 minutes et une seule fois.
17. (C4) Pour un même couple e-mail + adresse IP, la 6e tentative échouée dans la même minute est refusée, sur le mot de passe comme sur le code TOTP.
18. (C5, révisé le 2026-12-22) Une fois confirmé, le mot de passe n'est plus redemandé jusqu'à la déconnexion ou l'expiration de la session ; la connexion ne vaut pas confirmation.
19. (C6) Un administrateur ne voit ni ne peut soumettre de changement de rôle ; un super administrateur le peut.
20. (C7) La désactivation ou la rétrogradation d'un super administrateur est refusée, avec un message explicite, si elle laisse moins de 2 super administrateurs actifs.
21. (C8) Les entrées du journal de plus de 12 mois sont supprimées par la tâche planifiée ; les plus récentes sont conservées.
22. (C9) La création d'un compte exige nom, prénom, adresse e-mail unique et rôle ; aucune autre donnée personnelle n'est demandée.
23. (C11) Les pages, les messages de validation et d'erreur et les e-mails de l'authentification sont en français.

## 6. Hors périmètre

- Codes par SMS ou par e-mail.
- Clés d'accès (passkeys), envisageables plus tard.
- Connexion par compte Microsoft (écartée par l'utilisateur le 2026-12-21).
- Accès de l'écran d'atelier (spécification séparée).
