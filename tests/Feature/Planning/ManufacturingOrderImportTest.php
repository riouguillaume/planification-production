<?php

namespace Tests\Feature\Planning;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Concerns\BuildsAltiorWorkbooks;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Import confirmé d'un export Altior (spécification 003, lot 3) : I-4, I-6 à
 * I-12, I-14 à I-16, I-18.
 */
class ManufacturingOrderImportTest extends TestCase
{
    use BuildsAltiorWorkbooks, ManagesAccounts, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->accountWithRole(Role::Admin);
        $this->actingAs($this->admin);
    }

    private function fingerprint(string $path): string
    {
        return $this->post(route('planning.orders.import.preview'), ['file' => $this->upload($path)], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('fingerprint');
    }

    private function confirm(string $path, string $fingerprint): TestResponse
    {
        return $this->post(route('planning.orders.import'), ['file' => $this->upload($path), 'fingerprint' => $fingerprint], ['Accept' => 'application/json']);
    }

    /**
     * Aperçu puis confirmation.
     *
     * @param  list<list<mixed>>  $rows
     */
    private function import(array $rows): TestResponse
    {
        $path = $this->altiorWorkbook($rows);

        return $this->confirm($path, $this->fingerprint($path));
    }

    /**
     * Ligne complète en base, colonnes techniques comprises.
     */
    private function row(ManufacturingOrder $order): object
    {
        return DB::table('manufacturing_orders')->find($order->id);
    }

    public function test_i4_i8_i9_updates_only_the_details_of_existing_orders(): void
    {
        $open = ManufacturingOrder::factory()->create(['number' => 'OF 000001', 'description' => 'Ancienne', 'customer' => 'A', 'delivery_date' => '2027-01-15', 'position' => 1024]);
        $completed = ManufacturingOrder::factory()->create(['number' => 'OF000002', 'description' => 'Fini', 'position' => 2048, 'completed_at' => '2026-01-01 08:00:00']);
        $before = $this->row($completed);

        $this->import([
            ['Nouvelle', 'of000001', null, null],
            ['Fini aussi', 'OF000002', 'B', '16/01/2027'],
        ])->assertOk()->assertExactJson(['created' => 0, 'updated' => 2, 'unchanged' => 0, 'ignored' => 0]);

        $open->refresh();
        $this->assertSame(['OF 000001', 'Nouvelle', 'A', '2027-01-15', 1024, 2], [$open->number, $open->description, $open->customer, $open->delivery_date, $open->position, $open->version]);
        $this->assertNull($open->completed_at);

        // Un OF terminé est mis à jour et reste terminé, à la même date (R11).
        $after = $this->row($completed);
        $this->assertSame(['Fini aussi', 'B', '2027-01-16'], [$after->description, $after->customer, $after->delivery_date]);
        $this->assertSame('2026-01-01 08:00:00', $after->completed_at);
        $this->assertSame([$before->completed_at, $before->position, $before->number], [$after->completed_at, $after->position, $after->number]);
    }

    public function test_i8_i9_creates_orders_at_the_end_in_file_order(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF000009', 'position' => 5000]);

        $this->import([
            ['Premier', 'OF000003', 'A', null],
            ['Deuxième', 'OF000001', null, '15/01/2027'],
            [null, 'OF000002', null, null],
        ])->assertOk()->assertJsonPath('created', 3);

        $orders = ManufacturingOrder::query()->inDisplayOrder()->get();
        $this->assertSame(['OF000009', 'OF000003', 'OF000001', 'OF000002'], $orders->pluck('number')->all());
        $this->assertSame([5000, 6024, 7048, 8072], $orders->pluck('position')->all());
        $this->assertSame([null, null, '2027-01-15', null], $orders->pluck('delivery_date')->all());
        $this->assertSame([1, 1, 1], $orders->skip(1)->pluck('version')->all());
        $this->assertTrue($orders->every(fn (ManufacturingOrder $order): bool => ! $order->isCompleted()));
    }

    public function test_i6_i7_absent_orders_and_operations_are_strictly_unchanged(): void
    {
        $absent = ManufacturingOrder::factory()->create(['number' => 'ABSENT', 'description' => 'Garde', 'updated_at' => '2026-01-01 00:00:00']);
        $absentCompleted = ManufacturingOrder::factory()->completed()->create(['number' => 'ABSENT-2', 'updated_at' => '2026-01-01 00:00:00']);
        $present = ManufacturingOrder::factory()->create(['number' => 'OF1']);
        Operation::factory()->count(2)->for($absent)->create();
        Operation::factory()->for($present)->create();
        $rows = [$this->row($absent), $this->row($absentCompleted)];
        $operations = DB::table('operations')->orderBy('id')->get()->toJson();

        $this->import([['Changé', 'OF1', 'C', '15/01/2027'], ['Créé', 'OF2', null, null]])->assertOk();

        $this->assertEquals($rows, [$this->row($absent), $this->row($absentCompleted)]);
        $this->assertSame($operations, DB::table('operations')->orderBy('id')->get()->toJson());
    }

    public function test_i10_imports_the_next_usable_line_and_still_lists_the_ignored_one(): void
    {
        $path = $this->altiorWorkbook([['Illisible', 'OF1', null, 'demain'], ['Repris', 'OF1', null, '15/01/2027']]);
        $preview = $this->post(route('planning.orders.import.preview'), ['file' => $this->upload($path)], ['Accept' => 'application/json'])
            ->assertJsonPath('created', 1)
            ->assertJsonPath('ignored', [['line' => 3, 'number' => 'OF1', 'reason' => 'Date illisible']]);

        $this->confirm($path, $preview->json('fingerprint'))->assertOk()->assertJsonPath('ignored', 1);

        $this->assertSame('Repris', ManufacturingOrder::query()->sole()->description);
    }

    public function test_i11_a_failure_writes_nothing(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF1', 'description' => 'Ancienne']);
        $path = $this->altiorWorkbook([['Nouvelle', 'OF1', null, null], ['a', 'OF2', null, null], ['b', 'OF3', null, null]]);
        $fingerprint = $this->fingerprint($path);
        $before = $this->row($order);
        Log::shouldReceive('error')->once();
        ManufacturingOrder::creating(fn (ManufacturingOrder $new) => $new->number === 'OF3' ? throw new RuntimeException('panne') : null);

        $this->confirm($path, $fingerprint)->assertServerError();

        $this->assertDatabaseCount('manufacturing_orders', 1);
        $this->assertEquals($before, $this->row($order));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * I-12 : OF modifié, terminé, supprimé, ou créé par quelqu'un d'autre
     * après l'aperçu.
     */
    public function test_i12_a_change_since_the_preview_returns_a_new_preview(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF1', 'description' => 'Ancienne', 'customer' => null, 'delivery_date' => null]);
        $path = $this->altiorWorkbook([['Nouvelle', 'OF1', null, null], ['Créé', 'OF2', null, null]]);
        $other = $this->accountWithRole(Role::User);

        foreach ([
            fn () => $this->putJson(route('planning.orders.update', $order), ['number' => 'OF1', 'description' => 'Autre', 'version' => 1]),
            fn () => $this->postJson(route('planning.orders.complete', $order), ['version' => 2]),
            fn () => $this->postJson(route('planning.orders.store'), ['number' => 'of 2']),
            fn () => $this->deleteJson(route('planning.orders.destroy', $order), ['version' => 3]),
        ] as $change) {
            $fingerprint = $this->actingAs($this->admin)->fingerprint($path);
            $this->actingAs($other);
            $change()->assertSuccessful();
            $state = DB::table('manufacturing_orders')->orderBy('id')->get()->toJson();

            $response = $this->actingAs($this->admin)->confirm($path, $fingerprint)
                ->assertConflict()
                ->assertJsonPath('code', 'import_changed')
                ->assertJsonStructure(['message', 'preview' => ['fingerprint', 'created', 'updated', 'unchanged', 'ignored']]);

            $this->assertNotSame($fingerprint, $response->json('preview.fingerprint'));
            $this->assertSame($state, DB::table('manufacturing_orders')->orderBy('id')->get()->toJson());
            $this->travel(1)->minutes();
        }

        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::ManufacturingOrdersImported->value]);

        // Le nouvel aperçu se confirme.
        $this->confirm($path, $response->json('preview.fingerprint'))->assertOk();
    }

    /**
     * R14 : un OF du fichier compte même s'il était « inchangé ».
     */
    public function test_i12_a_change_to_an_unchanged_order_returns_a_new_preview(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF1', 'description' => 'Pareille']);
        $path = $this->altiorWorkbook([['Pareille', 'OF1', null, null], ['Créé', 'OF2', null, null]]);
        $fingerprint = $this->fingerprint($path);
        $this->postJson(route('planning.orders.complete', $order), ['version' => 1])->assertOk();

        $this->confirm($path, $fingerprint)->assertConflict();
    }

    public function test_changes_outside_the_file_do_not_block_the_import(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF1', 'position' => 1024]);
        $absent = ManufacturingOrder::factory()->create(['number' => 'ABSENT', 'position' => 2048]);
        $path = $this->altiorWorkbook([['Nouvelle', 'OF1', null, null]]);
        $fingerprint = $this->fingerprint($path);
        $this->putJson(route('planning.orders.move', $order), ['anchor_id' => $absent->id, 'placement' => 'after'])->assertOk();
        $this->putJson(route('planning.orders.update', $absent), ['number' => 'ABSENT', 'description' => 'Autre', 'version' => 1])->assertOk();

        $this->confirm($path, $fingerprint)->assertOk();
        $this->assertSame(['ABSENT', 'OF1'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());
    }

    public function test_the_same_confirmation_sent_twice_writes_once(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF1', 'description' => 'Ancienne']);
        $path = $this->altiorWorkbook([['Nouvelle', 'OF1', null, null], ['Créé', 'OF2', null, null]]);
        $fingerprint = $this->fingerprint($path);

        $this->confirm($path, $fingerprint)->assertOk();
        $this->confirm($path, $fingerprint)->assertConflict()->assertJsonPath('preview.unchanged', 2);

        $this->assertDatabaseCount('manufacturing_orders', 2);
        $this->assertSame(2, ManufacturingOrder::query()->where('number', 'OF1')->sole()->version);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_i14_no_file_is_kept(): void
    {
        $files = fn (): array => array_map(fn ($file): string => $file->getPathname(), [
            ...File::allFiles(storage_path('app'), true),
            ...File::allFiles(public_path(), true),
        ]);
        $before = $files();

        $this->import([['a', 'OF1', null, null]])->assertOk();

        $this->assertSame($before, $files());
    }

    public function test_r15_another_file_is_not_written(): void
    {
        $fingerprint = $this->fingerprint($this->altiorWorkbook([['a', 'OF1', null, null]]));

        $this->confirm($this->altiorWorkbook([['b', 'OF1', null, null]]), $fingerprint)->assertConflict();
        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    public function test_a_confirmation_without_preview_is_refused(): void
    {
        $path = $this->altiorWorkbook([['a', 'OF1', null, null]]);

        foreach (['', 'abc'] as $fingerprint) {
            $this->confirm($path, $fingerprint)->assertUnprocessable()->assertJsonPath('errors.fingerprint.0', "Affichez d'abord l'aperçu de l'import.");
        }

        $this->confirm($path, str_repeat('0', 64))->assertConflict();
        $this->confirm($this->temporaryFile('texte'), str_repeat('0', 64))->assertUnprocessable()->assertJsonValidationErrorFor('file');
        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    public function test_i16_one_journal_entry_with_numbers_only(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF1', 'description' => 'Ancienne']);
        ManufacturingOrder::factory()->create(['number' => 'OF2', 'description' => 'Pareille', 'customer' => null, 'delivery_date' => null]);

        $this->import([
            ['Nouvelle', 'OF1', 'Client secret', null],
            ['Pareille', 'OF2', null, null],
            ['a', 'OF3', null, null],
            ['b', 'OF4', null, null],
            ['c', null, null, null],
        ])->assertOk();

        $entry = AuditLog::query()->sole();
        $this->assertSame(AuditEvent::ManufacturingOrdersImported, $entry->event);
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertEquals(['created' => 2, 'updated' => 1, 'unchanged' => 1, 'ignored' => 1], $entry->metadata);

        $this->withoutVite()->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee(['OF importés', 'OF créés : 2', 'OF mis à jour : 1', 'OF inchangés : 1', 'Lignes ignorées : 1'])
            ->assertDontSee('Client secret');
    }

    public function test_i18_importing_twice_changes_nothing_and_is_not_journaled_again(): void
    {
        $rows = [["Châssis  soudé\n", ' OF1 ', 'Client « A »', '15/01/2027'], ['Capot', 'of 2', null, null]];
        $this->import($rows)->assertOk()->assertJsonPath('created', 2);
        $state = DB::table('manufacturing_orders')->orderBy('id')->get()->toJson();

        $this->import($rows)->assertOk()->assertExactJson(['created' => 0, 'updated' => 0, 'unchanged' => 2, 'ignored' => 0]);

        $this->assertSame($state, DB::table('manufacturing_orders')->orderBy('id')->get()->toJson());
        $this->assertDatabaseCount('audit_logs', 1);
    }

    /**
     * R7 : mêmes équivalences que l'index UNIQUE de la base.
     */
    public function test_r7_references_equal_for_the_database_match_the_existing_order(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OFŒ1']);
        ManufacturingOrder::factory()->create(['number' => 'OFß2']);

        $this->import([['a', 'OFOE1', null, null], ['b', 'OFSS2', null, null]])->assertOk()->assertJsonPath('created', 0)->assertJsonPath('updated', 2);

        // La base confond bien ces écritures.
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('manufacturing_orders')->insert(['number' => 'OFOE1', 'position' => 1]);
    }

    public function test_a_unique_constraint_violation_is_a_french_refusal(): void
    {
        $path = $this->altiorWorkbook([['a', 'OF1', null, null]]);
        $fingerprint = $this->fingerprint($path);
        ManufacturingOrder::creating(fn () => DB::table('manufacturing_orders')->insert(['number' => 'OF1', 'position' => 1]));

        $this->confirm($path, $fingerprint)->assertUnprocessable()
            ->assertJsonPath('errors.file.0', "Ligne 3 : la référence « OF1 » est trop proche de celle d'un autre OF pour être distinguée. Rien n'a été importé.");
        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    /**
     * Une erreur SQL ne recopie aucune valeur dans le journal technique.
     */
    public function test_sql_errors_do_not_reveal_values(): void
    {
        try {
            DB::table('manufacturing_orders')->insert(['number' => 'OF1', 'customer' => 'Client secret', 'position' => null]);
            $this->fail('Écriture acceptée.');
        } catch (QueryException $exception) {
            $this->assertStringNotContainsString('Client secret', $exception->getMessage());
        }
    }

    public function test_i15_only_administrators_can_confirm(): void
    {
        $path = $this->altiorWorkbook([['a', 'OF1', null, null]]);
        $fingerprint = $this->fingerprint($path);

        $this->actingAs($this->accountWithRole(Role::User))->confirm($path, $fingerprint)->assertForbidden();
        $this->assertDatabaseCount('manufacturing_orders', 0);

        $this->actingAs($this->accountWithRole(Role::SuperAdmin))->confirm($path, $fingerprint)->assertOk();
    }
}
