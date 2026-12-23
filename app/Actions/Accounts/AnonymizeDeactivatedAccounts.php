<?php

namespace App\Actions\Accounts;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Anonymise les comptes désactivés depuis plus de 12 mois (décision Q3).
 *
 * Le nom, le prénom et l'adresse e-mail sont remplacés ; l'identifiant est
 * conservé, ce qui garde la cohérence du journal d'audit et de
 * users.deactivated_by. L'adresse de remplacement reste unique et utilise
 * le domaine réservé « .invalid » (RFC 2606), qui ne reçoit jamais d'e-mail.
 *
 * Chaque compte est relu sous verrou avant d'être anonymisé : un compte
 * réactivé (Q8) entre la sélection et l'écriture n'est pas anonymisé.
 * Idempotent : un compte déjà anonymisé n'est plus sélectionné.
 */
class AnonymizeDeactivatedAccounts
{
    public const DELAY_MONTHS = 12;

    public const LAST_NAME = 'Anonymisé';

    public const FIRST_NAME = 'Compte';

    public function __construct(private readonly DeleteAccountTokens $deleteTokens) {}

    /**
     * @return int nombre de comptes anonymisés
     */
    public function __invoke(): int
    {
        $count = 0;
        $deadline = now()->subMonths(self::DELAY_MONTHS);

        User::query()
            ->whereNotNull('deactivated_at')
            ->where('deactivated_at', '<', $deadline)
            ->whereNull('anonymized_at')
            ->chunkById(100, function ($users) use (&$count, $deadline): void {
                foreach ($users as $user) {
                    if (DB::transaction(fn () => $this->anonymize($user->getKey(), $deadline))) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    /**
     * @return bool vrai si le compte a été anonymisé
     */
    private function anonymize(int $id, CarbonInterface $deadline): bool
    {
        $account = User::query()->lockForUpdate()->find($id);

        if ($account === null
            || $account->deactivated_at === null
            || ! $account->deactivated_at->lt($deadline)
            || $account->isAnonymized()) {
            return false;
        }

        // Jetons éventuellement restants, rattachés à l'ancienne adresse.
        ($this->deleteTokens)($account->email);

        $account->forceFill([
            'last_name' => self::LAST_NAME,
            'first_name' => self::FIRST_NAME,
            'email' => self::anonymizedEmail($account),
            'anonymized_at' => now(),
        ])->save();

        // La personne liée garde ses affectations, plus son nom (ADR 0014).
        // Son numéro distingue plusieurs personnes anonymisées.
        $person = $account->person()->lockForUpdate()->first();
        $person?->update([
            'last_name' => self::LAST_NAME,
            'first_name' => $person->auditLabel(),
        ]);

        return true;
    }

    public static function anonymizedEmail(User $user): string
    {
        return 'compte-'.$user->getKey().'@anonymise.invalid';
    }
}
