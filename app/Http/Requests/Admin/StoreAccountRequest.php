<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Création d'un compte (C9, critère 22). Le droit d'attribuer le rôle
 * demandé (P12) est vérifié par le contrôleur après validation.
 *
 * Si une personne du même nom a déjà été saisie à la main, le formulaire est
 * renvoyé avec un choix, « person » (LR9, ADR 0014) : le numéro de la personne
 * à lier, ou « new:<numéros affichés> » pour en créer une autre. Les numéros
 * rendent ce second choix caduc si le nom saisi ou les homonymes changent.
 */
class StoreAccountRequest extends FormRequest
{
    use AccountDataRules;

    public const PERSON_CHOICE_MESSAGE = 'Une personne du même nom existe déjà dans le planning : choisissez de la lier au compte ou d\'en créer une nouvelle.';

    public const PERSON_UNAVAILABLE_MESSAGE = 'La personne choisie n\'est plus disponible pour ce nom. Vérifiez le formulaire, puis envoyez-le de nouveau.';

    private const NEW_PERSON = 'new:';

    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountDataRules(),
            'role' => ['required', Rule::enum(Role::class)],
            'person' => ['nullable', 'string'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['last_name', 'first_name', 'role', 'person'])
                || $this->input('role') === Role::SuperAdmin->value) {
                return;
            }

            $homonyms = self::homonyms($this->input('last_name'), $this->input('first_name'));
            $choice = (string) $this->input('person');
            $creates = $choice === '' || str_starts_with($choice, self::NEW_PERSON);

            if ($creates && $homonyms->isNotEmpty() && $choice !== self::newPersonChoice($homonyms)) {
                $validator->errors()->add('person', self::PERSON_CHOICE_MESSAGE);
            } elseif (! $creates && ! in_array($choice, array_map(strval(...), $homonyms->modelKeys()), true)) {
                $validator->errors()->add('person', self::PERSON_UNAVAILABLE_MESSAGE);
            }
        }];
    }

    /**
     * Personnes saisies à la main du même nom, la plus affectée d'abord.
     *
     * @return Collection<int, Person>
     */
    public static function homonyms(string $lastName, string $firstName): Collection
    {
        return Person::query()->manualNamed($lastName, $firstName)
            ->withCount(['operations', 'hrEntries'])
            ->orderByDesc('operations_count')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Person>  $homonyms
     */
    public static function newPersonChoice(Collection $homonyms): string
    {
        return self::NEW_PERSON.$homonyms->pluck('id')->sort()->implode(',');
    }

    /**
     * Personne à lier, null pour en créer une ou pour un super administrateur.
     */
    public function personId(): ?int
    {
        $choice = (string) $this->validated('person');

        return $choice === '' || str_starts_with($choice, self::NEW_PERSON) || $this->role() === Role::SuperAdmin
            ? null
            : (int) $choice;
    }

    public function role(): Role
    {
        return Role::from($this->validated('role'));
    }
}
