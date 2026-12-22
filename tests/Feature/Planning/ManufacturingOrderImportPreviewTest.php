<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsAltiorWorkbooks;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Aperçu d'un import Altior (spécification 003, lot 2) : I-2 à I-4, I-6,
 * I-7, I-9, I-13 à I-15, I-18, R18. Aucune écriture.
 */
class ManufacturingOrderImportPreviewTest extends TestCase
{
    use BuildsAltiorWorkbooks, ManagesAccounts, RefreshDatabase;

    private function preview(?UploadedFile $file, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->accountWithRole(Role::Admin))
            ->post(route('planning.orders.import.preview'), array_filter(['file' => $file]), ['Accept' => 'application/json']);
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseState(): array
    {
        return [
            'orders' => DB::table('manufacturing_orders')->orderBy('id')->get()->toJson(),
            'operations' => DB::table('operations')->count(),
            'audit_logs' => DB::table('audit_logs')->count(),
        ];
    }

    public function test_i3_i4_i9_preview_counts_without_writing(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF000001', 'description' => 'Ancienne', 'customer' => 'A', 'delivery_date' => '2027-01-15']);
        ManufacturingOrder::factory()->create(['number' => 'OF000002', 'description' => 'Pareille', 'customer' => 'B', 'delivery_date' => '2027-01-16']);
        ManufacturingOrder::factory()->completed()->create(['number' => 'OF000003', 'description' => null, 'customer' => null, 'delivery_date' => null]);
        ManufacturingOrder::factory()->create(['number' => 'OF 000004']);
        ManufacturingOrder::factory()->create(['number' => 'OF000004']);
        ManufacturingOrder::factory()->create(['number' => 'ABSENT']);
        $before = $this->databaseState();

        $response = $this->preview($this->upload($this->altiorWorkbook([
            ['Nouvelle', 'of 000001', null, null],
            [null, 'OF000002', null, null],
            ['Terminé', 'OF000003', 'C', '17/01/2027'],
            ['Ambigu', 'OF000004', null, null],
            ['Créé', 'OF000005', null, null],
            ['Date', 'OF000006', null, '31/02/2027'],
        ])))
            ->assertOk();

        $response->assertExactJson([
            'fingerprint' => $response->json('fingerprint'),
            'created' => 1,
            'updated' => 2,
            'unchanged' => 1,
            'ignored' => [
                ['line' => 6, 'number' => 'OF000004', 'reason' => 'Plusieurs OF correspondent à cette référence'],
                ['line' => 8, 'number' => 'OF000006', 'reason' => 'Date illisible'],
            ],
        ]);

        $this->assertSame($before, $this->databaseState());
    }

    public function test_i2_i13_refusals_are_french_validation_messages(): void
    {
        $user = $this->accountWithRole(Role::SuperAdmin);
        $valid = $this->altiorWorkbook([['a', 'OF1', 'b', null]]);
        $before = $this->databaseState();

        $cases = [
            [null, 'Choisissez un fichier.'],
            [$this->upload($valid, 'export.xls'), 'Le fichier doit être un classeur Excel .xlsx.'],
            [$this->upload($valid, 'export.xlsm'), 'Le fichier doit être un classeur Excel .xlsx.'],
            [$this->upload($this->temporaryFile('texte')), "Le fichier n'est pas un classeur Excel .xlsx lisible."],
            [UploadedFile::fake()->create('export.xlsx', 2049), 'Le fichier doit peser 2 Mo au plus.'],
            [new UploadedFile($valid, 'export.xlsx', null, UPLOAD_ERR_INI_SIZE, true), "Le fichier n'a pas pu être envoyé. Il doit peser 2 Mo au plus."],
            [$this->upload($this->altiorWorkbook([])), 'Le fichier ne contient aucune ligne de données.'],
        ];

        foreach ($cases as [$file, $message]) {
            $this->preview($file, $user)->assertUnprocessable()->assertJsonPath('errors.file.0', $message);
        }

        $this->assertSame($before, $this->databaseState());
    }

    public function test_i14_no_file_is_kept(): void
    {
        $files = fn (): array => array_map(fn ($file): string => $file->getPathname(), [
            ...File::allFiles(storage_path('app'), true),
            ...File::allFiles(public_path(), true),
        ]);
        $before = $files();

        $this->preview($this->upload($this->altiorWorkbook([['a', 'OF1', 'b', null]])))->assertOk();

        $this->assertSame($before, $files());
    }

    public function test_i15_only_administrators_can_import(): void
    {
        $this->withoutVite();
        $attribute = 'data-import-preview-url="'.route('planning.orders.import.preview').'"';

        foreach ([Role::SuperAdmin, Role::Admin] as $role) {
            $user = $this->accountWithRole($role);
            $this->actingAs($user)->get(route('planning.index'))->assertSee($attribute, false);
            $this->preview($this->upload($this->altiorWorkbook([['a', 'OF1', 'b', null]])), $user)->assertOk();
        }

        $user = $this->accountWithRole(Role::User);
        $this->actingAs($user)->get(route('planning.index'))->assertOk()->assertDontSee('data-import-preview-url', false);
        $this->preview($this->upload($this->altiorWorkbook([['a', 'OF1', 'b', null]])), $user)
            ->assertForbidden()
            ->assertJsonPath('message', "L'import des OF est réservé aux administrateurs.");
    }

    public function test_guest_is_refused(): void
    {
        $this->postJson(route('planning.orders.import.preview'))->assertUnauthorized();
    }

    public function test_r18_ten_uploads_per_minute_and_per_user(): void
    {
        $user = $this->accountWithRole(Role::Admin);

        for ($i = 0; $i < AppServiceProvider::PLANNING_IMPORTS_PER_MINUTE; $i++) {
            $this->preview(null, $user)->assertUnprocessable();
        }

        $this->preview(null, $user)->assertTooManyRequests()->assertJsonPath('message', AppServiceProvider::WRITES_THROTTLED_MESSAGE);
        $this->postJson(route('planning.orders.import'))->assertTooManyRequests();
        $this->preview(null)->assertUnprocessable();
    }
}
