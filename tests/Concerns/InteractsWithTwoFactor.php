<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

/**
 * Aides de test pour la connexion en deux étapes.
 */
trait InteractsWithTwoFactor
{
    protected function currentOtp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(
            Fortify::currentEncrypter()->decrypt($user->two_factor_secret)
        );
    }

    protected function submitPassword(User $user, ?string $password = null, bool $remember = false, string $ip = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login.store'), array_filter([
                'email' => $user->email,
                'password' => $password ?? UserFactory::PASSWORD,
                'remember' => $remember ? '1' : null,
            ]));
    }

    /**
     * Confirmation du mot de passe, demandée une fois par session (C5) :
     * la connexion n'en tient pas lieu.
     */
    protected function confirmPassword(): TestResponse
    {
        return $this->post(route('password.confirm.store'), ['password' => UserFactory::PASSWORD]);
    }

    /**
     * Premier message d'erreur de validation enregistré en session pour un champ.
     * La session étant sérialisée en JSON (config/session.php), le sac
     * d'erreurs peut y être relu sous forme de tableau.
     */
    protected function sessionError(string $key): ?string
    {
        $errors = app('session.store')->get('errors');

        if ($errors instanceof ViewErrorBag) {
            return $errors->getBag('default')->first($key) ?: null;
        }

        return $errors['default']['messages'][$key][0] ?? null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function sessionErrors(): array
    {
        $errors = app('session.store')->get('errors');

        if ($errors instanceof ViewErrorBag) {
            return $errors->getBag('default')->toArray();
        }

        return $errors['default']['messages'] ?? [];
    }

    /**
     * @param  array<string, string>  $payload
     */
    protected function submitTwoFactor(array $payload, string $ip = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), $payload);
    }
}
