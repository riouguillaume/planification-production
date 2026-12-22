<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\CreateOperationType;
use App\Enums\AuditEvent;
use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\OperationType;
use App\Models\User;
use App\Rules\UniqueOperationTypeName;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Types d'opérations (spécification 002, lot A) : critères A-3 à A-11, et
 * A-23 et A-26 pour les types.
 */
class OperationTypeTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    // ------------------------------------------------------------------
    // Création (A-3, A-4, A-5)
    // ------------------------------------------------------------------

    public function test_a3_type_is_created_with_a_name_and_a_palette_color_and_listed_as_active(): void
    {
        $this->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => 'sky_blue'])
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHas('status', "Type d'opération créé.");

        $type = OperationType::query()->sole();
        $this->assertSame('Usinage', $type->name);
        $this->assertSame(OperationColor::SkyBlue, $type->color);
        $this->assertFalse($type->isArchived());

        $this->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSeeInOrder(['Types actifs', 'couleur-operation-sky-blue', 'Usinage', 'Bleu ciel', 'Types archivés'], false);
    }

    public function test_a4_name_is_required_and_limited_to_50_characters(): void
    {
        $this->post(route('settings.operation-types.store'), ['name' => '', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);

        $this->post(route('settings.operation-types.store'), ['name' => '   ', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);

        $this->post(route('settings.operation-types.store'), ['name' => str_repeat('é', 51), 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => 'Le champ nom ne doit pas dépasser 50 caractères.']);

        $this->assertDatabaseCount('operation_types', 0);

        // 50 caractères, accentués (comptés en caractères, pas en octets),
        // entourés d'espaces retirés avant le comptage (QA12).
        $this->post(route('settings.operation-types.store'), ['name' => '  '.str_repeat('é', 50).'  ', 'color' => 'blue'])
            ->assertSessionHasNoErrors();

        $this->assertSame(str_repeat('é', 50), OperationType::query()->sole()->name);
    }

    public function test_a4_name_must_be_printable_on_a_single_line(): void
    {
        $message = 'Le champ nom ne doit contenir que des caractères imprimables, sur une seule ligne.';

        foreach (["Usi\nnage", "Usi\tnage", "Usi\u{200B}nage", "Usi\u{200E}nage", "Usi\x00nage", "Usi\xC3nage"] as $name) {
            $this->post(route('settings.operation-types.store'), ['name' => $name, 'color' => 'blue'])
                ->assertSessionHasErrors(['name' => $message]);
        }

        $this->assertDatabaseCount('operation_types', 0);

        $this->post(route('settings.operation-types.store'), ['name' => 'Perçage Ø12 — 2ᵉ passe', 'color' => 'blue'])
            ->assertSessionHasNoErrors();
    }

    public function test_a5_color_is_required_and_must_belong_to_the_palette(): void
    {
        $this->post(route('settings.operation-types.store'), ['name' => 'Usinage'])
            ->assertSessionHasErrors(['color' => 'Le champ couleur est obligatoire.']);

        foreach (['orange', '#0072B2', 'Blue', 'sky-blue'] as $color) {
            $this->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => $color])
                ->assertSessionHasErrors(['color' => 'La valeur sélectionnée pour couleur est invalide.']);
        }

        $this->assertDatabaseCount('operation_types', 0);
    }

    public function test_a5_the_eight_palette_colors_are_accepted_in_design_system_order(): void
    {
        $this->assertSame(
            ['blue', 'green', 'pink', 'sky_blue', 'yellow', 'purple', 'teal', 'gray'],
            array_map(fn (OperationColor $color) => $color->value, OperationColor::cases()),
        );

        $this->get(route('settings.operation-types.create'))
            ->assertOk()
            ->assertSeeInOrder(['Bleu', 'Vert', 'Rose', 'Bleu ciel', 'Jaune', 'Violet', 'Turquoise', 'Gris']);

        foreach (OperationColor::cases() as $color) {
            $this->post(route('settings.operation-types.store'), ['name' => 'Type '.$color->value, 'color' => $color->value])
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('operation_types', 8);
    }

    public function test_a5_database_refuses_a_color_outside_the_palette(): void
    {
        $this->expectException(QueryException::class);

        DB::table('operation_types')->insert(['name' => 'Usinage', 'color' => 'orange']);
    }

    // ------------------------------------------------------------------
    // Unicité du nom (A-6)
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{string}>
     */
    public static function duplicateNames(): array
    {
        return [
            'casse' => ['usinage'],
            'majuscules' => ['USINAGE'],
            'espaces de début et de fin' => ['  Usinage  '],
            'casse et espaces' => ['  usinage '],
            'accent ajouté' => ['Usinâge'],
            'accent et casse' => ['ÜSINAGE'],
        ];
    }

    #[DataProvider('duplicateNames')]
    public function test_a6_creation_refuses_the_name_of_an_active_type(string $name): void
    {
        OperationType::factory()->create(['name' => 'Usinage']);

        $this->post(route('settings.operation-types.store'), ['name' => $name, 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);

        $this->assertDatabaseCount('operation_types', 1);
    }

    #[DataProvider('duplicateNames')]
    public function test_a6_creation_refuses_the_name_of_an_archived_type_and_suggests_restoring_it(string $name): void
    {
        OperationType::factory()->archived()->create(['name' => 'Usinage']);

        $this->post(route('settings.operation-types.store'), ['name' => $name, 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ARCHIVED_MESSAGE]);

        $this->assertDatabaseCount('operation_types', 1);
    }

    public function test_a6_accented_variants_are_duplicates(): void
    {
        OperationType::factory()->create(['name' => 'Perçage']);
        OperationType::factory()->archived()->create(['name' => 'Ébavurage']);

        $this->post(route('settings.operation-types.store'), ['name' => 'Percage', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);
        $this->post(route('settings.operation-types.store'), ['name' => 'ebavurage', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ARCHIVED_MESSAGE]);
        // Forme Unicode décomposée (e + accent combinant).
        $this->post(route('settings.operation-types.store'), ['name' => "E\u{0301}bavurage", 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ARCHIVED_MESSAGE]);

        $this->assertDatabaseCount('operation_types', 2);
    }

    public function test_a6_modification_refuses_the_name_of_another_type_active_or_archived(): void
    {
        OperationType::factory()->create(['name' => 'Perçage']);
        OperationType::factory()->archived()->create(['name' => 'Pliage']);
        $type = OperationType::factory()->create(['name' => 'Montage', 'color' => OperationColor::Blue]);

        $this->put(route('settings.operation-types.update', $type), ['name' => ' percage ', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);
        $this->put(route('settings.operation-types.update', $type), ['name' => 'PLIAGE', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ARCHIVED_MESSAGE]);

        $this->assertSame('Montage', $type->fresh()->name);
    }

    public function test_a6_a_type_keeps_its_own_name_or_changes_its_case(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);

        $this->put(route('settings.operation-types.update', $type), ['name' => 'Usinage', 'color' => 'green'])
            ->assertSessionHasNoErrors();
        $this->put(route('settings.operation-types.update', $type), ['name' => 'USINAGE', 'color' => 'green'])
            ->assertSessionHasNoErrors();

        $this->assertSame('USINAGE', $type->fresh()->name);
    }

    /**
     * Course entre deux créations : les deux passent la validation, l'index
     * UNIQUE refuse la seconde, traduite en message de validation.
     */
    public function test_a6_unique_index_refusal_becomes_a_validation_message(): void
    {
        OperationType::factory()->create(['name' => 'Perçage']);

        try {
            app(CreateOperationType::class)(['name' => '  percage', 'color' => OperationColor::Blue], $this->user);
            $this->fail('Doublon accepté.');
        } catch (ValidationException $exception) {
            $this->assertSame([UniqueOperationTypeName::ACTIVE_MESSAGE], $exception->errors()['name']);
        }

        $this->assertDatabaseCount('operation_types', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a6_database_index_ignores_case_accents_and_trailing_spaces(): void
    {
        DB::table('operation_types')->insert(['name' => 'Perçage', 'color' => 'blue']);

        foreach (['percage', 'PERÇAGE', 'Perçage  '] as $name) {
            try {
                DB::table('operation_types')->insert(['name' => $name, 'color' => 'blue']);
                $this->fail("Doublon accepté par la base : {$name}");
            } catch (UniqueConstraintViolationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // ------------------------------------------------------------------
    // Couleurs partagées, pas de limite (A-7, A-8)
    // ------------------------------------------------------------------

    public function test_a7_types_active_or_archived_may_share_a_color(): void
    {
        OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        OperationType::factory()->archived()->create(['name' => 'Pliage', 'color' => OperationColor::Green]);
        $other = OperationType::factory()->create(['name' => 'Montage', 'color' => OperationColor::Yellow]);

        $this->post(route('settings.operation-types.store'), ['name' => 'Soudage', 'color' => 'blue'])
            ->assertSessionHasNoErrors();
        $this->put(route('settings.operation-types.update', $other), ['name' => 'Montage', 'color' => 'green'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, OperationType::query()->where('color', 'blue')->count());
        $this->assertSame(2, OperationType::query()->where('color', 'green')->count());
    }

    public function test_a8_there_is_no_limit_to_the_number_of_active_types(): void
    {
        OperationType::factory()->count(8)->create();

        foreach (['Neuvième', 'Dixième'] as $name) {
            $this->post(route('settings.operation-types.store'), ['name' => $name, 'color' => 'gray'])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(10, OperationType::query()->active()->count());
    }

    // ------------------------------------------------------------------
    // Modification, suppression, rétablissement (A-9, A-10, A-11)
    // ------------------------------------------------------------------

    public function test_a9_name_and_color_are_modified(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);

        $this->get(route('settings.operation-types.edit', $type))
            ->assertOk()
            ->assertSee('value="Usinage"', false)
            ->assertSee('value="blue" checked', false);

        $this->put(route('settings.operation-types.update', $type), ['name' => '  Fraisage ', 'color' => 'purple'])
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHas('status', "Type d'opération modifié.");

        $type->refresh();
        $this->assertSame('Fraisage', $type->name);
        $this->assertSame(OperationColor::Purple, $type->color);
    }

    public function test_a9_an_archived_type_can_be_modified_and_stays_archived(): void
    {
        $type = OperationType::factory()->archived()->create(['name' => 'Pliage', 'color' => OperationColor::Blue]);

        $this->get(route('settings.operation-types.edit', $type))->assertOk()->assertSee('Ce type est archivé');

        $this->put(route('settings.operation-types.update', $type), ['name' => 'Pliage tôle', 'color' => 'teal'])
            ->assertSessionHasNoErrors();

        $type->refresh();
        $this->assertSame('Pliage tôle', $type->name);
        $this->assertTrue($type->isArchived());
    }

    public function test_a10_deleting_an_unused_type_really_deletes_it_and_frees_its_name(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);

        $this->delete(route('settings.operation-types.destroy', $type))
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHas('status', "Type d'opération supprimé.");

        $this->assertModelMissing($type);
        $this->get(route('settings.operation-types.index'))->assertOk()->assertDontSee('Usinage');

        $this->post(route('settings.operation-types.store'), ['name' => 'usinage', 'color' => 'blue'])
            ->assertSessionHasNoErrors();
    }

    public function test_a10_an_archived_type_is_deleted_for_real_too(): void
    {
        $type = OperationType::factory()->archived()->create(['name' => 'Pliage']);

        $this->delete(route('settings.operation-types.destroy', $type))->assertSessionHasNoErrors();

        $this->assertModelMissing($type);
    }

    public function test_a10_deletion_asks_for_confirmation(): void
    {
        OperationType::factory()->create(['name' => 'Usinage']);

        $this->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSee('data-confirm="'.e("Confirmer la suppression du type d'opération « Usinage » ?").'"', false);
    }

    public function test_a11_an_archived_type_is_restored_even_if_an_active_type_has_its_color(): void
    {
        OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        OperationType::factory()->count(8)->create();
        $archived = OperationType::factory()->archived()->create(['name' => 'Pliage', 'color' => OperationColor::Blue]);

        $this->get(route('settings.operation-types.index'))
            ->assertSeeInOrder(['Types archivés', 'Pliage', 'Rétablir'], false);

        $this->post(route('settings.operation-types.restore', $archived))
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHas('status', "Type d'opération rétabli.");

        $this->assertFalse($archived->fresh()->isArchived());
        $this->assertTrue(OperationType::query()->active()->whereKey($archived->id)->exists());
        $this->get(route('settings.operation-types.index'))
            ->assertSeeInOrder(['Types actifs', 'Pliage', 'Types archivés', "Aucun type d'opération archivé."], false);
    }

    public function test_active_types_are_sorted_by_name_and_archived_ones_listed_apart(): void
    {
        OperationType::factory()->create(['name' => 'Usinage']);
        OperationType::factory()->create(['name' => 'Ébavurage']);
        OperationType::factory()->create(['name' => 'Montage']);
        OperationType::factory()->archived()->create(['name' => 'Pliage']);
        OperationType::factory()->archived()->create(['name' => 'Anodisation']);

        $this->get(route('settings.operation-types.index'))
            ->assertSeeInOrder(['Types actifs', 'Ébavurage', 'Montage', 'Usinage', 'Types archivés', 'Anodisation', 'Pliage']);
    }

    // ------------------------------------------------------------------
    // Journal (A-23)
    // ------------------------------------------------------------------

    public function test_a23_creation_is_journaled_with_author_and_element(): void
    {
        $this->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => 'blue']);

        $type = OperationType::query()->sole();
        $entry = AuditLog::query()->sole();

        $this->assertSame(AuditEvent::OperationTypeCreated, $entry->event);
        $this->assertSame($this->user->id, $entry->actor_id);
        $this->assertNull($entry->target_user_id);
        $this->assertNotNull($entry->created_at);
        $this->assertSame(['id' => $type->id, 'label' => 'Usinage'], $entry->metadata);
    }

    public function test_a23_modification_is_journaled_with_old_and_new_values_of_changed_fields_only(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);

        $this->put(route('settings.operation-types.update', $type), ['name' => 'Usinage', 'color' => 'sky_blue']);
        $this->put(route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => 'gray']);

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertCount(2, $entries);
        $this->assertSame(AuditEvent::OperationTypeUpdated, $entries[0]->event);
        $this->assertSame($this->user->id, $entries[0]->actor_id);
        // L'ordre des clés n'est pas conservé par la colonne JSON de MySQL.
        $this->assertEquals(
            ['id' => $type->id, 'label' => 'Usinage', 'color.old' => 'blue', 'color.new' => 'sky_blue'],
            $entries[0]->metadata,
        );
        $this->assertEquals(
            ['id' => $type->id, 'label' => 'Fraisage', 'name.old' => 'Usinage', 'name.new' => 'Fraisage', 'color.old' => 'sky_blue', 'color.new' => 'gray'],
            $entries[1]->metadata,
        );
    }

    public function test_a23_saving_without_change_is_not_journaled(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);

        $this->put(route('settings.operation-types.update', $type), ['name' => ' Usinage ', 'color' => 'blue'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a23_deletion_and_restoration_are_journaled(): void
    {
        $archived = OperationType::factory()->archived()->create(['name' => 'Pliage']);
        $type = OperationType::factory()->create(['name' => 'Usinage']);

        $this->post(route('settings.operation-types.restore', $archived));
        $this->delete(route('settings.operation-types.destroy', $type));

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertSame([AuditEvent::OperationTypeRestored, AuditEvent::OperationTypeDeleted], $entries->pluck('event')->all());
        $this->assertSame(['id' => $archived->id, 'label' => 'Pliage'], $entries[0]->metadata);
        $this->assertSame(['id' => $type->id, 'label' => 'Usinage'], $entries[1]->metadata);
        $this->assertSame([$this->user->id, $this->user->id], $entries->pluck('actor_id')->all());
    }

    public function test_a23_refused_attempts_are_not_journaled(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        OperationType::factory()->create(['name' => 'Montage']);

        $this->post(route('settings.operation-types.store'), ['name' => 'montage', 'color' => 'blue']);
        $this->post(route('settings.operation-types.store'), ['name' => 'Soudage', 'color' => 'orange']);
        $this->put(route('settings.operation-types.update', $type), ['name' => Str::repeat('x', 51), 'color' => 'blue']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a23_restoring_an_already_active_type_has_no_effect_and_is_not_journaled(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);

        $this->post(route('settings.operation-types.restore', $type))
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHasNoErrors();

        $this->assertFalse($type->fresh()->isArchived());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // ------------------------------------------------------------------
    // Langue (A-26)
    // ------------------------------------------------------------------

    public function test_a26_operation_type_events_have_french_labels(): void
    {
        $this->assertSame("Type d'opération créé", AuditEvent::OperationTypeCreated->label());
        $this->assertSame("Type d'opération modifié", AuditEvent::OperationTypeUpdated->label());
        $this->assertSame("Type d'opération supprimé", AuditEvent::OperationTypeDeleted->label());
        $this->assertSame("Type d'opération rétabli", AuditEvent::OperationTypeRestored->label());
    }

    public function test_a26_validation_errors_are_shown_in_french_on_the_form(): void
    {
        $this->from(route('settings.operation-types.create'))
            ->post(route('settings.operation-types.store'), [])
            ->assertRedirect(route('settings.operation-types.create'));

        $this->get(route('settings.operation-types.create'))
            ->assertOk()
            ->assertSee('Le champ nom est obligatoire.')
            ->assertSee('Le champ couleur est obligatoire.')
            ->assertSee('aria-describedby="color-erreur"', false);
    }
}
