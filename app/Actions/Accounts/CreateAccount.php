<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'un compte par un administrateur (E1, P2, C9, critère 22) :
 * nom, prénom, adresse e-mail et rôle seulement. Le compte est créé non
 * activé, sans mot de passe ; un lien d'activation est envoyé.
 *
 * Le droit de créer un compte de ce rôle (P12) est contrôlé par
 * UserPolicy::create. $personId : personne déjà saisie à la main à lier au
 * compte, au lieu d'en créer une (LR9, ADR 0014).
 */
class CreateAccount
{
    public function __construct(
        private readonly SendActivationLink $sendActivationLink,
        private readonly EnsureLinkedPerson $ensurePerson,
        private readonly LinkExistingPerson $linkPerson,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * @param  array{last_name: string, first_name: string, email: string}  $data
     */
    public function __invoke(array $data, Role $role, User $actor, ?int $personId = null): User
    {
        try {
            return DB::transaction(function () use ($data, $role, $actor, $personId): User {
                $account = new User([
                    'last_name' => $data['last_name'],
                    'first_name' => $data['first_name'],
                    'email' => $data['email'],
                ]);
                $account->forceFill(['role' => $role])->save();

                $this->logger->record(AuditEvent::UserCreated, $actor, $account, ['role' => $role->value]);

                $personId === null
                    ? ($this->ensurePerson)($account, $actor)
                    : ($this->linkPerson)($account, $personId, $actor);

                ($this->sendActivationLink)($account);

                return $account;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées de la même adresse : la contrainte
            // d'unicité refuse la seconde (docs/DATABASE.md, « Concurrence »).
            throw ValidationException::withMessages([
                'email' => trans('validation.unique', ['attribute' => 'adresse e-mail']),
            ]);
        }
    }
}
