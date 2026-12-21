<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification du nom, du prénom ou de l'adresse e-mail d'un compte (R3),
 * journalisée avec la liste des champs modifiés (sans leurs valeurs).
 *
 * Les jetons en cours sont rattachés à l'adresse : un changement d'adresse
 * les supprime (un lien d'activation est alors à renvoyer).
 * Un compte anonymisé (Q3) n'est plus modifiable : ses données d'origine
 * ne doivent pas pouvoir être ressaisies.
 * Les droits sont ceux de la désactivation (UserPolicy::update).
 */
class UpdateAccount
{
    public function __construct(
        private readonly DeleteAccountTokens $deleteTokens,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * @param  array{last_name: string, first_name: string, email: string}  $data
     */
    public function __invoke(User $target, array $data, User $actor): void
    {
        try {
            DB::transaction(function () use ($target, $data, $actor): void {
                $account = User::query()->lockForUpdate()->findOrFail($target->getKey());

                if ($account->isAnonymized()) {
                    throw AccountActionRefused::anonymizedNotEditable();
                }

                $previousEmail = $account->email;

                $account->fill([
                    'last_name' => $data['last_name'],
                    'first_name' => $data['first_name'],
                    'email' => $data['email'],
                ]);

                $changed = array_keys($account->getDirty());

                if ($changed === []) {
                    return;
                }

                if ($account->isDirty('email')) {
                    ($this->deleteTokens)($previousEmail);
                }

                $account->save();

                sort($changed);
                $this->logger->record(AuditEvent::UserUpdated, $actor, $account, ['fields' => implode(',', $changed)]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => trans('validation.unique', ['attribute' => 'adresse e-mail']),
            ]);
        }
    }
}
