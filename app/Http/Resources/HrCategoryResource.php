<?php

namespace App\Http\Resources;

use App\Models\HrCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Catégorie RH dans la frise (section 21, LK1) : nom et couleur actuels.
 *
 * @mixin HrCategory
 */
class HrCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'archived' => $this->isArchived(),
        ];
    }
}
