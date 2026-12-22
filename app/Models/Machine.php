<?php

namespace App\Models;

use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Machine du paramétrage (E11, E14 ter ; spécification 002, lot A) : nom
 * unique (A4) et descriptif libre facultatif.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description'])]
class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use HasFactory;

    /**
     * Espaces de début et de fin retirés à l'enregistrement (QA12).
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::trim($value));
    }

    /**
     * Descriptif vide enregistré comme absent (NULL).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function description(): Attribute
    {
        return Attribute::make(set: function (?string $value): ?string {
            $value = $value === null ? '' : Str::trim($value);

            return $value === '' ? null : $value;
        });
    }

    /**
     * Opérations auxquelles la machine est affectée (lot E, LE1).
     *
     * @return BelongsToMany<Operation, $this>
     */
    public function operations(): BelongsToMany
    {
        return $this->belongsToMany(Operation::class);
    }
}
