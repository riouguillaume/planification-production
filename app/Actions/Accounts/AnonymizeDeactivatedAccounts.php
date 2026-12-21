<?php

namespace App\Actions\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Anonymise les comptes désactivés depuis plus de 12 mois (décision Q3).
 *
 * Le nom, le prénom et l'adresse e-mail sont remplacés ; l'identifiant est
 * conservé, ce qui garde la cohérence du journal d'audit et de
 * users.deactivated_by. L'adresse de remplacement reste unique et utilise
 * le domaine réservé « .invalid » (RFC 2606), qui ne reçoit jamais d'e-mail.
 *
 * Idempotent : un compte déjà anonymisé n'est plus sélectionné.
 */
class AnonymizeDeactivatedAccounts
{
    public const DELAY_MONTHS = 12;

    public const LAST_NAME = 'Anonymisé';

    public const FIRST_NAME = 'Compte';

    /**
     * @return int nombre de comptes anonymisés
     */
    public function __invoke(): int
    {
        $count = 0;

        User::query()
            ->whereNotNull('deactivated_at')
            ->where('deactivated_at', '<', now()->subMonths(self::DELAY_MONTHS))
            ->whereNull('anonymized_at')
            ->chunkById(100, function ($users) use (&$count): void {
                foreach ($users as $user) {
                    DB::transaction(fn () => $this->anonymize($user));
                    $count++;
                }
            });

        return $count;
    }

    private function anonymize(User $user): void
    {
        // Jetons éventuellement restants, rattachés à l'ancienne adresse
        // (une table par broker déclaré dans config/auth.php).
        foreach (config('auth.passwords') as $broker) {
            DB::table($broker['table'])->where('email', $user->email)->delete();
        }

        $user->forceFill([
            'last_name' => self::LAST_NAME,
            'first_name' => self::FIRST_NAME,
            'email' => self::anonymizedEmail($user),
            'anonymized_at' => now(),
        ])->save();
    }

    public static function anonymizedEmail(User $user): string
    {
        return 'compte-'.$user->getKey().'@anonymise.invalid';
    }
}
