<?php

namespace App\Console\Commands;

use App\Actions\Accounts\AnonymizeDeactivatedAccounts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:anonymize-deactivated-accounts')]
#[Description('Anonymise les comptes désactivés depuis plus de 12 mois (nom, prénom, e-mail) et supprime leurs entrées RH')]
class AnonymizeDeactivatedAccountsCommand extends Command
{
    public function handle(AnonymizeDeactivatedAccounts $anonymize): int
    {
        $count = $anonymize();

        $this->info("Comptes anonymisés : {$count}.");

        return self::SUCCESS;
    }
}
