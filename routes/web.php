<?php

use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Les routes de connexion, de double authentification et de mot de passe
// sont déclarées par Laravel Fortify (config/fortify.php).

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Enrôlement TOTP. Le QR code exposant le secret, la page exige une
    // confirmation récente du mot de passe, comme les routes TOTP de Fortify.
    Route::get('/user/two-factor-setup', [TwoFactorSetupController::class, 'show'])
        ->middleware('password.confirm')
        ->name('two-factor.setup');
});
