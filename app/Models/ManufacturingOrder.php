<?php

namespace App\Models;

use Database\Factories\ManufacturingOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Ordre de fabrication (OF ; spécification 002, E1, E2, G5, G6 ; lot C).
 *
 * La date de fin, la position et la version ne sont pas assignables en
 * masse : elles ne changent que par des actions métier (terminer, rouvrir,
 * réordonner, concurrence optimiste G8).
 *
 * @property int $id
 * @property string $number
 * @property string|null $description
 * @property string|null $customer
 * @property string|null $delivery_date Date civile « AAAA-MM-JJ », sans fuseau (003, R4)
 * @property Carbon|null $completed_at
 * @property int $position
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $operations_count
 */
#[Fillable(['number', 'description', 'customer', 'delivery_date'])]
class ManufacturingOrder extends Model
{
    /** @use HasFactory<ManufacturingOrderFactory> */
    use HasFactory;

    /**
     * Écart entre deux positions consécutives de l'ordre manuel (conception
     * du lot C, § 2.3).
     */
    public const POSITION_STEP = 1024;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'position' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * Espaces et caractères invisibles de début et de fin retirés à
     * l'enregistrement (C-14), quelle que soit l'origine de la donnée.
     *
     * @return Attribute<string, string>
     */
    protected function number(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::trim($value));
    }

    /**
     * Description facultative : vide après retrait des espaces, elle est
     * enregistrée nulle (G5).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function description(): Attribute
    {
        return $this->optionalText();
    }

    /**
     * Client facultatif, même règle que la description (003, R21).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function customer(): Attribute
    {
        return $this->optionalText();
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    private function optionalText(): Attribute
    {
        return Attribute::make(set: function (?string $value): ?string {
            $value = $value === null ? '' : Str::trim($value);

            return $value === '' ? null : $value;
        });
    }

    /**
     * @return HasMany<Operation, $this>
     */
    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * OF non terminés.
     *
     * @param  Builder<ManufacturingOrder>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    /**
     * OF terminés.
     *
     * @param  Builder<ManufacturingOrder>  $query
     */
    #[Scope]
    protected function completed(Builder $query): void
    {
        $query->whereNotNull('completed_at');
    }

    /**
     * Ordre des lignes de la frise : position, puis identifiant.
     *
     * @param  Builder<ManufacturingOrder>  $query
     */
    #[Scope]
    protected function inDisplayOrder(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
