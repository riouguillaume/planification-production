# 0016 — Couleur d'un type d'opération : code hexadécimal, texte calculé

- Date : 2026-12-24
- Statut : Acceptée par l'utilisateur le 2026-12-24 (plan validé avant développement)

## Contexte

La couleur d'un type était une clé (`blue`, `sky_blue`…) parmi 8, fermée par une énumération PHP, une contrainte `CHECK` et huit classes CSS qui fixaient aussi la couleur du texte. L'utilisateur demande une vingtaine de teintes et n'importe quelle couleur personnalisée.

## Problème

Comment stocker et afficher une couleur quelconque, lisible, sans assouplir la CSP (ADR 0008 : aucun style en ligne) ?

## Solutions envisagées

1. **Garder les clés et ajouter une colonne** pour la couleur personnalisée : deux sources pour une même information.
2. **Stocker toujours le code « #RRGGBB »**, teinte prédéfinie ou non.

## Solution retenue

La solution 2.

- **Stockage** : `operation_types.color`, `VARCHAR(7)`, majuscules, forme vérifiée par la validation et par une contrainte `CHECK`. Pas d'unicité : plusieurs types partagent une couleur (A7).
- **Teintes prédéfinies** : 20, dans `App\Enums\OperationColor`. Les 8 premières sont inchangées. Les 12 autres ont été choisies par calcul (distance CIEDE2000, vision normale, deutéranopie et protanopie simulées), à l'écart de l'orange de la marque ; aucune paire nouvelle n'est plus proche que la plus proche des 8 premières.
- **Texte** : noir `#000000` ou blanc, le plus contrasté selon WCAG 2. Le minimum est de 4,58 pour 1 pour toute couleur. Avec l'encre `#111111`, il serait de 4,35, sous le seuil de 4,5.
- **Affichage** : dans la frise, variables CSS posées par le CSSOM ; dans les pages Blade, attribut `fill` d'un SVG. La CSP ne change pas.
- **Calcul en double**, PHP (`App\Support\HexColor`) et JavaScript (`planning/colors.js`) : une dizaine de lignes chacun, testés sur les mêmes valeurs.

## Conséquences

- **Migration** `2026_12_24_100000` : chaque clé prend sa teinte exacte. Une valeur inconnue arrête tout avant la première modification ; une migration interrompue peut être relancée.
- **Retour arrière avec perte** : une couleur qui n'est pas l'une des 8 d'origine devient « Gris ». Sauvegarder la base avant le déploiement.
- Déployer le code et la migration ensemble : l'ancien code ne lit pas les nouveaux codes, et inversement. Une frise restée ouverte pendant la mise à jour perd ses couleurs jusqu'à son rechargement.
- Le journal d'audit garde ses anciennes clés, affichées sous le nom de la teinte.
- Modifier une teinte prédéfinie dans le code ne change pas les types qui l'utilisent.
- Une couleur personnalisée peut être proche de l'orange de la marque ou d'une autre : accepté par l'utilisateur. Le nom reste écrit sur les barres de la frise et dans les info-bulles.
