<?php

namespace Tests\Feature\Settings;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\OperationType;
use App\Models\Person;
use App\Services\AuditMetadataFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Journal du paramétrage dans la page Journal (spécification 002, lot A) :
 * critères A-24, A-25 et A-26 (libellés du journal).
 */
class SettingsAuditLogTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const SETTINGS_EVENTS = [
        'operation_type.created' => "Type d'opération créé",
        'operation_type.updated' => "Type d'opération modifié",
        'operation_type.deleted' => "Type d'opération supprimé",
        'operation_type.restored' => "Type d'opération rétabli",
        'person.created' => 'Personne créée',
        'person.updated' => 'Personne modifiée',
        'person.deleted' => 'Personne supprimée',
        'machine.created' => 'Machine créée',
        'machine.updated' => 'Machine modifiée',
        'machine.deleted' => 'Machine supprimée',
    ];

    /**
     * @return array<string, array{Role}>
     */
    public static function administrators(): array
    {
        return [
            'super administrateur' => [Role::SuperAdmin],
            'administrateur' => [Role::Admin],
        ];
    }

    /**
     * A-24 : administrateur et super administrateur voient les entrées du
     * paramétrage, produites par un utilisateur de tout rôle.
     */
    #[DataProvider('administrators')]
    public function test_a24_administrators_see_settings_entries(Role $role): void
    {
        $author = $this->accountWithRole(Role::User);

        $this->actingAs($author)->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => '#0072B2']);
        $this->actingAs($author)->post(route('settings.people.store'), ['last_name' => 'Martin', 'first_name' => 'Claire']);
        $this->actingAs($author)->post(route('settings.machines.store'), ['name' => 'Tour']);

        $this->actingAsConfirmed($this->accountWithRole($role))
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSeeInOrder(['Machine créée', $author->fullName(), 'Tour'])
            ->assertSeeInOrder(['Personne créée', $author->fullName(), 'Personne n° '.Person::query()->sole()->id])
            ->assertDontSee('Martin Claire')
            ->assertSeeInOrder(["Type d'opération créé", $author->fullName(), 'Usinage']);
    }

    /**
     * A-24 : le filtre n'affiche que les entrées du type choisi.
     */
    #[DataProvider('administrators')]
    public function test_a24_filter_shows_only_entries_of_the_chosen_event(Role $role): void
    {
        AuditLog::factory()->create(['event' => AuditEvent::OperationTypeCreated, 'metadata' => ['id' => 1, 'label' => 'Usinage']]);
        AuditLog::factory()->create(['event' => AuditEvent::OperationTypeDeleted, 'metadata' => ['id' => 2, 'label' => 'Pliage']]);
        AuditLog::factory()->create(['event' => AuditEvent::MachineCreated, 'metadata' => ['id' => 1, 'label' => 'Tour']]);
        AuditLog::factory()->create(['event' => AuditEvent::LoginSucceeded]);

        $response = $this->actingAsConfirmed($this->accountWithRole($role))
            ->get(route('admin.audit-log.index', ['event' => 'operation_type.created']))
            ->assertOk()
            ->assertSee('<option value="operation_type.created" selected>', false)
            ->assertSee('Usinage');

        $rows = $this->tableBody($response->getContent());
        $this->assertStringContainsString('Type d&#039;opération créé', $rows);
        $this->assertStringNotContainsString('Pliage', $rows);
        $this->assertStringNotContainsString('Tour', $rows);
        $this->assertStringNotContainsString('Connexion réussie', $rows);

        $rows = $this->tableBody(
            $this->get(route('admin.audit-log.index', ['event' => 'machine.created']))->assertOk()->getContent()
        );
        $this->assertStringContainsString('Tour', $rows);
        $this->assertStringNotContainsString('Usinage', $rows);

        // Sans filtre : toutes les entrées.
        $rows = $this->tableBody($this->get(route('admin.audit-log.index'))->assertOk()->getContent());
        foreach (['Usinage', 'Pliage', 'Tour', 'Connexion réussie'] as $text) {
            $this->assertStringContainsString($text, $rows);
        }
    }

    public function test_a24_filter_lists_every_event_including_settings_ones_and_keeps_it_across_pages(): void
    {
        AuditLog::factory()->count(51)->create(['event' => AuditEvent::PersonUpdated, 'metadata' => ['id' => 1, 'label' => 'Martin Claire']]);

        $response = $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.audit-log.index', ['event' => 'person.updated']))
            ->assertOk();

        foreach (AuditEvent::cases() as $event) {
            $response->assertSee('<option value="'.$event->value.'"', false);
        }
        $response->assertSee('event=person.updated&amp;page=2', false);
    }

    public function test_a24_unknown_event_is_refused(): void
    {
        $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->from(route('admin.audit-log.index'))
            ->get(route('admin.audit-log.index', ['event' => 'inconnu']))
            ->assertRedirect(route('admin.audit-log.index'))
            ->assertSessionHasErrors(['event' => "La valeur sélectionnée pour type d'événement est invalide."]);
    }

    /**
     * A-24 : sans page précédente (pas d'en-tête Referer, adresse saisie
     * ou rechargée), un code inconnu renvoie à la page Journal sans filtre,
     * avec le message, et jamais vers l'adresse refusée elle-même (boucle
     * de redirections).
     */
    public function test_a24_unknown_event_without_referer_redirects_to_the_unfiltered_journal(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $invalid = route('admin.audit-log.index', ['event' => 'inconnu']);

        // Deux requêtes successives : à la seconde, la session a pu retenir
        // l'adresse refusée comme « page précédente ».
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $this->actingAsConfirmed($admin)
                ->get($invalid)
                ->assertRedirect(route('admin.audit-log.index'))
                ->assertSessionHasErrors(['event' => "La valeur sélectionnée pour type d'événement est invalide."]);
        }

        // La redirection aboutit à la page, qui affiche le message.
        $this->actingAsConfirmed($admin)
            ->followingRedirects()
            ->get($invalid)
            ->assertOk()
            ->assertSee("La valeur sélectionnée pour type d'événement est invalide.");
    }

    /**
     * A-24 : un utilisateur n'accède pas à la page Journal, filtre compris.
     */
    public function test_a24_user_cannot_access_the_journal(): void
    {
        $user = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($user)->get(route('admin.audit-log.index'))->assertForbidden();
        $this->actingAsConfirmed($user)->get(route('admin.audit-log.index', ['event' => 'person.created']))->assertForbidden();
        $this->actingAsConfirmed($user)->get(route('settings.operation-types.index'))->assertDontSee(route('admin.audit-log.index'));
    }

    /**
     * A-25 : la tâche planifiée purge les entrées du paramétrage de plus de
     * 12 mois et conserve les plus récentes.
     */
    public function test_a25_settings_entries_older_than_12_months_are_purged(): void
    {
        $old = [];
        $recent = [];

        foreach (array_keys(self::SETTINGS_EVENTS) as $code) {
            $metadata = ['id' => 1, 'label' => 'Martin Claire'];
            $old[] = AuditLog::factory()->create(['event' => $code, 'metadata' => $metadata, 'created_at' => now()->subMonths(12)->subDay()]);
            $recent[] = AuditLog::factory()->create(['event' => $code, 'metadata' => $metadata, 'created_at' => now()->subMonths(12)->addDay()]);
        }

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        foreach ($old as $entry) {
            $this->assertModelMissing($entry);
        }
        foreach ($recent as $entry) {
            $this->assertModelExists($entry);
        }
    }

    /**
     * A-26 : libellés français des nouveaux événements, dans l'énumération
     * et dans la page Journal.
     */
    public function test_a26_settings_events_are_labelled_in_french_in_the_journal(): void
    {
        foreach (self::SETTINGS_EVENTS as $code => $label) {
            $this->assertSame($label, AuditEvent::from($code)->label());
            AuditLog::factory()->create(['event' => $code, 'metadata' => ['id' => 1, 'label' => 'Élément']]);
        }

        $response = $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.audit-log.index'))
            ->assertOk();

        $rows = $this->tableBody($response->getContent());
        foreach (self::SETTINGS_EVENTS as $code => $label) {
            $this->assertStringContainsString(e($label), $rows);
            $this->assertStringNotContainsString($code, $rows);
        }
    }

    /**
     * ADR 0016 : les entrées antérieures gardent leur clé de palette, lue
     * comme le nom de la teinte ; une couleur personnalisée est son code.
     */
    public function test_a26_former_palette_keys_and_custom_colors_are_readable(): void
    {
        $lines = app(AuditMetadataFormatter::class)->details(new AuditLog(['metadata' => ['color.old' => 'sky_blue', 'color.new' => '#A1B2C3']]));

        $this->assertContains('Couleur : Bleu ciel → #A1B2C3', $lines);
    }

    /**
     * A-26 : les clés de métadonnées sont affichées en français ; anciennes
     * et nouvelles valeurs sont réunies, la couleur par son nom.
     */
    public function test_a26_metadata_keys_are_shown_in_french(): void
    {
        // Noms fixes : un nom tiré au hasard (« Durand »…) apparaîtrait dans la colonne de l'auteur.
        $author = $this->accountWithRole(Role::User);
        $author->update(['last_name' => 'Auteur', 'first_name' => 'Test']);
        $this->actingAs($author)->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => '#0072B2']);
        $type = OperationType::query()->sole();
        $this->actingAs($author)->put(route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => '#56B4E9']);
        $this->actingAs($author)->post(route('settings.people.store'), ['last_name' => 'Martin', 'first_name' => 'Claire']);
        $person = Person::query()->sole();
        $this->actingAs($author)->put(route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $this->actingAs($author)->post(route('settings.machines.store'), ['name' => 'Tour']);
        $machine = Machine::query()->sole();
        $this->actingAs($author)->put(route('settings.machines.update', $machine), ['name' => 'Tour', 'description' => 'Mazak']);

        $rows = $this->tableBody(
            $this->actingAsConfirmed($this->accountWithRole(Role::Admin))->get(route('admin.audit-log.index'))->assertOk()->getContent()
        );

        foreach ([
            'Nom : Usinage → Fraisage',
            'Couleur : Bleu → Bleu ciel',
            'Personne n° '.$person->id,
            'Champs modifiés : nom, prénom',
            'Descriptif : (vide) → Mazak',
            'Identifiant : '.$type->id,
        ] as $detail) {
            $this->assertStringContainsString(e($detail), $rows);
        }

        foreach (['Martin', 'Claire', 'Durand', 'Zoé', 'name.old', 'name.new', 'color.old', 'color.new', 'last_name', 'first_name', 'description.', 'label :', 'id :', 'sky_blue'] as $raw) {
            $this->assertStringNotContainsString($raw, $rows);
        }
    }

    /**
     * Corps du tableau du journal (hors liste déroulante du filtre).
     */
    private function tableBody(string $html): string
    {
        $this->assertSame(1, preg_match('#<tbody>(.*?)</tbody>#s', $html, $matches));

        return $matches[1];
    }
}
