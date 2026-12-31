<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\RestoreHrCategory;
use App\Http\Controllers\Controller;
use App\Models\HrCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Rétablissement d'une catégorie RH archivée (LK1).
 */
class HrCategoryRestorationController extends Controller
{
    public function store(Request $request, HrCategory $hrCategory, RestoreHrCategory $restore): RedirectResponse
    {
        $restore($hrCategory, $request->user());

        return redirect()->route('settings.hr-categories.index')->with('status', 'Catégorie RH rétablie.');
    }
}
