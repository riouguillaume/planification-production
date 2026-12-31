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

    public const WRITES_THROTTLED_MESSAGE = 'Trop de modifications en peu de temps. Patientez quelques instants avant de réessayer.';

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
     * Limite technique des écritures d'opérations (créer, étirer, déplacer,
     * modifier, supprimer), par utilisateur (LD10, D-13), indépendante des
     * trois autres.
     */
    public const PLANNING_OPERATION_WRITES_PER_MINUTE = 300;

    /**
     * Limite technique des écritures d'entrées RH, par utilisateur (002,
     * section 21), indépendante des autres.
     */
    public const PLANNING_HR_WRITES_PER_MINUTE = 60;

    /**
     * Limite technique des envois de fichier d'import des OF, par utilisateur
     * (003, R18), indépendante des quatre autres.
     */
    public const PLANNING_IMPORTS_PER_MINUTE = 10;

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

        $this->configureWriteLimiters();

        $this->configureMicrosoftGraphMailer();

        $this->useApplicationUrlInProduction();
    }

    /**
     * Limiteurs d'écriture, un compteur propre à chacun et par utilisateur
     * connecté (LC11) ; les lectures ne sont pas limitées. Au-delà : 429,
     * page d'erreur française ou message JSON en français, rien n'est
     * enregistré.
     * - settings-writes : paramétrage (AS1), 60 par minute ;
     * - planning-of-writes : création, modification, passage à terminé,
     *   réouverture et suppression d'un OF (C-33), 60 par minute ;
     * - planning-order-writes : déplacement d'une ligne d'OF et
     *   rétablissement du tri (C-33), 300 par minute ;
     * - planning-operation-writes : création, modification et suppression
     *   d'une opération (LD10, D-13), 300 par minute ;
     * - planning-hr-writes : création, modification et suppression d'une
     *   entrée RH, 60 par minute ;
     * - planning-imports : envoi d'un fichier d'import (003, R18), 10 par
     *   minute.
     */
    private function configureWriteLimiters(): void
    {
        $limiters = [
            'settings-writes' => self::SETTINGS_WRITES_PER_MINUTE,
            'planning-of-writes' => self::PLANNING_OF_WRITES_PER_MINUTE,
            'planning-order-writes' => self::PLANNING_ORDER_WRITES_PER_MINUTE,
            'planning-operation-writes' => self::PLANNING_OPERATION_WRITES_PER_MINUTE,
            'planning-hr-writes' => self::PLANNING_HR_WRITES_PER_MINUTE,
            'planning-imports' => self::PLANNING_IMPORTS_PER_MINUTE,
        ];

        foreach ($limiters as $name => $perMinute) {
            RateLimiter::for($name, function (Request $request) use ($name, $perMinute) {
                if ($request->isMethodSafe()) {
                    return Limit::none();
                }

                return Limit::perMinute($perMinute)
                    ->by($name.'|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
                    ->response(function (Request $request, array $headers): never {
                        throw new ThrottleRequestsException(self::WRITES_THROTTLED_MESSAGE, null, $headers);
                    });
            });
        }
    }

    /**
     * Le paquet lit les identifiants dans l'entrée du mailer ; ils sont
     * déclarés avec les autres services tiers (ADR 0013). La réunion se fait
     * ici, car config/mail.php est chargé avant config/services.php.
     */
    private function configureMicrosoftGraphMailer(): void
    {
        config(['mail.mailers.microsoft-graph' => [
            ...config('mail.mailers.microsoft-graph'),
            ...config('services.microsoft_graph'),
        ]]);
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
