<?php

use App\Http\Middleware\EnforceTwoFactor;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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

        // En-têtes HTTP de sécurité (CSP, X-Frame-Options, HSTS...) sur
        // toutes les réponses, y compris hors groupe web (404 d'une URL
        // inconnue, /up) : middleware global, placé en
        // premier pour recevoir aussi les réponses d'erreur et les
        // redirections produites par tous les middlewares suivants.
        $middleware->prepend(SecurityHeaders::class);

        // Contrôles à refus par défaut, appliqués à toute route du groupe
        // web (ADR 0007).
        $middleware->web(
            append: [
                EnsureAccountIsActive::class,
                EnforceTwoFactor::class,
            ],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
