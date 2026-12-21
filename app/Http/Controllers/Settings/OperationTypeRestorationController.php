<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\RestoreOperationType;
use App\Http\Controllers\Controller;
use App\Models\OperationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Rétablissement d'un type d'opération archivé (A3, A-11).
 */
class OperationTypeRestorationController extends Controller
{
    public function store(Request $request, OperationType $operationType, RestoreOperationType $restore): RedirectResponse
    {
        $restore($operationType, $request->user());

        return redirect()->route('settings.operation-types.index')->with('status', "Type d'opération rétabli.");
    }
}
