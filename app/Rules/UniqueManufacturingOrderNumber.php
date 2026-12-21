<?php

namespace App\Rules;

use App\Models\ManufacturingOrder;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Numéro d'OF unique, OF terminés compris (E2 quater, G6, QC13, C-15).
 *
 * La comparaison est celle de la base (collation utf8mb4_unicode_ci :
 * casse, accents et espaces de fin ignorés ; espaces de début retirés avant
 * validation), la même que celle de l'index UNIQUE : le message et la
 * contrainte disent toujours la même chose. La ponctuation reste
 * significative : « OF12 » et « OF-12 » peuvent coexister (C-44).
 */
class UniqueManufacturingOrderNumber implements ValidationRule
{
    public const MESSAGE = 'Un OF porte déjà ce numéro.';

    public function __construct(private readonly ?ManufacturingOrder $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = ManufacturingOrder::query()
            ->where('number', $value)
            ->when($this->ignore, fn ($query, ManufacturingOrder $ignore) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($exists) {
            $fail(self::MESSAGE);
        }
    }
}
