<?php

namespace App\Providers;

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
    }
}
