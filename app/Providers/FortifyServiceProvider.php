<?php

namespace App\Providers;

use App\Actions\Auth\AuthenticateUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController;
use App\Http\Responses\FailedPasswordResetResponse;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordConfirmedResponse;
use App\Http\Responses\PasswordResetLinkRequestedResponse;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CurrentPasswordVerifier;
use App\Services\LoginRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FailedPasswordResetResponseContract;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController as FortifyTwoFactorAuthenticatedSessionController;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Configuration de Laravel Fortify pour le projet (spécification 001).
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Nombre de codes TOTP soumis par minute pour un couple compte + IP (C4).
     */
    public const TWO_FACTOR_ATTEMPTS_PER_MINUTE = 5;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Ajoute la limite par adresse IP seule (R2) au limiteur natif.
        $this->app->bind(FortifyLoginRateLimiter::class, LoginRateLimiter::class);

        // Compte non enrôlé : direction l'enrôlement TOTP (P4).
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);

        // Formulaire interrompu par la confirmation du mot de passe : saisie rendue.
        $this->app->singleton(PasswordConfirmedResponseContract::class, PasswordConfirmedResponse::class);

        // Mot de passe oublié : pas de lien pour un compte non activé ou
        // désactivé (Q2), envoi après la réponse (ADR 0006) et réponse
        // unique quel que soit le compte (critère 7).
        $this->app->bind(FortifyPasswordResetLinkController::class, PasswordResetLinkController::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestedResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestedResponse::class);

        // Nouveau mot de passe : même message pour une adresse inconnue et
        // pour un jeton invalide (critère 7), indépendamment des traductions.
        $this->app->bind(FailedPasswordResetResponseContract::class, FailedPasswordResetResponse::class);

        // Étape TOTP : limite des échecs par compte seul (D3, critère 24).
        $this->app->bind(FortifyTwoFactorAuthenticatedSessionController::class, TwoFactorAuthenticatedSessionController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::authenticateUsing(fn (Request $request) => app(AuthenticateUser::class)($request));
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Confirmation du mot de passe : échecs limités et journalisés (S4).
        Fortify::confirmPasswordsUsing(fn (User $user, #[\SensitiveParameter] ?string $password): bool => app(CurrentPasswordVerifier::class)
            ->verify($user, $password, CurrentPasswordVerifier::CONFIRMATION, 'password'));

        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Vues Blade minimales ; leur habillage relève du lot 8.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
    }

    /**
     * Limitation des codes TOTP (C4, critère 17 ; D3, critère 24). Les échecs
     * du mot de passe sont limités par App\Services\LoginRateLimiter.
     */
    private function configureRateLimiting(): void
    {
        // Les échecs comptés pour la limite par compte seul (D3) le sont dans
        // App\Listeners\RecordAuthenticationEvents::onTwoFactorFailed.
        RateLimiter::for('two-factor', function (Request $request) {
            $key = $request->session()->get('login.id').'|'.$request->ip();

            return Limit::perMinute(self::TWO_FACTOR_ATTEMPTS_PER_MINUTE)
                ->by($key)
                ->response(function (Request $request, array $headers) use ($key) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    // Blocage sur le code TOTP : journalisé ici, le middleware
                    // « throttle » n'émettant pas d'événement Lockout ; une
                    // seule entrée par fenêtre de blocage (A1).
                    app(AuditLogger::class)->recordLockout(
                        'two-factor|'.$key,
                        $seconds,
                        User::find($request->session()->get('login.id')),
                        'two_factor',
                    );

                    return TwoFactorAuthenticatedSessionController::lockedResponse($request, $seconds, $headers);
                });
        });
    }
}
