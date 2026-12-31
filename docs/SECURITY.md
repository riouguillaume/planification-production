# Sécurité

La sécurité est traitée dès la conception. Mécanismes en place (authentification, branche `feat/authentification`) décrits ci-dessous ; détail dans `specifications/001-authentification.md` et `-conception.md`.

## Exigences

- Authentification sécurisée ; mots de passe hachés avec un algorithme adapté
- Rôles et permissions ; autorisations toujours contrôlées côté serveur
- Requêtes préparées (injection SQL), échappement en sortie (XSS), jetons anti-CSRF
- Sessions sécurisées (cookies `Secure`, `HttpOnly`, `SameSite`, régénération d'identifiant)
- Validation de toutes les entrées côté serveur
- Fichiers utilisateurs stockés hors de la racine web ou protégés, avec contrôle de type et de taille
- Secrets hors du dépôt (`.env`)
- Journalisation des événements importants, sans donnée sensible dans les journaux
- Erreurs détaillées masquées en production
- Protection des données personnelles
- Suivi des vulnérabilités des dépendances
- Sauvegardes et tests de restauration

## Points d'attention propres au mutualisé

- Transferts en SFTP, pas en FTP en clair.
- Vérifier que les fichiers de configuration et dossiers internes ne sont pas servis par le serveur web.

## Mécanismes en place (authentification)

- Mots de passe : 12 caractères minimum, 72 octets maximum (limite de bcrypt), hachage bcrypt du framework ; jamais connus de l'administrateur (lien d'activation 72 h).
- Double authentification TOTP obligatoire (`EnforceTwoFactor`), codes de secours à usage unique, remplacement du TOTP réservé à un administrateur.
- Limitation des tentatives : 5 échecs/min par e-mail + IP ; 20 échecs/min par IP ; TOTP 5/min par compte + IP et 10 en 15 min par compte ; mot de passe oublié 5/min par IP ; activation 6/min ; installation 5 échecs/min par IP ; changement de mot de passe, confirmation du mot de passe et suppression d'un compte 6/min chacun, et 10 échecs en 15 min par compte pour les trois ensemble ; régénération des codes de secours et fermeture des autres sessions 6/min chacune. Un seul enregistrement de blocage par fenêtre dans le journal.
- Sessions en base : expiration après 2 h d'inactivité ; « Rester connecté » 30 jours contrôlé côté serveur (`remember_token_issued_at`, jeton recréé à chaque connexion qui coche la case) ; fermeture des sessions à la désactivation, à la réinitialisation du TOTP, au changement ou à la réinitialisation du mot de passe, et à distance.
- **Confirmation du mot de passe (C5, révisée le 2026-12-22 à la demande de l'utilisateur)** :
  - consulter l'administration (comptes, journal) ne la demande jamais : connexion, TOTP et rôle suffisent ;
  - toute écriture sur un compte la demande : création, modification (nom, e-mail), désactivation, réactivation, rôle, réinitialisation du TOTP, renvoi du lien d'activation, fermeture des sessions. Un test parcourt les routes `admin.*` et refuse une écriture sans confirmation ;
  - elle vaut pour toute la session, jusqu'à la déconnexion ou 2 h d'inactivité. `AUTH_PASSWORD_TIMEOUT` vaut 30 jours (2 592 000 s) et non 2 h : ce délai court depuis la saisie, sans être repoussé par l'activité. Après une reconnexion par « Rester connecté », elle est redemandée ;
  - la connexion ne vaut plus confirmation : la page d'enrôlement du TOTP redemande donc le mot de passe à la première connexion d'un compte ;
  - une action interrompue n'est pas exécutée ; la saisie est gardée en session (jamais les mots de passe ni les codes) et rendue après la confirmation (`ConfirmPassword`, `PasswordConfirmedResponse`) ;
  - même durée pour les actions sur son propre compte (codes de secours, autres sessions, enrôlement).
  - **Risque accepté par l'utilisateur le 2026-12-22** : sur un poste laissé ouvert après une confirmation, une autre personne peut agir sur les comptes, ou régénérer les codes de secours, sans mot de passe, tant que la session vit (auparavant : 15 minutes). Et le journal (adresses IP, e-mails) est lisible sans confirmation. Mesure : verrouiller son poste.
- Réponses identiques, que le compte existe ou non (connexion, mot de passe oublié, formulaire de nouveau mot de passe).
- En-têtes HTTP sur toutes les réponses (ADR 0008) : CSP stricte (`'self'`, sans contenu en ligne), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy: same-origin`, Permissions-Policy, HSTS en HTTPS ; `X-Powered-By` retiré. Cookie de session `Secure` par défaut en production ; hôtes de confiance et liens fondés sur `APP_URL` en production.
- Journal d'audit sans secret (mot de passe, jeton, secret TOTP, code de secours, e-mail inconnu), purgé à 12 mois ; comptes désactivés anonymisés après 12 mois.
- Route `storage/{path}` désactivée ; `cron/` hors de `public/`.

## Mécanismes en place (paramétrage de la planification, lot A)

- Accès réservé aux utilisateurs connectés avec double authentification confirmée et compte actif ; les trois rôles modifient le paramétrage (décision G1/A9 de la spécification 002) ; journal réservé aux administrateurs.
- Limite technique de 60 écritures par minute et par utilisateur sur le paramétrage (AS1).
- Entrées validées côté serveur : longueurs, une seule ligne, caractères de contrôle et de mise en forme invisibles refusés, couleur limitée à la palette (énumération et contrainte en base).
- Chaque modification journalisée (auteur, date, anciennes et nouvelles valeurs), sans secret.

## Mécanismes en place (frise et OF, lot C, branche `feat/planification-consultation`)

- Accès : mêmes conditions que le paramétrage (connecté, TOTP confirmé, compte actif) ; tous les rôles (G1). Les requêtes JSON refusées reçoivent une réponse JSON (401, 403), pas une page de connexion.
- **Inactivité (G9, C-30)** : middleware `TrackUserActivity` ; l'actualisation automatique (route passive `planning.window.refresh`) ne prolonge pas la session ; après 2 h sans action (`SESSION_LIFETIME`), session invalidée et renvoi vers la connexion avec « Votre session a expiré ». Avec « Rester connecté », reconnexion par le cookie (journalisée « session prolongée », donc jusqu'à environ 12 entrées par jour et par poste laissé ouvert). Différence assumée : une écriture envoyée après expiration avec « Rester connecté » est exécutée après reconnexion silencieuse, là où l'expiration naturelle répondrait 419 (`ARCHITECTURE.md`).
- **Limiteurs d'écriture**, un compteur par utilisateur et par limiteur (LC11, C-33) : paramétrage 60/min, OF 60/min, entrées RH 60/min, déplacements de lignes 300/min ; envois de fichier d'import 10/min (003-R18) ; lectures non limitées ; message de dépassement commun en français.
- **Import Altior** : `ManufacturingOrderPolicy::import` réserve l'import aux administrateurs et super administrateurs (403) ; fichier traité hors de la racine web, jamais conservé ; bombes ZIP, XXE, expansion d'entités, macros et volumes excessifs refusés (ADR 0012). Confirmation : le même fichier est renvoyé et l'aperçu refait sous verrou ; s'il diffère, rien n'est écrit. Journal : des nombres seulement. Audit fait le 2026-12-22 (ci-dessous).
- **Erreurs SQL** : les valeurs sont masquées dans les messages (`mask_bindings_in_exception_messages`), donc dans le journal technique.
- Concurrence optimiste des OF (version, 409) et ordre sérialisé par verrou (`DATABASE.md`).
- Entrées validées côté serveur seulement (numéro 50 caractères, description 255, une ligne, sans caractère de contrôle ; unicité par la base) ; aucun contrôle de saisie côté client.
- Client compatible avec la CSP stricte : composants précompilés, pas de `v-html`, pas de script en ligne, jeton CSRF par l'en-tête `X-XSRF-TOKEN`.
- Données de démonstration et de volume refusées par le code hors des environnements `local` et `testing` (LC12).
- Journal : création, modification, passage à terminé, réouverture, suppression d'OF ; archivage d'un type utilisé. L'ordre des lignes n'est pas journalisé (QC31).

### Constats du contrôle de sécurité du lot C, à décider par l'utilisateur

| # | Gravité | Constat | Statut |
|---|---|---|---|
| F1 | Faible | Lecture de la frise non limitée ; la réponse contient tous les OF, terminés compris, et grossit avec les années (128 ko pour 160 OF mesurés, 202 ko avec les opérations des OF terminés) | À décider (limiteur de lecture ?) |
| F2 | Faible | « Rétablir le tri » et les déplacements de lignes ne sont pas journalisés (conforme à QC31 modifiée) : un rétablissement du tri, qui efface l'ordre manuel de tous, ne laisse pas de trace | À décider (journaliser « Rétablir le tri » ?) |
| F3 | Faible | Les seeders de démonstration et de volume ne sont protégés que par `APP_ENV` (liste blanche `local`, `testing`) : un `APP_ENV=local` en production les autoriserait | À décider (second verrou ?) |
| I5 | Information | Hôte canonique : une redirection 301 vers l'adresse officielle est à prévoir sur OVH | À traiter au déploiement |
| I6 | Information | Le numéro et la description d'un OF, texte libre, sont recopiés en clair dans le journal, conservé 12 mois (RGPD si la description contient un nom) | À décider |
| F-E1 | Faible | Une modification peut porter 200 personnes et 200 machines, avec tous les noms recopiés dans le journal (environ 60 ko au pire) : un compte malveillant pourrait faire grossir la base | **Résolu le 2026-12-22 pour les noms de personnes** (demande de l'utilisateur) : le journal dit que les affectations ont changé, sans citer les personnes. Reliquat : les machines restent nommées, comme demandé ; remplacer 200 machines par 200 autres écrit encore environ 40 ko au pire, dans la limite de 300 écritures par minute (compte valide et 400 machines aux noms longs nécessaires). Tronquer cette liste reste possible, à décider |
| I-E3 | Information | La lecture de la frise, non limitée en fréquence, renvoie les noms de toutes les personnes à tout compte connecté (conforme à G1 et LE3) ; renforce F1 | À décider avec F1 |
| R1 | Faible | Une erreur SQL recopie les valeurs de la requête, donc parfois un nom, dans le journal technique `storage/logs/laravel.log`, sans rotation avec `LOG_STACK=single` (antérieur à la refonte) | **Valeurs masquées depuis le 2026-12-22** (audit de l'import) ; reste à traiter au déploiement : `LOG_STACK=daily` et `LOG_DAILY_DAYS=14` |
| S1 | Faible | Codes de secours en cours lisibles sans trace par la route Fortify `two-factor.recovery-codes`, mot de passe confirmé (antérieur ; F1 de l'audit du 2026-12-22 sur la page « Sécurité du compte ») | **Corrigé le 2026-12-22** : route refusée à un compte enrôlé |
| S2 | Faible | Pages montrant un secret TOTP ou des codes de secours sans `no-store` (antérieur ; F2 du même audit) | **Corrigé le 2026-12-22** : `Cache-Control: no-store, private` posé par `SecurityHeaders`. Effet du bouton « Précédent » non essayé dans un navigateur (recette, étape 50 bis) |
| S3 | Faible | La session conservée garde son identifiant après un changement de mot de passe ou la fermeture des autres sessions : un cookie déjà copié reste valable (antérieur ; F3 du même audit) | **Corrigé le 2026-12-23** : dans les deux cas, nouvel identifiant et suppression de l'ancienne session (`SessionTest`) |
| S4 | Faible | Échecs sur le mot de passe d'un compte connecté (confirmation, changement, suppression d'un compte) non journalisés et sans plafond de durée (antérieur ; F4 du même audit, confirmé le 2026-12-23) | **Corrigé le 2026-12-23** : 10 échecs en 15 minutes par compte, puis blocage ; échecs et blocage journalisés sans la valeur saisie (`CurrentPasswordVerifier`) |
| S5 | Information | Aucun limiteur sur la régénération des codes de secours ni sur la fermeture des autres sessions ; effet limité à son propre compte (I1 du même audit) | **Corrigé le 2026-12-23** : 6 par minute pour chaque action |
| S6 | Information | Page de connexion : pas de plafond par compte dans la durée (5 échecs/min par e-mail + IP, 20/min par IP, puis TOTP). Un tel plafond permettrait à un tiers de bloquer un compte (audit du 2026-12-23, antérieur) | À décider |
| S7 | Information | Si la base tombe pendant une vérification, la trace du journal technique peut contenir le début d'un mot de passe, selon le réglage PHP `zend.exception_ignore_args` | À vérifier au déploiement : valeur `On` attendue chez OVH |
| R3 | Faible | L'exemple `prenom.nom@damsteel.fr` de la page de connexion montre à un visiteur le format des adresses (demande de l'utilisateur) ; impact réduit par le TOTP obligatoire et les limiteurs | À confirmer par l'utilisateur, ou remplacer par un exemple neutre |

## Mécanismes en place (catégories et entrées RH)

- Mêmes conditions d'accès que la frise : connecté, TOTP confirmé, compte actif, trois rôles (décision de l'utilisateur, restreignable plus tard). 60 écritures par minute et par utilisateur (`planning-hr-writes`).
- **Aucun champ de texte libre** sur une entrée : pas de motif d'absence. Le paramétrage recommande des libellés neutres, « Absence » plutôt que « Maladie » (LK9). Le nom d'une catégorie reste libre : si un libellé révèle un motif médical, l'application enregistre une **donnée de santé** (article 9 du RGPD), visible par tous les comptes et imprimée dans le PDF.
- Journal : la période d'une entrée seulement ; la fusion ne donne pas le nombre d'entrées transférées. Ce journal est pseudonymisé, pas anonyme : tant que l'entrée existe, la période peut être rapprochée du planning.
- Lectures de la frise et PDF en `Cache-Control: no-store` : pas de copie d'absences nominatives dans le cache d'un poste partagé.
- **PDF exportés** : copies nominatives hors de l'application, que rien n'efface ; export non journalisé.

Constats de l'audit du 2026-12-30 :

| # | Gravité | Constat | Statut |
|---|---|---|---|
| RH-M1 | Moyenne | Aucune durée de conservation des entrées RH : l'historique des absences s'accumule, lisible par tout compte (renforce F1) | **Purge développée, non activée** (2026-12-31, LK12) : `app:purge-hr-entries`, 18 mois par défaut. Le constat reste ouvert tant que la durée n'est pas validée et la commande planifiée |
| RH-M2 | Moyenne | L'anonymisation d'un compte garde ses entrées RH datées (LK7) : qui connaît une absence retrouve la personne | **Corrigé** (décision de l'utilisateur, 2026-12-31) : `AnonymizeAccount` supprime ces entrées, à l'anonymisation immédiate comme à 12 mois. Un compte anonymisé avant cette version n'est pas repris |
| RH-L1 | Faible | Entrées supprimées par malveillance : le journal donne l'auteur et les périodes, pas les personnes | Contrepartie de LK8 ; recours : sauvegarde de la base |
| RH-L2 | Faible | Le nombre d'entrées RH de chaque personne figurait dans la liste de fusion | **Corrigé** |
| RH-L3 | Faible | Réponses nominatives stockables par le navigateur | **Corrigé** (`no-store`) |
| RH-I1 | Information | Renommer une catégorie change le sens de toutes ses entrées, passées comprises ; action journalisée | Conforme à LK1 |
| RH-I2 | Information | Une trace d'erreur peut contenir les identifiants et la période, selon `zend.exception_ignore_args` | Renforce S7 : à vérifier chez OVH |

## Données personnelles

| Données | Où | Conservation | Effacement |
|---|---|---|---|
| Comptes : nom, prénom, e-mail, rôle | `users` | Vie du compte ; anonymisation 12 mois après désactivation (spécification 001, Q3), ou immédiate sur décision d'un super administrateur (ADR 0015) | Anonymisation automatique ou immédiate ; suppression réelle d'un compte jamais utilisé |
| Journal : IP, navigateur, auteur, cible | `audit_logs` | 12 mois, purge quotidienne | Purge automatique |
| Ressources humaines : nom, prénom de salariés, avec ou sans compte | `people` | Personne liée à un compte : anonymisée avec lui, 12 mois après sa désactivation (ADR 0014). Sinon, jusqu'à suppression (réelle) | Anonymisation automatique, ou suppression par un utilisateur |
| Ressources humaines dans le journal : numéro de la personne seulement (« Personne n° 12 »), champs modifiés sans valeur | `audit_logs.metadata` | 12 mois. Les entrées écrites avant le 2026-12-22 gardent nom et prénom jusqu'à leur purge (12 mois, si la tâche quotidienne tourne) | Purge automatique |
| OF : numéro et description, texte libre (lot C) | `manufacturing_orders`, `audit_logs.metadata` | Table : jusqu'à suppression de l'OF ; journal : 12 mois | Suppression de l'OF ; purge du journal (constat I6) |
| Affectations : salarié relié à une opération datée (lot E) | `operation_person` | Jusqu'au retrait de l'affectation ou à la suppression de l'opération ; aucune trace nominative dans le journal | Retrait de l'affectation |
| Entrées RH : salarié relié à une catégorie (congé, absence, formation…) et à une période | `hr_entries` | 18 mois après leur dernier jour, **durée à valider, purge non activée** ; en attendant, jusqu'à suppression ou anonymisation du compte. Journal : la période seulement, ni la personne ni la catégorie (LK8) | Suppression de l'entrée, anonymisation du compte lié, purge |

**Registre des traitements** (inscription par l'utilisateur, responsable). Éléments à y porter pour la planification, mis à jour le 2026-12-22 :

| Rubrique | Contenu |
|---|---|
| Données | Nom et prénom des salariés planifiés (`people`) ; affectation nominative à des opérations datées (`operation_person`) ; commentaire libre d'une opération (`operations.comment`), qui peut contenir un nom |
| Entrées RH (2026-12-30) | Congés, absences, formations nominatives et datées (`hr_entries`). Finalité à limiter à la planification de la production. À porter au registre avant la mise en service, avec la durée de conservation et l'information des salariés |
| Journal d'audit | Aucun nom de personne planifiée : numéro interne seulement, et mention « affectations modifiées » sans désigner les personnes ; mention « commentaire modifié » sans le texte. L'auteur de l'action (compte utilisateur), son adresse IP et son navigateur restent enregistrés |
| Accès | Tout compte connecté lit et modifie la planification et le paramétrage ; journal réservé aux administrateurs |
| Conservation | Personnes, affectations et commentaires : jusqu'à leur suppression ; entrées RH : 18 mois proposés, à valider, purge non activée ; nom d'une personne liée anonymisé avec son compte ; journal : 12 mois |
| Base légale, information des salariés | À compléter par l'utilisateur (QA15) |

**Droit à l'effacement (AS2)** : supprimer une personne du paramétrage, une fois ses affectations retirées et ses entrées RH supprimées, efface son nom du planning et du paramétrage, sauf s'il a été écrit dans un commentaire d'opération, à corriger à la main ; dans le journal d'audit, seul son numéro interne reste, 12 mois au plus (donnée pseudonymisée tant que la fiche existe). Une personne liée à un compte actif ne se supprime pas (ADR 0014) : un super administrateur efface les deux ensemble en supprimant le compte (ADR 0015) ; une simple désactivation garde le nom jusqu'à l'anonymisation, 12 mois plus tard. Tout compte connecté voit qu'une personne est liée à un compte et si elle est inactive, sans la raison. Exception : les entrées écrites avant le 2026-12-22 contiennent encore des noms (base de développement seulement : la première mise en production date du 2026-12-23, après cette correction ; commit en service `69ca6a3`, vérifié sur le serveur le 2026-12-31, voir `PROJECT_STATUS.md`) ; elles n'ont pas été réécrites. Limites : les textes libres recopiés dans le journal (numéro et description d'OF, nom et descriptif des machines, nom des types) peuvent contenir un nom (constat I6) ; le journal technique (constat R1) et les sauvegardes aussi. La page Journal affiche le nom de l'auteur et du compte concerné, lu dans `users` : le journal n'en stocke que l'identifiant.

### Limites connues de la suppression d'un compte (acceptées par l'utilisateur le 2026-12-23)

- **Exception au garde-fou `password.confirm`** : la route `admin.accounts.remove.store` n'est pas dans ce groupe. Son formulaire demande le mot de passe à chaque envoi, ce qui est plus strict que la confirmation, valable toute la session. L'exception est nommée dans `PasswordConfirmationTest`, qui contrôle toujours toutes les autres écritures d'administration.
- **Données que l'anonymisation n'efface pas** : sauvegardes de la base ; PDF déjà exportés ; textes libres (commentaires d'opération, descriptions d'OF) ; fiche de personne saisie à la main au même nom et non fusionnée ; adresse IP, navigateur et périodes RH saisies par ce compte, dans le journal (12 mois) ; journal technique. Pour une demande d'effacement complète, traiter ces éléments à la main.

## Journal des revues de sécurité

| Date | Périmètre | Agent | Résultat |
|---|---|---|---|
| 2026-12-21 | Authentification, `83ae095..402a457` | `security-auditor` (lecture seule) | Aucun constat critique ni élevé. Moyens : en-têtes absents, sessions non fermées au changement de mot de passe, cookie `Secure` non forcé. Faibles : temps de réponse, en-tête Host, mots de passe > 72 octets, longueur du jeton d'installation, collation, limiteur du changement de mot de passe. Corrigés dans `61a6982`, `a8d94a1`, `c7b23c9`, `9299413` ; restants dans `TECHNICAL_DEBT.md`. `composer audit` et `npm audit --omit=dev` : aucune vulnérabilité. |
| 2026-12-21 | Planification, lot A (paramétrage), `b00f816..b3a590a` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faible : ordre des middlewares (oracle d'existence d'identifiants pour un compte sans TOTP, antérieur au lot). Information : absence de limite d'écriture (décision AS1), droit à l'effacement (AS2). `composer audit` et `npm audit --omit=dev` : aucune vulnérabilité. |
| 2026-12-21 | Planification, lot C (frise, OF), `b546a2d..39eb8a3` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faibles F1 à F3 et informations I5, I6 : voir ci-dessus, à décider. `npm audit` et `composer audit` : aucune vulnérabilité. |
| 2026-12-21 | Planification, lot D (édition des opérations, outillage Playwright), `4b0df49..76080b0` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faibles F-D1 (migrations lancées avant la garde de base `_e2e`) et F-D2 (environnement du serveur de test non fixé) : **corrigés** (contrôle du nom de base avant `migrate`, `APP_ENV`, `APP_DEBUG` et `DB_URL` fixés). Information I-D6 : session et traces Playwright locales, ignorées par Git ; session supprimée en fin d'exécution. `composer audit` et `npm audit` : aucune vulnérabilité. |
| 2026-12-22 | Planification, lot E (affectations, tableau des ressources), `788e4e1..4a82dff` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faible F-E1 et information I-E3 : voir ci-dessus, à décider. Le champ à liste déroulante et la lecture directe des tables pivots, écrits après l'audit, ont été relus par la session principale seulement (ni `v-html`, ni SQL concaténé). `npm audit` : aucune vulnérabilité. `composer audit` : `league/commonmark` (GHSA-3jp3-hwvj-8g9p, moyenne, publiée le 2026-12-22, dépendance indirecte de Laravel, Markdown non utilisé par l'application) **corrigée** par la version 2.11.1. |
| 2026-12-22 | Refonte visuelle, onglets des ressources, journal sans nom, `ff9a839..` branche `feat/refonte-visuelle` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Logique d'authentification inchangée, CSP et CSRF conservés. Faibles : R1, reliquat de F-E1, R3 (ci-dessus). `composer audit` et `npm audit` : aucune vulnérabilité. |
| 2026-12-22 | Import Altior (lots 2 et 3) et `5b5901d` (mot de passe une fois par session) | `security-auditor` (lecture seule) | Aucun constat critique ni élevé. Trois moyens dans le lecteur `.xlsx`, reproduits : `DOCTYPE` masqué par un encodage, temps de calcul quadratique (attributs, formats de nombre) ; un faible : valeurs SQL dans le journal technique. **Tous corrigés et testés**, fichiers piégés rejoués. `5b5901d` : aucune faille ; F2 (faible, préventif) reste ouvert : préférer une liste d'autorisation pour la saisie gardée en session (`ConfirmPassword`). `composer audit` et `npm audit` : aucune vulnérabilité. |
| 2026-12-22 | Page « Sécurité du compte » (`89fd2b8`) et tri mémorisé (`ef33b71`) | `security-auditor` (lecture seule) | Aucune vulnérabilité introduite. Quatre constats faibles et une information antérieurs : S1 à S5 ci-dessus ; S1 et S2 corrigés. |
| 2026-12-23 | Suppression d'un compte (ADR 0015) | `security-auditor` (lecture seule) | Aucun constat critique ni élevé. Moyen : mot de passe et secrets TOTP conservés après anonymisation, **corrigé**. Faibles : erreur 500 sur une saisie forgée, droits de l'auteur non relus sous verrou, activation et renvoi de lien simultanés, **corrigés**. S4 et S5 **corrigés** dans le même lot, contrôlés ensuite ; reste S6 et S7 (informations). `composer audit` : aucun avis |
| 2026-12-30 | Catégories et entrées RH, `69ca6a3..` branche `feat/categories-rh` | `security-auditor` (lecture seule) | Aucun constat critique ni élevé. Deux moyens sur la protection des données (RH-M1, RH-M2), à décider ; trois faibles, dont RH-L2 et RH-L3 **corrigés**. Erreur 500 sur une saisie forgée du formulaire d'un type ou d'une catégorie, antérieure, **corrigée**. Dépendances inchangées : `composer audit` et `npm audit` non relancés. |
| 2026-12-31 | Garde-fous RGPD des entrées RH (RH-M1, RH-M2), branche `feat/rh-rgpd` | `security-auditor` (lecture seule) | Aucun constat critique, élevé ni moyen. Faibles : nouvelle tentative absente en cas d'interblocage à l'anonymisation automatique, tests dépendants du `.env`, fin de mois non testée, **corrigés** ; comptes anonymisés avant cette version non repris, **à compter en production au déploiement**. |
