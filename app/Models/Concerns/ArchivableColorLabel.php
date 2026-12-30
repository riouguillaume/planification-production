<?php

namespace App\Models\Concerns;

use App\Enums\OperationColor;
use App\Support\HexColor;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

/**
 * Élément du paramétrage nommé, coloré et archivable : type d'opération
 * (E15, E16 bis) et catégorie RH (LK1). Colonnes name, color et archived_at,
 * cette dernière à convertir en date par le modèle.
 */
trait ArchivableColorLabel
{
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
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }
}
