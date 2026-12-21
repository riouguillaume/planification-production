<?php

namespace App\Rules;

use App\Models\Machine;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nom de machine unique (A4, A-18), comparé comme le fait la base
 * (collation utf8mb4_unicode_ci : casse, accents et espaces de fin
 * ignorés, QA12 modifiée), la même règle que l'index UNIQUE.
 */
class UniqueMachineName implements ValidationRule
{
    public const MESSAGE = 'Une machine porte déjà ce nom.';

    public function __construct(private readonly ?Machine $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = Machine::query()
            ->where('name', $value)
            ->when($this->ignore, fn ($query, Machine $ignore) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($exists) {
            $fail(self::MESSAGE);
        }
    }
}
