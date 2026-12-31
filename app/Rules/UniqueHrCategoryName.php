<?php

namespace App\Rules;

use App\Models\HrCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nom de catégorie RH unique, catégories archivées comprises (LK1) : même
 * comparaison que l'index UNIQUE de la base (UniqueOperationTypeName).
 */
class UniqueHrCategoryName implements ValidationRule
{
    public const ACTIVE_MESSAGE = 'Une catégorie RH porte déjà ce nom.';

    public const ARCHIVED_MESSAGE = "Une catégorie RH archivée porte déjà ce nom : rétablissez-la plutôt que d'en créer une nouvelle.";

    public function __construct(private readonly ?HrCategory $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $conflict = HrCategory::query()
            ->where('name', $value)
            ->when($this->ignore, fn ($query, HrCategory $ignore) => $query->whereKeyNot($ignore->getKey()))
            ->first();

        if ($conflict !== null) {
            $fail($conflict->isArchived() ? self::ARCHIVED_MESSAGE : self::ACTIVE_MESSAGE);
        }
    }
}
