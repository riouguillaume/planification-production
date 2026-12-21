<?php

namespace App\Console\Commands;

use App\Actions\Accounts\ResetAccountTwoFactor;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Dernier recours (P5 bis) : réinitialise la double authentification d'un
 * compte depuis le serveur, par exemple pour un super administrateur qui a
 * perdu son téléphone et ses codes de secours. Le compte reconfigure son
 * TOTP à la connexion suivante. Suppose un accès au serveur (SSH).
 */
#[Signature('app:reset-two-factor {email : Adresse e-mail du compte} {--force : Ne pas demander de confirmation}')]
#[Description('Réinitialise la double authentification d\'un compte (dernier recours)')]
class ResetTwoFactorCommand extends Command
{
    public function handle(ResetAccountTwoFactor $resetTwoFactor): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $account = User::query()->where('email', $email)->first();

        if ($account === null) {
            $this->error("Aucun compte ne correspond à l'adresse {$email}.");

            return self::FAILURE;
        }

        if (! $this->option('force')
            && ! $this->confirm("Réinitialiser la double authentification de {$account->fullName()} ({$account->email}) et fermer ses sessions ?")) {
            $this->line('Aucune modification.');

            return self::FAILURE;
        }

        $resetTwoFactor->fromServer($account);

        $this->info('Double authentification réinitialisée ; le compte la reconfigurera à sa prochaine connexion.');

        return self::SUCCESS;
    }
}
