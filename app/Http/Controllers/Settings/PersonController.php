<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\CreatePerson;
use App\Actions\Settings\DeletePerson;
use App\Actions\Settings\UpdatePerson;
use App\Exceptions\LinkedPersonProtected;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PersonRequest;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Paramétrage des personnes planifiables (E11, E14 bis, E14 ter ;
 * spécification 002, lot A). Tous les rôles y ont accès (A9, G1).
 */
class PersonController extends Controller
{
    public function index(): View
    {
        // QA10 : par nom puis prénom ; inactives à part (ADR 0014).
        [$active, $inactive] = Person::query()
            ->with('user')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get()
            ->partition(fn (Person $person): bool => $person->isActive());

        return view('settings.people.index', [
            'activePeople' => $active,
            'inactivePeople' => $inactive,
            // Fusion possible seulement vers une personne liée active (LR10).
            'mergeable' => $active->contains(fn (Person $person): bool => $person->isLinked()),
        ]);
    }

    public function create(): View
    {
        return view('settings.people.create');
    }

    public function store(PersonRequest $request, CreatePerson $create): RedirectResponse
    {
        $create($request->personData(), $request->user());

        return redirect()->route('settings.people.index')->with('status', 'Personne créée.');
    }

    public function edit(Person $person): View
    {
        if ($person->isLinked()) {
            throw LinkedPersonProtected::rename();
        }

        return view('settings.people.edit', ['person' => $person]);
    }

    public function update(PersonRequest $request, Person $person, UpdatePerson $update): RedirectResponse
    {
        $update($person, $request->personData(), $request->user());

        return redirect()->route('settings.people.index')->with('status', 'Personne modifiée.');
    }

    public function destroy(Request $request, Person $person, DeletePerson $delete): RedirectResponse
    {
        $delete($person, $request->user());

        return redirect()->route('settings.people.index')->with('status', 'Personne supprimée.');
    }
}
