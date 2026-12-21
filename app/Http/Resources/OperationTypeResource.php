<?php

namespace App\Http\Resources;

use App\Models\OperationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'un type d'opération sur la frise (conception du
 * lot C, § 3.2) : nom et clé de couleur de la palette actuels.
 *
 * @mixin OperationType
 */
class OperationTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color->value,
            'archived' => $this->isArchived(),
        ];
    }
}
