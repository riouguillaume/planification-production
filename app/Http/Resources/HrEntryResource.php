<?php

namespace App\Http\Resources;

use App\Models\HrEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Entrée RH dans la frise (section 21, LK2) : demi-journées réelles, end
 * exclusif, version pour la concurrence optimiste.
 *
 * @mixin HrEntry
 */
class HrEntryResource extends JsonResource
{
    /**
     * @return array<string, int>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'person_id' => $this->person_id,
            'hr_category_id' => $this->hr_category_id,
            'start' => $this->start_half_day,
            'end' => $this->end_half_day,
            'version' => $this->version,
        ];
    }
}
