<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\MergePerson;
use App\Exceptions\LinkedPersonProtected;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\MergePersonRequest;
use App\Models\Person;
use App\Support\PlanningCount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fusion d'une fiche saisie à la main dans une personne liée à un compte
 * (LR10, ADR 0014). Même accès que le reste du paramétrage (A9, G1).
 */
class PersonMergeController extends Controller
{
    public function create(Request $request, Person $person): View
    {
        if ($person->isLinked()) {
            throw LinkedPersonProtected::merge();
        }

        $targets = Person::query()->with('user')->whereNotNull('user_id')
            // Sans les entrées RH : un comparatif d'absences n'aide pas à choisir (LK9).
            ->withCount('operations')
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->get()
            ->filter(fn (Person $target): bool => $target->isActive());

        $homonyms = Person::query()->named($person->last_name, $person->first_name)
            ->whereKey($targets->modelKeys())->pluck('id');
        $old = $request->old('target');

        return view('settings.people.merge', [
            'person' => $person,
            'planned' => PlanningCount::label($person->operations()->count(), $person->hrEntries()->count()),
            'targets' => $targets,
            // Homonyme présélectionné s'il est seul ; sinon, choix à faire.
            'selected' => is_string($old) ? (int) $old : ($homonyms->count() === 1 ? $homonyms->first() : null),
        ]);
    }

    public function store(MergePersonRequest $request, Person $person, MergePerson $merge): RedirectResponse
    {
        $moved = $merge($person, $request->targetId(), $request->user());

        return redirect()->route('settings.people.index')->with('status', array_sum($moved) === 0
            ? 'Fiches fusionnées. Aucune opération à réaffecter.'
            : sprintf(
                'Fiches fusionnées. %s %s.',
                PlanningCount::label($moved['operations'], $moved['hr_entries']),
                PlanningCount::agree($moved['operations'], $moved['hr_entries'], 'réaffectée'),
            ));
    }
}
