<?php

namespace App\Http\Requests\Settings;

use App\Models\HrCategory;
use App\Rules\UniqueHrCategoryName;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Création et modification d'une catégorie RH (LK1).
 */
class HrCategoryRequest extends ColorLabelRequest
{
    protected function uniqueName(): ValidationRule
    {
        $current = $this->route('hr_category');

        return new UniqueHrCategoryName($current instanceof HrCategory ? $current : null);
    }
}
