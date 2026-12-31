# 002 — Planification des ordres de fabrication

- Statut : **validée par lots**. Exigences des sections 2 et 3 acquises ; lots A et C validés (sections 8 à 13) ; lots D et E rédigés le 2026-12-21 (session 007, sections 14 et 15) sur consigne de l'utilisateur, **choix par défaut à valider en fin de lot** ; lot F à instruire ; la question 1 de la section 4 bis (écran d'atelier) reste ouverte, renvoyée à une spécification 004. Mise à jour : 2026-12-21, session 006.
- Révision du 2026-12-22 (demande de l'utilisateur) : la date de livraison, retirée par E1, est **réintroduite**, un champ client est ajouté et les OF peuvent être importés d'un export Altior ; E1, E2 et G5 révisées ci-dessous. Détail : `003-import-altior.md`.
- Révision du 2026-12-23 (demande de l'utilisateur) : les ressources humaines sont **liées aux comptes** ; E14 bis révisée, détail en section 19 et ADR 0014. Après recette : prévention et fusion des doublons (LR8 révisée, LR9, LR10) ; suppression d'un compte (LR11).
- Révision du 2026-12-30 (demande de l'utilisateur) : **catégories et entrées RH** sans OF (congés, absence, formation), section 21 et ADR 0018 ; G2, E-5 et LP5 révisés.
- Mise à jour du 2026-12-21 (session 005) : P8 acceptée, questions 2 et 3 de la section 4 bis tranchées, découpage en lots et décisions consignés en section 8.
- Statut du **lot A (paramétrage)** : **validé** par l'utilisateur le 2026-12-21 (session 005) — décisions (section 8), cas particuliers (section 9, réponses en section 9 bis) et critères A-1 à A-27 (section 10, adaptés). Gestion des OF rattachée au lot C (accepté).
- Statut du **lot C (frise en consultation, gestion des OF, recherche)** : **validé** par l'utilisateur le 2026-12-21 (session 006) — décisions LC1 à LC13 (section 11), cas particuliers QC1 à QC43 (section 12, réponses en section 12 bis) et critères C-1 à C-51 (section 13) ; ajouts du 2026-12-21 après la première présentation de la frise : LC14 et critères C-52 à C-58 (choix par défaut à valider en fin de lot), puis LC15 (page d'arrivée : la frise) et critère C-59 ; critères C-1 à C-59. Aucune question du lot C ne reste ouverte.
- Date : 2026-12-21
- Sources : `000-apercu-du-besoin.md`, maquette `sources/2026-12-21-planning-of-01.png`, réponses de l'utilisateur du 2026-12-21 dans la conversation de cadrage.
- Remplace les hypothèses H1, H3 et H4 de l'aperçu du besoin pour les points traités ici.

## 1. Objectif

Planifier des ordres de fabrication (OF) sur une frise, en y plaçant des opérations auxquelles on affecte des personnes et des machines.

## 2. Vocabulaire

| Terme | Définition |
|---|---|
| OF | Ordre de fabrication. Décrit par un numéro, une description, un client et une date de livraison (E1 révisée). Peut être marqué terminé. |
| Type d'opération | Catégorie d'opération gérée dans le paramétrage (exemples de la maquette : usinage, montage, pliage). |
| Opération | Occurrence d'un type d'opération, placée sur un OF, avec un début et une durée. |
| Ressource humaine | Personne pouvant être affectée à une opération. Décrite par un nom et un prénom. Liée à un compte, ou saisie à la main (E14 bis révisée). |
| Entrée RH | Période sans OF posée sur une personne, dans une catégorie RH (congés, absence, formation ; section 21). |
| Machine | Équipement pouvant être affecté à une opération. Décrit par un nom et un descriptif libre facultatif. |
| Demi-journée | Plus petite unité de temps de la planification. |

## 3. Exigences validées par l'utilisateur

### OF

- **E1** *(révisée le 2026-12-22)* — Un OF est décrit par un numéro, une description, un client et une date de livraison (« délai »). Pas d'article. *Version d'origine : ni article ni date de livraison, retirés explicitement par l'utilisateur.*
- **E2** *(révisée le 2026-12-22)* — Les OF sont ajoutés manuellement dans l'application, ou importés d'un fichier Excel exporté d'Altior (spécification 003). Aucune liaison directe avec l'ERP. *Version d'origine : saisie manuelle seulement.*

- **E2 bis** — Un OF terminé est masqué de la frise. Un filtre « OF terminés » permet de le revoir, et tout utilisateur peut le rouvrir (P2 validée). **Révisé le 2026-12-24** (demande de l'utilisateur) : ce filtre est une bascule. Coché, seuls les OF terminés et leurs opérations sont affichés, dans la liste, la frise et le tableau des ressources ; décoché, seuls les OF en cours.
- **E2 ter** — Le numéro d'OF est saisi librement par l'utilisateur ; l'application ne l'attribue pas.

- **E2 quater** — Deux OF ne peuvent pas porter le même numéro (P9 validée).
- **E2 quinquies** — Les lignes d'OF sont triées par numéro et peuvent être réordonnées à la main. L'ordre manuel est commun à tous les utilisateurs ; un bouton rétablit le tri par numéro.
- **E2 sexies** — Tout utilisateur peut supprimer un OF ou une opération, après confirmation (P3 validée).

### Temps

- **E3** — L'unité de temps est la demi-journée.
- **E4** — Une opération dure d'une demi-journée à plusieurs semaines, par pas d'une demi-journée.
- **E5** — Le samedi et le dimanche sont planifiables.
- **E6** — La frise affiche un jour, une semaine ou un mois, au choix (demande du client, 2026-12-22, section 17 ; auparavant quatre, puis à l'origine cinq semaines glissantes), avec navigation vers les périodes précédentes et suivantes.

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

- **E14 bis** (révisée le 2026-12-23) — Les ressources humaines forment une liste à part. Tout compte administrateur ou utilisateur y a une personne liée, créée avec lui ; un super administrateur n'en a pas. Une personne peut toujours être saisie à la main et planifiée sans avoir de compte. Détail : section 19.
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
- **E16 bis** — Chaque type d'opération choisit sa couleur dans la palette fermée du design system (P6 validée). **Révisé le 2026-12-24** (demande de l'utilisateur, ADR 0016) : 20 teintes prédéfinies, ou une couleur personnalisée quelconque ; texte des barres noir ou blanc, calculé pour rester lisible.
- **E16 ter** — Les modifications du planning et du paramétrage sont journalisées : qui, quoi, quand (P7 validée).
- **E17** — Tous les utilisateurs peuvent modifier le paramétrage (types d'opérations, machines, personnes).

## 4. Proposition de l'architecte

| # | Proposition | Motif |
|---|---|---|
| P8 | Le tableau des ressources est en consultation seule : les affectations se modifient depuis la fenêtre de détail de l'opération (E13). **Acceptée par l'utilisateur le 2026-12-21 (session 005), voir G2.** | Un seul endroit pour modifier, donc un seul comportement à apprendre et à tester. |

## 4 bis. Questions

1. **Écran d'atelier** : affichage permanent en lecture seule, à spécifier à part (spécification 004). *Toujours ouverte.*
2. **Personne ou machine supprimable** : une ressource affectée uniquement à des opérations d'OF terminés bloque-t-elle encore sa suppression ? *Tranchée le 2026-12-21 (session 005), voir G3 : oui, règle stricte.*
3. **Détail du journal** (E16 ter) : simple liste consultable par les administrateurs, comme le journal des connexions ? *Tranchée le 2026-12-21 (session 005) : oui, pour le paramétrage (A2) comme pour le planning (G4).*

## 5. Conséquences déjà identifiées

- *(Révisée le 2026-12-22)* La date de livraison existe de nouveau (E1), mais aucune alerte sur un OF planifié trop tard n'est demandée à ce jour (003, section 6).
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
7. La frise affiche un jour, une semaine ou un mois (révisé le 2026-12-22, section 17) et permet de naviguer vers les périodes précédentes et suivantes.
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
| C | Frise en consultation : cinq semaines (vues jour, semaine et mois depuis le 2026-12-22, section 17), navigation, filtre des OF terminés, ordre des lignes. Complété le 2026-12-21 (session 006) : gestion des OF depuis la frise, table des opérations et affichage des opérations existantes avec empilement, actualisation de 60 secondes, refus d'un OF modifié entre-temps, barre de recherche. **Voir section 11** (décisions LC1 à LC13). **Validé le 2026-12-21 (session 006).** |
| D | Édition sur la frise : dépôt d'un type, allongement, déplacement, suppression d'une opération. |
| E | Fenêtre de détail et affectations, tableau des ressources, repère de double affectation. |
| F | Modifications simultanées et recette complète. |

**Proposition (non validée)** : rattacher la gestion des OF (création, marquer terminé et rouvrir, suppression) au **lot C**, car la frise en consultation affiche des lignes d'OF et filtre les OF terminés ; sans OF, le lot C n'a rien à afficher. La suppression d'un OF supprimant ses opérations (critère 10, section 6), le test de cette cascade ne pourra être complet qu'au lot D. **Acceptée le 2026-12-21 (session 006), voir LC1.** *Note du 2026-12-21 (session 006) : la table des opérations étant créée au lot C (LC2), la cascade devient testable dès le lot C (critère C-17).*

### 8.2 Décisions générales (planning et paramétrage)

| # | Décision |
|---|---|
| G1 | Les trois rôles (super administrateur, administrateur, utilisateur) modifient le planning et le paramétrage (confirme E17). |
| G2 | P8 acceptée : le tableau des ressources est en consultation seule. **Révisée le 2026-12-30** : consultation seule pour les opérations ; les entrées RH s'y créent et s'y modifient (LK3). |
| G3 | Réponse à la question 2 : règle stricte. Une ressource affectée à une opération ne se supprime pas, même si l'OF est terminé. |
| G4 | Réponse à la question 3 pour le planning : le journal du planning est une liste simple, réservée aux administrateurs, dans le même journal que le paramétrage et les connexions. |
| G5 | OF : la description est **facultative**. Numéro : 50 caractères au plus ; description : 255 caractères au plus. *Complétée le 2026-12-22 : client et date de livraison, voir spécification 003.* |
| G6 | Numéro d'OF : comparaison insensible à la casse et aux espaces de début et de fin (« OF-12 » et « of-12 » sont le même numéro, donc refusés comme doublon au titre de E2 quater). |
| G7 | Durée maximale d'une opération : **un an**. |
| G8 | Modifications simultanées : le refus de E14 octies s'applique aux **opérations et aux OF**. Pour le **paramétrage** (types, personnes, machines) et pour **l'ordre des lignes** (E2 quinquies), **le dernier enregistrement l'emporte**, sans refus. |
| G9 | Mise à jour des autres postes : actualisation automatique toutes les **60 secondes**. Cette actualisation ne prolonge pas la session : le délai d'inactivité de 2 heures continue de courir. |

*Note du 2026-12-21 (session 006) sur G9 : alignée sur la réponse à QC28 (section 12 bis). L'actualisation ne prolonge pas la session ; le délai d'inactivité de 2 heures vaut sans « Rester connecté » ; avec « Rester connecté », la session dure 30 jours (P7 bis de 001).*

### 8.3 Lot A — décisions

| # | Décision |
|---|---|
| A1 | Le lot A couvre le paramétrage : types d'opérations, personnes, machines. OF, frise, affectations et tableau des ressources relèvent des lots ultérieurs (8.1). |
| A2 | Journal du paramétrage (réponse à la question 3 pour le paramétrage) : même journal que les connexions (table `audit_logs` de la spécification 001), avec de nouveaux codes d'événement ; conservation 12 mois (C8 de 001) ; consultation par les administrateurs et super administrateurs dans la page Journal existante (P12 et R10 de 001), avec un **filtre par type d'événement**. |
| A3 | Types d'opérations : le nom est unique, **y compris face à un type archivé**. Un type archivé peut être **rétabli**. Un type jamais utilisé est **réellement supprimé** ; un type utilisé est archivé (E16). |
| A4 | Machines : le nom est unique. Personnes : les homonymes sont autorisés. |
| A5 | Les comparaisons d'unicité (A3, A4) sont insensibles à la casse et aux espaces de début et de fin. |
| A6 | Longueurs maximales : nom d'un type 50 caractères ; nom et prénom d'une personne 100 chacun ; nom d'une machine 100 ; descriptif d'une machine 255, facultatif. |
| A7 | Couleur : choisie dans la palette fermée de 8 couleurs (`docs/DESIGN_SYSTEM.md` § 7, E16 bis). **Plusieurs types peuvent partager la même couleur ; aucune limite au nombre de types actifs** (modification de l'utilisateur du 2026-12-21, qui remplace la règle d'unicité de couleur entre types actifs). Révisé le 2026-12-24 : palette de 20 teintes et couleur personnalisée ; le partage d'une couleur reste permis. |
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
| QA15 | Acceptée : suppression réelle en base ; nom et prénom conservés au plus 12 mois dans le journal, puis purgés. **Modifiée le 2026-12-22 (demande de l'utilisateur)** : le journal ne reçoit plus aucun nom de personne ; une personne du paramétrage y est désignée par son numéro (« Personne n° 12 »), et une modification par la seule liste des champs modifiés. |
| QA16, QA17 | Propositions acceptées. |

Décisions après la revue et le contrôle de sécurité du lot A (2026-12-21, session 005) :

- **AS1** — Protection technique : au plus **60 écritures par minute et par utilisateur** sur le paramétrage (création, modification, archivage, rétablissement, suppression) ; les consultations ne sont pas limitées.
- **AS2** (caduque pour les entrées écrites depuis le 2026-12-22, voir QA15) — Droit à l'effacement : les noms et prénoms des personnes restent au plus 12 mois dans le journal (QA15) ; aucun outil d'effacement anticipé n'est prévu. Documenté dans `docs/SECURITY.md` ; l'utilisateur le reporte au registre des traitements.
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
- **A-5** (E16 bis) — Une couleur absente ou hors des 8 couleurs de la palette est refusée avec un message. Révisé le 2026-12-24 : sont acceptées les 20 teintes et tout code hexadécimal à 6 chiffres, avec ou sans « # », en majuscules ou minuscules ; une couleur absente ou un autre format (« #ABC ») est refusé avec un message, la saisie étant conservée.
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

## 11. Lot C — décisions de périmètre

Source de toutes les décisions de cette section : réponses de l'utilisateur du 2026-12-21, session 006 (transmises par la session principale). Le préfixe LC évite la confusion avec les cas particuliers C1 à C11 de la spécification 001.

| # | Décision |
|---|---|
| LC1 | La gestion des OF est rattachée au lot C (proposition de 8.1 acceptée) : création, modification du numéro et de la description, marquer terminé, rouvrir, suppression. |
| LC2 | Le lot C crée la table des opérations et **affiche** les opérations existantes sur la frise, avec l'empilement des chevauchements (E9 ; condition 1 de l'ADR 0009). Aucun écran de création ni d'édition d'opération avant le lot D. Pour la recette, les opérations proviennent de données de démonstration. |
| LC3 | Les OF se gèrent **depuis la frise** : un bouton « Nouvel OF » et des actions sur la ligne d'un OF, dans une fenêtre, sans quitter la frise. Pas de page de liste des OF séparée. |
| LC4 | Ordre manuel des lignes (E2 quinquies) : glisser la ligne à la souris **et** boutons « monter » / « descendre » utilisables au clavier et sur tablette. |
| LC5 | L'actualisation automatique toutes les 60 secondes (G9) entre dans le lot C. |
| LC6 | Le refus d'un OF modifié entre-temps par un autre utilisateur (G8, E14 octies appliqué aux OF) entre dans le lot C. L'ordre des lignes reste régi par « le dernier enregistrement l'emporte » (G8). Le lot F garde la recette d'ensemble des modifications simultanées. |
| LC7 | **Barre de recherche** au-dessus de la frise (ajout de l'utilisateur, 2026-12-21, session 006). Elle filtre les lignes d'OF sur le numéro et la description, au fil de la saisie, sans tenir compte de la casse ni des accents. Elle se combine avec le filtre « Afficher les OF terminés ». Elle ne modifie pas l'ordre des lignes ; pendant qu'une recherche est active, le réordonnancement manuel (glisser, monter, descendre) est désactivé. Un bouton efface la recherche ; si rien ne correspond, un message l'indique. Précisions : QC35 à QC43 (réponses en section 12 bis). *Révisée le 2026-12-22 : la recherche porte aussi sur le client (003-Q5) ; vaut pour QC35, QC36, QC43 et C-44.* |
| LC8 | Refus concurrent d'une action sans saisie (passage à terminé, réouverture, suppression d'un OF modifié entre-temps) : message, rechargement de l'OF ; l'utilisateur relance lui-même l'action s'il le souhaite. Aucune relance automatique. |
| LC9 | Après un refus concurrent, tant que la fenêtre de saisie conservée (QC25) reste ouverte, l'actualisation automatique reste différée (comme QC27). |
| LC10 | Place d'un OF modifié : seul un changement de numéro **au sens de G6** envoie l'OF en fin de liste (QC16). Un numéro modifié seulement en casse ou en espaces de début et de fin (même numéro au sens de G6), ou une modification de la seule description, ne déplace pas l'OF. |
| LC11 | Limites d'écritures : **trois compteurs indépendants par utilisateur** — paramétrage 60 par minute (AS1), OF 60 par minute, déplacements de lignes 300 par minute (QC32). |
| LC12 | Données de démonstration : elles **ne peuvent pas être chargées en production** ; l'interdiction est assurée par l'application elle-même, pas seulement par une consigne. |
| LC13 | Largeur de référence de la tablette : **1024 px de large, en paysage** (QC34, C-40). |
| LC15 | **La page d'accueil est supprimée ; la planification devient la page d'arrivée** (décision de l'utilisateur, 2026-12-21, session 006 ; remplace la réponse à QC33 sur la page d'accueil). Après la connexion, et après l'activation de la double authentification, l'utilisateur est dirigé vers la frise. L'entrée « Accueil » disparaît du menu ; le logo mène à la frise. L'adresse racine `/` renvoie un utilisateur connecté vers la frise ; un visiteur non connecté est renvoyé vers la connexion. Une page protégée demandée avant la connexion reste la destination après la connexion : seule la destination par défaut change. Choix par défaut à valider : l'adresse de la frise reste `/planning` (convention du projet : adresses en anglais), l'utilisateur ayant écrit « /planification ». Critère : C-59. |

### 11.1 Exigences existantes couvertes par le lot C

Rappel, sans règle nouvelle : E1, E2, E2 bis, E2 ter, E2 quater, E2 quinquies, E2 sexies (pour les OF), E3, E5, E6, E9 (affichage seulement), E16 ter (pour les OF ; l'ordre des lignes n'est pas journalisé, réponse à QC31), G1, G4, G5, G6, G8, G9 ; A2, C8, C11, P12 et R10 de la spécification 001.

### 11.2 Conséquences relevées par l'analyste

- La table des opérations existant dès le lot C (LC2), une opération de démonstration peut référencer un type d'opération. La suppression d'un type **utilisé**, qui doit l'archiver (E16, A3), devient donc possible dès le lot C, alors que QA4 et le report de A-12 au lot D supposaient qu'aucune opération n'existe avant le lot D. Voir QC30.
- La cascade de suppression d'un OF vers ses opérations (critère 10 de la section 6) devient testable dès le lot C (C-17), contrairement à la note de 8.1.
- La condition 3 de l'ADR 0009 (fonctionnement au doigt vérifié au lot D) vise le glisser ; les boutons « monter / descendre » de LC4 sont livrés et vérifiés au lot C.
- La condition 2 de l'ADR 0009 (frise et tableau des ressources défilant ensemble) ne s'applique qu'à partir du lot E, le tableau des ressources n'existant pas au lot C.

## 12. Lot C — cas particuliers

Questions laissées par les sources et les décisions de la section 11, **toutes tranchées par l'utilisateur le 2026-12-21 (session 006) : réponses en section 12 bis**, qui prévaut sur les propositions ci-dessous. Les propositions sont conservées telles qu'elles ont été soumises (« propositions de l'analyste, non validées » au moment de leur rédaction). Un comportement du prototype P2 (ADR 0009) n'est pas une règle : lorsqu'il est cité, c'est à titre d'information.

### Temps et navigation

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC1 | *(Remplacé le 2026-12-22 par les vues de la section 17.)* Début de la fenêtre de cinq semaines à l'ouverture de la frise (E6 ne le fixe pas). | Lundi de la semaine en cours ; la fenêtre couvre cinq semaines complètes du lundi au dimanche (35 jours, 70 demi-journées). C'est le comportement du prototype. Alternative : commencer une semaine plus tôt pour voir le passé récent. |
| QC2 | *(Remplacé le 2026-12-22 : pas de la vue active, section 17.)* Pas de la navigation : une semaine ou cinq ? Retour à la date du jour ? (E6 ne fixe pas le pas ; l'ADR 0009 écrit « navigation par semaine ».) | Une semaine par clic (« Semaine précédente », « Semaine suivante ») ; un bouton « Aujourd'hui » revient à la fenêtre de QC1. |
| QC3 | La navigation est-elle bornée dans le passé ou le futur ? | Aucune borne. |
| QC4 | La position de navigation et le filtre « Afficher les OF terminés » sont-ils propres à chaque utilisateur ? Sont-ils mémorisés d'une visite à l'autre ? | Propres à chaque utilisateur et non mémorisés : à chaque ouverture, fenêtre de QC1 et filtre désactivé. Ils sont conservés pendant les actualisations (QC27). |
| QC5 | Définition d'une demi-journée et effet du fuseau horaire (A2 de 001 : stockage UTC, affichage Europe/Paris) et des changements d'heure. | Une demi-journée est désignée par une date du calendrier et un créneau (matin ou après-midi), sans heure de début ni de fin ; aucune conversion de fuseau ne s'y applique et chaque jour compte deux demi-journées, y compris les jours de changement d'heure. La date du jour (« aujourd'hui », QC1, QC6) s'apprécie à l'heure de Paris. |
| QC6 | Faut-il un repère du jour courant ? De la demi-journée courante ? | Mettre en évidence la colonne du jour courant ; pas de repère de demi-journée, ce qui évite de fixer une heure de bascule entre matin et après-midi. Le prototype n'a aucun repère. |
| QC7 | Contenu de l'échelle de temps (la maquette montre le numéro de semaine, les jours et les cases par demi-journée). | Numéro de semaine ISO, jour abrégé et date, puis « M » / « A » ; samedi et dimanche distingués visuellement tout en restant planifiables (E5) ; période affichée écrite en toutes lettres (exemple : « du 21 déc. 2026 au 24 janv. 2027 »). |

### Opérations affichées

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC8 | Contenu d'une barre d'opération au lot C ; effet d'un clic ou de la touche Entrée sur une barre. | Nom et couleur **actuels** du type (QA6) ; texte accessible et info-bulle : type, numéro d'OF, période. Aucun effet au clic ni au clavier au lot C (la fenêtre de détail relève du lot E). Personnes et machines visibles sur la maquette : lot E. |
| QC9 | Règle d'empilement des opérations qui se chevauchent (E9) : ordre des pistes ; calcul sur la fenêtre affichée ou sur toute la durée des opérations. | Dans une ligne, l'opération qui commence le plus tôt prend la première piste libre en partant du haut ; à début égal, la plus longue d'abord ; une opération qui commence à la demi-journée où une autre se termine peut reprendre sa piste ; la hauteur de la ligne suit le nombre de pistes. Calcul sur la seule fenêtre affichée, comme le prototype : la piste d'une opération peut donc changer en naviguant. |
| QC10 | Affichage d'une opération qui déborde de la fenêtre, d'un côté ou des deux. | Affichée sur sa partie visible, avec un repère au bord indiquant qu'elle continue ; ses dates réelles figurent dans le texte accessible et l'info-bulle. |
| QC11 | Un OF sans opération est-il affiché ? | Oui, comme une ligne vide. |
| QC12 | Données de démonstration (LC2) : où sont-elles chargées et que contiennent-elles ? La recette utilisateur a-t-elle lieu en local ou sur un environnement OVH ? | Jeu fictif chargé seulement en local et en recette, **jamais en production**. Contenu minimal : OF terminés et non terminés, OF sans opération, chevauchements sur au moins trois niveaux, opérations débordant à gauche, à droite et des deux côtés de la fenêtre, numéros « OF-2 » et « OF-10 ». Lieu de la recette : à préciser par l'utilisateur. |

### OF

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC13 | Caractères autorisés et comparaison des accents pour le numéro et la description d'un OF (G6 ne cite que la casse et les espaces ; QA12 et sa réponse ne visent que le paramétrage). | Mêmes règles que le paramétrage : une seule ligne, caractères imprimables, sans caractère de contrôle, espaces de début et de fin retirés, longueur comptée après ce retrait ; comparaison d'unicité insensible aussi aux accents (« OF-É1 » et « OF-E1 » sont un doublon). |
| QC14 | Contenu de la fenêtre « Nouvel OF » et suite donnée à la création. | Numéro (obligatoire) et description (facultative, G5) ; après création, la fenêtre se ferme, un message confirme la création et la frise montre la ligne du nouvel OF. |
| QC15 | Place d'un OF nouvellement créé dans l'ordre manuel (E2 quinquies). | Si l'ordre n'a pas été modifié à la main depuis le dernier « Rétablir le tri par numéro » (ou jamais), l'OF prend sa place par numéro ; sinon il est ajouté en fin de liste. Alternatives plus simples : toujours en fin de liste, ou toujours inséré à sa place par numéro. |
| QC16 | Un OF dont le numéro est modifié change-t-il de place ? | Même logique que QC15 : place par numéro si l'ordre n'a pas été modifié à la main, place inchangée sinon. |
| QC17 | Tri par numéro : alphanumérique (« OF-10 » avant « OF-2 ») ou naturel (« OF-2 » avant « OF-10 ») ? | Tri naturel, insensible à la casse et aux accents (cohérent avec G6 et QC13). Le prototype applique un tri alphanumérique. |
| QC18 | Un OF terminé peut-il être modifié ou supprimé sans être rouvert ? Le passage à terminé demande-t-il une confirmation ? | Oui, depuis sa ligne affichée avec le filtre ; son numéro reste réservé (E2 quater vise tous les OF). Pas de confirmation pour marquer terminé, action réversible (E2 bis). Un OF peut être marqué terminé même s'il porte des opérations futures. |
| QC19 | Opérations et place d'un OF terminé ; affichage avec le filtre ; réouverture. | Les opérations sont conservées, masquées avec l'OF et réaffichées avec lui (filtre ou réouverture). L'OF garde sa place dans l'ordre et la retrouve à la réouverture. Avec le filtre, il s'affiche à sa place, distingué visuellement (mention « Terminé »). |
| QC20 | Contenu de la confirmation de suppression d'un OF qui a des opérations (E2 sexies). | La confirmation rappelle le numéro de l'OF, le nombre d'opérations supprimées avec lui et le caractère définitif de la suppression (section 5). |

### Ordre des lignes

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC21 | Effet des boutons « monter / descendre » (LC4) aux extrémités et vis-à-vis des OF terminés masqués. | Un cran vers le haut ou le bas parmi les lignes affichées (les OF masqués sont ignorés) ; bouton désactivé en première ou dernière position ; le focus reste sur la ligne déplacée. |
| QC22 | « Rétablir le tri par numéro » demande-t-il une confirmation ? S'applique-t-il aux OF terminés ? | Confirmation demandée, car l'action efface pour tous l'ordre manuel commun ; elle s'applique à tous les OF, terminés compris. |
| QC23 | Portée de « le dernier enregistrement l'emporte » (G8) pour l'ordre : un déplacement remplace-t-il l'ordre complet ou ne déplace-t-il qu'un OF ? | Chaque action ne déplace qu'un OF, par rapport à ses voisins dans l'ordre enregistré au moment de l'action : un déplacement fait entre-temps par un autre utilisateur est conservé pour les autres OF. Alternative : l'ordre complet du dernier remplace l'ordre enregistré, ce qui peut annuler sans avertissement le déplacement d'un autre. |
| QC24 | Volume : combien d'OF non terminés et d'opérations à afficher simultanément ? Pagination, recherche ? | Pas de pagination ni de recherche (non demandées) : tous les OF non terminés sur une seule frise, défilement vertical, échelle de temps toujours visible. Ordre de grandeur à fournir par l'utilisateur pour fixer un critère de temps d'affichage. |

### Modifications simultanées et actualisation

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC25 | Que signifie « modifié entre-temps » pour un OF (G8) et quelles actions sont refusées ? Que devient la saisie refusée ? | Refus si, depuis l'affichage, un autre utilisateur a modifié le numéro ou la description, ou a marqué l'OF terminé ou rouvert. Le déplacement de l'OF dans l'ordre (G8) et les changements de ses opérations ne comptent pas. Le refus vise la modification, le passage à terminé, la réouverture et la suppression : message, fermeture de la fenêtre, rechargement de la frise (E14 octies). La saisie refusée est perdue. |
| QC26 | Action sur un OF supprimé entre-temps par un autre utilisateur (enregistrement, terminé, rouvrir, suppression, déplacement). | Refus avec le message « cet OF n'existe plus », puis rechargement de la frise (même esprit que QA9). |
| QC27 | Actualisation de 60 secondes pendant qu'une fenêtre est ouverte ou qu'un glisser de ligne est en cours ; affichage de son état. | Actualisation différée tant qu'une fenêtre (création, modification, confirmation) est ouverte ou qu'un glisser est en cours, puis appliquée à la fermeture ou au relâchement ; elle conserve la fenêtre de temps, le filtre, la position de défilement et le focus. Heure de la dernière actualisation affichée et bouton « Actualiser maintenant », comme dans le prototype. |
| QC28 | Session et actualisation (G9). G9 cite un délai d'inactivité de 2 heures ; la spécification 001 (P7 bis) prévoit aussi « Rester connecté » pendant 30 jours. Qu'est-ce qu'une activité ? Que voit l'utilisateur à l'expiration ? | L'actualisation automatique n'est pas une activité ; toute action de l'utilisateur (navigation, filtre, enregistrement) en est une. Sans « Rester connecté », après 2 heures sans action, l'actualisation suivante constate l'expiration et renvoie vers la connexion avec un message. Avec « Rester connecté », la session suit P7 bis (30 jours) et la frise continue de s'actualiser. |
| QC29 | Échec d'une actualisation (réseau, serveur indisponible). | Message discret, dernier affichage conservé, nouvelle tentative au cycle suivant. |

### Paramétrage, journal et protection

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC30 | Suppression d'un type d'opération utilisé par une opération de démonstration, possible dès le lot C (11.2). | Avancer au lot C l'archivage d'un type utilisé (E16, A3 ; « utilisé » selon QA4 : référencé par au moins une opération, quel que soit l'état de l'OF) et le critère A-12 ; sinon ce cas aurait un comportement non spécifié. |
| QC31 | Journal des OF et de l'ordre des lignes (E16 ter, G4) : événements, contenu, suppression en cascade. | Une entrée pour chaque création, modification, passage à terminé, réouverture et suppression d'OF (libellés « OF créé », « OF modifié », « OF terminé », « OF rouvert », « OF supprimé ») ; contenu selon QA13 (numéro comme libellé, anciennes et nouvelles valeurs des champs modifiés) ; refus et enregistrements sans changement non journalisés (QA14). Suppression : une seule entrée, qui indique le nombre d'opérations supprimées, sans entrée par opération. Ordre : une entrée « Ordre des OF modifié » par déplacement (OF, ancienne et nouvelle position) et une entrée « Tri des OF par numéro rétabli ». Alternative : ne pas journaliser l'ordre (volume, faible enjeu). |
| QC32 | La limite d'écritures AS1 (60 par minute et par utilisateur, sur le paramétrage) s'applique-t-elle aux OF et à l'ordre des lignes ? | Oui, même limite pour les écritures sur les OF et l'ordre ; consultation et actualisation non limitées ; message en français en cas de dépassement. Risque : une suite rapide de « monter / descendre » peut l'atteindre. |

### Accès et affichage

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC33 | Emplacement de la frise dans l'application : entrée de menu ? Devient-elle la page d'accueil après connexion ? | Entrée de menu « Planification » visible par les trois rôles (G1) ; page d'accueil inchangée (remplacé le 2026-12-21 par LC15 : la frise devient la page d'arrivée). |
| QC34 | Affichage sur écran étroit et tablette au lot C ; description longue sur la ligne d'un OF. | Colonne des OF (numéro, description, actions) fixe à gauche, frise défilant horizontalement ; largeur minimale visée : tablette, téléphone non visé (largeur de référence fixée ensuite par LC13 : 1024 px en paysage) ; description tronquée sur la ligne, complète en info-bulle et dans la fenêtre de modification. |

### Recherche (LC7)

Questions soulevées par la décision LC7 (ajoutées le 2026-12-21, session 006), tranchées le même jour : réponses en section 12 bis.

| # | Question | Proposition de l'analyste, non validée |
|---|---|---|
| QC35 | Correspondance : le texte saisi doit-il être **contenu** dans le numéro ou la description, ou les **commencer** ? | « Contient », n'importe où dans le numéro ou dans la description (exemple : « 12 » trouve « OF-0125 » et « Bride 120 mm »). |
| QC36 | Recherche de plusieurs mots. | Chaque mot saisi doit être trouvé, dans n'importe quel ordre, dans le numéro ou dans la description (exemple : « bride inox » trouve « Bride DN150 inox »). |
| QC37 | Espaces de début et de fin, espaces répétés ; nombre minimal de caractères ; ponctuation (« OF12 » trouve-t-il « OF-12 » ?). | Espaces de début, de fin et répétés ignorés ; une saisie vide ou faite seulement d'espaces équivaut à aucune recherche ; filtrage dès le premier caractère ; ponctuation et tirets pris en compte tels quels (« OF12 » ne trouve pas « OF-12 »). |
| QC38 | La recherche est-elle conservée lors de l'actualisation de 60 secondes et de la navigation entre semaines ? Est-elle propre à chaque utilisateur ? Mémorisée entre deux visites ? | Conservée lors de l'actualisation et de la navigation ; propre à chaque utilisateur ; non mémorisée entre deux visites (cohérent avec QC4) : la frise s'ouvre sans recherche. Un OF modifié par un autre utilisateur apparaît ou disparaît à l'actualisation selon qu'il correspond ou non. |
| QC39 | « Rétablir le tri par numéro » est-il désactivé pendant une recherche ? LC7 ne cite que le réordonnancement manuel ; ce bouton réordonne pourtant toutes les lignes, y compris celles masquées par la recherche. | Désactivé aussi pendant une recherche, avec la même explication que QC40, pour qu'aucune modification de l'ordre ne porte sur des lignes invisibles. |
| QC40 | Présentation du réordonnancement désactivé : boutons « monter / descendre » masqués ou désactivés ? Glisser ? | Boutons visibles mais désactivés, avec une explication accessible (« Effacez la recherche pour réordonner les lignes ») ; la ligne ne peut plus être glissée. |
| QC41 | Un OF créé ou modifié par l'utilisateur ne correspond pas à la recherche active. | La recherche reste active ; le message de confirmation indique que l'OF est masqué par la recherche et propose de l'effacer. |
| QC42 | Le message « aucun résultat » : contenu ; tient-il compte des OF terminés masqués ? Nombre de résultats annoncé ? | « Aucun OF ne correspond à la recherche », complété par « des OF terminés correspondent : cochez Afficher les OF terminés » quand c'est le cas ; le nombre de lignes affichées est annoncé aux lecteurs d'écran à chaque changement. |
| QC43 | Le filtrage porte-t-il sur d'autres données (type d'opération, personnes, machines) ? | Non : numéro et description seulement, comme le dit LC7. |

## 12 bis. Lot C — réponses de l'utilisateur (2026-12-21, session 006)

| # | Réponse |
|---|---|
| QC1 à QC11 | Propositions acceptées. |
| QC12 | Recette sur le poste de l'utilisateur, sous WampServer (en local). Données de démonstration **jamais en production**. Le reste de la proposition est accepté. |
| QC13, QC14 | Propositions acceptées. |
| QC15, QC16 | Un OF nouvellement créé ou renuméroté va **toujours en fin de liste** dans l'ordre manuel (alternative la plus simple ; la règle conditionnelle est écartée). Le bouton « Rétablir le tri par numéro » reste disponible. |
| QC17 à QC23 | Propositions acceptées. |
| QC24 | Tranchée : **pas de pagination**, tous les OF non terminés sur une seule frise ; la partie « pas de recherche » de la proposition est **remplacée par LC7** (barre de recherche). Volume indiqué par l'utilisateur (correction du 2026-12-21, session 006, qui remplace un premier chiffrage) : **environ 30 OF ouverts en général, 80 au maximum**. Seuils de temps d'affichage fixés par l'utilisateur (2026-12-21, session 006) : **2 s** à l'ouverture, **1 s** après une navigation ou une actualisation, **0,2 s** par caractère saisi dans la recherche ; mesures faites sur le poste de l'utilisateur (WampServer), **à refaire sur l'hébergement OVH** avant la mise en production (C-43). |
| QC25 | Acceptée **avec une modification** : quand l'enregistrement d'un OF est refusé parce qu'un autre utilisateur l'a modifié entre-temps, un message prévient l'utilisateur, les données de l'OF sont rechargées et **la saisie de l'utilisateur n'est pas perdue** : elle reste affichée à côté des nouvelles valeurs enregistrées par l'autre utilisateur, et l'utilisateur peut reprendre sa saisie. Le reste de la proposition (ce qui compte comme modification, actions concernées) est accepté. |
| QC26, QC27 | Propositions acceptées. |
| QC28 | Acceptée ; G9 est alignée sur cette réponse (note sous G9, section 8.2). |
| QC29 | Proposition acceptée. |
| QC30 | Acceptée : l'archivage d'un type utilisé (E16, A3, QA4) et le critère A-12 sont **avancés au lot C**. |
| QC31 | Acceptée **avec une modification** : l'ordre des lignes (déplacements et rétablissement du tri) **n'est pas journalisé**. Les autres modifications du planning le restent : création, modification, passage à terminé, réouverture et suppression d'un OF (une seule entrée, avec le nombre d'opérations supprimées). |
| QC32 | Limite d'écritures : **60 par minute et par utilisateur sur les OF** ; **300 par minute et par utilisateur sur les déplacements de lignes** (monter, descendre, glisser, rétablir le tri). Consultation et actualisation non limitées. |
| QC33, QC34 | Propositions acceptées. |
| QC35, QC36 | Propositions acceptées. |
| QC37 | **Modifiée** : la recherche ignore la casse, les accents, **la ponctuation et les espaces** (« OF12 » trouve « OF-12 » et « OF 12 ») ; une saisie vide ou faite seulement d'espaces équivaut à aucune recherche ; filtrage dès le premier caractère. Cette normalisation propre à la recherche est **distincte** de celle de l'unicité des numéros, qui reste celle de G6 (casse, accents, espaces de début et de fin seulement) : « OF12 » et « OF-12 » restent deux numéros différents. |
| QC38 à QC43 | Propositions acceptées. |

Précisions acceptées le même jour (session 006), consignées en LC8 à LC13 (section 11) : refus concurrent d'une action sans saisie, actualisation différée pendant la saisie conservée, place d'un OF dont le numéro change seulement en casse ou en espaces, trois compteurs d'écritures, interdiction technique des données de démonstration en production, largeur de référence de la tablette. Outil de test JavaScript (condition 1 de l'ADR 0009) : accepté d'avance par l'utilisateur s'il sert uniquement au développement, est maintenu et si `npm audit` ne signale rien ; il sera justifié dans un ADR.

## 13. Lot C — critères d'acceptation

Statut : **validés par l'utilisateur le 2026-12-21 (session 006)**, avec l'adaptation de QC37 et les précisions LC8 à LC13. Les identifiants C-1 à C-36 sont conservés ; les critères C-37 à C-43, ajoutés lors de l'adaptation, sont rangés dans leur rubrique ; les critères C-44 à C-51 couvrent la recherche (LC7).

### Accès

- **C-1** (G1, A-1) — Un visiteur non connecté, ou connecté sans double authentification confirmée, qui demande la frise ou envoie une requête sur les OF ou l'ordre des lignes est renvoyé vers la connexion (ou l'activation du TOTP) ; aucune donnée n'est créée, modifiée ni supprimée.
- **C-2** (G1) — Un utilisateur connecté de chacun des trois rôles consulte la frise, crée, modifie, marque terminé, rouvre et supprime un OF, et réordonne les lignes.
- **C-39** (G1, QC33) — Une entrée de menu « Planification » mène à la frise ; elle est visible pour les trois rôles. ~~La page d'accueil après connexion est inchangée.~~ Remplacé par LC15 (2026-12-21) : la frise devient la page d'arrivée, voir C-59.

### Fenêtre de temps

- **C-3** (E3, E5, E6 ; révisé le 2026-12-22, section 17) — La frise affiche tous les jours de la période de la vue active, samedis et dimanches compris, chacun divisé en matin et après-midi : 1 jour, 7 jours ou le mois civil (28 à 31 jours, soit 56 à 62 demi-journées).
- **C-4** (E6, QC1, QC5) — À l'ouverture, la fenêtre est la période de la vue active qui contient le jour courant, la date du jour étant celle de Paris (révisé le 2026-12-22, section 17). Exemple : le lundi 1er février 2027 à 0 h 30, heure de Paris (dimanche 31 janvier 23 h 30 UTC), la vue « Mois » va du 1er au 28 février 2027.
- **C-5** (E6, QC2, QC3) — « Précédent » et « suivant » décalent la fenêtre d'une période de la vue active (révisé le 2026-12-22, section 17) ; « Aujourd'hui » ramène à la fenêtre de C-4 ; la navigation n'a pas de borne (exemple vérifiable : 60 clics sur « Mois précédent », puis 120 sur « Mois suivant », restent possibles).
- **C-6** (E3, QC5) — Une fenêtre contenant le 28 mars 2027 ou le 31 octobre 2027 (changements d'heure) affiche ces jours avec deux demi-journées chacun, sans décalage des jours suivants ni des opérations.
- **C-7** (QC6, QC7) — L'échelle affiche le mois et l'année (D-24), le numéro de semaine ISO, le jour abrégé et la date, puis « M » et « A » pour chaque demi-journée ; samedis et dimanches sont distingués visuellement ; la période affichée est écrite en toutes lettres (exemple : « du 1 janv. 2027 au 31 janv. 2027 » ; en vue « Jour », « lun. 4 janv. 2027 »). La colonne du jour courant est mise en évidence ; il n'y a pas de repère de demi-journée.
- **C-37** (QC4) — La position de navigation et le filtre « Afficher les OF terminés » sont propres à chaque utilisateur : ce qu'un utilisateur change n'affecte pas l'affichage d'un autre. Ils ne sont pas mémorisés : à chaque ouverture de la frise, la fenêtre est celle de C-4 et le filtre est désactivé. La vue, elle, est mémorisée (V-5).

### Opérations affichées

- **C-8** (LC2, QC8, QA6) — Une opération de démonstration s'affiche sur la ligne de son OF, de sa première à sa dernière demi-journée, avec le nom et la couleur **actuels** de son type (un renommage du type se voit sur la barre). Le texte accessible et l'info-bulle donnent le type, le numéro d'OF et la période. Un clic ou la touche Entrée sur une barre n'a aucun effet.
- **C-9** (E9, LC2, QC9) — Dans une ligne, deux opérations qui se chevauchent s'affichent sur deux pistes distinctes, sans se recouvrir, et trois opérations chevauchantes sur trois pistes. L'opération qui commence le plus tôt prend la première piste libre en partant du haut ; à début égal, la plus longue d'abord. Une opération qui commence à la demi-journée où une autre se termine reprend sa piste (pas d'empilement). La hauteur de la ligne suit le nombre de pistes. L'empilement est calculé sur la seule fenêtre affichée.
- **C-10** (QC10) — Une opération qui commence avant la fenêtre, finit après, ou les deux, est affichée sur sa partie visible, avec un repère au bord concerné indiquant qu'elle continue ; ses dates réelles figurent dans le texte accessible et l'info-bulle. Une opération entièrement hors de la fenêtre n'est pas affichée.
- **C-11** (LC2) — La frise du lot C ne permet ni de créer, ni de modifier, ni de déplacer, ni de supprimer une opération.
- **C-12** (QC11) — Un OF sans opération est affiché comme une ligne vide.
- **C-41** (LC2, QC12, LC12) — Les données de démonstration se chargent sur le poste de recette (local, WampServer). En environnement de production, leur chargement est refusé par l'application elle-même et aucune donnée n'est créée.

### Gestion des OF

- **C-13** (E1, E2, E2 ter, LC3, QC14, QC15) — Depuis la frise, « Nouvel OF » ouvre une fenêtre demandant un numéro (obligatoire) et une description (facultative). Après création, la fenêtre se ferme, un message confirme la création et le nouvel OF apparaît sans changement de page, **en fin de liste** dans l'ordre des lignes, y compris quand les lignes sont dans l'ordre par numéro.
- **C-14** (G5, QC13) — Un numéro vide ou de plus de 50 caractères est refusé avec un message ; 50 caractères sont acceptés. Une description de plus de 255 caractères est refusée ; 255 caractères et une description vide sont acceptés. Les espaces de début et de fin sont retirés avant enregistrement et la longueur est comptée après ce retrait ; un numéro ou une description contenant un retour à la ligne ou un caractère de contrôle est refusé avec un message.
- **C-15** (E2 quater, G6, QC13) — À la création comme à la modification, un numéro identique à celui d'un autre OF, terminé ou non, aux accents, à la casse et aux espaces de début et de fin près, est refusé avec un message (exemples : « of-12 » et «  OF-12  » face à « OF-12 » ; « OF-E1 » face à « OF-É1 »).
- **C-16** (E1, LC1, LC3, QC16, LC10) — Le numéro et la description d'un OF se modifient depuis sa ligne, dans une fenêtre, et la modification est enregistrée. Un OF dont le numéro change au sens de G6 (exemple : « OF-12 » devient « OF-13 ») passe **en fin de liste** dans l'ordre des lignes. Un numéro modifié seulement en casse ou en espaces de début et de fin (exemple : « of-12 » devient « OF-12 »), ou une modification de la seule description, laisse l'OF à sa place.
- **C-17** (E2 sexies, critère 10 de la section 6, LC2, QC20) — La suppression d'un OF demande une confirmation qui rappelle son numéro, le nombre d'opérations supprimées avec lui et le caractère définitif de la suppression ; annuler ne supprime rien ; confirmer supprime l'OF **et toutes ses opérations**, sans toucher aux opérations des autres OF.
- **C-18** (E2 bis, QC18) — Marquer un OF terminé ne demande pas de confirmation, y compris s'il porte des opérations futures ; l'OF disparaît de la frise ; le filtre « Afficher les OF terminés » le fait réapparaître avec la mention « Terminé » ; il peut être rouvert et s'affiche alors sans le filtre, et seulement sans lui (E2 bis révisé). Un OF créé ou importé pendant que le filtre est coché est masqué ; le message le dit **[défaut]**. Un OF terminé, affiché avec le filtre, se modifie et se supprime sans être rouvert ; son numéro reste réservé (C-15).
- **C-19** (E2 bis, QC19) — Les opérations d'un OF terminé disparaissent avec lui et réapparaissent avec le filtre ou à la réouverture. L'OF garde sa place dans l'ordre des lignes : avec le filtre, il s'affiche à cette place ; rouvert, il la retrouve.

### Ordre des lignes

- **C-20** (E2 quinquies, QC17) — Sans ordre manuel, les lignes sont triées par numéro en tri naturel, insensible à la casse et aux accents (exemples : « OF-2 » avant « OF-10 » ; « of-3 » entre « OF-2 » et « OF-4 »).
- **C-21** (E2 quinquies, LC4) — Glisser une ligne à la souris la place à l'endroit du dépôt ; l'ordre est enregistré et retrouvé après rechargement de la page.
- **C-22** (LC4, QC21) — Les boutons « monter » et « descendre » déplacent la ligne d'un cran parmi les lignes affichées (les OF terminés masqués sont ignorés) ; ils s'activent au clavier seul (Tab, Entrée ou Espace) et par un appui tactile ; « monter » est désactivé sur la première ligne et « descendre » sur la dernière ; le focus reste sur la ligne déplacée.
- **C-23** (E2 quinquies) — Un ordre modifié par un utilisateur est vu par un autre utilisateur au plus tard à l'actualisation suivante.
- **C-24** (E2 quinquies, QC22) — « Rétablir le tri par numéro » demande une confirmation ; annuler ne change rien ; confirmer remet tous les OF, terminés compris, dans l'ordre de C-20, pour tous les utilisateurs.
- **C-25** (G8, LC6, QC23) — Deux utilisateurs partent du même affichage ; le premier déplace l'OF X, puis le second déplace l'OF Y sans avoir actualisé : aucun déplacement n'est refusé, et l'ordre enregistré contient les **deux** déplacements (chaque action ne déplace qu'un OF, par rapport à ses voisins dans l'ordre enregistré au moment de l'action). Si les deux déplacent le même OF, la position du second l'emporte.

### Modifications simultanées

- **C-26** (G8, E14 octies, LC6, QC25) — Deux utilisateurs ouvrent la fenêtre de modification du même OF ; le premier enregistre, puis le second : l'enregistrement du second est refusé avec un message ; l'OF porte les valeurs du premier ; les données de l'OF sont rechargées et **la saisie du second reste affichée à côté des nouvelles valeurs**, sans être perdue ; le second peut reprendre sa saisie et l'enregistrer. Comptent comme modification entre-temps : un changement de numéro ou de description, le passage à terminé, la réouverture ; ne comptent pas : un déplacement de l'OF dans l'ordre des lignes et les changements de ses opérations. Le passage à terminé, la réouverture et la suppression d'un OF modifié entre-temps sont aussi refusés avec un message ; les données de l'OF sont rechargées et rien n'est relancé automatiquement : l'utilisateur peut relancer l'action lui-même, et elle aboutit alors (LC8). Tant que la fenêtre de saisie conservée reste ouverte, l'actualisation automatique est différée (LC9).
- **C-27** (QC26) — Une action (enregistrement, passage à terminé, réouverture, suppression, déplacement) sur un OF supprimé entre-temps par un autre utilisateur est refusée avec le message « cet OF n'existe plus », la frise se recharge et aucune donnée n'est créée.

### Actualisation

- **C-28** (G9, LC5) — Sans action de sa part, un utilisateur voit au plus tard 60 secondes après les changements faits par un autre (OF créé, modifié, terminé, rouvert ou supprimé, ordre modifié, opération ajoutée ou modifiée en base). L'heure de la dernière actualisation est affichée ; un bouton « Actualiser maintenant » la déclenche sans attendre.
- **C-29** (LC5, QC27) — Une actualisation survenant pendant qu'une fenêtre (création, modification, confirmation) est ouverte ou qu'un glisser de ligne est en cours est différée, puis appliquée à la fermeture de la fenêtre ou au relâchement ; la saisie et le glisser ne sont pas perdus. Après toute actualisation, la fenêtre de temps, le filtre, la position de défilement et le focus sont conservés.
- **C-30** (G9 et sa note, QC28, P7 bis de 001) — Sans « Rester connecté », un utilisateur qui laisse la frise ouverte sans action est déconnecté au bout de 2 heures malgré les actualisations : l'actualisation suivante le renvoie vers la connexion avec un message. Une action de l'utilisateur (navigation, filtre, enregistrement) remet le délai à zéro ; l'actualisation automatique ne le fait pas. Avec « Rester connecté », la session suit P7 bis (30 jours) et la frise continue de s'actualiser.
- **C-38** (QC29) — Si une actualisation échoue (réseau ou serveur indisponible), un message discret le signale, le dernier affichage est conservé et une nouvelle tentative a lieu au cycle suivant.

### Journal

- **C-31** (E16 ter, G4, QC31) — Chaque création, modification, passage à terminé, réouverture et suppression d'OF produit une entrée dans le journal existant (« OF créé », « OF modifié », « OF terminé », « OF rouvert », « OF supprimé »), avec l'auteur, la date et l'heure, l'OF concerné (identifiant et numéro) et, pour une modification, les anciennes et nouvelles valeurs des seuls champs modifiés. La suppression d'un OF produit **une seule** entrée, qui indique le nombre d'opérations supprimées, sans entrée par opération. Les déplacements de lignes et le rétablissement du tri par numéro ne produisent **aucune** entrée. Une action refusée ou un enregistrement sans changement ne produit aucune entrée.
- **C-32** (G4, A2, R10 de 001) — Dans la page Journal, un administrateur et un super administrateur voient les entrées des OF et peuvent les filtrer par type d'événement ; un utilisateur n'accède pas à la page Journal.

### Protection

- **C-33** (QC32, LC11) — Un même utilisateur peut faire 60 écritures par minute sur les OF (création, modification, passage à terminé, réouverture, suppression) ; la 61e dans la minute est refusée avec un message en français et rien n'est enregistré. Il peut faire 300 déplacements de lignes par minute (monter, descendre, glisser, rétablir le tri) ; le 301e est refusé de même. Ces deux limites et celle du paramétrage (AS1, 60 par minute) sont trois compteurs indépendants, propres à chaque utilisateur : atteindre l'une n'empêche pas les écritures relevant des deux autres. La consultation et l'actualisation ne sont pas limitées.

### Volume

- **C-43** (QC24) — Avec un jeu de **80 OF non terminés** (maximum indiqué par l'utilisateur), dont 8 sans opération, et en moyenne 15 opérations par OF dans la fenêtre affichée (environ 1 000 opérations visibles), dont des chevauchements sur trois niveaux et des opérations débordant de la fenêtre, plus 80 OF terminés masqués portant chacun 10 opérations : sur le poste de recette de l'utilisateur (local, WampServer), la frise s'affiche complètement en **2 secondes au plus** à l'ouverture, et en **1 seconde au plus** après un clic de navigation ou une actualisation ; avec une recherche active, la frise filtrée s'affiche en **0,2 seconde au plus** après chaque caractère saisi. Seuils fixés par l'utilisateur le 2026-12-21 (session 006). Ces mesures **devront être refaites sur l'hébergement OVH** avant la mise en production.

### Langue

- **C-34** (C11 de 001) — La frise, les fenêtres, les boutons, les messages de validation, d'erreur et de refus, ainsi que les libellés des nouveaux événements dans la page Journal, sont en français.

### Affichage

- **C-40** (QC34, LC13) — Sur un écran de **1024 px de large, en paysage** (largeur de référence de la tablette), la colonne des OF (numéro, description, actions) reste fixe à gauche pendant que la frise défile horizontalement ; une description longue est tronquée sur la ligne et lisible en entier dans l'info-bulle et dans la fenêtre de modification. Le téléphone n'est pas visé.

### Menu et largeur (retours de l'utilisateur sur la frise, 2026-12-21, session 006)

Décision **LC14** (utilisateur) : le menu principal est réorganisé ; la page de la frise ne défile jamais horizontalement, seule la frise défile dans son cadre. Les valeurs marquées « choix par défaut » sont des propositions de la session principale, à valider en fin de lot.

- **C-52** (LC14, LC15) — À gauche du menu : « Planification », « Paramétrage », puis « Administration », qui regroupe « Comptes » et « Journal ». « Administration » n'est visible que si l'utilisateur a accès à au moins l'une de ces deux pages, et ne contient que celles auxquelles il a accès (règles d'accès existantes inchangées : un utilisateur ne voit pas « Administration »).
- **C-53** (LC14) — À droite du menu, le nom de l'utilisateur ouvre un menu contenant « Sécurité du compte » et « Se déconnecter ». Ce menu et celui d'« Administration » s'ouvrent à la souris, au toucher et au clavier (Entrée ou Espace), se ferment par Échap ou un clic à l'extérieur, et exposent leur état (`aria-expanded`). La déconnexion reste une requête POST protégée contre la falsification (CSRF).
- **C-54** (LC14) — Le menu n'affiche **jamais** de barre de défilement, quelle que soit la largeur, de 360 px à un écran large. Sous une largeur de bascule (choix par défaut : **1024 px**), les entrées se replient derrière un bouton « Menu » qui les affiche en liste verticale.
- **C-55** (LC14) — La page de la frise ne défile jamais horizontalement, de 1024 px à un écran large : le titre, les boutons de navigation et le filtre « Afficher les OF terminés » restent visibles en entier ; si la place manque, les boutons passent à la ligne.
- **C-56** (LC14, C-40) — Seule la frise défile, horizontalement et verticalement, à l'intérieur de son cadre ; l'échelle de temps reste visible en haut et la colonne des OF reste fixe à gauche. **Révisé le 2026-12-22** (demande de l'utilisateur) : voir D-16 bis.
- **C-57** (LC14) — Sur grand écran, les colonnes de demi-journée s'élargissent pour occuper toute la largeur disponible du cadre, sans défilement horizontal de la frise. En dessous d'une largeur minimale par demi-journée (choix par défaut : **20 px**, la largeur actuelle), les colonnes gardent cette largeur et la frise défile dans son cadre.
- **C-58** (C-20, E2 quinquies) — Le tri naturel compare les suites de chiffres par leur **valeur numérique**, zéros de tête compris : « OF-2 » avant « OF-10 » avant « OF-0125 ». À valeur égale (« OF-125 » et « OF-0125 »), choix par défaut : le numéro sans zéro de tête d'abord, puis l'ordre de création. Corrige un défaut constaté sur la démonstration (« OF-0125 » rangé avant « OF-2 »).
- **C-59** (LC15) — La frise est la page d'arrivée : (a) après une connexion sans page demandée au préalable, l'utilisateur arrive sur la frise ; (b) une page protégée demandée avant la connexion reste la destination ; (c) après l'activation de la double authentification, le bouton « Accéder à l'application » de la page des codes de secours mène à la frise, et la page d'enrôlement, une fois les codes remis, renvoie vers la frise ; (d) l'adresse `/` renvoie un utilisateur connecté vers la frise et un visiteur non connecté vers la connexion ; (e) un utilisateur connecté qui ouvre la page de connexion est renvoyé vers la frise ; (f) le menu ne contient plus d'entrée « Accueil », le logo mène à la frise et l'entrée « Planification » est marquée active sur la frise.

### Recherche (LC7)

- **C-44** (LC7, QC35 à QC37, QC43) — Une barre de recherche est placée au-dessus de la frise. Dès le premier caractère, au fil de la saisie et sans validation, seules restent affichées les lignes d'OF dont le numéro ou la description **contient** chacun des mots saisis, dans n'importe quel ordre, sans tenir compte de la casse, des accents, de la ponctuation ni des espaces. Exemples : « of-12 » trouve « OF-12 » ; « OF12 » trouve « OF-12 » et « OF 12 » ; « 12 » trouve « OF-0125 » et « Bride 120 mm » ; « percage » trouve « Perçage du bâti » ; « bride inox » trouve « Bride DN150 inox ». Une saisie vide ou faite seulement d'espaces équivaut à aucune recherche. Les types d'opérations, personnes et machines ne sont pas pris en compte. Cette normalisation ne change pas la règle d'unicité de C-15 : les numéros « OF12 » et « OF-12 » peuvent coexister.
- **C-45** (LC7) — La recherche se combine avec le filtre « Afficher les OF terminés » : filtre désactivé, un OF terminé qui correspond n'est pas affiché ; filtre activé, lui seul l'est, pas les OF en cours.
- **C-46** (LC7 ; adapté par D-20 : un tri personnel s'applique aussi aux résultats) — La recherche ne modifie pas l'ordre des lignes : les lignes affichées gardent entre elles l'ordre enregistré, et l'ordre enregistré est identique avant et après la recherche.
- **C-47** (LC7, QC39, QC40) — Pendant qu'une recherche est active, glisser une ligne et utiliser « monter » ou « descendre » est impossible, à la souris, au clavier et au toucher ; aucune requête de déplacement n'est enregistrée. Les boutons « monter », « descendre » et « Rétablir le tri par numéro » restent visibles mais désactivés, avec l'explication accessible « Effacez la recherche pour réordonner les lignes ».
- **C-48** (LC7) — Un bouton efface la recherche : toutes les lignes reviennent (selon le filtre des OF terminés) dans l'ordre enregistré, et le réordonnancement manuel est de nouveau possible.
- **C-49** (LC7, QC42) — Si aucun OF affiché ne correspond, la frise n'affiche aucune ligne d'OF et le message « Aucun OF ne correspond à la recherche » apparaît ; lorsque des OF terminés masqués correspondent, le message ajoute qu'il faut cocher « OF terminés » pour les voir, ou le décocher si ce sont des OF en cours. Le nombre de lignes affichées est annoncé aux lecteurs d'écran à chaque changement.
- **C-50** (QC38) — La recherche est conservée lors de l'actualisation de 60 secondes et de la navigation entre semaines ; elle est propre à chaque utilisateur (celle d'un utilisateur n'affecte pas l'affichage d'un autre) ; elle n'est pas mémorisée : à chaque ouverture, la frise s'affiche sans recherche. Un OF modifié par un autre utilisateur apparaît ou disparaît à l'actualisation selon qu'il correspond ou non à la recherche.
- **C-51** (QC41) — Un OF créé ou modifié qui ne correspond pas à la recherche active n'est pas affiché ; la recherche reste active et le message de confirmation indique que l'OF est masqué par la recherche, en proposant de l'effacer.

### Types d'opérations utilisés (avancé du lot D)

- **C-42** (E16, A3, QA4, QC30 ; reprend A-12) — La suppression d'un type d'opération référencé par au moins une opération, quel que soit l'état de son OF (y compris terminé), l'**archive** : il disparaît des types actifs, reste listé comme archivé, peut être rétabli, et les opérations existantes de ce type restent affichées sur la frise avec son nom et sa couleur. L'archivage produit une entrée dans le journal, avec son propre type d'événement (A-23). Un type référencé par aucune opération reste réellement supprimé (A-10).

### Couverture

- **C-35** (condition 1 de l'ADR 0009) — Le calcul de l'empilement et celui du réordonnancement des lignes (glisser et boutons) sont couverts par des tests automatisés. L'outil de test JavaScript nécessaire est réservé au développement, maintenu, sans alerte de `npm audit`, et justifié dans un ADR (accord préalable de l'utilisateur du 2026-12-21, session 006).
- **C-36** — Chaque critère non reporté de C-1 à C-59 est couvert par un test automatisé réellement exécuté, sauf la mesure de temps de C-43, faite sur le poste de recette et consignée avec ses conditions ; les critères reportés ci-dessous sont inscrits dans les critères des lots concernés.

### 13.1 Critères des lots précédents

- **A-12** (E16, A3) — Archivage d'un type utilisé : **avancé au lot C** (QC30) et vérifié par C-42 ; il ne figure plus parmi les reports.
- **Critère 11 de la section 6**, seconde partie (les opérations existantes d'un type archivé restent affichées) : vérifiée au lot C par C-42. La première partie (type archivé non proposé pour une nouvelle opération) reste au lot D.
- **A-22** (E14 septies, G3) — Reste au lot E (les affectations n'existent pas au lot C).

### 13.2 Critères du lot C testables seulement à un lot ultérieur

- **Lot D** — Glisser d'une ligne au doigt sur tablette (condition 3 de l'ADR 0009) ; type archivé non proposé pour une nouvelle opération (critère 11 de la section 6, première partie) ; refus de l'enregistrement d'une opération modifiée entre-temps (E14 octies pour les opérations, critère 13 de la section 6) ; actualisation montrant une opération créée, modifiée ou supprimée **depuis la frise** par un autre utilisateur.
- **Lot E** — Défilement commun de la frise et du tableau des ressources sur écran étroit (condition 2 de l'ADR 0009) ; ouverture de la fenêtre de détail depuis une opération (QC8).
- **Lot F** — Recette d'ensemble des modifications simultanées (LC6), y compris les combinaisons OF, opérations et ordre des lignes.

## 14. Lot D — édition sur la frise

Source : demande de l'utilisateur du 2026-12-21 (session 007) : « palette des types d'opération, création d'une opération par glisser-déposer sur une ligne d'OF (une demi-journée), étirement par les bords, déplacement, suppression après confirmation », avec la consigne : appliquer les règles existantes (E7 à E10, E2 sexies, E14 octies, E16, G7, G8, G9, critère 11 de la section 6, 13.2), et, faute de règle, **choisir une valeur par défaut notée pour validation finale**. Les décisions marquées **[défaut]** sont ces choix ; elles restent modifiables.

### 14.1 Décisions

| # | Décision |
|---|---|
| LD1 | **Palette** : bande au-dessus de la frise, une pastille par type d'opération **actif** (nom et couleur du type), triée par nom. Un type archivé n'y figure pas (critère 11 de la section 6, première partie). **[défaut]** pour l'emplacement et le tri. |
| LD2 | **Création** (E7, E8) : glisser une pastille et la déposer sur la piste d'une ligne d'OF crée une opération de ce type, d'**une demi-journée**, sur la demi-journée située sous le pointeur. Un dépôt hors d'une piste d'OF, ou la touche Échap, annule sans rien créer. Le dépôt est accepté sur un OF terminé affiché par le filtre (cohérent avec QC18) **[défaut]**. |
| LD3 | **Étirement** (E4, E8) : chaque barre a une poignée à chaque bord ; la tirer allonge ou raccourcit l'opération par pas d'une demi-journée, samedi et dimanche compris (E5). Durée minimale : une demi-journée. Durée maximale G7 « un an » traduite en **730 demi-journées (365 jours)** **[défaut]**. Un bord situé hors de la période affichée (barre qui déborde, C-10) n'a pas de poignée **[défaut]** ; pendant le geste, le bord tiré reste dans la période affichée, **étendue si besoin à la période voisine** en restant contre le bord de la frise (D-23, révisé le 2026-12-24). |
| LD4 | **Déplacement** (E10) : glisser le corps d'une barre la décale dans le temps, par pas d'une demi-journée, en conservant sa durée. Le déplacement reste **sur la ligne du même OF** (pas de changement d'OF par glisser) **[défaut]**. Une barre qui déborde de la période se déplace aussi (sa partie masquée suit) ; au moins une demi-journée reste dans la période affichée, étendue si besoin (D-23). |
| LD5 | **Clic sur une barre** (sans déplacement du pointeur au-delà de 4 px **[défaut]**) ou touche Entrée sur une barre ayant le focus : ouvre la **fenêtre « Opération »** (type, OF, période ; début et fin modifiables par des champs date et créneau, alternative au clavier de l'étirement et du déplacement **[défaut]** ; bouton « Supprimer… »). Le lot E y ajoute les affectations (E13). Le type d'une opération existante ne se change pas : la supprimer et en créer une autre **[défaut]**. |
| LD6 | **Suppression** (E2 sexies, E10) : « Supprimer… » dans la fenêtre « Opération », ou touche Suppr sur une barre ayant le focus **[défaut]**, ouvre une confirmation qui rappelle le type, l'OF, la période et le caractère définitif ; annuler ne supprime rien. |
| LD7 | **Création au clavier et sans glisser** **[défaut]** : dans le menu « ⋯ » d'une ligne d'OF, « Ajouter une opération… » ouvre une fenêtre (type actif, date et créneau de début) qui crée une opération d'une demi-journée. Même règle que LD2. |
| LD8 | **Modifications simultanées** (E14 octies, G8, critère 13) : une opération porte une version. Un étirement, un déplacement, une modification ou une suppression d'une opération modifiée entre-temps par un autre utilisateur est refusé avec le message « Cette opération a été modifiée par un autre utilisateur. », puis la frise se recharge. Dans la fenêtre « Opération », la saisie est conservée à côté des nouvelles valeurs, comme pour un OF (C-26) **[défaut]**. Une opération supprimée entre-temps : « Cette opération n'existe plus. », rechargement. Un OF supprimé entre-temps lors d'une création : « Cet OF n'existe plus. » (C-27). Les changements d'opérations ne modifient pas la version de l'OF (C-26). |
| LD9 | **Journal** (E16 ter, G4) : « Opération créée », « Opération modifiée » (anciennes et nouvelles valeurs des champs modifiés), « Opération supprimée », avec l'auteur, la date, l'OF (numéro), le type et la période. La suppression d'un OF reste une seule entrée (C-31) : pas d'entrée par opération. Refus et enregistrement sans changement : aucune entrée. |
| LD10 | **Limite d'écritures** : quatrième compteur indépendant, **300 écritures d'opérations par minute et par utilisateur** **[défaut]** (les gestes sont rapides et fréquents, comme les déplacements de lignes). |
| LD11 | **Actualisation** (C-29) : différée pendant un geste sur la frise (glisser une pastille, étirer, déplacer) et tant qu'une fenêtre est ouverte. |
| LD12 | **Tablette** (condition 3 de l'ADR 0009) : les gestes de LD2 à LD4 fonctionnent au doigt (Pointer Events). Vérification automatisée dans Chrome en émulation tactile à 1024 px ; vérification sur une tablette réelle à la recette **[défaut]**. |
| LD13 | **Retours visuels** **[défaut]** : pendant un geste, la barre montre sa future période, une info-bulle donne les dates ; après relâchement, la barre reste à sa nouvelle place pendant l'enregistrement et revient à sa place d'origine en cas de refus. |
| LD14 | **Refonte de la partie haute de l'écran (demande de l'utilisateur, 2026-12-21, session 007 ; remplace la première demande de retouche de la barre d'outils)**. La page ne défile jamais ; la frise occupe toute la hauteur restante sous une barre d'outils d'**une seule ligne** (environ 40 px), **deux lignes au plus à 1024 px**. De gauche à droite : titre « Planification » réduit ; bouton principal compact « + Nouvel OF » ; navigation (flèche précédente, « Aujourd'hui », flèche suivante) puis période en texte court (« 21 déc. – 24 janv. 2027 ») ; champ de recherche avec loupe et indication « Rechercher un OF… », l'ancien texte d'aide en info-bulle ; à droite, case « OF terminés », icône d'actualisation avec l'heure en petit, menu « ⋮ » contenant « Rétablir le tri par numéro ». **Variante de bouton compacte** au design system (hauteur 36 px, marges réduites, texte plus petit) ; tout bouton réduit à une icône garde un libellé accessible et une info-bulle. **Messages de confirmation** : notification en haut à droite, qui disparaît seule après quelques secondes (**5 s** **[défaut]**) et reste annoncée aux lecteurs d'écran ; **messages d'erreur** affichés jusqu'à fermeture. **Frise** : toute la hauteur restante, défilement interne vertical et horizontal, en-tête des semaines et des jours fixe en haut, colonne des OF fixe à gauche ; hauteur des lignes d'OF réduite. **Emplacement de la palette** du lot D prévu dès cette refonte (bande fine entre la barre d'outils et la frise **[défaut]**). Le défaut d'affichage de la barre « Traitement » de OF-2 est analysé et corrigé. |

### 14.2 Critères d'acceptation du lot D

- **D-1** (LD1) — La palette affiche un élément par type actif, avec son nom et sa couleur, trié par nom ; un type archivé n'y figure pas ; un type rétabli y revient après rechargement.
- **D-2** (LD2, E7, E8) — Déposer une pastille sur la piste d'un OF crée une opération de ce type d'une demi-journée à la demi-journée du dépôt, visible sans rechargement de la page ; elle persiste après rechargement. Déposer hors d'une piste ou appuyer sur Échap ne crée rien.
- **D-3** (LD2, critère 11) — La création avec un type archivé, inexistant, ou sur un OF inexistant est refusée par le serveur (422 ou 404) et rien n'est créé.
- **D-4** (LD3, E4) — Tirer le bord droit ou gauche d'une barre allonge ou raccourcit l'opération par pas d'une demi-journée, samedi et dimanche compris ; elle ne descend pas sous une demi-journée ; le serveur refuse une fin antérieure ou égale au début et une durée de plus de 730 demi-journées.
- **D-5** (LD4) — Glisser une barre la décale d'un nombre entier de demi-journées en conservant sa durée, sur la même ligne d'OF.
- **D-6** (LD5) — Un clic sans déplacement ou la touche Entrée sur une barre ouvre la fenêtre « Opération » ; un glisser ne l'ouvre pas.
- **D-7** (LD5) — Dans la fenêtre « Opération », modifier le début ou la fin et enregistrer met à jour la barre ; une fin antérieure ou égale au début est refusée avec un message.
- **D-8** (LD6, E2 sexies) — La suppression d'une opération demande une confirmation rappelant le type, l'OF et la période ; annuler ne supprime rien ; confirmer supprime l'opération seule.
- **D-9** (LD7) — « Ajouter une opération… » du menu d'une ligne crée, au clavier seul, une opération d'une demi-journée du type et à la date choisis.
- **D-10** (LD8, E14 octies, critère 13) — Un geste ou un enregistrement sur une opération modifiée entre-temps est refusé avec le message de LD8 ; la frise se recharge ; dans la fenêtre « Opération », la saisie reste affichée à côté des nouvelles valeurs et peut être enregistrée de nouveau. Une opération supprimée entre-temps donne « Cette opération n'existe plus. ».
- **D-11** (LD8, C-26) — Créer, modifier ou supprimer une opération ne change pas la version de son OF : une modification d'OF ouverte ailleurs reste enregistrable.
- **D-12** (LD9) — Chaque création, modification et suppression d'opération produit une entrée de journal (« Opération créée », « Opération modifiée », « Opération supprimée ») avec l'auteur, l'OF, le type et la période, et pour une modification les anciennes et nouvelles valeurs ; un refus ou un enregistrement sans changement n'en produit aucune ; les administrateurs les filtrent par type d'événement.
- **D-13** (LD10) — La 301e écriture d'opération dans la minute est refusée avec un message en français ; ce compteur est indépendant des trois autres.
- **D-14** (LD11, C-28) — Une opération créée, modifiée ou supprimée par un autre utilisateur apparaît au plus tard à l'actualisation suivante ; l'actualisation est différée pendant un geste ou une fenêtre ouverte.
- **D-15** (LD12) — Les gestes de D-2, D-4 et D-5 réussissent en émulation tactile à 1024 px de large.
- **D-16** (LD14 ; étendu à toutes les tailles le 2026-12-22, demande de l'utilisateur) — La page ne défile jamais (ni verticalement ni horizontalement), y compris en dessous de 1024 px, menu déplié compris ; la barre d'outils tient sur une ligne d'environ 40 px sur grand écran et sur deux lignes au plus à 1024 px ; la frise occupe la hauteur restante et défile dans son cadre, en-tête fixe en haut et colonne des OF fixe à gauche. Les boutons à icône (navigation, actualisation, menu « ⋮ ») ont un libellé accessible et une info-bulle ; « Rétablir le tri par numéro » est dans le menu « ⋮ » et garde sa confirmation (C-24) et sa désactivation pendant une recherche (C-47). Une confirmation s'affiche en notification en haut à droite, disparaît seule après 5 s et est annoncée par la région `aria-live` ; une erreur reste affichée jusqu'à sa fermeture. Toutes les barres d'opération, y compris sur un samedi ou un dimanche, ont le fond de la couleur de leur type.
- **D-16 bis** (demande de l'utilisateur, 2026-12-22) — La zone des OF montre **10 lignes au plus**, puis défile verticalement, colonne des OF et timeline ensemble, avec une barre de défilement bien visible **juste à droite de la colonne des OF**. Fenêtre trop basse : moins de 10 lignes, la page ne défile pas. La hauteur est celle de 10 lignes à une piste : des opérations empilées réduisent le nombre d'OF montrés **[défaut]**. Le défilement horizontal reste commun à toute la frise.
- **D-19** (demande de l'utilisateur, 2026-12-22) — Le libellé d'un OF (numéro, délai, description) ouvre au clic, à Entrée et à Espace la même fenêtre que « Modifier… », y compris pendant une recherche ; la poignée, les flèches, le menu « ⋮ » et les barres d'opération gardent leur effet. En modification, la fenêtre présente aussi l'état (case « OF terminé »), enregistré après les autres champs ; si seul ce second enregistrement échoue, les champs restent enregistrés et la fenêtre reste ouverte **[défaut]**.
- **D-20** (demande de l'utilisateur, 2026-12-22) — L'en-tête « OF » de la colonne est un bouton de tri : un clic (Entrée, Espace) bascule entre numéro croissant (▲) et du plus récent au plus ancien, soit numéro décroissant (▼), selon le tri naturel de C-20 et C-58. **Tri personnel** (décision de l'utilisateur) : rien n'est enregistré sur le serveur, l'ordre manuel commun est conservé, et le tri vaut aussi pour les résultats d'une recherche (adapte C-46). **Tri mémorisé** (demande de l'utilisateur, 2026-12-22, remplace l'oubli au rechargement) : le sens choisi est gardé dans le navigateur, par utilisateur, et réappliqué au chargement et à chaque actualisation, automatique ou non ; sans tri mémorisé, l'ordre commun s'affiche. Il ne suit pas l'utilisateur sur un autre poste ou navigateur ; un onglet déjà ouvert ne reprend le choix fait dans un autre qu'à son rechargement. Pendant le tri, le réordonnancement est désactivé avec une explication, comme pendant une recherche (C-47) ; le menu « ⋮ » propose alors « Revenir à l'ordre manuel ». Ce retour efface le tri mémorisé. « Rétablir le tri par numéro » y reste, garde sa confirmation et retire aussi le tri personnel. Ordre enregistré suivant déjà les numéros : la flèche l'indique et le réordonnancement reste possible ; sinon, flèches neutres ▲▼ **[défaut]**. Un sens choisi identique à l'ordre commun est mémorisé lui aussi, et reste appliqué si un collègue change cet ordre ; déplacer soi-même une ligne le retire **[défaut]**, sauf s'il a été choisi pendant l'enregistrement de ce déplacement ou dans un autre onglet.
- **D-21** (demande de l'utilisateur, 2026-12-22) — Une poignée verticale entre la colonne des OF et la timeline change la largeur de la colonne, à la souris, au doigt ou au clavier (flèches gauche et droite ; Début et Fin pour les bornes) ; elle porte un libellé et annonce sa valeur. La place gagnée va au numéro et à la description ; la timeline se resserre, puis défile dans son cadre quand une demi-journée atteint 20 px (C-57). La largeur est mémorisée dans le navigateur, par utilisateur, et vaut aussi pour la colonne du tableau des ressources. Bornes (validées par l'utilisateur le 2026-12-22) : de 208 à 640 px (13 à 40 rem), sans dépasser la moitié de la frise ; dans une fenêtre étroite, l'affichage est borné sans modifier le choix ; Échap annule un glissement en cours **[défaut]**.
- **D-22** (demande de l'utilisateur, 2026-12-23) — Une poignée horizontale entre la zone des OF et le tableau des ressources change la hauteur du tableau, à la souris, au doigt ou au clavier (flèche haut : tableau plus haut ; flèche bas : moins haut ; Début et Fin pour les bornes) ; elle porte un libellé et annonce sa valeur. La zone des OF garde son maximum de 10 lignes (D-16 bis) : avec moins de place, elle en montre moins et défile. Bornes (validées par l'utilisateur le 2026-12-23) : le tableau garde ses onglets et une ligne (80 px) ; la zone des OF garde l'échelle et deux lignes. Sur un écran haut, la place au-delà de 10 lignes d'OF revient toujours au tableau **[défaut]**. La hauteur est mémorisée dans le navigateur, par utilisateur, et vaut pour les deux onglets. Sans choix, le partage automatique précédent s'applique. Dans une fenêtre basse, l'affichage est borné sans modifier le choix ; Échap annule un glissement en cours **[défaut]**. Pas de poignée quand le tableau est masqué, faute de ressource paramétrée.
- **D-17** — Un utilisateur des trois rôles peut faire toutes les actions du lot D (G1) ; un visiteur non connecté ne le peut pas (C-1).
- **D-23** (demande de l'utilisateur, plan validé le 2026-12-24) — **Défilement aux bords.** Pendant le déplacement ou l'étirement d'une opération, à la souris ou au doigt, la frise défile seule quand le pointeur est à moins de 40 px du bord gauche (après la colonne des OF) ou droit :
  - vitesse proportionnelle à la proximité du bord ; la barre suit, même pointeur immobile ; arrêt hors de la zone sensible et à la fin du geste ;
  - une barre saisie déjà près d'un bord ne part pas seule : il faut aller vers ce bord ; court maintien (0,2 s) avant le départ **[défaut]** ;
  - en butée maintenue une demi-seconde **[défaut]**, la période voisine (jour, semaine ou mois selon la vue) s'accole à la période affichée, sans changer la largeur des colonnes ; **deux périodes ajoutées au plus par geste**, des deux côtés confondus ;
  - au relâchement, la frise n'affiche de nouveau qu'**une seule période** : celle du bord étiré ou, pour un déplacement, celle de la partie de la barre tenue par le pointeur ; la barre reste à l'écran ;
  - pointeur sorti du cadre : la barre reste au bord visible, elle ne quitte pas l'écran ; un déplacement garde au moins une demi-journée dans la période affichée **[défaut]** ;
  - Échap, un geste sans changement ou un refus du serveur ramènent à la période, au défilement et à la place de départ ;
  - si la période voisine ne peut pas être lue, un message le dit et le geste continue dans la période affichée.
  - Hors périmètre de cette version (utilisateur) : la création depuis la palette.
- **D-24** (demande de l'utilisateur, 2026-12-24) — **Bandeau des mois.** Au-dessus des semaines, l'échelle affiche le mois et l'année (« Décembre 2026 »), dans les trois vues. Un segment par mois, découpé au 1er du mois et aligné sur les jours : une semaine à cheval sur deux mois montre deux segments. Il défile avec la frise, la colonne des OF reste fixe ; le nom reste visible contre cette colonne tant que son mois est à l'écran **[défaut]**. Pendant un geste étendu (D-23), chaque période montre son mois. Bandeau de 17 px, l'échelle n'en prenant que 13 de plus, et aucun dans une fenêtre de moins de 400 px de haut. Segment trop étroit : « 12/2026 » **[défaut]**.
- **D-18** (C-36) — Chaque critère est couvert par un test automatisé réellement exécuté (PHP, Vitest, et Playwright pour les gestes et la mise en page, ADR 0011).

## 15. Lot E — affectations et tableau des ressources

Même source et même consigne que la section 14.

### 15.1 Décisions

| # | Décision |
|---|---|
| LE1 | **Affectation** (E12, E13, E14) : la fenêtre « Opération » (LD5) présente deux champs, « Personnes » (« Nom Prénom », triées par nom puis prénom) et « Machines » (triées par nom, descriptif en complément). Seules les ressources affectées sont affichées en permanence, en étiquettes retirables ; un champ de filtre ouvre une liste déroulante des autres ressources, où un clic ou Entrée ajoute la ressource (**demande de l'utilisateur, 2026-12-22**, qui remplace les listes à cocher). Toute personne et toute machine peut être affectée à toute opération, en nombre quelconque, dans la limite technique de 200 par liste **[défaut]**. Un seul bouton « Enregistrer » enregistre la période et les affectations. |
| LE2 | **Modifications simultanées** : les affectations font partie de l'opération (version de LD8) : même refus, saisie conservée **[défaut]**. |
| LE3 | **Tableau des ressources** (E14 quinquies, G2) : sous la frise, dans le **même cadre de défilement** et sur la même échelle de temps (condition 2 de l'ADR 0009) ; deux onglets, « Ressources humaines » (en premier et actif par défaut, **demande de l'utilisateur, 2026-12-30**) et « Machines », un seul affiché à la fois (**demande de l'utilisateur, 2026-12-22**), une ligne par ressource, y compris sans opération **[défaut]** ; chaque opération affectée y est une barre de la couleur de son type, libellée « numéro d'OF · client · intitulé » (**demande de l'utilisateur, 2026-12-24** ; auparavant « numéro d'OF · type » ; client ou intitulé absent : omis ; client omis aussi s'il figure déjà dans l'intitulé, en sous-chaîne, sans tenir compte de la casse, des accents ni des espaces multiples, **demande de l'utilisateur, 2026-12-30**), tronquée si elle est étroite, le libellé entier et le type étant dans l'info-bulle, empilée comme sur la frise. **Consultation seule** : ni geste, ni fenêtre ; info-bulle seulement **[défaut]**. Il suit la période affichée et le filtre des OF terminés, mais pas la recherche **[défaut]**. **Révisé le 2026-12-22** : conséquence de D-16 bis, le tableau a son propre défilement vertical sous la zone des OF ; le défilement horizontal reste commun **[défaut]**. **Révisé le 2026-12-31** (demande de l'utilisateur), onglet « Ressources humaines » seulement : barre d'opération sur fond clair (couleur du type à 20 %), bord gauche de la couleur pleine, numéro d'OF en demi-gras ; hauteur des lignes inchangée (HR-17). |
| LE4 | **Repère de double affectation** (E14 quater, E14 sexies) : une ressource est en double affectation quand deux opérations qui lui sont affectées partagent au moins une demi-journée. Repère sur les barres concernées du tableau des ressources et sur l'en-tête de la ligne de la ressource, et sur l'étiquette de la ressource dans la fenêtre « Opération » (demande de l'utilisateur, 2026-12-22 ; calculé sur la période en cours de saisie **[défaut]**), avec un texte accessible (« double affectation : Nom Prénom »). Calcul sur les opérations chargées (période affichée et filtre) **[défaut]** : un conflit entre un OF terminé et un OF en cours n'est donc pas signalé depuis la bascule du filtre (E2 bis révisé). Aucun blocage. **Affichage révisé le 2026-12-31** (demandes de l'utilisateur). Frise des OF : plus aucun repère ni mention, pour une personne comme pour une machine. Onglet « Ressources humaines » : badge « Double affectation » sous le nom de la personne, sans « ! » ni mention dans les info-bulles de ses barres. Le badge ouvre une fenêtre de consultation : une carte par paire d'opérations qui se chevauchent sur la période affichée, avec la période commune et sa durée, puis l'OF (numéro, client, intitulé), le type et la période de chacune. Chaque période commune est soulignée d'un trait orange de 2 px sur les barres concernées de cet onglet ; masqué pendant un geste (un premier trait de 3 px, sur fond plein, avait été retiré le même jour ; **remis plus fin à la demande de l'utilisateur**). La fenêtre « Opération » et l'onglet « Machines » gardent le repère « ! » (**décision de l'utilisateur**, 2026-12-31). La détection ne change pas. |
| LE5 | **Suppression d'une ressource affectée** (E14 septies, G3, A-22) : refusée avec un message explicite indiquant le nombre d'opérations, quel que soit l'état de l'OF. |
| LE6 | **Journal** : un changement d'affectations produit une entrée « Opération modifiée » qui dit seulement que les affectations ont changé. Aucune personne n'y est citée, ni par son nom ni par son numéro ; les machines ajoutées et retirées restent nommées (**demande de l'utilisateur, 2026-12-22**). |
| LE7 | **Suppression en cascade** : supprimer une opération (ou son OF) retire ses affectations ; les personnes et machines restent. |
| LE8 | Un renommage de personne ou de machine se voit dans la fenêtre et le tableau au plus tard à l'actualisation suivante. |

### 15.2 Critères d'acceptation du lot E

- **E-1** (LE1, E12, E14) — Dans la fenêtre « Opération », ajouter plusieurs personnes et plusieurs machines puis enregistrer les affecte ; retirer leur étiquette les retire ; les affectations sont retrouvées après rechargement.
- **E-2** (LE1) — Le serveur refuse une personne ou une machine inexistante (422) et n'enregistre rien.
- **E-3** (LE2) — L'enregistrement d'affectations sur une opération modifiée entre-temps est refusé ; la saisie reste affichée à côté des valeurs actuelles.
- **E-4** (LE3) — Le tableau des ressources présente deux onglets, « Ressources humaines » (ouvert par défaut) et « Machines » ; chacun affiche une ligne par ressource, avec les barres de leurs opérations sur la période affichée, alignées sur l'échelle de la frise, et défile horizontalement avec elle sur écran étroit.
- **E-5** (LE3, G2) *(révisé le 2026-12-30)* — Le tableau ne permet aucune modification des opérations ; seuls ses onglets, les entrées RH (LK3) et le badge « Double affectation » (E-6 bis) sont actionnables.
- **E-6** (LE4) — Une personne ou une machine affectée à deux opérations qui se chevauchent porte le repère de double affectation, sur sa ligne et sur les barres concernées du tableau, jamais sur la frise des OF ; dans l'onglet « Ressources humaines », un badge sous le nom en tient lieu (révisé le 2026-12-31) ; deux opérations contiguës (l'une finit quand l'autre commence) ne déclenchent rien ; l'enregistrement n'est jamais bloqué.
- **E-6 bis** (LE4, 2026-12-31) — Le badge s'active à la souris, au doigt et au clavier. Sa fenêtre liste les opérations en conflit deux à deux : OF et période de chacune, période commune et durée (en jours calendaires, week-ends compris, comme les périodes) ; les entrées RH n'y figurent pas. Elle se ferme par « Fermer », Échap ou un appui à l'extérieur, et rend le focus au badge.
- **E-7** (LE5, A-22) — La suppression d'une personne ou d'une machine affectée à au moins une opération, y compris d'un OF terminé, est refusée avec un message ; sans affectation, elle réussit.
- **E-8** (LE6) — Un changement d'affectations produit une entrée « Opération modifiée » qui le signale, nomme les machines ajoutées et retirées et ne cite aucune personne ; un enregistrement sans changement n'en produit pas.
- **E-9** (LE7) — Supprimer une opération ou son OF supprime ses affectations sans supprimer les personnes ni les machines.
- **E-10** — Le tableau des ressources respecte le filtre des OF terminés (coché : leurs opérations seules) et ignore la recherche.
- **E-11** (C-43 étendu) **[défaut]** — Avec le jeu de volume enrichi de 30 personnes et 20 machines affectées, l'ouverture reste sous 2 s et la navigation sous 1 s sur le poste local.
- **E-12** (C-36) — Chaque critère est couvert par un test automatisé réellement exécuté, sauf la mesure de E-11, consignée avec ses conditions.

## 16. Commentaire d'une opération

Demande du client transmise par l'utilisateur le 2026-12-22. Points marqués **[défaut]** : choix à valider à la recette.

### 16.1 Décisions

| # | Décision |
|---|---|
| LG1 | **Saisie** : la fenêtre « Opération » (LD5) a un champ « Commentaire », libre, sur plusieurs lignes et facultatif (exemple : « opération nécessitant 4 personnes »), de **500 caractères** au plus, enregistré par le même bouton que la période et les affectations. Le vider le retire. Étirer ou déplacer la barre ne le change pas. Il n'est pas proposé à la création de l'opération **[défaut]**. |
| LG2 | **Repère** : sur la frise, un petit coin replié en haut à droite de la barre signale un commentaire, y compris sur une demi-journée ; le texte complet s'affiche au survol et dans la fenêtre. Au toucher, sans survol, il se lit dans la fenêtre. Un lecteur d'écran annonce « avec un commentaire ». Ni repère ni texte dans le tableau des ressources, et la recherche ignore le commentaire **[défaut]**. |
| LG3 | **Journal** : ajouter, modifier ou retirer un commentaire produit une entrée « Opération modifiée » qui dit seulement que le commentaire a changé. Le texte, qui peut contenir des noms, n'y est jamais recopié. |
| LG4 | **Contrôle par le serveur** : longueur, et refus des caractères de contrôle autres que le saut de ligne et la tabulation **[défaut]**. Le texte est conservé tel que saisi (espaces de début et de fin retirés) et échappé dans les réponses ; l'interface l'affiche comme du texte, jamais comme du HTML. |
| LG5 | **Modifications simultanées** : le commentaire fait partie de l'opération (version de LD8) : même refus, saisie conservée à côté du commentaire enregistré. |

### 16.2 Critères d'acceptation

- **CO-1** (LG1) — Un commentaire de plusieurs lignes saisi dans la fenêtre « Opération » est retrouvé après rechargement ; vidé, il est retiré ; une opération s'enregistre sans commentaire ; un étirement ou un déplacement le conserve.
- **CO-2** (LG2) — Seules les barres dont l'opération a un commentaire portent le repère, visible sur une demi-journée ; l'info-bulle donne le texte complet.
- **CO-3** (LG1, LG4) — 500 caractères sont acceptés ; 501 caractères ou un caractère de contrôle sont refusés (422) avec un message sous le champ, et rien n'est enregistré.
- **CO-4** (LG4) — Un commentaire contenant des balises s'affiche tel quel, sans être interprété ; les réponses du serveur l'échappent.
- **CO-5** (LG3) — L'ajout, la modification et le retrait d'un commentaire produisent une entrée « Opération modifiée » avec « Commentaire : modifié », sans aucun texte du commentaire ; un enregistrement sans changement n'en produit pas.
- **CO-6** (LG5) — Un enregistrement sur une opération modifiée entre-temps est refusé ; la saisie reste affichée à côté du commentaire enregistré.
- **CO-7** (C-36) — Chaque critère est couvert par un test automatisé réellement exécuté.

## 17. Modes d'affichage : jour, semaine, mois

Demande du client transmise par l'utilisateur le 2026-12-22. Remplace les quatre semaines glissantes. Points marqués **[défaut]** : choix à valider à la recette.

### 17.1 Décisions

| # | Décision |
|---|---|
| LH1 | **Trois vues** dans la barre d'outils : « Jour » (une journée), « Semaine » (du lundi au dimanche) et « Mois ». Toutes sont en demi-journées ; les opérations se planifient toujours par demi-journée. |
| LH2 | **Mois** : mois civil exact, du 1er au dernier jour ; les semaines du début et de la fin peuvent être incomplètes **[défaut]**. Conséquence : en fin de mois, les semaines suivantes ne se voient qu'avec « Mois suivant ». |
| LH3 | **Navigation** : « précédent » et « suivant » avancent d'une période de la vue active ; « Aujourd'hui » ramène à la période du jour courant sans changer de vue. |
| LH4 | **Changement de vue** : la date regardée est conservée. Si le jour courant est affiché, la nouvelle vue le contient ; sinon elle part de la date atteinte par la navigation, à défaut du début de la période affichée **[défaut]**. |
| LH5 | **Mémorisation** : la vue est gardée dans le navigateur, par utilisateur, comme le tri (D-20) et la largeur de colonne (D-21) ; elle ne suit pas l'utilisateur sur un autre poste. Sans choix mémorisé, ou s'il est illisible, vue « Mois » **[défaut]**. La position n'est pas mémorisée (C-37). |
| LH6 | **Défilement** : inchangé, vertical dans la zone des OF, horizontal dans le cadre quand une demi-journée atteint 20 px (C-57). Le mois ne tient pas toujours en largeur : à l'ouverture, sur « Aujourd'hui » et au changement de vue, le jour courant est amené à l'écran s'il est hors du cadre **[défaut]**. |
| LH7 | **Serveur** : il reçoit la vue et une demi-journée quelconque, et renvoie la période entière qui la contient. Vue inconnue ou demi-journée invalide : refus (422). |

Un clic sur « précédent » ou « suivant » est sans effet pendant un chargement ; la navigation et le choix de la vue le sont pendant un geste sur une opération **[défaut]**.

Limites :

- Révisé le 2026-12-24 : un étirement ou un déplacement peut dépasser la période affichée, de deux périodes de la vue au plus par geste (D-23) : deux jours en vue « Jour ». Au-delà : recommencer le geste, prendre une vue plus large ou passer par la fenêtre « Opération ».
- Le mois civil exact (LH2) et les nombres de demi-journées de V-1 valent hors geste : pendant un geste étendu, deux ou trois périodes se suivent à l'écran.
- Le repère de double affectation ne porte que sur les opérations de la période affichée (LE4). En vue « Jour » ou « Semaine », un conflit situé hors de la période n'est donc pas signalé, y compris dans la fenêtre « Opération » quand on y saisit une autre date.

### 17.2 Critères d'acceptation

- **V-1** (LH1, LH2) — Les trois vues affichent 2, 14 et 56 à 62 demi-journées ; échelle, fond et barres restent alignés, tableau des ressources compris.
- **V-2** (LH2, LH7) — La période est exacte pour un mois de 28 à 31 jours, une semaine à cheval sur deux années et les jours de changement d'heure.
- **V-3** (LH3) — Dans chaque vue, « précédent », « suivant » et « Aujourd'hui » suivent le pas de la vue ; leurs libellés le disent (« Jour suivant », « Mois précédent »…).
- **V-4** (LH4) — Changer de vue garde la date regardée.
- **V-5** (LH5) — La vue choisie est retrouvée après rechargement, pour cet utilisateur seulement. Un changement qui échoue laisse la vue précédente affichée et mémorisée ; « Réessayer » le rejoue.
- **V-6** (LH6) — Le jour courant est visible à l'ouverture dans les trois vues ; la page ne défile pas ; la barre d'outils tient sur une ligne à 1440 px et deux à 1024 px.
- **V-7** (LH1) — Un glissement déplace une opération d'une demi-journée dans les vues « Jour » et « Semaine » comme dans la vue « Mois ».
- **V-8** (C-36) — Chaque critère est couvert par un test automatisé réellement exécuté.

## 18. Barres enrichies et client de l'OF

Demande de l'utilisateur du 2026-12-23. D'abord un essai, **retenu par l'utilisateur le même jour**. Aucun changement de données, de charte ni de palette. Points marqués **[défaut]** : choix à valider.

### 18.1 Décisions

| # | Décision |
|---|---|
| LI1 | **Personnes sur la barre** : après le nom du type, initiales (prénom puis nom, comme dans le menu du compte) de la personne affectée ; s'il y en a plusieurs, initiales de la première dans l'ordre des listes, puis « +N » pour les autres (« LD +2 ») **[défaut]**. Rien sans personne affectée. Les machines n'y figurent pas. |
| LI2 | **Barre courte** : en dessous de 90 px de large environ (5 rem à l'intérieur de la barre), les initiales sont masquées et le nom du type garde la place **[défaut]**. Le repère de commentaire (LG2) reste toujours affiché. |
| LI3 | **Détail** : l'info-bulle donne le nom complet de toutes les personnes, avant le commentaire. Au toucher, sans survol, il se lit dans la fenêtre « Opération ». Un lecteur d'écran annonce le nombre de personnes affectées. |
| LI4 | **Client** : troisième ligne du libellé de l'OF, sous le numéro et la description, tronquée si besoin ; complet dans l'info-bulle. Absent : pas de ligne. Toutes les lignes d'OF passent de 40 à 56 px, même sans client, pour rester régulières **[défaut]**. Fenêtre de moins de 400 px de haut : client masqué et lignes de 44 px, pour que la frise tienne dans son cadre (D-16) **[défaut]**. |

Limites :

- Des lignes plus hautes montrent moins d'OF à la fois quand la fenêtre est basse ; le maximum de 10 (D-16 bis) est inchangé.
- Deux personnes peuvent avoir les mêmes initiales : l'info-bulle les distingue.

### 18.2 Critères d'acceptation

- **B-1** (LI1) — Une barre assez large porte le nom du type, puis « LD » pour une personne ou « LD +1 » pour deux ; rien sans personne.
- **B-2** (LI2) — Sur une demi-journée en vue « Mois », les initiales sont masquées ; le repère de commentaire reste visible et n'est pas recouvert.
- **B-3** (LI3) — L'info-bulle liste toutes les personnes, puis le commentaire.
- **B-4** (LI4) — Le client s'affiche sous la description, tronqué sans déborder, et complet dans l'info-bulle.
- **B-5** — Les initiales n'emploient que la couleur du texte de la barre ; aucune couleur n'est ajoutée à la charte.

## 19. Ressource humaine liée au compte

Demande de l'utilisateur du 2026-12-23, plan validé le même jour. Décision technique : ADR 0014.

### 19.1 Décisions

| # | Décision |
|---|---|
| LR1 | **Création** : créer un compte administrateur ou utilisateur crée une personne liée, avec son nom et son prénom. Aucune pour un super administrateur. La saisie manuelle d'une personne reste possible. |
| LR2 | **Active ou inactive** : état déduit du compte, jamais saisi. Une personne liée est inactive si son compte est désactivé ou super administrateur. Une personne saisie à la main est toujours active. |
| LR3 | **Conservation** : une personne qui devient inactive garde sa fiche et ses affectations, futures comprises. Une réactivation ou une rétrogradation la rend de nouveau active, et la crée si elle n'existe pas. |
| LR4 | **Affectation** : une personne inactive n'est plus proposée et le serveur refuse son ajout. Déjà affectée, elle garde son étiquette « (inactive) », peut être retirée et ne bloque pas l'enregistrement. |
| LR5 | **Tableau des ressources** : une personne inactive n'a de ligne que si elle a une opération sur la période affichée, avec la mention « inactive ». |
| LR6 | **Paramétrage** : les personnes inactives sont listées à part. Le nom d'une personne liée ne s'y modifie pas, il suit celui du compte. Elle ne se supprime qu'une fois inactive et sans affectation (complète E14 septies). |
| LR7 | **Anonymisation** : anonymiser un compte (001, Q3) remplace aussi le nom de sa personne ; les affectations restent, ses entrées RH sont supprimées (LK7). |
| LR11 | **Suppression du compte** (001, S1 et S2, ADR 0015) : sa personne est supprimée si elle n'a aucune opération ; sinon elle est conservée, inactive et anonymisée. Aucune opération n'est modifiée ; ses entrées RH sont supprimées (LK7). Pour un salarié encore présent, désactiver le compte plutôt que le supprimer. |
| LR8 | **Doublon** (révisée le 2026-12-23 après recette) : rien n'est lié ni fusionné sans le choix d'un utilisateur, deux salariés pouvant être homonymes (A4). Le doublon s'évite à la création du compte (LR9) et se résout par une fusion (LR10). |
| LR9 | **Prévention** : si une personne saisie à la main porte le même nom et le même prénom (casse et accents ignorés), la création d'un compte administrateur ou utilisateur demande de **lier** le compte à cette personne (choix par défaut) ou de **créer une nouvelle personne**. Rien n'est créé avant ce choix. La personne liée garde sa fiche et ses opérations ; son nom prend l'écriture de celui du compte. |
| LR10 | **Fusion** : l'action « Fusionner » d'une fiche saisie à la main réaffecte ses opérations à une personne active liée à un compte, puis supprime la fiche. Aucune opération n'est supprimée ; si les deux personnes sont sur la même, la personne liée y reste une seule fois. L'homonyme est présélectionné s'il est seul, un autre nom reste possible (orthographe différente). Ouverte à tous les rôles, comme le paramétrage (A9) ; définitive, donc confirmée. |

### 19.2 Critères d'acceptation

- **RH-1** (LR1) — Créer un compte administrateur ou utilisateur ajoute une personne active à son nom, aussitôt proposée dans le planning ; une création de compte refusée n'ajoute personne.
- **RH-2** (LR1) — Créer un super administrateur n'ajoute personne, quel que soit le moyen.
- **RH-3** (LR2, LR3) — Désactiver un compte rend sa personne inactive et conserve ses affectations ; le réactiver la rend active.
- **RH-4** (LR2, LR3) — Promouvoir un compte super administrateur rend sa personne inactive ; le rétrograder rend la même personne active, ou la crée si elle n'existait pas.
- **RH-5** (LR4) — Une personne inactive n'est pas proposée, et le serveur refuse son ajout (422) ; une opération où elle figure déjà s'enregistre, et elle peut en être retirée.
- **RH-6** (LR5) — Le tableau des ressources ne montre une personne inactive que si elle a une opération sur la période, avec la mention « inactive ».
- **RH-7** (LR6) — Renommer le compte renomme la personne ; le paramétrage refuse de la renommer.
- **RH-8** (LR6) — Supprimer une personne liée est refusé tant qu'elle est active ou affectée.
- **RH-9** (LR7) — Anonymiser un compte anonymise sa personne sans retirer ses affectations.
- **RH-10** — La reprise crée la personne liée de chaque compte administrateur ou utilisateur qui n'en a pas, hors comptes anonymisés ; relancée, elle n'ajoute rien.
- **RH-11** (LR9) — Créer un compte au nom d'une personne saisie à la main propose de la lier, choix coché par défaut ; la lier ne crée aucune personne et conserve ses opérations. Choisir « Créer une nouvelle personne » laisse l'existante intacte. Une personne liée, renommée ou supprimée entre-temps est refusée, sans créer le compte.
- **RH-12** (LR10) — Fusionner transfère toutes les opérations à la personne liée, puis supprime la fiche manuelle ; le nombre d'opérations ne change pas. Une cible non liée ou inactive est refusée, de même que la fusion d'une personne liée. Une fenêtre « Opération » ouverte avant la fusion est signalée périmée.
- **RH-13** (LR11) — Supprimer un compte dont la personne a des opérations conserve ces opérations, sous un nom anonymisé et inactif ; sans opération, la personne disparaît.

## 20. Export PDF du planning des ressources humaines

Demande de l'utilisateur du 2026-12-29. Décision technique : ADR 0017. Aucune migration. Points marqués **[défaut]** : choix à valider sur le rendu.

### 20.1 Décisions

| # | Décision |
|---|---|
| LP1 | **Périmètre** : personnes uniquement, jamais les machines. Lecture seule, ouverte à tous les rôles comme le tableau des ressources (G1) **[défaut]**. |
| LP2 | **Période** : celle de la vue affichée, une journée ou une semaine du lundi au dimanche. Bouton « Exporter PDF » à droite de la palette, la barre d'outils étant pleine à 1440 px (V-6) **[défaut]**. Pas d'export en vue « Mois » : le bouton y est désactivé et l'explique **[défaut]**. |
| LP3 | **Case** : « N° d'OF · client · intitulé », comme dans le tableau des ressources (LE3) ; l'intitulé est la description de l'OF, une opération n'ayant pas d'intitulé propre. Client ou intitulé absent : omis ; client déjà cité dans l'intitulé : non répété (LE3). Le texte n'est jamais tronqué. Couleur du type en filet et en fond clair, légende des types en fin de document **[défaut]**. |
| LP4 | **Mise en page** : jour en A4 portrait **[défaut]**, semaine en A4 paysage ; personnes en lignes, matin et après-midi en colonnes. Une opération de plusieurs demi-journées occupe une seule case élargie ; deux opérations simultanées s'empilent ; ◀ et ▶ signalent une opération qui dépasse la période **[défaut]**. En-tête (logo, titre, période, date et heure de génération) et échelle des jours répétés sur chaque page ; pages numérotées. |
| LP5 | **Personnes** : seules celles qui ont une affectation ou une entrée RH (LK6) sur la période, y compris inactives (LR5). Aucune : le document le dit. |
| LP6 | **OF terminés** : l'export suit la bascule de la frise (E2 bis) ; cochée, il ne contient que les OF terminés et l'indique sous le titre **[défaut]**. |

### 20.2 Critères d'acceptation

- **PDF-1** (LP1) — Un visiteur ou un compte sans double authentification est refusé ; aucune machine ne figure dans le document.
- **PDF-2** (LP2) — En vue « Jour » puis « Semaine », le fichier téléchargé porte sur la période affichée ; en vue « Mois », le bouton est désactivé ; le serveur refuse toute autre vue (422).
- **PDF-3** (LP3) — Une case donne le numéro d'OF, le client et l'intitulé ; un texte saisi n'est jamais interprété comme du HTML.
- **PDF-4** (LP4) — Jour en portrait, semaine en paysage avec sept jours ; en-tête sur chaque page.
- **PDF-5** (LP4) — Des opérations simultanées s'empilent sans se recouvrir.
- **PDF-6** (LP5) — Une personne sans affectation sur la période est absente ; une période vide donne un document lisible.
- **PDF-7** (LP6) — L'export suit la bascule « OF terminés ».
- **PDF-8** — Le nombre de requêtes ne dépend pas du nombre de personnes ; 20 exports au plus par minute et par utilisateur.
- **PDF-9** — L'adresse du PDF est relative et la réponse est directe, sans redirection : le téléchargement garde le schéma et l'hôte de la page.

## 21. Catégories et entrées RH

Demande de l'utilisateur du 2026-12-30, plan validé le même jour ; **révisée le 2026-12-31** (changement de design validé par le client) : bulles des catégories à côté des onglets et glisser-déposer dès la première version. Décision technique : ADR 0018. Une migration, additive. Points marqués **[défaut]** : choix à valider en recette.

### 21.1 Décisions

| # | Décision |
|---|---|
| LK1 | **Catégorie RH** : un nom (50 caractères, unique, archivées comprises) et une couleur (mêmes teintes et mêmes règles que les types d'opérations, E16 bis). Gérée dans le paramétrage, onglet « Catégories RH », par tous les rôles (A9, G1). Utilisée par une entrée, elle est archivée au lieu d'être supprimée ; elle peut être rétablie. |
| LK2 | **Entrée RH** : une personne, une catégorie, une période. Ni OF, ni machine, ni commentaire : un texte libre appellerait un motif d'absence. |
| LK3 | **Saisie** : en glissant la bulle d'une catégorie sur la ligne d'une personne (LK11), par « + Entrée RH », ou par un clic sur une case vide d'une personne, qui préremplit la personne et la date ; ces deux derniers ouvrent la fenêtre. Un clic ou Entrée sur la barre ouvre la modification et la suppression, confirmée. Les trois rôles y ont droit (**décision de l'utilisateur**, restreignable plus tard). La personne d'une entrée ne change pas : supprimer puis recréer **[défaut]**. Les bulles des catégories actives, triées par nom, puis le bouton sont sur la ligne des onglets « Ressources humaines » et « Machines », dans le premier seulement, à droite, séparés des onglets (demande de l'utilisateur, 2026-12-31 ; **décision du client**, 2026-12-31, qui annule celle du 2026-12-30 de ne pas y afficher les catégories). |
| LK4 | **Période** : demi-journées, week-ends compris, 730 au plus (G7). Deux entrées RH d'une même personne ne se chevauchent pas : la seconde est **refusée** (**décision de l'utilisateur**). Exception : une fusion de fiches (LR10) peut réunir deux entrées qui se chevauchent ; elles sont conservées et affichées, et toute nouvelle période doit être libre. |
| LK5 | **Tableau des ressources** : l'entrée s'affiche sur la ligne de la personne, empilée avec ses opérations ; couleur pleine de la catégorie, icône de calendrier, nom de la catégorie seul (hachures retirées le 2026-12-31, demande de l'utilisateur). Poignées visibles au survol seulement ; au doigt, sur la barre tenue ou sélectionnée. La bascule « OF terminés » (E2 bis) et la recherche ne la masquent jamais. Une opération et une entrée RH simultanées sont montrées l'une sous l'autre : rien n'est bloqué et le repère de double affectation (LE4) ne porte que sur les opérations. |
| LK6 | **PDF** (section 20) : les entrées RH y figurent, bord en pointillé, catégories dans la légende, quelle que soit la bascule « OF terminés ». Une personne qui n'a qu'une entrée RH sur la période y apparaît. |
| LK7 | **Personne** : une personne qui a une entrée RH ne peut pas être supprimée (comme LE5). Inactive, elle ne reçoit pas de nouvelle entrée (LR4) et reste affichée tant qu'elle en a une sur la période (LR5). La fusion transfère ses entrées ; un compte dont la personne n'a que des entrées RH est anonymisé, pas supprimé (LR11). **Anonymiser un compte supprime les entrées RH de sa personne**, passées et à venir, que l'anonymisation soit immédiate ou automatique, 12 mois après la désactivation (**décision de l'utilisateur**, 2026-12-31, RH-M2, qui annule leur conservation). La fiche reste, inactive et sans nom. Désactiver un compte ne supprime rien. |
| LK8 | **Journal** : création, modification et suppression d'une entrée y laissent la **période seulement**, avec la mention « catégorie modifiée », sans la nommer ; ni la personne (nom ou numéro), ni la catégorie, ni l'identifiant de l'entrée. Les catégories sont journalisées comme les types d'opérations. La fusion ne journalise pas le nombre d'entrées transférées, qui serait rattaché à une personne ; l'anonymisation d'un compte ne mentionne pas non plus ses entrées supprimées. La purge (LK12) laisse une seule ligne : nombre total et durée appliquée. |
| LK9 | **Données personnelles** : une absence nominative peut révéler l'état de santé. Le paramétrage recommande des **libellés neutres** (« Absence » plutôt que « Maladie ») ; le nom reste libre (**décision de l'utilisateur**). Voir `docs/SECURITY.md`. |
| LK10 | **Hors périmètre** : machines ; import Altior, inchangé (**décision de l'utilisateur**, confirmée : « CONGES / ABSENCE » n'est pas un OF) ; glisser une entrée d'une personne à une autre (LK3) ; avertissement lors de l'affectation d'une personne absente (envisagé ensuite). |
| LK11 | **Glisser-déposer** (**décision du client**, 2026-12-31) : même mécanisme et même comportement que les opérations de la frise (LD2 à LD5, LD8, LD11 à LD13, D-23), à la souris et au doigt. Déposer une bulle sur la ligne d'une personne active crée une entrée d'**une demi-journée** à l'emplacement du dépôt ; la barre s'étire ensuite par ses bords et se déplace par son corps, sur la ligne de la même personne. Dépôt ailleurs ou Échap : rien n'est créé. Un chevauchement (LK4) est refusé par le serveur : message, et la barre provisoire disparaît ou revient à sa place. Au clavier : « + Entrée RH » et la fenêtre de l'entrée. |
| LK12 | **Conservation** (**demande de l'utilisateur**, 2026-12-31, RH-M1) : une commande supprime définitivement les entrées RH dont le dernier jour remonte à plus de N mois, à l'heure de Paris. N se règle dans `.env` (`HR_ENTRIES_RETENTION_MONTHS`), **18 par défaut, durée à valider** ; une valeur vide, nulle ou non entière est refusée. Un mode simulation liste sans supprimer. **Non planifiée** : l'utilisateur l'activera une fois la durée validée. |

### 21.2 Critères d'acceptation

- **HR-1** (LK1) — Une catégorie se crée, se modifie, se supprime si elle n'a jamais servi, s'archive sinon et se rétablit ; un nom déjà pris, même par une archivée, est refusé.
- **HR-2** (LK2, LK3) — Chacun des trois rôles crée, modifie et supprime une entrée ; un visiteur ou un compte sans double authentification est refusé.
- **HR-3** (LK3) — Le bouton et le clic sur une case vide ouvrent la même fenêtre ; le clic préremplit la personne et la demi-journée. Tout est faisable au clavier.
- **HR-4** (LK4) — Fin avant le début, plus de 730 demi-journées, catégorie archivée ou personne inactive : refus avec un message sous le champ.
- **HR-5** (LK4) — Une entrée qui en chevauche une autre de la même personne est refusée, y compris si les deux sont envoyées en même temps ; deux entrées contiguës sont acceptées.
- **HR-6** (LK3) — Une entrée modifiée ou supprimée entre-temps par un autre utilisateur n'est pas écrasée : message, saisie conservée, valeurs enregistrées affichées.
- **HR-7** (LK5) — L'entrée est empilée avec les opérations, visible quel que soit le filtre des OF terminés, et ne déclenche jamais le repère de double affectation.
- **HR-8** (LK6) — Le PDF contient les entrées et leurs catégories, y compris pour une personne sans opération.
- **HR-9** (LK7) — Supprimer une personne qui a une entrée est refusé ; la fusionner transfère ses entrées ; anonymiser son compte, immédiatement ou à 12 mois, **supprime ses entrées**, annoncées sur la page de confirmation, et conserve ses opérations (révisé le 2026-12-31).
- **HR-10** (LK8) — Le journal ne contient ni la personne ni la catégorie d'une entrée.
- **HR-11** (LK9) — Le rappel sur les libellés neutres figure dans la liste et dans le formulaire des catégories.
- **HR-12** (LK3, révisé le 2026-12-31) — Dans l'onglet « Ressources humaines », une bulle par catégorie active (nom et couleur, triées par nom), puis « + Entrée RH », sont à droite sur la ligne des onglets et y restent pendant le défilement horizontal ; le bouton reste visible quel que soit le nombre de bulles, qui défilent au besoin. Dans l'onglet « Machines », bulles et bouton disparaissent.
- **HR-13** (LK11) — Déposer une bulle sur la ligne d'une personne active crée une entrée de cette catégorie, d'une demi-journée, à la demi-journée du dépôt, sans fenêtre. Dépôt hors d'une telle ligne ou Échap : rien n'est créé. Une bulle ne se dépose pas sur un OF, ni un type d'opération sur une personne.
- **HR-14** (LK11) — Tirer un bord d'une entrée l'allonge ou la raccourcit, glisser son corps la déplace à durée égale, par demi-journées ; un appui de moins de 4 px ouvre la fenêtre, un geste ne l'ouvre pas. À la souris et au doigt.
- **HR-15** (LK11, LK4) — Un dépôt, un déplacement ou un étirement qui créerait un chevauchement est refusé avec un message ; l'affichage revient à l'état enregistré. Une entrée modifiée ou supprimée entre-temps suit la règle de LD8.
- **HR-16** (LK12) — La purge supprime une entrée terminée la veille de la date limite, et conserve celle dont le dernier jour est cette date. La simulation liste les mêmes entrées sans rien supprimer ni nommer personne. Une durée invalide ne supprime rien. La maintenance quotidienne ne lance pas la purge.
- **HR-17** (LE3, LE4, LK5, 2026-12-31) — Onglet « Ressources humaines » : une barre seule mesure 28 px dans une ligne de 40 px ; deux barres ou plus sont séparées de 4 px et réduites (24 px à deux, 20 px au moins) pour que la ligne ne grandisse pas. Le trait orange couvre exactement la période commune. Les poignées d'une entrée RH n'apparaissent qu'au survol ; au doigt, un appui ouvre la fenêtre, puis la barre reste sélectionnée et montre ses poignées, qui restent saisissables même masquées. Frise et onglet « Machines » inchangés.
