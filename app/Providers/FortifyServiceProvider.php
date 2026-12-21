<?php

namespace App\Providers;

use App\Actions\Auth\AuthenticateUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Enums\AuditEvent;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkRequestedResponse;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginRateLimiter;
use App\Services\TwoFactorAccountRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController as FortifyTwoFactorAuthenticatedSessionController;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;
use Symfony\Component\HttpFoundation\Response;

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

        // Mot de passe oublié : pas de lien pour un compte non activé ou
        // désactivé (Q2), envoi après la réponse (ADR 0006) et réponse
        // unique quel que soit le compte (critère 7).
        $this->app->bind(FortifyPasswordResetLinkController::class, PasswordResetLinkController::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestedResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestedResponse::class);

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
        // D3 : chaque code refusé compte pour la limite par compte seul,
        // vérifiée par App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController.
        Event::listen(TwoFactorAuthenticationFailed::class, function (TwoFactorAuthenticationFailed $event): void {
            if ($event->user instanceof User) {
                app(TwoFactorAccountRateLimiter::class)->recordFailure($event->user);
            }
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(self::TWO_FACTOR_ATTEMPTS_PER_MINUTE)
                ->by($request->session()->get('login.id').'|'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    // Blocage sur le code TOTP : journalisé ici, le middleware
                    // « throttle » n'émettant pas d'événement Lockout.
                    app(AuditLogger::class)->record(
                        AuditEvent::Lockout,
                        null,
                        User::find($request->session()->get('login.id')),
                        ['reason' => 'two_factor'],
                    );

                    $message = trans('auth.throttle', [
                        'seconds' => $headers['Retry-After'] ?? 60,
                        'minutes' => (int) ceil(($headers['Retry-After'] ?? 60) / 60),
                    ]);

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers);
                    }

                    return redirect()->route('two-factor.login')->withErrors(['code' => $message]);
                });
        });
    }
}
