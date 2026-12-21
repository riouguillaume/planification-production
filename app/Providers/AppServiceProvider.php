<?php

namespace App\Providers;

use App\Listeners\RecordAuthenticationEvents;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Limite technique des écritures sur le paramétrage, par utilisateur.
     */
    public const SETTINGS_WRITES_PER_MINUTE = 60;

    public const SETTINGS_WRITES_MESSAGE = 'Trop de modifications en peu de temps. Patientez quelques instants avant de réessayer.';

    /**
     * Limite technique des écritures sur les OF, par utilisateur (QC32,
     * LC11, C-33), indépendante de celle du paramétrage.
     */
    public const PLANNING_OF_WRITES_PER_MINUTE = 60;

    /**
     * Limite technique des déplacements de lignes d'OF (monter, descendre,
     * glisser, rétablir le tri), par utilisateur (QC32, LC11, C-33),
     * indépendante des deux autres.
     */
    public const PLANNING_ORDER_WRITES_PER_MINUTE = 300;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // P3 : 12 caractères minimum, sans règle de composition.
        // C10 : pas de contrôle des mots de passe compromis (service externe).
        Password::defaults(fn () => Password::min(12));

        // Journal d'audit des événements d'authentification (P10, critère 8).
        Event::subscribe(RecordAuthenticationEvents::class);

        $this->configureSettingsWritesLimiter();
        $this->configurePlanningOfWritesLimiter();
        $this->configurePlanningOrderWritesLimiter();

        $this->useApplicationUrlInProduction();
    }

    /**
     * Limiteur « settings-writes » (routes settings.*) : 60 écritures
     * (POST, PUT, PATCH, DELETE) par minute et par utilisateur connecté ;
     * les lectures ne sont pas limitées. Au-delà : 429, page d'erreur
     * française ou message JSON en français.
     */
    private function configureSettingsWritesLimiter(): void
    {
        RateLimiter::for('settings-writes', function (Request $request) {
            if ($request->isMethodSafe()) {
                return Limit::none();
            }

            return Limit::perMinute(self::SETTINGS_WRITES_PER_MINUTE)
                ->by('settings-writes|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers): never {
                    throw new ThrottleRequestsException(self::SETTINGS_WRITES_MESSAGE, null, $headers);
                });
        });
    }

    /**
     * Limiteur « planning-of-writes » (création, modification, passage à
     * terminé, réouverture, suppression d'un OF) : 60 écritures par minute
     * et par utilisateur connecté, sur un compteur propre (clé distincte de
     * celle du paramétrage, LC11). Au-delà : 429 avec un message JSON en
     * français, rien n'est enregistré (C-33).
     */
    private function configurePlanningOfWritesLimiter(): void
    {
        RateLimiter::for('planning-of-writes', function (Request $request) {
            if ($request->isMethodSafe()) {
                return Limit::none();
            }

            return Limit::perMinute(self::PLANNING_OF_WRITES_PER_MINUTE)
                ->by('planning-of-writes|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers): never {
                    throw new ThrottleRequestsException(self::SETTINGS_WRITES_MESSAGE, null, $headers);
                });
        });
    }

    /**
     * Limiteur « planning-order-writes » (déplacement d'une ligne d'OF,
     * rétablissement du tri) : 300 écritures par minute et par utilisateur
     * connecté, sur un compteur propre (LC11). Au-delà : 429 avec un message
     * JSON en français, rien n'est enregistré (C-33).
     */
    private function configurePlanningOrderWritesLimiter(): void
    {
        RateLimiter::for('planning-order-writes', function (Request $request) {
            if ($request->isMethodSafe()) {
                return Limit::none();
            }

            return Limit::perMinute(self::PLANNING_ORDER_WRITES_PER_MINUTE)
                ->by('planning-order-writes|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers): never {
                    throw new ThrottleRequestsException(self::SETTINGS_WRITES_MESSAGE, null, $headers);
                });
        });
    }

    /**
     * En production, les liens générés (notamment ceux des e-mails
     * d'activation et de réinitialisation) reposent sur APP_URL et non sur
     * l'en-tête Host de la requête, en complément des hôtes de confiance
     * (bootstrap/app.php).
     */
    private function useApplicationUrlInProduction(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        $url = (string) config('app.url');

        URL::forceRootUrl($url);

        if (str_starts_with($url, 'https://')) {
            URL::forceScheme('https');
        }
    }
}
