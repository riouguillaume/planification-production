<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\CreateOperationType;
use App\Actions\Settings\DeleteOperationType;
use App\Actions\Settings\UpdateOperationType;
use App\Enums\OperationColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OperationTypeRequest;
use App\Models\OperationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Paramétrage des types d'opérations (E15, E16 bis ; spécification 002,
 * lot A). Tous les rôles y ont accès (A9, G1) : pas de Policy, l'accès est
 * contrôlé par le middleware auth et les contrôles globaux.
 */
class OperationTypeController extends Controller
{
    public const ARCHIVED_MESSAGE = "Type d'opération archivé : il est utilisé par des opérations existantes, qui le conservent. Il n'est plus proposé pour les nouvelles opérations et peut être rétabli.";

    public function index(): View
    {
        // QA10 : actifs par nom, archivés à part.
        return view('settings.operation-types.index', [
            'activeTypes' => OperationType::query()->active()->orderBy('name')->get(),
            'archivedTypes' => OperationType::query()->archived()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('settings.operation-types.create', ['colors' => OperationColor::cases()]);
    }

    public function store(OperationTypeRequest $request, CreateOperationType $create): RedirectResponse
    {
        $create($request->operationTypeData(), $request->user());

        return redirect()->route('settings.operation-types.index')->with('status', "Type d'opération créé.");
    }

    public function edit(OperationType $operationType): View
    {
        return view('settings.operation-types.edit', [
            'operationType' => $operationType,
            'colors' => OperationColor::cases(),
        ]);
    }

    public function update(OperationTypeRequest $request, OperationType $operationType, UpdateOperationType $update): RedirectResponse
    {
        $update($operationType, $request->operationTypeData(), $request->user());

        return redirect()->route('settings.operation-types.index')->with('status', "Type d'opération modifié.");
    }

    public function destroy(Request $request, OperationType $operationType, DeleteOperationType $delete): RedirectResponse
    {
        // E16, C-42 : un type utilisé par des opérations est archivé, pas supprimé.
        $message = $delete($operationType, $request->user())
            ? self::ARCHIVED_MESSAGE
            : "Type d'opération supprimé.";

        return redirect()->route('settings.operation-types.index')->with('status', $message);
    }
}
