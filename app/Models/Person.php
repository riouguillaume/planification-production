<?php

namespace App\Models;

use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Personne planifiable (ressource humaine) du paramétrage (E11, E14 bis,
 * E14 ter ; spécification 002, lot A). Saisie à la main, ou liée à un compte
 * et créée avec lui (ADR 0014) ; homonymes autorisés (A4).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $last_name
 * @property string $first_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['last_name', 'first_name'])]
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory;

    /**
     * Espaces de début et de fin retirés à l'enregistrement (QA12).
     *
     * @return Attribute<string, string>
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::trim($value));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::trim($value));
    }

    /**
     * Compte lié, nul pour une personne saisie à la main (ADR 0014).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isLinked(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * Proposée aux nouvelles affectations. État déduit du compte lié, jamais
     * enregistré : inactive si ce compte est désactivé ou super
     * administrateur (ADR 0014).
     */
    public function isActive(): bool
    {
        return $this->user === null || ($this->user->isActive() && ! $this->user->isSuperAdmin());
    }

    /**
     * Même nom et même prénom, casse et accents ignorés (collation de la base).
     *
     * @param  Builder<Person>  $query
     */
    #[Scope]
    protected function named(Builder $query, string $lastName, string $firstName): void
    {
        $query->where('last_name', Str::trim($lastName))->where('first_name', Str::trim($firstName));
    }

    /**
     * Homonymes saisis à la main, donc actifs, auxquels un compte peut être
     * lié (LR9).
     *
     * @param  Builder<Person>  $query
     */
    #[Scope]
    protected function manualNamed(Builder $query, string $lastName, string $firstName): void
    {
        $query->named($lastName, $firstName)->whereNull('user_id');
    }

    /**
     * Libellé « Nom Prénom » (listes).
     */
    public function fullName(): string
    {
        return "{$this->last_name} {$this->first_name}";
    }

    /**
     * Libellé de la personne dans le journal d'audit : son numéro, jamais
     * son nom (QA15 modifiée le 2026-12-22, docs/SECURITY.md).
     */
    public function auditLabel(): string
    {
        return "Personne n° {$this->id}";
    }

    /**
     * Opérations auxquelles la personne est affectée (lot E, LE1).
     *
     * @return BelongsToMany<Operation, $this>
     */
    public function operations(): BelongsToMany
    {
        return $this->belongsToMany(Operation::class);
    }

    /**
     * Entrées de planning RH de la personne (section 21, LK2).
     *
     * @return HasMany<HrEntry, $this>
     */
    public function hrEntries(): HasMany
    {
        return $this->hasMany(HrEntry::class);
    }

    /**
     * Figure au planning, par une opération ou par une entrée RH : la fiche
     * est alors conservée (LE5, LR11, LK7).
     */
    public function isPlanned(): bool
    {
        return $this->operations()->exists() || $this->hrEntries()->exists();
    }
}
