<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\CreateHrCategory;
use App\Actions\Settings\DeleteHrCategory;
use App\Actions\Settings\UpdateHrCategory;
use App\Enums\OperationColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\HrCategoryRequest;
use App\Models\HrCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Paramétrage des catégories RH (section 21, LK1). Tous les rôles y ont accès
 * (A9, G1), comme aux types d'opérations.
 */
class HrCategoryController extends Controller
{
    public const ARCHIVED_MESSAGE = "Catégorie RH archivée : elle est utilisée par des entrées du planning, qui la conservent. Elle n'est plus proposée pour les nouvelles entrées et peut être rétablie.";

    public function index(): View
    {
        return view('settings.hr-categories.index', [
            'activeCategories' => HrCategory::query()->active()->orderBy('name')->get(),
            'archivedCategories' => HrCategory::query()->archived()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('settings.hr-categories.create', ['colors' => OperationColor::cases()]);
    }

    public function store(HrCategoryRequest $request, CreateHrCategory $create): RedirectResponse
    {
        $create($request->colorLabelData(), $request->user());

        return redirect()->route('settings.hr-categories.index')->with('status', 'Catégorie RH créée.');
    }

    public function edit(HrCategory $hrCategory): View
    {
        return view('settings.hr-categories.edit', [
            'hrCategory' => $hrCategory,
            'colors' => OperationColor::cases(),
        ]);
    }

    public function update(HrCategoryRequest $request, HrCategory $hrCategory, UpdateHrCategory $update): RedirectResponse
    {
        $update($hrCategory, $request->colorLabelData(), $request->user());

        return redirect()->route('settings.hr-categories.index')->with('status', 'Catégorie RH modifiée.');
    }

    public function destroy(Request $request, HrCategory $hrCategory, DeleteHrCategory $delete): RedirectResponse
    {
        $message = $delete($hrCategory, $request->user())
            ? self::ARCHIVED_MESSAGE
            : 'Catégorie RH supprimée.';

        return redirect()->route('settings.hr-categories.index')->with('status', $message);
    }
}
