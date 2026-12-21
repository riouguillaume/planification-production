<?php

namespace App\Rules;

use App\Models\OperationType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nom de type d'opération unique, types archivés compris (A3, A-6).
 *
 * La comparaison est celle de la base (collation utf8mb4_unicode_ci :
 * casse, accents et espaces de fin ignorés, QA12 modifiée), la même que
 * celle de l'index UNIQUE : le message et la contrainte disent toujours la
 * même chose. Le type en conflit choisit le message (QA3).
 */
class UniqueOperationTypeName implements ValidationRule
{
    public const ACTIVE_MESSAGE = "Un type d'opération porte déjà ce nom.";

    public const ARCHIVED_MESSAGE = "Un type d'opération archivé porte déjà ce nom : rétablissez-le plutôt que d'en créer un nouveau.";

    public function __construct(private readonly ?OperationType $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $conflict = OperationType::query()
            ->where('name', $value)
            ->when($this->ignore, fn ($query, OperationType $ignore) => $query->whereKeyNot($ignore->getKey()))
            ->first();

        if ($conflict !== null) {
            $fail($conflict->isArchived() ? self::ARCHIVED_MESSAGE : self::ACTIVE_MESSAGE);
        }
    }
}
