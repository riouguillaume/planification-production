<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

/**
 * Vérifie l'e-mail et le mot de passe soumis au formulaire de connexion
 * (utilisée par Fortify::authenticateUsing).
 *
 * Refuse un compte inconnu, non activé ou désactivé avec le même résultat
 * (null) : Fortify affiche alors le message générique « auth.failed » (P11,
 * critère 7). Un hachage est toujours vérifié, y compris pour un compte
 * inconnu ou sans mot de passe, afin que le temps de réponse ne révèle pas
 * l'existence du compte. Fortify encadre en plus l'appel par un Timebox.
 */
class AuthenticateUser
{
    /**
     * Empreinte factice, calculée une fois par processus.
     */
    private static ?string $dummyHash = null;

    public function __construct(private readonly Hasher $hasher) {}

    public function __invoke(Request $request): ?User
    {
        $email = $request->input(Fortify::username());
        $password = $request->input('password');

        if (! is_string($email) || ! is_string($password)) {
            return null;
        }

        $user = User::query()->where('email', Str::lower($email))->first();

        $hash = $user?->password ?? $this->dummyHash();
        $passwordMatches = $this->hasher->check($password, $hash);

        if ($user === null || ! $passwordMatches || ! $user->canAuthenticate()) {
            return null;
        }

        if ($this->hasher->needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        // M1 : si Fortify connecte directement ce compte (TOTP pas encore
        // configuré) avec « Rester connecté », le jeton est recréé. Pour un
        // compte enrôlé, cette instance n'est pas connectée : la demande
        // est reprise à l'étape TOTP (TwoFactorAuthenticatedSessionController).
        if ($request->boolean('remember')) {
            $user->renewRememberTokenAtLogin();
        }

        return $user;
    }

    private function dummyHash(): string
    {
        return self::$dummyHash ??= $this->hasher->make(Str::random(40));
    }
}
