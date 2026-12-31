<?php

use App\Exceptions\AccountActionRefused;
use App\Exceptions\HrEntryMissing;
use App\Exceptions\ManufacturingOrderMissing;
use App\Exceptions\OperationMissing;
use App\Exceptions\SettingsItemMissing;
use App\Http\Controllers\Account\OtherSessionsController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\AccountActivationLinkController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AccountDeactivationController;
use App\Http\Controllers\Admin\AccountRemovalController;
use App\Http\Controllers\Admin\AccountRoleController;
use App\Http\Controllers\Admin\AccountSessionsController;
use App\Http\Controllers\Admin\AccountTwoFactorResetController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\InstallationController;
use App\Http\Controllers\Planning\HrEntryController;
use App\Http\Controllers\Planning\ManufacturingOrderCompletionController;
use App\Http\Controllers\Planning\ManufacturingOrderController;
use App\Http\Controllers\Planning\ManufacturingOrderImportController;
use App\Http\Controllers\Planning\ManufacturingOrderImportPreviewController;
use App\Http\Controllers\Planning\ManufacturingOrderPositionController;
use App\Http\Controllers\Planning\ManufacturingOrderSortingController;
use App\Http\Controllers\Planning\OperationController;
use App\Http\Controllers\Planning\PeopleScheduleController;
use App\Http\Controllers\Planning\PlanningController;
use App\Http\Controllers\Planning\PlanningWindowController;
use App\Http\Controllers\Settings\HrCategoryController;
use App\Http\Controllers\Settings\HrCategoryRestorationController;
use App\Http\Controllers\Settings\MachineController;
use App\Http\Controllers\Settings\OperationTypeController;
use App\Http\Controllers\Settings\OperationTypeRestorationController;
use App\Http\Controllers\Settings\PersonController;
use App\Http\Controllers\Settings\PersonMergeController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController;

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
    // La frise est la page d'arrivée (spécification 002, LC15, C-59) :
    // l'adresse racine y renvoie un utilisateur connecté ; un visiteur non
    // connecté est renvoyé vers la connexion par le middleware auth.
    // Route::redirect (et non une fonction anonyme) pour rester compatible
    // avec route:cache ; le chemin doit suivre celui de planning.index.
    Route::redirect('/', '/planning')->name('home');

    // Enrôlement TOTP. Le QR code exposant le secret, la page exige une
    // confirmation du mot de passe dans la session (C5), comme les routes TOTP de Fortify.
    Route::get('/user/two-factor-setup', [TwoFactorSetupController::class, 'show'])
        ->middleware('password.confirm')
        ->name('two-factor.setup');

    // Sécurité de son propre compte (R7, R8). Les actions sensibles exigent
    // le mot de passe actuel ou sa confirmation dans la session (C5).
    Route::get('/user/security', [SecurityController::class, 'show'])->name('account.security');

    // Changement de son mot de passe (R8) : route de Fortify redéclarée à
    // l'identique (même URI, même nom, même contrôleur), déclarée après
    // celles de Fortify et donc prioritaire, pour limiter les tentatives
    // sur le mot de passe actuel (audit F6).
    Route::put('/user/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
    // Limites propres à chaque action (S5) : 6 par minute. La régénération
    // des codes de secours est redéclarée comme la route ci-dessus.
    Route::post('/user/two-factor-recovery-codes', [RecoveryCodeController::class, 'store'])
        ->middleware(['throttle:6,1,recovery-codes', 'password.confirm'])
        ->name('two-factor.regenerate-recovery-codes');
    Route::delete('/user/other-sessions', [OtherSessionsController::class, 'destroy'])
        ->middleware(['throttle:6,1,other-sessions', 'password.confirm'])
        ->name('account.other-sessions.destroy');

    // Frise de planification (spécification 002, lot C) : tous les rôles
    // (G1, C-39), hors du groupe d'administration, sans confirmation du mot
    // de passe. Les lectures ne sont pas limitées (C-33). La fenêtre est
    // servie en JSON (contrat de la conception du lot C, § 3.2) par deux
    // routes : planning.window pour les actions de l'utilisateur,
    // planning.window.refresh pour l'actualisation automatique, qui ne
    // compte pas comme activité (§ 3.4, C-30 : TrackUserActivity::PASSIVE_ROUTES).
    Route::prefix('planning')->name('planning.')->group(function () {
        Route::get('/', PlanningController::class)->name('index');
        Route::get('/window', PlanningWindowController::class)->name('window');
        Route::get('/window/refresh', PlanningWindowController::class)->name('window.refresh');

        // Planning des ressources humaines en PDF (section 20) : lecture
        // seule, tous les rôles ; limitée car la composition est coûteuse.
        Route::get('/people-schedule', PeopleScheduleController::class)
            ->middleware('throttle:20,1,people-schedule')
            ->name('people-schedule');

        // Gestion des OF (LC1, LC3 ; contrat de la conception, § 3.3), en
        // JSON. Écritures limitées à 60 par minute et par utilisateur
        // (limiteur « planning-of-writes », AppServiceProvider), compteur
        // indépendant de celui du paramétrage (LC11, C-33). Un OF supprimé
        // entre-temps répond 404 « Cet OF n'existe plus. » (C-27).
        Route::middleware('throttle:planning-of-writes')->group(function () {
            $missingOrder = fn () => ManufacturingOrderMissing::response();

            Route::post('/manufacturing-orders', [ManufacturingOrderController::class, 'store'])
                ->name('orders.store');
            Route::put('/manufacturing-orders/{manufacturing_order}', [ManufacturingOrderController::class, 'update'])
                ->missing($missingOrder)
                ->name('orders.update');
            Route::delete('/manufacturing-orders/{manufacturing_order}', [ManufacturingOrderController::class, 'destroy'])
                ->missing($missingOrder)
                ->name('orders.destroy');
            Route::post('/manufacturing-orders/{manufacturing_order}/completion', [ManufacturingOrderCompletionController::class, 'store'])
                ->missing($missingOrder)
                ->name('orders.complete');
            Route::delete('/manufacturing-orders/{manufacturing_order}/completion', [ManufacturingOrderCompletionController::class, 'destroy'])
                ->missing($missingOrder)
                ->name('orders.reopen');
        });

        // Import des OF depuis un export Altior (spécification 003) :
        // administrateurs seulement (ManufacturingOrderPolicy, Q1), 10 envois
        // par minute et par utilisateur, aperçus compris (R18). L'aperçu
        // n'écrit rien (I6) ; la confirmation renvoie le fichier et
        // l'empreinte de l'aperçu (R14, R15).
        Route::middleware('throttle:planning-imports')->group(function () {
            Route::post('/manufacturing-orders/import/preview', ManufacturingOrderImportPreviewController::class)
                ->name('orders.import.preview');
            Route::post('/manufacturing-orders/import', ManufacturingOrderImportController::class)
                ->name('orders.import');
        });

        // Ordre manuel des lignes (E2 quinquies, C-21 à C-25 ; conception,
        // § 2.3 et § 3.3) : déplacement d'un OF par rapport à une ancre et
        // rétablissement du tri par numéro. 300 écritures par minute et par
        // utilisateur (limiteur « planning-order-writes »), compteur
        // indépendant des deux autres (LC11, C-33).
        Route::middleware('throttle:planning-order-writes')->group(function () {
            Route::put('/manufacturing-orders/{manufacturing_order}/position', [ManufacturingOrderPositionController::class, 'update'])
                ->missing(fn () => ManufacturingOrderMissing::response())
                ->name('orders.move');
            Route::post('/order/reset', [ManufacturingOrderSortingController::class, 'store'])
                ->name('order.reset');
        });

        // Opérations (lot D : LD2 à LD8 ; conception des lots D et E, § 3),
        // en JSON. 300 écritures par minute et par utilisateur (limiteur
        // « planning-operation-writes »), compteur indépendant des trois
        // autres (LD10, D-13). Une opération supprimée entre-temps répond
        // 404 « Cette opération n'existe plus. » (LD8, D-10).
        Route::middleware('throttle:planning-operation-writes')->group(function () {
            $missingOperation = fn () => OperationMissing::response();

            Route::post('/operations', [OperationController::class, 'store'])
                ->name('operations.store');
            Route::put('/operations/{operation}', [OperationController::class, 'update'])
                ->missing($missingOperation)
                ->name('operations.update');
            Route::delete('/operations/{operation}', [OperationController::class, 'destroy'])
                ->missing($missingOperation)
                ->name('operations.destroy');
        });

        // Entrées RH, sans OF (section 21 ; ADR 0018), en JSON. 60 écritures
        // par minute et par utilisateur (limiteur « planning-hr-writes »).
        Route::middleware('throttle:planning-hr-writes')->group(function () {
            $missingHrEntry = fn () => HrEntryMissing::response();

            Route::post('/hr-entries', [HrEntryController::class, 'store'])
                ->name('hr-entries.store');
            Route::put('/hr-entries/{hr_entry}', [HrEntryController::class, 'update'])
                ->missing($missingHrEntry)
                ->name('hr-entries.update');
            Route::delete('/hr-entries/{hr_entry}', [HrEntryController::class, 'destroy'])
                ->missing($missingHrEntry)
                ->name('hr-entries.destroy');
        });
    });

    // Paramétrage de la planification (spécification 002, lot A) : tous les
    // rôles (A9, G1), hors du groupe d'administration, sans confirmation du
    // mot de passe. Un élément supprimé entre-temps renvoie à la liste avec
    // un message (QA9), au lieu de la page 404. Écritures limitées à 60 par
    // minute et par utilisateur (limiteur « settings-writes »,
    // AppServiceProvider) ; les lectures ne sont pas limitées.
    Route::middleware('throttle:settings-writes')->prefix('settings')->name('settings.')->group(function () {
        $missingOperationType = fn (Request $request) => SettingsItemMissing::missingResponse($request, 'settings.operation-types.index');

        Route::resource('operation-types', OperationTypeController::class)
            ->except('show')
            ->missing($missingOperationType);
        Route::post('/operation-types/{operation_type}/restoration', [OperationTypeRestorationController::class, 'store'])
            ->missing($missingOperationType)
            ->name('operation-types.restore');

        $missingHrCategory = fn (Request $request) => SettingsItemMissing::missingResponse($request, 'settings.hr-categories.index');

        Route::resource('hr-categories', HrCategoryController::class)
            ->except('show')
            ->missing($missingHrCategory);
        Route::post('/hr-categories/{hr_category}/restoration', [HrCategoryRestorationController::class, 'store'])
            ->missing($missingHrCategory)
            ->name('hr-categories.restore');

        $missingPerson = fn (Request $request) => SettingsItemMissing::missingResponse($request, 'settings.people.index');

        Route::resource('people', PersonController::class)
            ->except('show')
            ->missing($missingPerson);
        Route::get('/people/{person}/merge', [PersonMergeController::class, 'create'])
            ->missing($missingPerson)
            ->name('people.merge');
        Route::post('/people/{person}/merge', [PersonMergeController::class, 'store'])
            ->missing($missingPerson)
            ->name('people.merge.store');

        Route::resource('machines', MachineController::class)
            ->except('show')
            ->missing(fn (Request $request) => SettingsItemMissing::missingResponse($request, 'settings.machines.index'));
    });

    // Administration (P12, ADR 0007) : droits contrôlés par UserPolicy et
    // AuditLogPolicy ; un compte de rôle utilisateur est refusé (403).
    // La consultation (GET) ne demande pas le mot de passe ; toute
    // modification d'un compte le demande une fois par session (C5, critères
    // 12 et 18, révisés le 2026-12-22). Une nouvelle route d'écriture se
    // déclare dans le sous-groupe « password.confirm ».
    Route::middleware('can:viewAny,'.User::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::get('/accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{account}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
        $missingAccount = fn (Request $request) => AccountActionRefused::missing()->render($request);

        // Suppression ou anonymisation (ADR 0015) : le mot de passe est saisi
        // dans le formulaire à chaque fois, donc hors de « password.confirm » ;
        // essais limités comme pour le changement de mot de passe.
        Route::get('/accounts/{account}/removal', [AccountRemovalController::class, 'create'])
            ->missing($missingAccount)
            ->name('accounts.remove');
        Route::post('/accounts/{account}/removal', [AccountRemovalController::class, 'store'])
            ->middleware('throttle:6,1')
            ->missing($missingAccount)
            ->name('accounts.remove.store');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

        Route::middleware('password.confirm')->group(function () {
            Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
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
        });
    });
});
