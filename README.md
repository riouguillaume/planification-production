# Planification de production

Application web professionnelle de planification de production industrielle.

**État : phase de cadrage.** Aucun code applicatif n'existe encore. Voir `docs/PROJECT_STATUS.md`.

## Organisation du dépôt

| Emplacement | Contenu |
|---|---|
| `CLAUDE.md` | Instructions permanentes lues par Claude Code à chaque session |
| `.claude/agents/` | Agents spécialisés (un fichier par agent) |
| `.claude/skills/` | Commandes personnalisées (`/debut-session`, `/fin-session`, `/fonctionnalite`, `/adr`) |
| `docs/` | Mémoire documentaire du projet |
| `docs/decisions/` | Décisions d'architecture (ADR) |
| `docs/sessions/` | Comptes rendus de session |
| `docs/specifications/` | Spécifications fonctionnelles |
| `tests/` | Tests automatisés |

## Reprendre le projet

1. Ouvrir un terminal dans le dossier du dépôt et lancer `claude`.
2. Saisir `/debut-session`.
3. Suivre la prochaine action proposée.

Sans Claude Code : lire `docs/PROJECT_STATUS.md`, puis le dernier fichier de `docs/sessions/`.

## Configuration

Copier `.env.example` vers `.env` et renseigner les valeurs. Le fichier `.env` n'est jamais versionné.
