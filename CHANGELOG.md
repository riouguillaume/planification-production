# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Versionnement sémantique.

## [Non publié]

### Ajouté

- Socle documentaire du projet (`CLAUDE.md`, `docs/`).
- Agents spécialisés Claude Code (`.claude/agents/`).
- Commandes de session, de fonctionnalité et d'ADR (`.claude/skills/`).
- Squelette Laravel 13.48.0 (PHP ^8.3, Vite 7, Tailwind CSS 4), sans kit de démarrage.
- Configuration : langue française, fuseau Europe/Paris, MySQL avec InnoDB imposé, tests sur la base MySQL `planification_test`.

### Modifié

- `.gitignore` et `.gitattributes` fusionnés avec ceux de Laravel.
- `.env.example` remplacé par celui de Laravel, adapté au projet.
