<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\CreateHrEntry;
use App\Actions\Planning\DeleteHrEntry;
use App\Actions\Planning\UpdateHrEntry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\StoreHrEntryRequest;
use App\Http\Requests\Planning\UpdateHrEntryRequest;
use App\Http\Requests\Planning\VersionRequest;
use App\Http\Resources\HrEntryResource;
use App\Models\HrEntry;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrées de planning RH, en JSON (spécification 002, section 21). Tous les
 * rôles y ont accès (LK3), comme aux opérations.
 */
class HrEntryController extends Controller
{
    public function store(StoreHrEntryRequest $request, CreateHrEntry $create): JsonResponse
    {
        $entry = $create(
            $request->integer('person_id'),
            $request->integer('hr_category_id'),
            $request->integer('start'),
            $request->integer('end'),
            $request->user(),
        );

        return $this->entryResponse($entry, Response::HTTP_CREATED);
    }

    public function update(UpdateHrEntryRequest $request, HrEntry $hrEntry, UpdateHrEntry $update): JsonResponse
    {
        return $this->entryResponse($update(
            $hrEntry,
            $request->integer('hr_category_id'),
            $request->integer('start'),
            $request->integer('end'),
            $request->displayedVersion(),
            $request->user(),
        ));
    }

    public function destroy(VersionRequest $request, HrEntry $hrEntry, DeleteHrEntry $delete): JsonResponse
    {
        $delete($hrEntry, $request->displayedVersion(), $request->user());

        return response()->json(['deleted' => true]);
    }

    private function entryResponse(HrEntry $entry, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json(['hr_entry' => (new HrEntryResource($entry))->resolve()], $status);
    }
}
