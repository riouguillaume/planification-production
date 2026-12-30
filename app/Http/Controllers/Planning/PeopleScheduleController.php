<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\PeopleScheduleRequest;
use App\Services\Planning\PeopleSchedulePdf;
use App\Services\Planning\PeopleScheduleQuery;
use Illuminate\Http\Response;

/**
 * Téléchargement du planning des ressources humaines en PDF, pour la journée
 * ou la semaine affichée (spécification 002, section 20). Tous les rôles y
 * ont droit, comme au tableau des ressources (G1). Rien n'est enregistré.
 */
class PeopleScheduleController extends Controller
{
    public function __invoke(PeopleScheduleRequest $request, PeopleScheduleQuery $query, PeopleSchedulePdf $pdf): Response
    {
        [$start, $end] = $request->period();
        $rows = $query->get($start, $end, $request->onlyCompleted());

        return response($pdf->render($request->view(), $start, $end, $rows, $request->onlyCompleted()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->filename($request->view(), $start).'"',
        ]);
    }
}
