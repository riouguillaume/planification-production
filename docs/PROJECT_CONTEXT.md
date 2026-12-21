# Contexte du projet

## Vision

Application web professionnelle de gestion et de planification de la production industrielle, destinée à un usage quotidien.

## Qualités attendues

Moderne, intuitive, performante, sécurisée, maintenable, évolutive, modulaire, responsive.

## Contraintes

- Hébergement mutualisé OVHcloud : fichiers, frontend, backend, base MySQL et documents utilisateurs au même endroit. Détail dans `HOSTING_OVH.md`.
- Base de données MySQL.
- Solution autonome : aucun service externe payant sans justification et validation.
- Projet maintenu principalement par une personne, développé avec Claude sur plusieurs mois.
- Poste de développement sous Windows 11.
- Développement local sous WampServer (Apache, PHP, MySQL) sur ce poste, décision de l'utilisateur du 2026-12-21. Conséquence : le backend sera en PHP ; la phase 1 compare des architectures PHP. Les versions de PHP et de MySQL de WampServer doivent être alignées sur celles de l'hébergement OVH.
- Plusieurs utilisateurs peuvent modifier la planification en même temps : la gestion de la concurrence est un sujet de conception à part entière.

## Périmètre fonctionnel

**Non défini à ce stade.** Les besoins métier et les règles de gestion seront communiqués en phase 4. Aucune fonctionnalité métier ne doit être développée ni supposée avant.

## Parties prenantes

- Guillaume Riou : commanditaire, responsable SI, valide toutes les décisions structurantes.

## Phases

Voir `ROADMAP.md`.
