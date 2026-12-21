<?php

namespace App\Actions\Accounts;

use Illuminate\Support\Facades\DB;

/**
 * Supprime les jetons en cours (lien d'activation, lien « mot de passe
 * oublié ») rattachés à une adresse e-mail, dans la table de chaque broker
 * déclaré dans config/auth.php.
 *
 * Utilisée par la désactivation, le changement d'adresse et l'anonymisation
 * d'un compte.
 */
class DeleteAccountTokens
{
    public function __invoke(string $email): void
    {
        foreach (config('auth.passwords') as $broker) {
            DB::table($broker['table'])->where('email', $email)->delete();
        }
    }
}
