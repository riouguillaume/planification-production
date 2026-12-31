<?php

namespace App\Models;

use App\Models\Concerns\ArchivableColorLabel;
use Database\Factories\OperationTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
    use ArchivableColorLabel, HasFactory;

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
