<?php

namespace App\Actions\Accounts;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Anonymise les comptes désactivés depuis plus de 12 mois (décision Q3).
 *
 * L'effacement lui-même est fait par AnonymizeAccount.
 *
 * Chaque compte est relu sous verrou avant d'être anonymisé : un compte
 * réactivé (Q8) entre la sélection et l'écriture n'est pas anonymisé.
 * Idempotent : un compte déjà anonymisé n'est plus sélectionné.
 */
class AnonymizeDeactivatedAccounts
{
    public const DELAY_MONTHS = 12;

    public function __construct(private readonly AnonymizeAccount $anonymizeAccount) {}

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
                    if (DB::transaction(fn () => $this->anonymize($user->getKey(), $deadline), attempts: 3)) {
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

        ($this->anonymizeAccount)($account);

        return true;
    }
}
