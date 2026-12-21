<?php

namespace App\Console\Commands;

use App\Actions\Accounts\ResetAccountTwoFactor;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Dernier recours (P5 bis) : réinitialise la double authentification d'un
 * compte depuis le serveur, par exemple pour un super administrateur qui a
 * perdu son téléphone et ses codes de secours. Suppose un accès au serveur
 * (SSH).
 *
 * Comme la réinitialisation par un administrateur (R5, M4) : mot de passe
 * invalidé, lien pour en choisir un nouveau envoyé par e-mail, sessions
 * fermées ; le compte reconfigure son TOTP à la connexion suivante. Non
 * soumise à la règle des deux super administrateurs actifs (M3).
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
            && ! $this->confirm("Réinitialiser la double authentification de {$account->fullName()} ({$account->email}), invalider son mot de passe et fermer ses sessions ?")) {
            $this->line('Aucune modification.');

            return self::FAILURE;
        }

        try {
            $resetTwoFactor->fromServer($account);
        } catch (AccountActionRefused $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }

        $this->info('Double authentification réinitialisée et mot de passe invalidé. Un lien pour choisir un nouveau '
            .'mot de passe a été envoyé au compte ; il reconfigurera sa double authentification à sa prochaine connexion.');

        return self::SUCCESS;
    }
}
