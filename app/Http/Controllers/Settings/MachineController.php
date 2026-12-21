<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\CreateMachine;
use App\Actions\Settings\DeleteMachine;
use App\Actions\Settings\UpdateMachine;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\MachineRequest;
use App\Models\Machine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Paramétrage des machines (E11, E14 ter ; spécification 002, lot A).
 * Tous les rôles y ont accès (A9, G1).
 */
class MachineController extends Controller
{
    public function index(): View
    {
        // QA10 : par nom.
        return view('settings.machines.index', [
            'machines' => Machine::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('settings.machines.create');
    }

    public function store(MachineRequest $request, CreateMachine $create): RedirectResponse
    {
        $create($request->machineData(), $request->user());

        return redirect()->route('settings.machines.index')->with('status', 'Machine créée.');
    }

    public function edit(Machine $machine): View
    {
        return view('settings.machines.edit', ['machine' => $machine]);
    }

    public function update(MachineRequest $request, Machine $machine, UpdateMachine $update): RedirectResponse
    {
        $update($machine, $request->machineData(), $request->user());

        return redirect()->route('settings.machines.index')->with('status', 'Machine modifiée.');
    }

    public function destroy(Request $request, Machine $machine, DeleteMachine $delete): RedirectResponse
    {
        $delete($machine, $request->user());

        return redirect()->route('settings.machines.index')->with('status', 'Machine supprimée.');
    }
}
