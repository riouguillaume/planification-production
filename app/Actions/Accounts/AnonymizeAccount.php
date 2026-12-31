<?php

namespace App\Actions\Accounts;

use App\Models\User;

/**
 * Efface le nom, le prénom, l'adresse e-mail, le mot de passe et la double
 * authentification d'un compte désactivé, le nom de sa personne liée et ses
 * entrées RH. Commun à l'anonymisation à 12 mois (Q3) et à l'anonymisation
 * immédiate (ADR 0015).
 *
 * L'identifiant est conservé, ce qui garde la cohérence du journal d'audit et
 * de users.deactivated_by. L'adresse de remplacement reste unique et utilise
 * le domaine réservé « .invalid » (RFC 2606), qui ne reçoit jamais d'e-mail.
 *
 * À appeler dans la transaction qui a verrouillé le compte.
 */
class AnonymizeAccount
{
    public const LAST_NAME = 'Anonymisé';

    public const FIRST_NAME = 'Compte';

    public function __construct(private readonly DeleteAccountTokens $deleteTokens) {}

    public function __invoke(User $account): void
    {
        // Jetons éventuellement restants, rattachés à l'ancienne adresse.
        ($this->deleteTokens)($account->email);

        $account->forceFill([
            'last_name' => self::LAST_NAME,
            'first_name' => self::FIRST_NAME,
            'email' => 'compte-'.$account->getKey().'@anonymise.invalid',
            'anonymized_at' => now(),
            // Secrets devenus inutiles : le compte ne peut plus être réactivé (D1).
            'password' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        // La personne liée garde ses affectations, plus son nom (ADR 0014).
        // Son numéro distingue plusieurs personnes anonymisées.
        $person = $account->person()->lockForUpdate()->first();
        $person?->update([
            'last_name' => self::LAST_NAME,
            'first_name' => $person->auditLabel(),
        ]);

        // Une absence datée permettrait de reconnaître la personne sans son nom
        // (HR-9, RH-M2). Elle est verrouillée ci-dessus : aucune entrée ne peut
        // être créée en même temps. Ni période ni nombre au journal (LK8).
        $person?->hrEntries()->delete();
    }
}
