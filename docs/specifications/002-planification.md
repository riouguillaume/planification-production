# 002 — Planification des ordres de fabrication

- Statut : **brouillon avancé, à valider**. Les sections 2 et 3 sont acquises (réponses de l'utilisateur du 2026-12-21) ; il reste une proposition (section 4) et trois questions (section 4 bis). Aucun développement avant validation.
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

## 4. Proposition de l'architecte encore en attente

| # | Proposition | Motif |
|---|---|---|
| P8 | Le tableau des ressources est en consultation seule : les affectations se modifient depuis la fenêtre de détail de l'opération (E13). | Un seul endroit pour modifier, donc un seul comportement à apprendre et à tester. |

## 4 bis. Questions encore ouvertes

1. **Écran d'atelier** : affichage permanent en lecture seule, à spécifier à part (spécification 003).
2. **Personne ou machine supprimable** : une ressource affectée uniquement à des opérations d'OF terminés bloque-t-elle encore sa suppression ? En l'état de E14 septies, oui.
3. **Détail du journal** (E16 ter) : simple liste consultable par les administrateurs, comme le journal des connexions ?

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
