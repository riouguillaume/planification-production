# Dette technique

### DT-001 — Versions locales différentes de la production
- Créée le : 2026-12-21
- Description : le poste est en PHP 8.3.6 (cible de production : 8.4) et en MySQL 8.3.0, une version « Innovation » qui n'est plus maintenue. La version MySQL d'OVH est inconnue.
- Raison du compromis : démarrer le développement avec les outils déjà installés (décision de l'utilisateur pour PHP).
- Risque si non traitée : un comportement validé en local diffère en production (fonctions PHP, syntaxe SQL, collations, optimiseur).
- Piste de résolution : relever la version MySQL d'OVH, aligner WampServer (addons PHP 8.4 et MySQL correspondants), relancer toute la suite de tests avant la première mise en production.

## Format

```
### DT-001 — Titre
- Créée le :
- Description :
- Raison du compromis :
- Risque si non traitée :
- Piste de résolution :
```
