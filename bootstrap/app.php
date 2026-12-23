<?php

use App\Http\Middleware\ConfirmPassword;
use App\Http\Middleware\EnforceTwoFactor;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\NormalizeForwardedProto;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackUserActivity;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hôtes acceptés : celui d'APP_URL et ses sous-domaines. Contrôle
        // inactif en environnement local et pendant les tests (comportement
        // du framework), actif en production : un en-tête Host forgé ne peut
        // pas détourner les liens générés (e-mails d'activation, de
        // réinitialisation).
        $middleware->trustHosts();

        // Passerelle OVHcloud : son adresse n'est pas documentée, d'où « * ».
        // Seul le protocole est cru. L'IP (X-Forwarded-For) et l'hôte
        // transmis restent ignorés : un client pourrait les forger pour
        // contourner les limites de tentatives ou fausser le journal.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->prepend(NormalizeForwardedProto::class);

        // En-têtes HTTP de sécurité (CSP, X-Frame-Options, HSTS...) sur
        // toutes les réponses, y compris hors groupe web (404 d'une URL
        // inconnue, /up) : middleware global, placé en
        // premier pour recevoir aussi les réponses d'erreur et les
        // redirections produites par tous les middlewares suivants.
        $middleware->prepend(SecurityHeaders::class);

        // Utilisateur déjà connecté sur une page réservée aux visiteurs
        // (connexion, activation...) : renvoi vers la frise, page d'arrivée
        // (spécification 002, LC15).
        $middleware->redirectUsersTo(fn () => route('planning.index'));

        // Confirmation du mot de passe : contrôle de Laravel, qui garde en
        // plus la saisie du formulaire interrompu.
        $middleware->alias(['password.confirm' => ConfirmPassword::class]);

        // Contrôles à refus par défaut, appliqués à toute route du groupe
        // web (ADR 0007).
        $middleware->web(
            append: [
                TrackUserActivity::class,
                EnsureAccountIsActive::class,
                EnforceTwoFactor::class,
            ],
        );

        // Ces deux contrôles passent avant la liaison des paramètres de route
        // (SubstituteBindings) : sinon la recherche du modèle (404, ou
        // ->missing() des routes du paramétrage) répondrait avant eux et
        // révélerait à un compte sans TOTP confirmé l'existence d'un
        // identifiant. Ils restent après l'authentification ; l'ordre des
        // autres middlewares est inchangé.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureAccountIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnforceTwoFactor::class);

        // Délai d'inactivité (spécification 002, C-30 ; conception du lot C,
        // § 3.4) : le contrôle passe avant l'authentification (middleware
        // auth des routes), pour que le garde lise l'utilisateur dans une
        // session déjà invalidée ou reconnecte par le cookie « Rester
        // connecté ». Il reste après StartSession et après la vérification
        // CSRF (hors liste de priorité, elle garde sa place dans le groupe
        // web) : une action envoyée avec un jeton valide n'est pas refusée
        // en 419 par la seule invalidation. Ordre obtenu, vérifié par
        // tests/Feature/Auth/InactivityTest.php : StartSession, ShareErrorsFromSession,
        // PreventRequestForgery, TrackUserActivity, Authenticate, ...,
        // EnsureAccountIsActive, EnforceTwoFactor, SubstituteBindings.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, TrackUserActivity::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
