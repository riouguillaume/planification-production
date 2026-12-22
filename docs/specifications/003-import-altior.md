# 003 — Import des OF depuis un export Excel d'Altior

- Statut : **validée par l'utilisateur le 2026-12-22**, règles [défaut] comprises, avec les précisions de la section 4.
- Date : 2026-12-22
- Source : demande de l'utilisateur du 2026-12-22. Un export réel sert au développement du lot 2 : `storage/app/altior-samples/` (ignoré par Git, vrais noms de clients : **ne jamais le commiter**, ni en recopier le contenu dans un test, un document ou un journal).
- Complète la spécification 002 et en révise E1, E2 et G5 (date de livraison, client, origine des OF).
- L'écran d'atelier, annoncé jusqu'ici comme « spécification 003 », prendra le numéro 004.
- **[défaut]** : choix proposé, absent de la demande d'origine, accepté avec la spécification.

## 1. Objectif

Alimenter la liste des OF à partir d'un fichier `.xlsx` exporté de l'ERP Altior, sans ressaisie. L'import crée et met à jour des OF ; il ne planifie rien. Il s'agit d'un envoi de fichier par un utilisateur, pas d'une liaison avec l'ERP.

## 2. Exigences (demande de l'utilisateur)

### Fichier

- **I1** — Classeur `.xlsx`, feuille « Altior ». Une ligne de titre (« Informations générales »), une ligne d'en-têtes « Désignation | Référence | Client | Délai », puis les données. La ligne d'en-têtes est reconnue à ses libellés, jamais à son numéro.
- **I2** — Correspondance :

| Colonne | Champ de l'OF | Règle |
|---|---|---|
| Référence | Numéro | Obligatoire (exemple : OF260286) |
| Désignation | Description | Facultative (G5) |
| Client | Client (**nouveau**) | Texte, facultatif |
| Délai | Date de livraison (**nouveau**) | Date, jj/mm/aaaa |

### Comportement

- **I3** — Bouton « Importer » dans la planification. « Nouvel OF » reste disponible.
- **I4** — Appariement sur la référence, sans tenir compte de la casse, des accents ni des espaces. Référence connue : mise à jour de la description, du client et du délai. Référence inconnue : création.
- **I5** — Un OF absent du fichier n'est ni modifié ni supprimé.
- **I6** — Aperçu avant toute écriture : nombre d'OF à créer, à mettre à jour, et lignes ignorées avec leur raison (référence vide, date illisible, doublon dans le fichier).
- **I7** — Import journalisé par un résumé, sans recopie du contenu.
- **I8** — L'import ne crée aucune opération.

### Sécurité

- **I9** — Extension et taille contrôlées, macros refusées, fichier traité hors de la racine web et non conservé après l'import.
- **I10** — Import réservé aux administrateurs et super administrateurs (Q1).

## 3. Règles de détail

### Lecture du fichier

| # | Règle |
|---|---|
| R1 | Colonnes repérées par leur libellé, dans n'importe quel ordre, sans tenir compte de la casse, des accents ni des espaces. Colonnes supplémentaires ignorées. En-têtes cherchés dans les 20 premières lignes **[défaut]**. |
| R2 | Fichier refusé en entier, avec un message précis : feuille « Altior » absente, un des quatre en-têtes manquant, aucune ligne de données, fichier illisible, protégé par mot de passe, trop gros ou contenant des macros **[défaut]**. |
| R3 | Ligne entièrement vide : passée sans être signalée **[défaut]**. |
| R4 | Délai : cellule de type date Excel, ou texte jj/mm/aaaa. Une date impossible (31/02/2027), un autre format ou une année hors de 2000 à 2100 est « illisible » **[défaut]**. Une éventuelle heure est ignorée. C'est une date civile, sans fuseau. |
| R5 | Aucune formule n'est calculée : seule la dernière valeur enregistrée par Excel est lue. Une cellule en erreur (`#N/A`…) rend la ligne ignorée **[défaut]**. |
| R6 | Mêmes limites que la saisie manuelle : numéro 50 caractères, description 255 ; client 100 **[défaut]**. Un dépassement rend la ligne ignorée (« valeur trop longue ») : rien n'est tronqué en silence. Un retour à la ligne dans une cellule devient une espace **[défaut]**. |

### Appariement et écriture

| # | Règle |
|---|---|
| R7 | « Espaces ignorés » vaut aussi **à l'intérieur** de la référence : « OF 260286 » et « OF260286 » désignent le même OF. L'unicité à la saisie manuelle (G6) n'ignore, elle, que les espaces de début et de fin : deux OF existants peuvent donc correspondre à une même référence. La ligne est alors ignorée (« plusieurs OF correspondent ») **[défaut]**. |
| R8 | Le numéro d'un OF existant garde son écriture actuelle **[défaut]**. |
| R9 | Le fichier l'emporte : une description, un client ou un délai corrigé à la main dans l'application est **remplacé** au prochain import par la valeur d'Altior (conséquence de I4). |
| R10 | Un OF déjà identique au fichier n'est pas réécrit ; l'aperçu le compte comme « inchangé » **[défaut]**. |
| R11 | L'import ne modifie **jamais** l'état terminé ou ouvert d'un OF : un OF terminé présent dans le fichier est mis à jour et reste terminé (Q6). |
| R12 | OF créés placés en fin de liste (QC15), dans l'ordre du fichier **[défaut]**. L'ordre des autres lignes ne change pas. |
| R13 | Tout ou rien : si une écriture échoue, aucun OF n'est créé ni modifié. Les lignes ignorées à l'aperçu ne bloquent pas les autres **[défaut]**. |
| R14 | Si un OF concerné a changé entre l'aperçu et la confirmation, rien n'est écrit et un nouvel aperçu est présenté (même principe que G8) **[défaut]**. « Concerné » : tout OF présent dans le fichier, même inchangé. |

### Sécurité et journal

| # | Règle |
|---|---|
| R15 | **Aucun stockage du fichier** : le navigateur l'envoie pour l'aperçu, puis de nouveau à la confirmation. Le serveur le lit depuis le dossier temporaire de PHP, hors de la racine web, supprimé à la fin de chaque requête, et vérifie qu'il s'agit du même fichier. Aucun reliquat en cas d'abandon, aucune purge à prévoir **[défaut]**. |
| R16 | Contrôles côté serveur : extension `.xlsx`, contenu réellement au format attendu, absence de macros (y compris dans un `.xlsm` renommé), 2 Mo et 500 lignes au plus **[défaut]** (2 000 à l'origine ; abaissé le 2026-12-22 à la demande de l'utilisateur d'une limite cohérente avec 80 OF). |
| R17 | Protection contre les fichiers piégés : taille décompressée (10 Mo) et ratio de compression (100) plafonnés, nombre de cellules lues plafonné (20 000, vides comprises), 32 767 caractères par cellule, `DOCTYPE` et entités XML interdits, aucun lien externe suivi. Détail : ADR 0012. |
| R18 | Au plus 10 envois par minute et par utilisateur **[défaut]**. |
| R19 | Une seule entrée de journal par import, « OF importés » : auteur, date, nombres d'OF créés, mis à jour et inchangés, et de lignes ignorées. Ni numéro, ni client, ni nom de fichier **[défaut]**. Conséquence : le journal ne permet pas de retrouver la valeur qu'un import a remplacée. |
| R20 | Aperçu et import abandonné ou refusé : non journalisés (QA14). Import sans aucun changement : non journalisé **[défaut]**. |

### Saisie manuelle

| # | Règle |
|---|---|
| R21 | Client et date de livraison, tous deux facultatifs, sont aussi modifiables dans les fenêtres « Nouvel OF » et « Modifier l'OF », avec les droits, le refus concurrent (G8) et le journal existants **[défaut]**. Les OF actuels restent sans client ni délai. |

## 4. Décisions de l'utilisateur (2026-12-22)

| # | Question | Décision |
|---|---|---|
| Q1 | Qui peut importer ? | **Administrateurs et super administrateurs** seulement : l'import modifie de nombreux OF d'un coup, sans annulation. Bouton masqué pour le rôle utilisateur, et refus côté serveur. Dérogation à G1, limitée à l'import. |
| Q2 | Cellule Client, Délai ou Désignation vide pour un OF existant | La valeur actuelle est **gardée**. |
| Q3 | Délai vide sur un nouvel OF | L'OF est **créé sans délai** ; seule une date présente mais illisible fait ignorer la ligne. |
| Q4 | Doublon dans le fichier | La **première ligne** est gardée ; les suivantes sont ignorées et listées. « Première » s'entend de la première ligne exploitable (validé le 2026-12-22) : si la première est elle-même ignorée (date illisible, par exemple), la suivante est importée, et la ligne ignorée reste listée avec sa raison. |
| Q5 | Recherche sur le client | **Oui** ; révise QC35 et QC43, limitées au numéro et à la description. |
| Q6 | Volume et OF clos | Environ **30 OF, 80 au maximum** (cohérent avec QC24). L'export contiendra de préférence les seuls OF ouverts. L'import ne change jamais l'état terminé ou ouvert (R11). |
| Q7 | Affichage du client et du délai | **Option A** de la section 5. Un repère visuel « délai dépassé ou proche » est souhaité **plus tard**, pas dans cette version. |

## 5. Affichage du client et du délai (option A retenue)

La colonne des OF est fixe et large de 15rem ; elle porte déjà la poignée, le numéro, la description tronquée, deux flèches et le menu.

| Option | Ligne d'OF | Avantages | Limites |
|---|---|---|---|
| **A (retenue)** | Délai à côté du numéro ; client dans l'info-bulle et dans la fenêtre de l'OF | L'information utile pour planifier est toujours visible ; hauteur de ligne inchangée | Client invisible au doigt sans ouvrir la fenêtre |
| B | Délai à côté du numéro ; client devant la description | Tout est visible | La description, déjà tronquée, le devient davantage |
| C | Rien ; les deux dans la fenêtre seulement | Frise inchangée | Il faut ouvrir chaque OF pour connaître son délai |

Option A :

```
⠿  OF260286   15/01/27        ▲▼ ⋮
   Châssis soudé inox 30…
```

Dans les trois cas, la fenêtre de l'OF présente les deux champs, date complète jj/mm/aaaa.

## 6. Hors périmètre

- Liaison directe ou automatique avec Altior ; export vers Altior.
- Création d'opérations, d'affectations ou de types d'opérations.
- Clôture ou suppression des OF absents du fichier.
- Annulation d'un import.
- Repère visuel quand le délai est dépassé ou proche : souhaité par l'utilisateur pour une version ultérieure (Q7), à spécifier.
- Tri par délai : non demandé.

## 7. Critères d'acceptation

- **I-1** (I1, R1) — Un fichier conforme est analysé, que les en-têtes soient en ligne 2 ou ailleurs dans les 20 premières lignes, et quel que soit l'ordre des colonnes.
- **I-2** (R2) — Chaque cas de refus global affiche son message et n'écrit rien.
- **I-3** (I6) — L'aperçu affiche les nombres à créer, à mettre à jour et inchangés, et la liste des lignes ignorées avec leur numéro de ligne Excel et leur raison ; à ce stade, rien n'est écrit.
- **I-4** (I4, R7, R8) — « of 260286 » met à jour l'OF « OF260286 » sans changer l'écriture de son numéro ; une référence qui correspond à deux OF est ignorée.
- **I-5** (I2, R4) — Une date Excel et un texte jj/mm/aaaa donnent la même date, sans décalage d'un jour ; « 31/02/2027 » fait ignorer la ligne.
- **I-6** (I5) — Les OF absents du fichier sont strictement inchangés.
- **I-7** (I8) — Aucune opération n'est créée ni modifiée.
- **I-8** (R11, R12) — Un OF terminé est mis à jour et reste terminé ; les OF créés sont en fin de liste, dans l'ordre du fichier.
- **I-9** (Q2, Q3) — Une cellule vide garde la valeur d'un OF existant ; un nouvel OF sans délai est créé sans délai.
- **I-10** (Q4) — En cas de doublon, la première ligne est importée ; les suivantes sont ignorées et listées.
- **I-11** (R13) — Un échec pendant l'écriture n'enregistre aucun OF.
- **I-12** (R14) — Un OF modifié entre l'aperçu et la confirmation provoque un nouvel aperçu, sans écriture.
- **I-13** (I9, R16, R17) — Sont refusés : autre extension, fichier renommé en `.xlsx`, `.xlsm` renommé, fichier trop gros ou trop long, archive à décompression excessive, entité XML externe.
- **I-14** (R15) — Après un aperçu, un import ou un abandon, aucun fichier ne subsiste dans les dossiers de l'application.
- **I-15** (Q1) — Un rôle non autorisé ne voit pas le bouton et reçoit un refus 403 en appel direct.
- **I-16** (R19, R20) — Un import produit une seule entrée de journal, limitée aux nombres.
- **I-17** (R21) — Client et délai se saisissent, se modifient et s'effacent à la main ; un conflit conserve la saisie.
- **I-18** — Importer deux fois le même fichier : la seconde fois, tout est « inchangé ».
- **I-19** — Bouton, aperçu et confirmation utilisables au clavier et sur tablette (1024 px) ; textes en français.
- **I-20** (C-36) — Chaque critère est couvert par un test automatisé réellement exécuté.

## 8. Découpage

| Lot | Contenu | Recette |
|---|---|---|
| 1 | Champs client et date de livraison : migration, fenêtre de l'OF, affichage (Q7), recherche (Q5) | Saisie manuelle des deux champs |
| 2 | Lecture et contrôle du fichier, aperçu, bouton « Importer » (aucune écriture) | Aperçu d'un export réel |
| 3 | Confirmation, écriture, journal, revue de code et audit de sécurité | Import complet, puis réimport |

Lecture `.xlsx` : lecteur interne limité, ADR 0012. Les limites d'envoi et les extensions PHP `zip` et `xmlreader` restent à relever sur OVH ; en local, les extensions sont présentes et l'envoi est limité à 2 Mo.
