<?php

namespace App\Console\Commands;

use App\Actions\Accounts\CreateSuperAdmin;
use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Création d'un super administrateur depuis le serveur (C1, critère 14).
 *
 * Toutes les données sont saisies de façon interactive ; le mot de passe
 * est saisi masqué et n'est jamais accepté en argument (il apparaîtrait
 * dans l'historique du shell et la liste des processus). Le compte est
 * activé ; la double authentification est configurée à la première
 * connexion (P4).
 */
#[Signature('app:create-super-admin')]
#[Description('Crée un super administrateur (saisie interactive, mot de passe masqué)')]
class CreateSuperAdminCommand extends Command
{
    use PasswordValidationRules;

    public function handle(CreateSuperAdmin $createSuperAdmin): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Cette commande est interactive : relancez-la sans --no-interaction.');

            return self::FAILURE;
        }

        $data = [
            'last_name' => (string) $this->ask('Nom'),
            'first_name' => (string) $this->ask('Prénom'),
            'email' => mb_strtolower(trim((string) $this->ask('Adresse e-mail Microsoft 365'))),
            'password' => (string) $this->secret('Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)'),
            'password_confirmation' => (string) $this->secret('Confirmation du mot de passe'),
        ];

        $validator = Validator::make($data, [
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => $this->passwordRules(),
        ], [], [
            'last_name' => 'nom',
            'first_name' => 'prénom',
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $account = $createSuperAdmin(
            ['last_name' => $data['last_name'], 'first_name' => $data['first_name'], 'email' => $data['email']],
            $data['password'],
        );

        $this->info("Super administrateur créé : {$account->email} (rôle : ".Role::SuperAdmin->label().').');
        $this->line('La double authentification sera configurée à la première connexion.');

        return self::SUCCESS;
    }
}
