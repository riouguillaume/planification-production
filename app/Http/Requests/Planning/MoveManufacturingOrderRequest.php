<?php

namespace App\Http\Requests\Planning;

use App\Models\ManufacturingOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Déplacement d'une ligne d'OF (C-21, C-22 ; conception du lot C, § 3.3) :
 * l'OF servant d'ancre et la place par rapport à lui. Tous les rôles y ont
 * droit (G1).
 *
 * L'existence de l'ancre n'est pas validée ici : une ancre supprimée
 * entre-temps est un conflit (409 « order_changed »), constaté sous verrou
 * par l'action. Un OF ne peut pas servir d'ancre à lui-même (422).
 */
class MoveManufacturingOrderRequest extends FormRequest
{
    public const PLACEMENTS = ['before', 'after'];

    public const SELF_ANCHOR_MESSAGE = 'Un OF ne peut pas être placé par rapport à lui-même.';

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
            'anchor_id' => ['bail', 'required', 'integer', 'min:1', Rule::notIn([$this->movedOrder()->id])],
            'placement' => ['required', 'string', Rule::in(self::PLACEMENTS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['anchor_id.not_in' => self::SELF_ANCHOR_MESSAGE];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'anchor_id' => 'OF de référence',
            'placement' => 'placement',
        ];
    }

    public function anchorId(): int
    {
        return (int) $this->validated('anchor_id');
    }

    /**
     * @return 'before'|'after'
     */
    public function placement(): string
    {
        return $this->validated('placement') === 'before' ? 'before' : 'after';
    }

    private function movedOrder(): ManufacturingOrder
    {
        /** @var ManufacturingOrder $order */
        $order = $this->route('manufacturing_order');

        return $order;
    }
}
