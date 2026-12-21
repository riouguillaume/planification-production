# Base de données

**Statut : schéma non défini** (dépend de la phase 4).

## Règles

- MySQL, encodage `utf8mb4`.
- Clés primaires, clés étrangères et contraintes d'intégrité systématiques.
- Index justifiés par les requêtes réelles.
- Transactions pour toute opération touchant plusieurs tables.
- Toute modification du schéma passe par une migration versionnée.
- Aucune suppression destructive de données sans autorisation explicite.
- Gestion explicite des modifications simultanées de la planification (stratégie à décider par ADR).

## À documenter ici

- Schéma (tables, relations), tenu à jour à chaque migration
- Convention de nommage
- Procédure de sauvegarde et de restauration
