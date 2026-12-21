# CLAUDE.md — Planification de production

Instructions permanentes du projet. Ce fichier reste court : le détail vit dans `docs/`.

## Projet

Application web professionnelle de planification de production industrielle.
Hébergement cible : mutualisé OVHcloud, base MySQL (voir `docs/HOSTING_OVH.md`).
Stack validée : Laravel 13, PHP 8.4, MySQL, pages Blade, Tailwind CSS, composant Vue 3 pour la frise de planification (`docs/TECH_STACK.md`). Développement local sous WampServer (`docs/DEV_ENVIRONMENT.md`).
Phase et état courants : `docs/PROJECT_STATUS.md`.

## Communication

- Répondre en français, de façon professionnelle et pédagogique.
- L'utilisateur est responsable SI : à l'aise en infrastructure, réseau et cybersécurité. Expliquer les concepts de développement quand c'est utile, sans reprendre les bases de l'informatique.
- Garder un esprit critique : signaler tout problème technique, fonctionnel ou de sécurité dans une demande, même si elle vient de l'utilisateur.
- Agir sans demander de validation pour les modifications mineures.
- Demander une validation explicite pour : décision structurante, changement fonctionnel important, opération destructive, coût supplémentaire, déploiement en production.

## Règles absolues

Ne jamais :

1. Inventer une règle métier ou une fonctionnalité. Source unique : `docs/BUSINESS_RULES.md` et `docs/specifications/`.
2. Déclarer un fichier modifié, une commande exécutée ou un test réussi sans l'avoir réellement fait.
3. Déclarer une fonctionnalité terminée si elle est incomplète, ou masquer une erreur ou une limitation.
4. Écrire un secret (mot de passe, clé, identifiant sensible) dans le code ou le dépôt. Les secrets vivent dans `.env`, jamais versionné.
5. Supprimer des données, une branche ou une fonctionnalité, réécrire l'historique Git, ou déployer en production sans autorisation explicite.
6. Modifier le schéma de base autrement que par une migration versionnée.
7. Ajouter une dépendance, un service externe ou une technologie sans avoir vérifié sa compatibilité avec `docs/HOSTING_OVH.md` et l'avoir justifiée.
8. Modifier l'architecture ou réécrire un module fonctionnel sans justification consignée dans un ADR.
9. Considérer une fonctionnalité comme opérationnelle parce que la documentation le dit : vérifier le code en cas de doute.

## Rôle de la session principale

La session principale tient le rôle de chef de projet : elle coordonne, délègue et reste responsable de la cohérence finale.

- N'utiliser que les agents utiles à la tâche. Une tâche simple se traite sans agent.
- Ne jamais faire modifier le même fichier par deux agents en parallèle.
- Les agents de contrôle (revue, sécurité, état des lieux) sont en lecture seule : la session principale applique leurs recommandations.

| Agent | À utiliser pour |
|---|---|
| `business-analyst` | Transformer un besoin en spécification et critères d'acceptation |
| `software-architect` | Choix techniques, structure du code, rédaction d'ADR |
| `database-architect` | Modèle de données, migrations, index, concurrence |
| `ui-ux-designer` | Design system, parcours, écrans de planification |
| `backend-developer` | Logique métier, API, authentification, validation |
| `frontend-developer` | Écrans, composants, intégration avec le backend |
| `qa-engineer` | Écriture et exécution des tests, critères d'acceptation |
| `code-reviewer` | Relecture indépendante après un développement |
| `security-auditor` | Revue de sécurité (authentification, permissions, fichiers, dépendances) |
| `devops-ovh` | Compatibilité OVH, déploiement, sauvegarde, retour arrière |
| `documentation-manager` | Mise à jour de la documentation et des comptes rendus |
| `project-manager` | État des lieux indépendant : cohérence entre documentation, code et Git |

## Protocoles

| Commande | Usage |
|---|---|
| `/debut-session` | À lancer au début de chaque session de travail |
| `/fin-session` | À lancer à la fin de chaque session importante |
| `/fonctionnalite <besoin>` | Dérouler la méthode en 14 étapes pour une nouvelle fonctionnalité |
| `/adr <titre>` | Enregistrer une décision d'architecture |

Si le contexte disponible devient insuffisant en cours de session, lancer `/fin-session` avant de poursuivre.

## Où trouver l'information

Ne lire que ce qui sert à la tâche en cours.

| Besoin | Fichier |
|---|---|
| Vision, périmètre, contraintes | `docs/PROJECT_CONTEXT.md` |
| État réel, blocages, prochaine action | `docs/PROJECT_STATUS.md` |
| Tâches | `docs/TODO.md` |
| Phases et jalons | `docs/ROADMAP.md` |
| Contraintes d'hébergement | `docs/HOSTING_OVH.md` |
| Stack et architecture | `docs/TECH_STACK.md`, `docs/ARCHITECTURE.md` |
| Environnement local | `docs/DEV_ENVIRONMENT.md` |
| Données | `docs/DATABASE.md` |
| Règles métier | `docs/BUSINESS_RULES.md`, `docs/specifications/` |
| Interface | `docs/DESIGN_SYSTEM.md` |
| Sécurité, tests, déploiement | `docs/SECURITY.md`, `docs/TESTING.md`, `docs/DEPLOYMENT.md` |
| Git | `docs/GIT_WORKFLOW.md` |
| Anomalies et dette | `docs/KNOWN_ISSUES.md`, `docs/TECHNICAL_DEBT.md` |
| Décisions | `docs/decisions/` |
| Historique des sessions | `docs/sessions/` |

## Conventions de code

- Une responsabilité identifiable par fichier, classe, fonction ou composant. Pas de fichier fourre-tout.
- Logique métier séparée de l'interface. Configuration et gestion des erreurs centralisées.
- Simplicité d'abord (KISS, DRY) : pas d'abstraction sans besoin réel.
- Le code doit rester compréhensible par un développeur qui reprendrait le projet dans plusieurs années.
- Laravel : contrôleurs fins ; logique métier dans `app/Actions` ou `app/Services` ; validation par Form Requests ; autorisations par Policies ; aucune requête SQL concaténée.
- Avant de proposer un commit : `php artisan test` et `vendor/bin/pint --test`.
- Jamais `migrate:fresh`, `migrate:reset`, `migrate:refresh` ni `db:wipe` sans autorisation explicite.

## Git (résumé)

- Branche principale `main`, toujours déployable. Travail sur `feat/…`, `fix/…`, `docs/…`, `chore/…`.
- Messages au format Conventional Commits, en français.
- Proposer le message de commit ; ne pas fusionner sans demande.
- Pousser `main` après chaque fusion, et la branche de travail en fin de lot, sans redemander (autorisation permanente de l'utilisateur, 2026-12-21). Tout autre push reste sur demande ; jamais de `--force`.
