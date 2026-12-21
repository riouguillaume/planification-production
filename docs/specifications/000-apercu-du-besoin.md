# 000 — Aperçu du besoin

- Statut : **brouillon, non validé**. Sert uniquement à éclairer le choix de la stack (phase 1). Le cahier des charges détaillé sera rédigé en phase 4.
- Date : 2026-12-21 (session 001)
- Source : message de l'utilisateur et capture `sources/2026-12-21-planning-of-01.png`

Ce document sépare strictement ce que l'utilisateur a dit, ce que la capture montre, et ce qui reste à trancher. Seule la première section engage le projet.

## 1. Ce que l'utilisateur a exprimé

1. L'application sert à planifier des **ordres de fabrication (OF)** avec des ressources associées : **ressources humaines** et **opérations**.
2. L'application permet de **visualiser les opérations**.
3. L'utilisateur doit pouvoir **glisser-déposer une opération** et lui **associer une ressource humaine**.
4. Les opérations **peuvent se chevaucher** sur une même période.
5. L'application doit permettre d'**ajouter, modifier et éditer** des opérations et des ressources humaines. (Formulation d'origine ambiguë sur le troisième verbe : « supprimer » est possible, à confirmer.)

6. L'application doit aussi gérer des **machines** comme ressources, en plus des ressources humaines (confirmé par l'utilisateur le 2026-12-21, après lecture de la synthèse).

7. Pour le moment, les OF sont **ajoutés manuellement** dans l'application (réponse du 2026-12-21). Aucun lien ERP dans la première version.

## 2. Ce que la capture annote (texte présent sur l'image)

Titre : « Affichage d'un écran dynamique ».

**Tableau 1**
- Abscisse : numéro de semaine, jours, cases par demi-journée.
- Ordonnée : liste des OF.
- Cases à remplir : des opérations (exemples cités : appro, étude, prod, traitement, montage), prises dans une légende en haut à droite et posées par cliquer-glisser.

**Tableau 2**
- Abscisse : identique au tableau 1.
- Ordonnée : liste du personnel et des machines.
- Contenu : des OF, apportés par cliquer-glisser depuis le tableau du haut.

## 3. Ce que la maquette montre (observé, à confirmer point par point)

Rien dans cette section n'est une exigence tant que l'utilisateur ne l'a pas confirmé.

- **Tableau des OF** : colonnes N°, article, date de livraison ; frise sur cinq semaines, sept jours par semaine ; une ligne par OF portant une suite de barres colorées, une couleur par type d'opération (usinage, montage, électricité, mécanique, essais). Une barre affiche « Pliage N°1 Sylvain » avec un pictogramme d'alerte, ce qui suggère l'affichage du poste et de la personne sur l'opération.
- **Tableau des ressources** : deux onglets, « Machines » et « Ressources humaines ». Onglet Machines : colonnes poste/machine et opérations acceptées (exemple : Plieuse N°1 accepte Pliage) ; les barres portent le nom de l'opération et le numéro d'OF.
- **Panneau de droite** : palette d'opérations (débit, fraisage, pliage) ; « Modèle de planification » avec trois choix (SMALL, STANDARD, XL) ; « Indisponibilités » (machine indisponible, RH indisponible).
- **Menu de gauche** : Planif OF, Anomalies OF (avec compteur), ERP, Gamme article, Modèle OF.
- **Barre d'outils** : accueil, ajout, actualisation, annuler/rétablir, export, impression, paramètres, choix de langue, thème sombre, notifications, aide.

## 4. Écarts entre le message et la maquette

| Sujet | Message | Maquette |
|---|---|---|
| Ressources | Ressources humaines, puis machines confirmées | Ressources humaines et machines |
| Liste des opérations | Non précisée | Trois listes différentes selon l'endroit (frise, annotation, palette) |
| Modules | Planification | Aussi : anomalies, ERP, gamme article, modèles d'OF, indisponibilités |
| Confort | Non précisé | Annuler/rétablir, export, impression, multilingue, thème sombre |

## 5. Questions ouvertes

1. Origine de la maquette : logiciel existant à remplacer, outil dont on s'inspire, ou maquette interne ?
2. Périmètre de la première version : OF, opérations, RH et machines sont acquis ; faut-il aussi indisponibilités, anomalies, gamme article, modèles, lien ERP ?
3. Chevauchement : s'agit-il d'opérations d'un même OF en parallèle, d'une même personne sur deux opérations en même temps, ou des deux ? Dans le second cas : autorisé sans rien dire, autorisé avec alerte, ou interdit ?
4. Granularité : la demi-journée est-elle la plus petite unité ? Samedi et dimanche sont-ils planifiables ?
5. Troisième verbe de l'exigence 5 : éditer ou supprimer ?
6. Utilisateurs : combien, quels profils (qui modifie, qui consulte seulement), combien en même temps ?
7. « Écran dynamique » : s'agit-il d'un affichage en atelier, en lecture seule, qui se met à jour tout seul ?
8. Origine des OF : **répondu**, saisie manuelle pour le moment. Un import ultérieur reste à préciser le moment venu.
9. Liste des types d'opérations : fixe ou administrable par l'utilisateur ?

## 6. Hypothèses de travail (non confirmées)

Posées par Claude le 2026-12-21 faute de réponse, **uniquement pour dimensionner le choix de la stack**. Ce ne sont pas des règles métier : chacune devra être confirmée ou corrigée en phase 4 avant tout développement.

| # | Hypothèse | Pourquoi celle-ci |
|---|---|---|
| H1 | La première version couvre OF, opérations, personnes et machines. Indisponibilités, anomalies, gammes et modèles d'OF viennent ensuite. | Seuls ces quatre objets ont été exprimés. |
| H2 | Une personne ou une machine placée sur deux opérations qui se chevauchent : accepté, avec une alerte visuelle. | L'utilisateur a dit que les opérations peuvent se chevaucher ; la maquette montre un pictogramme d'alerte. |
| H3 | 2 à 5 personnes modifient le planning en même temps. | Le cadrage initial mentionne des modifications simultanées par plusieurs utilisateurs. |
| H4 | La demi-journée est la plus petite unité de planification. | Annotation de la maquette. |
| H5 | Un écran d'affichage en lecture seule se met à jour sans intervention. | Titre de la maquette : « Affichage d'un écran dynamique ». |

## 7. Enseignements pour le choix de la stack

- L'interface centrale est une frise de type Gantt avec glisser-déposer entre palette, tableau des OF et tableau des ressources : c'est le point technique dominant du projet et il se joue côté navigateur.
- Le serveur a un rôle classique : enregistrer, contrôler les droits, détecter les conflits. Compatible avec un mutualisé sans processus persistant.
- Un écran d'affichage qui se met à jour peut fonctionner par interrogation périodique du serveur, sans connexion permanente. À confirmer selon la réponse à la question 7.
- La gestion des modifications simultanées dépend des réponses aux questions 3 et 6.
