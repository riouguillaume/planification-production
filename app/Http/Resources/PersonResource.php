<?php

namespace App\Http\Resources;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Personne dans la lecture de la fenêtre de la frise (lot E, LE1, LE3 ;
 * conception des lots D et E, § 2) : nom et prénom actuels (LE8), et état
 * déduit du compte lié (ADR 0014).
 *
 * @mixin Person
 */
class PersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'last_name' => $this->last_name,
            'first_name' => $this->first_name,
            'active' => $this->resource->isActive(),
        ];
    }
}
