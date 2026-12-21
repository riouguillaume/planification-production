<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Création d'un super administrateur hors de l'interface d'administration
 * (C1) : par la commande app:create-super-admin ou par la page
 * d'installation. Le titulaire saisit directement son mot de passe (R6) ;
 * le compte est activé et devra configurer son TOTP à la première
 * connexion (P4).
 */
class CreateSuperAdmin
{
    /**
     * Durée maximale de détention du verrou d'installation, en secondes.
     */
    private const LOCK_SECONDS = 10;

    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * Commande Artisan : création sans condition (accès au serveur requis).
     *
     * @param  array{last_name: string, first_name: string, email: string}  $data
     */
    public function __invoke(array $data, #[\SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($data, $password): User {
            $account = $this->create($data, $password);

            $this->logger->record(AuditEvent::UserCreated, null, $account, [
                'role' => Role::SuperAdmin->value,
                'source' => 'console',
            ]);

            return $account;
        });
    }

    /**
     * Page d'installation : crée le premier super administrateur, sous
     * verrou et dans une transaction, après avoir revérifié qu'aucun super
     * administrateur n'existe (deux soumissions simultanées n'en créent
     * qu'un). Usage journalisé (Q4).
     *
     * @param  array{last_name: string, first_name: string, email: string}  $data
     * @return User|null nul si un super administrateur existe déjà
     */
    public function first(array $data, #[\SensitiveParameter] string $password): ?User
    {
        return Cache::lock('installation:first-super-admin', self::LOCK_SECONDS)
            ->block(self::LOCK_SECONDS, fn () => DB::transaction(function () use ($data, $password): ?User {
                // Le verrou de cache sérialise les soumissions ; un SELECT ... FOR
                // UPDATE sur une plage vide n'apporterait qu'un risque d'interblocage.
                if (User::query()->where('role', Role::SuperAdmin)->exists()) {
                    return null;
                }

                $account = $this->create($data, $password);

                $this->logger->record(AuditEvent::UserCreated, null, $account, [
                    'role' => Role::SuperAdmin->value,
                    'source' => 'installation',
                ]);
                $this->logger->record(AuditEvent::InstallationCompleted, null, $account);

                return $account;
            }));
    }

    /**
     * @param  array{last_name: string, first_name: string, email: string}  $data
     */
    private function create(array $data, #[\SensitiveParameter] string $password): User
    {
        $account = new User([
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'email' => $data['email'],
        ]);

        $account->forceFill([
            'role' => Role::SuperAdmin,
            'password' => $password,
            'activated_at' => now(),
        ])->save();

        return $account;
    }
}
