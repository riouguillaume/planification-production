<?php

namespace App\Models;

use App\Models\Concerns\OccupiesHalfDays;
use Database\Factories\HrEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entrée de planning RH : une personne, une catégorie, une période, sans OF
 * (spécification 002, section 21, LK2 ; ADR 0018).
 *
 * Demi-journées en index entiers (App\Support\HalfDay) ; end_half_day est
 * exclusif. La personne et la version (concurrence optimiste) ne sont pas
 * assignables en masse.
 *
 * @property int $id
 * @property int $person_id
 * @property int $hr_category_id
 * @property int $start_half_day
 * @property int $end_half_day
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Person $person
 * @property-read HrCategory $category
 */
#[Fillable(['hr_category_id', 'start_half_day', 'end_half_day'])]
class HrEntry extends Model
{
    /** @use HasFactory<HrEntryFactory> */
    use HasFactory, OccupiesHalfDays;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'person_id' => 'integer',
            'hr_category_id' => 'integer',
            'start_half_day' => 'integer',
            'end_half_day' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<HrCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(HrCategory::class, 'hr_category_id');
    }
}
