# Dette technique

### DT-001 — Versions locales différentes de la production
- Créée le : 2026-12-21
- Description : le poste est en PHP 8.3.6 (cible de production : 8.4) et en MySQL 8.3.0, une version « Innovation » qui n'est plus maintenue. La version MySQL d'OVH est inconnue.
- Raison du compromis : démarrer le développement avec les outils déjà installés (décision de l'utilisateur pour PHP).
- Risque si non traitée : un comportement validé en local diffère en production (fonctions PHP, syntaxe SQL, collations, optimiseur).
- Piste de résolution : relever la version MySQL d'OVH, aligner WampServer (addons PHP 8.4 et MySQL correspondants), relancer toute la suite de tests avant la première mise en production.

### DT-002 — Comportements de sécurité non vérifiables hors OVH
- Créée le : 2026-12-21
- Description : adresse IP vue par PHP derrière la passerelle OVH, détection du HTTPS, et temps de hachage bcrypt (risque d'énumération par le temps sur « mot de passe oublié » si le hachage dépasse la Timebox de 200 ms) n'ont pas pu être mesurés.
- Raison du compromis : pas d'environnement OVH disponible pendant le développement.
- Risque si non traitée : une IP commune bloquerait tout le monde via la limite par IP ; fuite d'existence de compte par le temps.
- Piste de résolution : mesures lors de la préparation de la mise en production (`DEPLOYMENT.md`).

### DT-003 — Normalisation Unicode de l'e-mail de connexion
- Créée le : 2026-12-21
- Description : la collation `utf8mb4_unicode_ci` assimile des variantes Unicode d'une adresse que la clé du limiteur e-mail + IP ne normalise peut-être pas (constat supposé, non testé).
- Raison du compromis : impact limité par la limite par IP seule et par le TOTP.
- Risque si non traitée : contournement partiel du limiteur e-mail + IP.
- Piste de résolution : restreindre l'e-mail de connexion à l'ASCII, ou collation binaire sur `users.email`, avec test.

### DT-004 — Concurrence non testée automatiquement
- Créée le : 2026-12-21
- Description : la règle des deux super administrateurs (désactivation, rétrogradation, réinitialisation du TOTP) repose sur `lockForUpdate` ; non testable en PHPUnit mono-processus.
- Raison du compromis : vérification par revue de code.
- Risque si non traitée : régression silencieuse si le verrou est retiré.
- Piste de résolution : test d'intégration à deux processus, ou vérification systématique en revue.

### DT-005 — Police Montserrat en TTF (745 Ko)
- Créée le : 2026-12-21
- Description : la police variable est embarquée au format TTF.
- Raison du compromis : pas d'outil de conversion sans dépendance.
- Risque si non traitée : premier chargement plus lent.
- Piste de résolution : conversion en WOFF2 (gain d'environ 60 %), éventuellement sous-ensemble latin.

### DT-006 — Pas de test d'intégration des écrans à plusieurs onglets
- Créée le : 2026-12-21
- Description : « dernier enregistrement l'emporte » et « élément supprimé entre-temps » sont testés au niveau des requêtes HTTP successives, pas dans un vrai navigateur à deux onglets.
- Raison du compromis : pas d'outil de test navigateur dans le projet.
- Risque si non traitée : régression d'affichage non détectée.
- Piste de résolution : recette manuelle ; outil de test navigateur à décider avec l'outil de test JavaScript du lot C.

## Format

```
### DT-001 — Titre
- Créée le :
- Description :
- Raison du compromis :
- Risque si non traitée :
- Piste de résolution :
```
