<?php

namespace App\Http\Resources;

use App\Models\ManufacturingOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON unique d'un OF (conception du lot C, § 3.2), partagée
 * par la lecture de la fenêtre et les actions sur les OF.
 *
 * @mixin ManufacturingOrder
 */
class ManufacturingOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'description' => $this->description,
            'customer' => $this->customer,
            // Date civile « AAAA-MM-JJ » ou null (003, R4).
            'delivery_date' => $this->delivery_date,
            'completed' => $this->isCompleted(),
            'position' => $this->position,
            'version' => $this->version,
            // Total de l'OF, toutes dates (confirmation de suppression, C-17).
            'operations_count' => (int) ($this->operations_count ?? $this->operations()->count()),
        ];
    }
}
