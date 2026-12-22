<?php

namespace App\Http\Requests\Planning;

use App\Models\OperationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une opération d'une demi-journée (E7, E8, LD2, LD7 ;
 * conception des lots D et E, § 3). Tous les rôles y ont droit (G1, D-17) :
 * l'accès est contrôlé par le middleware auth et les contrôles globaux.
 *
 * - operation_type_id : type existant et non archivé (critère 11 de la
 *   section 6, D-3) ; revérifié sous verrou par l'action.
 * - manufacturing_order_id : entier ; l'existence de l'OF est constatée
 *   sous verrou par l'action (404 « Cet OF n'existe plus. », C-27).
 * - start : la fin (start + 1) reste dans les bornes de la modification.
 */
class StoreOperationRequest extends FormRequest
{
    public const UNAVAILABLE_TYPE_MESSAGE = "Ce type d'opération n'existe plus ou est archivé : choisissez un autre type.";

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'manufacturing_order_id' => ['bail', 'required', 'integer', 'min:1'],
            'operation_type_id' => [
                'bail', 'required', 'integer', 'min:1',
                Rule::exists(OperationType::class, 'id')->whereNull('archived_at'),
            ],
            'start' => OperationPeriodRules::halfDay(OperationPeriodRules::LIMIT - 1),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['operation_type_id.exists' => self::UNAVAILABLE_TYPE_MESSAGE];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return OperationPeriodRules::attributes();
    }

    public function manufacturingOrderId(): int
    {
        return (int) $this->validated('manufacturing_order_id');
    }

    public function operationTypeId(): int
    {
        return (int) $this->validated('operation_type_id');
    }

    public function start(): int
    {
        return (int) $this->validated('start');
    }
}
