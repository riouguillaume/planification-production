<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Page d'accueil provisoire après connexion, en attendant la planification.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
