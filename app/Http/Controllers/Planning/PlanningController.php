<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Page de la frise (spécification 002, lot C). Tous les rôles y ont accès
 * (G1, C-39). Les données sont chargées par le composant Vue depuis
 * PlanningWindowController : la page ne contient ni donnée ni script en
 * ligne (CSP, ADR 0008).
 */
class PlanningController extends Controller
{
    public function __invoke(): View
    {
        return view('planning.index');
    }
}
