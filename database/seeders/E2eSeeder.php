<?php

namespace Database\Seeders;

use App\Actions\Planning\CreateManufacturingOrder;
use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\ManufacturingOrder;
use App\Models\OperationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Fortify;
use RuntimeException;

/**
 * Préparation des tests en navigateur (ADR 0011).
 *
 * Lancé par tests/e2e/global-setup.js, jamais à la main. Double garde :
 * environnement local ou de test, et base dont le nom se termine par
 * « _e2e » (base dédiée : ni la base de développement ni celle de
 * PHPUnit ne sont touchées).
 *
 * Le mot de passe et le secret TOTP du compte de test sont tirés au hasard
 * à chaque exécution par le script Playwright et transmis par les variables
 * d'environnement E2E_PASSWORD et E2E_TOTP_SECRET : aucun secret n'est écrit
 * dans le dépôt.
 *
 * Ne supprime rien : crée ou met à jour le compte de test, s'assure que des
 * types d'opérations actifs existent et que 60 OF de fond (« E2E-FOND-01 » à
 * « 60 ») remplissent la frise (mise en page, défilement). Les autres OF et
 * opérations sont créés par chaque test, avec des numéros uniques, sans
 * dépasser les limites d'écritures (C-33).
 */
class E2eSeeder extends Seeder
{
    public const EMAIL = 'e2e@planification.test';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Préparation des tests en navigateur interdite hors local et test.');
        }

        $database = (string) DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_e2e')) {
            throw new RuntimeException("Base « {$database} » refusée : les tests en navigateur n'utilisent qu'une base « _e2e ».");
        }

        $password = (string) env('E2E_PASSWORD', '');
        $secret = (string) env('E2E_TOTP_SECRET', '');

        if (strlen($password) < 12 || $secret === '') {
            throw new RuntimeException('E2E_PASSWORD (12 caractères au moins) et E2E_TOTP_SECRET sont requis.');
        }

        $user = User::query()->firstOrNew(['email' => self::EMAIL]);
        $user->forceFill([
            'last_name' => 'Navigateur',
            'first_name' => 'Test',
            // Le menu « Administration » est vérifié au navigateur. Super
            // administrateur : sans personne liée active (ADR 0014), le tableau
            // des ressources reste masqué tant qu'un test n'en crée pas.
            'role' => Role::SuperAdmin,
            'password' => Hash::make($password),
            'activated_at' => now(),
            'deactivated_at' => null,
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode([])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        foreach (['Usinage' => OperationColor::Blue, 'Montage' => OperationColor::Green, 'Traitement' => OperationColor::Purple] as $name => $color) {
            OperationType::query()->firstOrCreate(['name' => $name], ['color' => $color]);
        }

        $create = app(CreateManufacturingOrder::class);

        for ($i = 1; $i <= 60; $i++) {
            $number = sprintf('E2E-FOND-%02d', $i);

            if (! ManufacturingOrder::query()->where('number', $number)->exists()) {
                $create(['number' => $number, 'description' => 'OF de fond des tests en navigateur'], $user);
            }
        }
    }
}
