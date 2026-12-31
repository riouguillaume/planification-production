<?php

namespace App\Models;

use App\Models\Concerns\ArchivableColorLabel;
use Database\Factories\HrCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Catégorie d'entrée de planning RH (congés, absence, formation… ;
 * spécification 002, section 21, LK1). La date d'archivage n'est pas
 * assignable en masse.
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'color'])]
class HrCategory extends Model
{
    /** @use HasFactory<HrCategoryFactory> */
    use ArchivableColorLabel, HasFactory;

    /**
     * Rappel affiché dans le paramétrage (LK9) : une absence nominative peut
     * révéler l'état de santé d'un salarié.
     */
    public const PRIVACY_NOTICE = 'Préférez un libellé neutre, par exemple « Absence » plutôt que « Maladie » : le planning est visible par tous les utilisateurs, et le motif médical d\'une absence est une donnée de santé, protégée par le RGPD.';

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
}
