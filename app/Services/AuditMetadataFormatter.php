<?php

namespace App\Services;

use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Support\HexColor;

/**
 * Présentation en français des métadonnées d'une entrée du journal (page
 * Journal, A-26) : les clés techniques stockées en anglais (« name.old »,
 * « color.new », « role »...) ne sont jamais affichées brutes lorsqu'elles
 * sont connues ; une clé inconnue reste affichée telle quelle plutôt que
 * d'être masquée.
 *
 * Les valeurs techniques connues (motif, portée, origine, champs d'un
 * compte) sont traduites par lang/fr/audit.php, sans modifier les valeurs
 * stockées ; une valeur inconnue est affichée telle quelle.
 *
 * Pour une modification du paramétrage, les paires « <champ>.old » et
 * « <champ>.new » sont réunies sur une ligne « Champ : avant → après ».
 */
class AuditMetadataFormatter
{
    /**
     * Clés de palette des entrées antérieures à l'ADR 0016, jamais réécrites.
     */
    private const LEGACY_COLORS = [
        'blue' => OperationColor::Blue,
        'green' => OperationColor::Green,
        'pink' => OperationColor::Pink,
        'sky_blue' => OperationColor::SkyBlue,
        'yellow' => OperationColor::Yellow,
        'purple' => OperationColor::Purple,
        'teal' => OperationColor::Teal,
        'gray' => OperationColor::Gray,
    ];

    /**
     * Libellés des clés de métadonnées simples.
     */
    private const KEY_LABELS = [
        'id' => 'Identifiant',
        'role' => 'Rôle',
        'from' => 'Ancien rôle',
        'to' => 'Nouveau rôle',
        'reason' => 'Motif',
        'scope' => 'Portée',
        'source' => 'Origine',
        'fields' => 'Champs modifiés',
        'remembered' => 'Session prolongée',
        'deleted_operations' => 'Opérations supprimées',
        'merged_into' => 'Fusionnée dans',
        'moved_operations' => 'Opérations réaffectées',
        'created' => 'OF créés',
        'updated' => 'OF mis à jour',
        'unchanged' => 'OF inchangés',
        'ignored' => 'Lignes ignorées',
        'manufacturing_order_number' => 'OF',
        'operation_type' => "Type d'opération",
        'period' => 'Période',
        'old_period' => 'Ancienne période',
        'new_period' => 'Nouvelle période',
        'assignments' => 'Affectations',
        'comment' => 'Commentaire',
        'category' => 'Catégorie',
        'purged_entries' => 'Entrées RH supprimées',
        'retention_months' => 'Conservation (mois)',
        // Entrées antérieures au 2026-12-22 seulement : plus écrites depuis.
        'people_added' => 'Personnes ajoutées',
        'people_removed' => 'Personnes retirées',
        'machines_added' => 'Machines ajoutées',
        'machines_removed' => 'Machines retirées',
    ];

    /**
     * Libellés des champs du paramétrage (clés « <champ>.old / .new »).
     */
    private const FIELD_LABELS = [
        'name' => 'Nom',
        'color' => 'Couleur',
        'last_name' => 'Nom',
        'first_name' => 'Prénom',
        'description' => 'Descriptif',
        'number' => 'Numéro',
        'customer' => 'Client',
        'delivery_date' => 'Délai',
    ];

    /**
     * Clés dont la valeur est un rôle.
     */
    private const ROLE_KEYS = ['role', 'from', 'to'];

    /**
     * Élément concerné (metadata.label, ou le numéro de l'OF pour une
     * opération), affiché dans la colonne de l'élément concerné à défaut de
     * compte.
     */
    public function element(AuditLog $entry): ?string
    {
        $label = $entry->metadata['label'] ?? $entry->metadata['manufacturing_order_number'] ?? null;

        return is_scalar($label) ? (string) $label : null;
    }

    /**
     * Détails lisibles, une chaîne par information (sans le libellé de
     * l'élément, déjà affiché par element()).
     *
     * @return list<string>
     */
    public function details(AuditLog $entry): array
    {
        $lines = [];
        $changes = [];

        foreach ($entry->metadata ?? [] as $key => $value) {
            $key = (string) $key;

            if ($key === 'label' || ($key === 'manufacturing_order_number' && ! isset($entry->metadata['label']))) {
                continue;
            }

            if (preg_match('/^(.+)\.(old|new)$/', $key, $matches) === 1) {
                $changes[$matches[1]][$matches[2]] = $value;

                continue;
            }

            $lines[] = (self::KEY_LABELS[$key] ?? $key).' : '.$this->value($key, $value);
        }

        foreach ($changes as $field => $change) {
            $lines[] = (self::FIELD_LABELS[$field] ?? $field).' : '
                .$this->value($field, $change['old'] ?? null).' → '.$this->value($field, $change['new'] ?? null);
        }

        return $lines;
    }

    private function value(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '(vide)';
        }

        if (is_bool($value)) {
            return $value ? 'oui' : 'non';
        }

        if (! is_scalar($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if ($key === 'color') {
            return HexColor::label((self::LEGACY_COLORS[(string) $value] ?? null)?->value ?? (string) $value);
        }

        if ($key === 'delivery_date' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $date) === 1) {
            return "{$date[3]}/{$date[2]}/{$date[1]}";
        }

        if (in_array($key, self::ROLE_KEYS, true)) {
            return Role::tryFrom((string) $value)?->label() ?? (string) $value;
        }

        if ($key === 'fields') {
            return implode(', ', array_map(
                fn (string $field) => $this->translated('audit.account_fields', $field),
                explode(',', (string) $value),
            ));
        }

        return $this->translated("audit.values.{$key}", (string) $value);
    }

    /**
     * Libellé français d'une valeur technique (lang/fr/audit.php), ou la
     * valeur telle quelle si elle est inconnue (échappée à l'affichage par
     * la vue).
     */
    private function translated(string $group, string $value): string
    {
        $labels = trans($group);

        return is_array($labels) && is_string($labels[$value] ?? null) ? $labels[$value] : $value;
    }
}
