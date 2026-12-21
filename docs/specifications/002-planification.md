# 002 — Planification des ordres de fabrication

- Statut : **brouillon avancé, à valider**. Les sections 2 et 3 sont acquises (réponses de l'utilisateur du 2026-12-21) ; il reste une proposition (section 4) et trois questions (section 4 bis). Aucun développement avant validation.
- Mise à jour du 2026-12-21 (session 005) : P8 acceptée, questions 2 et 3 de la section 4 bis tranchées, découpage en lots et décisions consignés en section 8.
- Statut du **lot A (paramétrage)** : **validé** par l'utilisateur le 2026-12-21 (session 005) — décisions (section 8), cas particuliers (section 9, réponses en section 9 bis) et critères A-1 à A-27 (section 10, adaptés). Gestion des OF rattachée au lot C (accepté).
- Date : 2026-12-21
- Sources : `000-apercu-du-besoin.md`, maquette `sources/2026-12-21-planning-of-01.png`, réponses de l'utilisateur du 2026-12-21 dans la conversation de cadrage.
- Remplace les hypothèses H1, H3 et H4 de l'aperçu du besoin pour les points traités ici.

## 1. Objectif

Planifier des ordres de fabrication (OF) sur une frise, en y plaçant des opérations auxquelles on affecte des personnes et des machines.

## 2. Vocabulaire

| Terme | Définition |
|---|---|
| OF | Ordre de fabrication. Décrit par un numéro et une description. Peut être marqué terminé. |
| Type d'opération | Catégorie d'opération gérée dans le paramétrage (exemples de la maquette : usinage, montage, pliage). |
| Opération | Occurrence d'un type d'opération, placée sur un OF, avec un début et une durée. |
| Ressource humaine | Personne pouvant être affectée à une opération. Décrite par un nom et un prénom. Sans lien avec les comptes utilisateurs. |
| Machine | Équipement pouvant être affecté à une opération. Décrit par un nom et un descriptif libre facultatif. |
| Demi-journée | Plus petite unité de temps de la planification. |

## 3. Exigences validées par l'utilisateur

### OF

- **E1** — Un OF est décrit par un numéro et une description. Pas d'article ni de date de livraison (retirés explicitement par l'utilisateur).
- **E2** — Les OF sont ajoutés manuellement dans l'application. Aucun lien ERP dans cette version.

- **E2 bis** — Un OF terminé est masqué de la frise. Un filtre « Afficher les OF terminés » permet de le revoir, et tout utilisateur peut le rouvrir (P2 validée).
- **E2 ter** — Le numéro d'OF est saisi librement par l'utilisateur ; l'application ne l'attribue pas.

- **E2 quater** — Deux OF ne peuvent pas porter le même numéro (P9 validée).
- **E2 quinquies** — Les lignes d'OF sont triées par numéro et peuvent être réordonnées à la main. L'ordre manuel est commun à tous les utilisateurs ; un bouton rétablit le tri par numéro.
- **E2 sexies** — Tout utilisateur peut supprimer un OF ou une opération, après confirmation (P3 validée).

### Temps

- **E3** — L'unité de temps est la demi-journée.
- **E4** — Une opération dure d'une demi-journée à plusieurs semaines, par pas d'une demi-journée.
- **E5** — Le samedi et le dimanche sont planifiables.
- **E6** — La frise affiche cinq semaines glissantes, avec navigation vers les semaines précédentes et suivantes.

### Opérations

- **E7** — L'utilisateur crée une opération en glissant un type d'opération sur la ligne d'un OF.
- **E8** — Une opération créée dure une demi-journée ; l'utilisateur l'allonge ensuite à la souris.
- **E9** — Les opérations peuvent se chevaucher sur une même période.
- **E10** — Une opération peut être ajoutée, modifiée et supprimée.

### Ressources

- **E11** — L'application gère des ressources humaines et des machines.
- **E12** — Une opération peut mobiliser plusieurs personnes et plusieurs machines.
- **E13** — L'affectation se fait dans une fenêtre de détail ouverte depuis l'opération, pas par glisser-déposer.
- **E14** — Aucune restriction entre machines et types d'opérations : toute machine peut être affectée à toute opération.

- **E14 bis** — Les ressources humaines forment une liste à part, indépendante des comptes utilisateurs : une personne peut être planifiée sans avoir de compte.
- **E14 ter** — Une personne est décrite par son nom et son prénom. Une machine est décrite par un nom et un petit champ libre facultatif pour un descriptif.
- **E14 quater** — La double affectation est possible : une même personne ou une même machine peut être affectée à des opérations qui se chevauchent.
- **E14 quinquies** — Le tableau des ressources de la maquette est conservé : une ligne par personne et par machine, montrant les opérations qui leur sont affectées.

- **E14 sexies** — Une double affectation est signalée par un repère visuel (P1 validée).
- **E14 septies** — Les personnes et les machines se **suppriment** ; elles ne s'archivent pas (P4 refusée par l'utilisateur). La suppression est refusée, avec un message explicite, tant que la personne ou la machine est affectée à au moins une opération.

### Modifications simultanées

- **E14 octies** — Si une opération a été modifiée par quelqu'un d'autre depuis son affichage, l'enregistrement est refusé, l'utilisateur est prévenu et la frise se recharge (P5 validée).

### Paramétrage

- **E15** — Les types d'opérations se gèrent dans le paramétrage : ajout, modification, suppression.
- **E16** — La suppression d'un type déjà utilisé est un archivage : il disparaît des choix pour les nouvelles opérations, le planning existant est conservé.
- **E16 bis** — Chaque type d'opération choisit sa couleur dans la palette fermée du design system (P6 validée).
- **E16 ter** — Les modifications du planning et du paramétrage sont journalisées : qui, quoi, quand (P7 validée).
- **E17** — Tous les utilisateurs peuvent modifier le paramétrage (types d'opérations, machines, personnes).

## 4. Proposition de l'architecte

| # | Proposition | Motif |
|---|---|---|
| P8 | Le tableau des ressources est en consultation seule : les affectations se modifient depuis la fenêtre de détail de l'opération (E13). **Acceptée par l'utilisateur le 2026-12-21 (session 005), voir G2.** | Un seul endroit pour modifier, donc un seul comportement à apprendre et à tester. |

## 4 bis. Questions

1. **Écran d'atelier** : affichage permanent en lecture seule, à spécifier à part (spécification 003). *Toujours ouverte.*
2. **Personne ou machine supprimable** : une ressource affectée uniquement à des opérations d'OF terminés bloque-t-elle encore sa suppression ? *Tranchée le 2026-12-21 (session 005), voir G3 : oui, règle stricte.*
3. **Détail du journal** (E16 ter) : simple liste consultable par les administrateurs, comme le journal des connexions ? *Tranchée le 2026-12-21 (session 005) : oui, pour le paramétrage (A2) comme pour le planning (G4).*

## 5. Conséquences déjà identifiées

- Sans date de livraison (E1), l'application ne peut pas signaler qu'un OF est planifié trop tard.
- Avec E17, tout utilisateur peut archiver un type d'opération utilisé par d'autres, ou supprimer un OF et ses opérations. La journalisation (E16 ter) permet de savoir qui a fait quoi, mais ne restaure rien : une suppression est définitive.
- Avec E14 septies, une personne qui quitte l'entreprise ne peut pas être supprimée tant qu'elle figure sur des opérations, même anciennes. Elle restera donc dans la liste des ressources proposées, sauf à la retirer d'abord de toutes ses opérations.
- Les ressources humaines étant une liste à part (E14 bis), désactiver un compte utilisateur n'a aucun effet sur le planning, et inversement.
- Avec E12 et E13, le lien entre opérations et ressources est de type plusieurs à plusieurs, pour les personnes comme pour les machines.
- E14 simplifie le modèle : pas de table d'opérations acceptées par machine.

## 6. Critères d'acceptation (brouillon)

1. Un OF se crée avec un numéro et une description ; un numéro déjà utilisé est refusé avec un message explicite.
2. Glisser un type d'opération sur la ligne d'un OF crée une opération d'une demi-journée à l'endroit du dépôt.
3. Une opération s'allonge, se raccourcit et se déplace par pas d'une demi-journée, samedi et dimanche compris.
4. Deux opérations peuvent occuper la même période, sur un même OF comme sur des OF différents.
5. La fenêtre de détail d'une opération permet d'affecter plusieurs personnes et plusieurs machines, sans restriction de type.
6. Une personne ou une machine affectée à deux opérations qui se chevauchent est signalée par un repère visuel, sans blocage.
7. La frise affiche cinq semaines et permet de naviguer vers les semaines précédentes et suivantes.
8. Un OF marqué terminé disparaît de la frise ; le filtre le fait réapparaître ; il peut être rouvert.
9. Les lignes sont triées par numéro par défaut ; un déplacement manuel est visible par tous les utilisateurs ; un bouton rétablit le tri par numéro.
10. La suppression d'un OF ou d'une opération demande une confirmation ; celle d'un OF supprime ses opérations.
11. Un type d'opération archivé n'est plus proposé pour de nouvelles opérations ; les opérations existantes de ce type restent affichées.
12. La suppression d'une personne ou d'une machine affectée à une opération est refusée avec un message explicite.
13. L'enregistrement d'une opération modifiée entre-temps par un autre utilisateur est refusé, avec un message, et la frise se recharge.
14. Le tableau des ressources affiche une ligne par personne et par machine avec leurs opérations.
15. Chaque création, modification, archivage et suppression (planning et paramétrage) produit une entrée de journal.
16. Chaque critère est couvert par un test automatisé réellement exécuté.

## 7. Hors périmètre de cette version

- Lien ERP, gammes d'articles, modèles d'OF (SMALL, STANDARD, XL), module d'anomalies, indisponibilités : visibles sur la maquette, non demandés.
- Écran d'atelier (spécification séparée).

## 8. Décisions de l'utilisateur du 2026-12-21 (session 005)

Source de toutes les décisions de cette section : réponses de l'utilisateur du 2026-12-21, session 005 (transmises par la session principale). Elles complètent la section 3 sans la modifier.

### 8.1 Découpage en lots

| Lot | Contenu |
|---|---|
| A | Paramétrage : types d'opérations, personnes, machines. |
| B | Choix de la bibliothèque de frise par prototype comparatif, avec ADR. **Fait le 2026-12-21** : frise maison en Vue 3 (ADR 0009), avec trois conditions de l'utilisateur : glisser-déposer et empilement couverts par des tests ; frise et tableau des ressources défilant ensemble sur écran étroit ; fonctionnement au doigt sur tablette vérifié au lot D. |
| C | Frise en consultation : cinq semaines, navigation, filtre des OF terminés, ordre des lignes. |
| D | Édition sur la frise : dépôt d'un type, allongement, déplacement, suppression d'une opération. |
| E | Fenêtre de détail et affectations, tableau des ressources, repère de double affectation. |
| F | Modifications simultanées et recette complète. |

**Proposition (non validée)** : rattacher la gestion des OF (création, marquer terminé et rouvrir, suppression) au **lot C**, car la frise en consultation affiche des lignes d'OF et filtre les OF terminés ; sans OF, le lot C n'a rien à afficher. La suppression d'un OF supprimant ses opérations (critère 10, section 6), le test de cette cascade ne pourra être complet qu'au lot D.

### 8.2 Décisions générales (planning et paramétrage)

| # | Décision |
|---|---|
| G1 | Les trois rôles (super administrateur, administrateur, utilisateur) modifient le planning et le paramétrage (confirme E17). |
| G2 | P8 acceptée : le tableau des ressources est en consultation seule. |
| G3 | Réponse à la question 2 : règle stricte. Une ressource affectée à une opération ne se supprime pas, même si l'OF est terminé. |
| G4 | Réponse à la question 3 pour le planning : le journal du planning est une liste simple, réservée aux administrateurs, dans le même journal que le paramétrage et les connexions. |
| G5 | OF : la description est **facultative**. Numéro : 50 caractères au plus ; description : 255 caractères au plus. |
| G6 | Numéro d'OF : comparaison insensible à la casse et aux espaces de début et de fin (« OF-12 » et « of-12 » sont le même numéro, donc refusés comme doublon au titre de E2 quater). |
| G7 | Durée maximale d'une opération : **un an**. |
| G8 | Modifications simultanées : le refus de E14 octies s'applique aux **opérations et aux OF**. Pour le **paramétrage** (types, personnes, machines) et pour **l'ordre des lignes** (E2 quinquies), **le dernier enregistrement l'emporte**, sans refus. |
| G9 | Mise à jour des autres postes : actualisation automatique toutes les **60 secondes**. Cette actualisation ne prolonge pas la session : le délai d'inactivité de 2 heures continue de courir. |

### 8.3 Lot A — décisions

| # | Décision |
|---|---|
| A1 | Le lot A couvre le paramétrage : types d'opérations, personnes, machines. OF, frise, affectations et tableau des ressources relèvent des lots ultérieurs (8.1). |
| A2 | Journal du paramétrage (réponse à la question 3 pour le paramétrage) : même journal que les connexions (table `audit_logs` de la spécification 001), avec de nouveaux codes d'événement ; conservation 12 mois (C8 de 001) ; consultation par les administrateurs et super administrateurs dans la page Journal existante (P12 et R10 de 001), avec un **filtre par type d'événement**. |
| A3 | Types d'opérations : le nom est unique, **y compris face à un type archivé**. Un type archivé peut être **rétabli**. Un type jamais utilisé est **réellement supprimé** ; un type utilisé est archivé (E16). |
| A4 | Machines : le nom est unique. Personnes : les homonymes sont autorisés. |
| A5 | Les comparaisons d'unicité (A3, A4) sont insensibles à la casse et aux espaces de début et de fin. |
| A6 | Longueurs maximales : nom d'un type 50 caractères ; nom et prénom d'une personne 100 chacun ; nom d'une machine 100 ; descriptif d'une machine 255, facultatif. |
| A7 | Couleur : choisie dans la palette fermée de 8 couleurs (`docs/DESIGN_SYSTEM.md` § 7, E16 bis). **Plusieurs types peuvent partager la même couleur ; aucune limite au nombre de types actifs** (modification de l'utilisateur du 2026-12-21, qui remplace la règle d'unicité de couleur entre types actifs). |
| A8 | Modifications simultanées du paramétrage : le dernier enregistrement l'emporte (G8). *Remplace la consigne initiale de la session 005 qui appliquait E14 octies au paramétrage.* |
| A9 | Droits : tout utilisateur connecté, quel que soit son rôle, consulte et modifie le paramétrage (E17, G1). |

## 9. Lot A — cas particuliers restants

Questions ouvertes laissées par les décisions de la section 8. Les recommandations sont des **propositions de l'analyste, non validées**.

| # | Question | Proposition |
|---|---|---|
| QA1 | Rétablir un type archivé dont la couleur est désormais prise par un type actif. | Le rétablissement demande de choisir une couleur libre ; il est refusé, avec un message, tant qu'aucune couleur libre n'est choisie. |
| QA2 | Rétablir un type archivé alors que 8 types sont déjà actifs. | Refus avec un message expliquant qu'il faut d'abord archiver ou supprimer un type actif. |
| QA3 | Créer un type dont le nom est celui d'un type archivé. | Refus (A3) avec un message indiquant qu'un type archivé porte ce nom et peut être rétabli. |
| QA4 | Définition de « utilisé » pour un type : avant le lot D, aucune opération n'existe, donc tout type est « jamais utilisé » et sa suppression est réelle. | Accepter ce comportement : « utilisé » = référencé par au moins une opération, quel que soit l'état de l'OF. L'archivage n'est testable qu'à partir du lot D (critère A-12 reporté). |
| QA5 | Un type archivé peut-il être modifié (nom, couleur) ? Peut-il être supprimé définitivement ? | Modification du nom autorisée (unicité A3), couleur libre ; pas de suppression définitive tant qu'il est utilisé (cohérent avec E16). |
| QA6 | Modifier le nom ou la couleur d'un type utilisé change-t-il l'affichage des opérations existantes ? | Oui : les opérations affichent toujours le nom et la couleur actuels de leur type. À confirmer, car l'historique visuel change. |
| QA7 | Suppression d'une personne ou d'une machine avant l'existence des affectations (lot E). | Suppression réelle possible au lot A ; le refus de E14 septies et G3 est testé au lot E (critère A-22 reporté). |
| QA8 | Confirmation avant suppression ou archivage d'un élément du paramétrage (E2 sexies ne vise que les OF et opérations). | Demander une confirmation, comme pour les OF et opérations. |
| QA9 | Modification ou suppression d'un élément supprimé entre-temps par un autre utilisateur (« le dernier l'emporte » ne couvre pas ce cas). | Refus avec un message « cet élément n'existe plus », puis rechargement de la liste. |
| QA10 | Ordre d'affichage des listes. | Types : actifs par nom alphabétique, archivés à part ; personnes : par nom puis prénom ; machines : par nom. |
| QA11 | Champs obligatoires des personnes : nom **et** prénom ? | Les deux obligatoires (E14 ter). |
| QA12 | Caractères autorisés ; accents dans la comparaison d'unicité (« Perçage » / « Percage ») ; espaces retirés à l'enregistrement ; longueur comptée en caractères. | Tout caractère imprimable, sur une seule ligne, sans caractère de contrôle ; espaces de début et de fin retirés à l'enregistrement ; longueur comptée en caractères après ce retrait ; accents **distingués** dans la comparaison. |
| QA13 | Contenu d'une entrée de journal : anciennes et nouvelles valeurs ? | Auteur, date et heure, code d'événement, élément concerné (identifiant et libellé), et pour une modification les anciennes et nouvelles valeurs des champs modifiés. |
| QA14 | Une tentative refusée (validation, unicité, couleur) est-elle journalisée ? | Non : seules les modifications effectivement enregistrées le sont. |
| QA15 | Données personnelles des ressources humaines (nom, prénom de salariés sans compte) : base légale, information des salariés, durée de conservation après suppression, notamment dans le journal. | Suppression réelle en base ; le journal garde nom et prénom au plus 12 mois (C8), puis purge. Faire valider par l'utilisateur, qui pourrait devoir l'inscrire au registre des traitements (hors périmètre de l'analyste). |
| QA16 | Homonymes : comment les distinguer lors des affectations (lot E) ? | À traiter au lot E ; aucune donnée supplémentaire au lot A (C9 de 001 limite déjà les données des comptes ; même esprit ici). |
| QA17 | L'actualisation automatique de 60 secondes (G9) s'applique-t-elle aux pages du paramétrage ? | Non : elle vise la frise et le tableau des ressources (lots C et E). |

## 9 bis. Lot A — réponses de l'utilisateur (2026-12-21, session 005)

| # | Réponse |
|---|---|
| QA1, QA2 | Sans objet : la limite de 8 types actifs et l'unicité de couleur sont retirées (A7 modifiée). |
| QA3 à QA11 | Propositions acceptées. |
| QA12 | Acceptée, **sauf la comparaison des accents** : la comparaison d'unicité ignore les accents, comme la collation de la base (« Perçage » et « Percage » sont un doublon). Elle ignore aussi la casse et les espaces de début et de fin. |
| QA13, QA14 | Propositions acceptées. |
| QA15 | Acceptée : suppression réelle en base ; nom et prénom conservés au plus 12 mois dans le journal, puis purgés. |
| QA16, QA17 | Propositions acceptées. |

Décisions après la revue et le contrôle de sécurité du lot A (2026-12-21, session 005) :

- **AS1** — Protection technique : au plus **60 écritures par minute et par utilisateur** sur le paramétrage (création, modification, archivage, rétablissement, suppression) ; les consultations ne sont pas limitées.
- **AS2** — Droit à l'effacement : les noms et prénoms des personnes restent au plus 12 mois dans le journal (QA15) ; aucun outil d'effacement anticipé n'est prévu. Documenté dans `docs/SECURITY.md` ; l'utilisateur le reporte au registre des traitements.
- **AS3** — Dans la page Journal, les valeurs brutes des métadonnées (y compris celles de l'authentification) sont affichées en français.

Ajout aux critères : **A-6** et **A-18** s'appliquent aussi aux variantes accentuées (exemple : « Percage » refusé face à « Perçage »).

## 10. Lot A — critères d'acceptation

Statut : **validés par l'utilisateur le 2026-12-21** (session 005), avec les adaptations de A-7, A-8 et A-11 et la comparaison d'unicité insensible aux accents (section 9 bis).

### Accès

- **A-1** (A9) — Un visiteur non connecté, ou connecté sans double authentification confirmée, qui demande une page ou envoie une requête du paramétrage est renvoyé vers la connexion (ou l'activation du TOTP) ; aucune donnée n'est créée, modifiée ni supprimée.
- **A-2** (A9, G1) — Un utilisateur connecté de chacun des trois rôles peut consulter, créer, modifier et supprimer un type d'opération, une personne et une machine.

### Types d'opérations

- **A-3** (E15, E16 bis) — Un type se crée avec un nom et une couleur de la palette du design system ; il apparaît dans la liste des types actifs.
- **A-4** (A6) — Un nom vide ou de plus de 50 caractères est refusé avec un message ; un nom de 50 caractères est accepté.
- **A-5** (E16 bis) — Une couleur absente ou hors des 8 couleurs de la palette est refusée avec un message.
- **A-6** (A3, A5) — À la création comme à la modification, un nom identique à celui d'un autre type, actif ou archivé, à la casse et aux espaces de début et de fin près, est refusé avec un message (exemple : « usinage » et «  Usinage  » face à « Usinage »).
- **A-7** (A7) — Deux types, actifs ou archivés, peuvent porter la même couleur de la palette ; la création et la modification sont acceptées.
- **A-8** (A7) — Il n'y a pas de limite au nombre de types actifs : un neuvième type actif (et au-delà) peut être créé.
- **A-9** (E15) — Le nom et la couleur d'un type se modifient et la modification est enregistrée.
- **A-10** (A3) — La suppression d'un type jamais utilisé le supprime réellement : il n'apparaît ni parmi les actifs ni parmi les archivés, et son nom peut être réutilisé.
- **A-11** (A3) — Un type archivé (créé dans l'état archivé par les données de test) peut être rétabli : il redevient actif et proposable. Le rétablissement réussit même si sa couleur est portée par un type actif (QA1 et QA2 sans objet).
- **A-12** (E16, A3) — La suppression d'un type utilisé par au moins une opération l'archive : il disparaît des types actifs et reste listé comme archivé. **Reporté au lot D** (les opérations n'existent pas au lot A, QA4).

### Personnes

- **A-13** (E14 ter, A6) — Une personne se crée avec un nom et un prénom ; un nom ou un prénom de plus de 100 caractères est refusé avec un message ; 100 caractères sont acceptés. Caractère obligatoire de chaque champ : selon QA11.
- **A-14** (A4) — Deux personnes de même nom et même prénom peuvent coexister.
- **A-15** (E11) — Le nom et le prénom d'une personne se modifient et la modification est enregistrée.
- **A-16** (E14 septies) — Une personne affectée à aucune opération est réellement supprimée.

### Machines

- **A-17** (E14 ter, A6) — Une machine se crée avec un nom et, facultativement, un descriptif ; un nom vide ou de plus de 100 caractères, ou un descriptif de plus de 255 caractères, est refusé avec un message ; un descriptif vide est accepté.
- **A-18** (A4, A5) — À la création comme à la modification, un nom de machine identique à celui d'une autre machine, à la casse et aux espaces de début et de fin près, est refusé avec un message.
- **A-19** (E11) — Le nom et le descriptif d'une machine se modifient et la modification est enregistrée.
- **A-20** (E14 septies) — Une machine affectée à aucune opération est réellement supprimée.

### Modifications simultanées

- **A-21** (A8, G8) — Deux utilisateurs ouvrent la même fiche (type, personne ou machine) ; le premier enregistre, puis le second : les deux enregistrements sont acceptés et la fiche porte les valeurs du second. Les règles d'unicité et de couleur restent contrôlées au moment de chaque enregistrement. Cas d'un élément supprimé entre-temps : selon QA9.

### Ressource affectée

- **A-22** (E14 septies, G3) — La suppression d'une personne ou d'une machine affectée à au moins une opération, y compris d'un OF terminé, est refusée avec un message explicite. **Reporté au lot E** (les affectations n'existent pas au lot A, QA7).

### Journal

- **A-23** (E16 ter, A2) — Chaque création, modification, archivage, rétablissement et suppression d'un type, d'une personne ou d'une machine produit une entrée dans le journal existant, avec son code d'événement propre, l'auteur et la date et l'heure. Contenu détaillé : selon QA13 et QA14.
- **A-24** (A2) — Dans la page Journal, un administrateur et un super administrateur voient les entrées du paramétrage ; le filtre par type d'événement n'affiche que les entrées du type choisi. Un utilisateur n'accède pas à la page Journal.
- **A-25** (A2, C8 de 001) — Les entrées du paramétrage de plus de 12 mois sont supprimées par la tâche planifiée existante ; les plus récentes sont conservées.

### Langue

- **A-26** (C11 de 001) — Les pages, libellés, messages de validation et d'erreur du paramétrage, ainsi que les libellés des nouveaux événements dans la page Journal, sont en français.

### Couverture

- **A-27** — Chaque critère non reporté est couvert par un test automatisé réellement exécuté ; les critères reportés (A-12, A-22) sont inscrits dans les critères des lots D et E.
