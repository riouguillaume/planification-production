<?php

namespace App\Http\Requests\Settings;

use App\Enums\OperationColor;
use App\Models\OperationType;
use App\Rules\SingleLinePrintableText;
use App\Rules\UniqueOperationTypeName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création et modification d'un type d'opération (E15, E16 bis, A3, A5,
 * A6, QA12). Tous les rôles y ont droit (A9, G1) : l'accès est contrôlé par
 * le middleware auth et les contrôles globaux (compte actif, TOTP).
 *
 * Les espaces de début et de fin sont retirés par le middleware TrimStrings
 * avant validation : la longueur est comptée après ce retrait (QA12).
 */
class OperationTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $current = $this->route('operation_type');

        return [
            'name' => [
                'bail', 'required', 'string', 'max:50', new SingleLinePrintableText,
                new UniqueOperationTypeName($current instanceof OperationType ? $current : null),
            ],
            'color' => ['required', Rule::enum(OperationColor::class)],
        ];
    }

    /**
     * @return array{name: string, color: OperationColor}
     */
    public function operationTypeData(): array
    {
        return [
            'name' => $this->validated('name'),
            'color' => OperationColor::from($this->validated('color')),
        ];
    }
}
