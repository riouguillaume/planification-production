<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Activation d'un compte par son titulaire (P2, critère 15) : vérifie le
 * jeton (72 heures, usage unique), enregistre le mot de passe choisi et
 * marque le compte activé. Aucune session n'est ouverte : la connexion
 * suivante impose l'enrôlement TOTP (P4).
 *
 * Seul un compte non activé et non désactivé peut être activé ; dans tous
 * les autres cas, le résultat est celui d'un lien invalide.
 */
class ActivateAccount
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return bool vrai si le compte a été activé
     */
    public function __invoke(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): bool
    {
        $status = Password::broker(SendActivationLink::BROKER)->reset(
            [
                'email' => Str::lower($email),
                'token' => $token,
                'password' => $password,
                'eligible' => fn (Builder $query) => $query->whereNull('activated_at')->whereNull('deactivated_at'),
            ],
            function (User $account, #[\SensitiveParameter] string $password): void {
                $account->forceFill([
                    'password' => $password,
                    'activated_at' => now(),
                ]);
                $account->setRememberToken(Str::random(60));
                $account->save();

                $this->logger->record(AuditEvent::UserActivated, $account, $account);
            },
        );

        return $status === PasswordBroker::PASSWORD_RESET;
    }
}
