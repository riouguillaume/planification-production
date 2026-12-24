<?php

namespace App\Models;

use App\Enums\OperationColor;
use App\Support\HexColor;
use Database\Factories\OperationTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Type d'opération du paramétrage (E15, E16, E16 bis ; spécification 002, lot A).
 *
 * La date d'archivage n'est pas assignable en masse : elle ne change que par
 * des actions métier (rétablissement au lot A, archivage au lot D).
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'color'])]
class OperationType extends Model
{
    /** @use HasFactory<OperationTypeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Espaces et caractères invisibles de début et de fin retirés à
     * l'enregistrement (QA12), quelle que soit l'origine de la donnée.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::trim($value));
    }

    /**
     * Couleur « #RRGGBB » en majuscules (ADR 0016) ; une teinte prédéfinie
     * peut être donnée par son énumération.
     *
     * @return Attribute<string, string|OperationColor>
     */
    protected function color(): Attribute
    {
        return Attribute::make(set: fn (string|OperationColor $value): string => $value instanceof OperationColor
            ? $value->value
            : HexColor::normalize($value));
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * @param  Builder<OperationType>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<OperationType>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }
}
