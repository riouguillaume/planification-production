<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Les routes de connexion, de double authentification et de mot de passe
// sont déclarées par Laravel Fortify (config/fortify.php).

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
});
