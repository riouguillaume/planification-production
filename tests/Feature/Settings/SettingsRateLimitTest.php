<?php

namespace Tests\Feature\Settings;

use App\Enums\Role;
use App\Models\Person;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Limite technique des écritures sur le paramétrage : 60 par minute et par
 * utilisateur connecté (limiteur « settings-writes ») ; lectures non
 * limitées.
 */
class SettingsRateLimitTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_writes_are_limited_per_user_and_reads_are_not(): void
    {
        $first = $this->accountWithRole(Role::User);
        $second = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::SETTINGS_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($first)
                ->post(route('settings.people.store'), ['last_name' => "Martin {$i}", 'first_name' => 'Claire'])
                ->assertRedirect(route('settings.people.index'));
        }

        // 61e écriture dans la même minute, quel que soit le type d'élément :
        // refusée, page d'erreur française, rien d'enregistré.
        $this->actingAs($first)
            ->post(route('settings.machines.store'), ['name' => 'Tour'])
            ->assertTooManyRequests()
            ->assertSee('Trop de requêtes')
            ->assertDontSee('Too Many');
        $this->actingAs($first)
            ->putJson(route('settings.people.update', Person::query()->first()), ['last_name' => 'Durand', 'first_name' => 'Zoé'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', AppServiceProvider::WRITES_THROTTLED_MESSAGE);

        $this->assertDatabaseCount('people', AppServiceProvider::SETTINGS_WRITES_PER_MINUTE);
        $this->assertDatabaseCount('machines', 0);

        // Les lectures restent possibles.
        $this->actingAs($first)->get(route('settings.people.index'))->assertOk();
        $this->actingAs($first)->get(route('settings.machines.create'))->assertOk();

        // Un autre utilisateur n'est pas affecté.
        $this->actingAs($second)
            ->post(route('settings.machines.store'), ['name' => 'Tour'])
            ->assertRedirect(route('settings.machines.index'));
        $this->assertDatabaseCount('machines', 1);

        // La minute écoulée, les écritures reprennent.
        $this->travel(61)->seconds();
        $this->actingAs($first)
            ->post(route('settings.machines.store'), ['name' => 'Scie'])
            ->assertRedirect(route('settings.machines.index'));
    }
}
