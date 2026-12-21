<?php

namespace App\Providers;

use App\Listeners\RecordAuthenticationEvents;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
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

        $this->useApplicationUrlInProduction();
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
