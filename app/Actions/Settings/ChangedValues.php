<?php

namespace App\Actions\Settings;

use Illuminate\Database\Eloquent\Model;

/**
 * Métadonnées de journal d'une modification du paramétrage (QA13) :
 * anciennes et nouvelles valeurs des seuls champs réellement modifiés, à
 * plat (« name.old », « name.new »...), en valeurs brutes de la base (clé
 * de palette pour une couleur). À appeler avant save().
 */
final class ChangedValues
{
    /**
     * @return array<string, scalar|null>
     */
    public static function of(Model $model): array
    {
        $metadata = [];

        foreach (array_keys($model->getDirty()) as $field) {
            $metadata["{$field}.old"] = $model->getRawOriginal($field);
            $metadata["{$field}.new"] = $model->getAttributes()[$field];
        }

        return $metadata;
    }
}
