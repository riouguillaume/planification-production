# 0012 — Lecture des fichiers .xlsx : lecteur interne limité

- Date : 2026-12-22
- Statut : Acceptée par l'utilisateur le 2026-12-22, avec ses conditions de sécurité (section « Protections »)

## Contexte

L'import des OF (spécification 003) lit un classeur `.xlsx` exporté d'Altior : une feuille, quatre colonnes, environ 30 lignes, 80 au plus. Un `.xlsx` est une archive ZIP de fichiers XML, donc une entrée non fiable. Hébergement mutualisé OVHcloud, PHP 8.4 en cible, 8.3 en local.

## Problème

Comment lire ce fichier sans exposer le serveur aux fichiers piégés, et sans dépendance disproportionnée ?

## Solutions envisagées

1. **PhpSpreadsheet 5.13** : le plus complet. Quatorze extensions PHP requises, 6 dépendances, 35 avis de sécurité publiés, dont 13 en 2026 (XXE et déni de service, notamment).
2. **OpenSpout 4.33** (la 5 exige PHP 8.4) : léger, sans dépendance, aucun avis publié. Son code réserve de la mémoire d'après les dimensions annoncées par le fichier et ne plafonne pas la décompression : il faudrait de toute façon écrire tous les contrôles préalables.
3. **Lecteur interne** sur `ZipArchive` et `XMLReader`, extensions standard de PHP, limité au besoin.

## Solution retenue

Le lecteur interne, dans `app/Services/Altior` : `XlsxArchive` (contrôles de l'archive), `XlsxSheetReader` (cellules), `AltiorExport` (règles de l'export).

## Raisons du choix

- Les contrôles de sécurité sont à écrire dans les trois cas ; une fois faits, la lecture de quatre colonnes ajoute peu de code.
- Surface réduite : ni formule, ni image, ni lien, ni écriture, aucune extraction sur le disque.
- Aucune dépendance à suivre ni à mettre à jour.

## Protections

Un lecteur maison reste exposé aux mêmes attaques qu'une bibliothèque. Chaque protection est couverte par `tests/Unit/Altior/AltiorExportTest.php` ou `ManufacturingOrderImportPreviewTest.php`.

| Risque | Protection |
|---|---|
| Fichier inattendu | Dans l'ordre : extension `.xlsx`, 2 Mo au plus, signature ZIP, et seulement ensuite ouverture ; puis type de classeur déclaré dans `[Content_Types].xml`. Macros et fichiers chiffrés refusés |
| Bombe ZIP | 10 Mo décompressés au plus au total, ratio de compression de 100 au plus, 1 000 entrées au plus. Contrôle sur les tailles annoncées, puis sur les octets réellement décompressés, car l'annonce peut être falsifiée |
| XXE, expansion d'entités (« billion laughs ») | Tout `DOCTYPE` est refusé avant l'analyse, donc aucune entité ne peut être déclarée ; XML obligatoirement en UTF-8, imposé aussi à l'analyseur, et déclaration XML de 200 octets au plus : l'audit du lot 3 avait masqué un `DOCTYPE` en UTF-7 derrière une déclaration de 1,5 Mo, qui faisait échouer le contrôle. Un contrôle qui échoue vaut refus. En complément : `LIBXML_NONET`, chargement des DTD et remplacement des entités désactivés |
| Volume | 500 lignes de données au plus ; 20 000 lignes et cellules lues au plus, vides comprises ; 20 000 textes partagés au plus ; 32 767 caractères par texte (limite d'Excel), vérifiés avant tout traitement : sans cette limite, un fichier de 58 Ko occupait le serveur 44 s (relecture du lot 2). Aucune mémoire réservée d'après les dimensions annoncées |
| Temps de calcul | 64 attributs par balise au plus et formats de nombre courts : deux fichiers de moins de 140 Ko occupaient le serveur 13 à 20 s (audit du lot 3), ils sont refusés en moins de 0,1 s |
| Fichier abîmé | Taille et somme de contrôle (CRC) de chaque partie vérifiées ; refus avec message, jamais d'erreur serveur ni de lecture partielle |
| Liens externes | Jamais suivis |

**Cycle de vie du fichier** : il est traité **hors de la racine web**, dans le dossier temporaire de PHP, et **supprimé par PHP à la fin de chaque requête**, aperçu comme import. Seul un arrêt brutal de PHP peut laisser un fichier dans ce dossier temporaire, toujours hors de la racine web. L'application n'en garde aucune copie et n'en journalise ni le nom ni le contenu. À la confirmation, le navigateur l'envoie de nouveau et le serveur vérifie que c'est le même.

## Conséquences

- Le projet maintient ce lecteur. Une évolution du format d'Altior se traite dans `AltiorExport`.
- Fonctions d'Excel hors besoin non prises en charge ; un fichier non reconnu est refusé, jamais lu à moitié. Limite connue : un nombre est lu sans sa mise en forme (une référence saisie 260286 et affichée « OF260286 » par un format serait lue « 260286 »). L'export d'Altior écrit ses références en texte.
- Extensions `zip` et `xmlreader` nécessaires : présentes en local, **à vérifier sur OVH** avant la mise en production, avec la version de libxml, `max_execution_time`, `memory_limit`, `upload_tmp_dir`, `upload_max_filesize` et `post_max_size` (2 Mo au moins).
- Si le besoin s'étend (autres classeurs, écriture), réexaminer OpenSpout.
