<?php

namespace App\Models;

use Database\Factories\OperationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Opération d'un OF (spécification 002, E7 à E9). Affichée au lot C (LC2),
 * créée, modifiée et supprimée depuis la frise au lot D.
 *
 * Demi-journées en index entiers (App\Support\HalfDay) ; end_half_day est
 * exclusif. La version (concurrence optimiste, E14 octies) n'est pas
 * assignable en masse.
 *
 * @property int $id
 * @property int $manufacturing_order_id
 * @property int $operation_type_id
 * @property int $start_half_day
 * @property int $end_half_day
 * @property string|null $comment
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Person> $people
 * @property-read Collection<int, Machine> $machines
 */
#[Fillable(['operation_type_id', 'start_half_day', 'end_half_day', 'comment'])]
class Operation extends Model
{
    /** @use HasFactory<OperationFactory> */
    use HasFactory;

    /**
     * Durée maximale d'une opération en demi-journées : « un an » (G7)
     * traduit en 365 jours (LD3, choix par défaut).
     */
    public const MAX_HALF_DAYS = 730;

    /**
     * Longueur maximale du commentaire, en caractères (LG1), égale à celle
     * de la colonne.
     */
    public const COMMENT_MAX_LENGTH = 500;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'manufacturing_order_id' => 'integer',
            'operation_type_id' => 'integer',
            'start_half_day' => 'integer',
            'end_half_day' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ManufacturingOrder, $this>
     */
    public function manufacturingOrder(): BelongsTo
    {
        return $this->belongsTo(ManufacturingOrder::class);
    }

    /**
     * @return BelongsTo<OperationType, $this>
     */
    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class);
    }

    /**
     * Personnes affectées (lot E, LE1) : table operation_person.
     *
     * @return BelongsToMany<Person, $this>
     */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class);
    }

    /**
     * Machines affectées (lot E, LE1) : table machine_operation.
     *
     * @return BelongsToMany<Machine, $this>
     */
    public function machines(): BelongsToMany
    {
        return $this->belongsToMany(Machine::class);
    }

    /**
     * Identifiants d'affectation déjà lus en bloc (withAssignedIds), sinon null.
     *
     * @var array{people: list<int>, machines: list<int>}|null
     */
    private ?array $assignedIds = null;

    /**
     * Fournit les identifiants des ressources affectées, lus en bloc pour
     * toute la fenêtre (PlanningWindowQuery) sans créer un modèle par
     * affectation (E-11).
     *
     * @param  list<int>  $people  triés
     * @param  list<int>  $machines  triés
     */
    public function withAssignedIds(array $people, array $machines): static
    {
        $this->assignedIds = ['people' => $people, 'machines' => $machines];

        return $this;
    }

    /**
     * Identifiants triés des ressources affectées ; lus par la relation si
     * la lecture en bloc n'a pas eu lieu (opération isolée).
     *
     * @param  'people'|'machines'  $relation
     * @return list<int>
     */
    public function assignedIds(string $relation): array
    {
        return $this->assignedIds[$relation]
            ?? $this->{$relation}->map(fn (Model $model): int => (int) $model->getKey())->sort()->values()->all();
    }

    /**
     * Opérations qui chevauchent l'intervalle [start, end[ de demi-journées.
     *
     * @param  Builder<Operation>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, int $start, int $end): void
    {
        $query->where('start_half_day', '<', $end)->where('end_half_day', '>', $start);
    }
}
