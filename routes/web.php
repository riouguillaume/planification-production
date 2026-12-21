<?php

use App\Http\Controllers\Account\OtherSessionsController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\AccountActivationLinkController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AccountDeactivationController;
use App\Http\Controllers\Admin\AccountRoleController;
use App\Http\Controllers\Admin\AccountSessionsController;
use App\Http\Controllers\Admin\AccountTwoFactorResetController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallationController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\PasswordController;

// Les routes de connexion, de double authentification et de mot de passe
// sont déclarées par Laravel Fortify (config/fortify.php).

// Activation d'un compte par le lien reçu par e-mail (P2, critère 15).
Route::middleware('guest')->group(function () {
    Route::get('/activate-account/{token}', [AccountActivationController::class, 'create'])
        ->name('account.activation');
    Route::post('/activate-account', [AccountActivationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('account.activation.store');

    // Page d'installation : premier super administrateur (C1, critère 14).
    // « Page introuvable » sans jeton configuré ou dès qu'un super
    // administrateur existe ; le jeton est soumis dans le formulaire.
    Route::get('/installation', [InstallationController::class, 'create'])->name('installation.create');
    Route::post('/installation', [InstallationController::class, 'store'])->name('installation.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Enrôlement TOTP. Le QR code exposant le secret, la page exige une
    // confirmation récente du mot de passe, comme les routes TOTP de Fortify.
    Route::get('/user/two-factor-setup', [TwoFactorSetupController::class, 'show'])
        ->middleware('password.confirm')
        ->name('two-factor.setup');

    // Sécurité de son propre compte (R7, R8). Les actions sensibles exigent
    // le mot de passe actuel ou une confirmation récente (C5).
    Route::get('/user/security', [SecurityController::class, 'show'])->name('account.security');

    // Changement de son mot de passe (R8) : route de Fortify redéclarée à
    // l'identique (même URI, même nom, même contrôleur), déclarée après
    // celles de Fortify et donc prioritaire, pour limiter les tentatives
    // sur le mot de passe actuel (audit F6).
    Route::put('/user/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
    Route::delete('/user/other-sessions', [OtherSessionsController::class, 'destroy'])
        ->middleware('password.confirm')
        ->name('account.other-sessions.destroy');

    // Administration (P12, ADR 0007) : confirmation du mot de passe de moins
    // de 15 minutes sur tout le groupe (C5, critères 12 et 18), droits
    // contrôlés par UserPolicy et AuditLogPolicy. Un compte de rôle
    // utilisateur est refusé (403) avant même la confirmation du mot de passe.
    Route::middleware(['can:viewAny,'.User::class, 'password.confirm'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{account}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');

        Route::post('/accounts/{account}/deactivation', [AccountDeactivationController::class, 'store'])
            ->name('accounts.deactivate');
        Route::delete('/accounts/{account}/deactivation', [AccountDeactivationController::class, 'destroy'])
            ->name('accounts.reactivate');
        Route::put('/accounts/{account}/role', [AccountRoleController::class, 'update'])
            ->name('accounts.role.update');
        Route::post('/accounts/{account}/two-factor-reset', [AccountTwoFactorResetController::class, 'store'])
            ->name('accounts.two-factor.reset');
        Route::post('/accounts/{account}/activation-link', [AccountActivationLinkController::class, 'store'])
            ->name('accounts.activation-link.store');
        Route::delete('/accounts/{account}/sessions', [AccountSessionsController::class, 'destroy'])
            ->name('accounts.sessions.destroy');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    });
});
