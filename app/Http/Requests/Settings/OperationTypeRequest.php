<?php

namespace App\Http\Requests\Settings;

use App\Models\OperationType;
use App\Rules\UniqueOperationTypeName;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Création et modification d'un type d'opération.
 */
class OperationTypeRequest extends ColorLabelRequest
{
    protected function uniqueName(): ValidationRule
    {
        $current = $this->route('operation_type');

        return new UniqueOperationTypeName($current instanceof OperationType ? $current : null);
    }
}
