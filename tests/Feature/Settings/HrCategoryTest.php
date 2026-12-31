<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\CreateHrCategory;
use App\Actions\Settings\DeleteHrCategory;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\SettingsItemMissing;
use App\Http\Controllers\Settings\HrCategoryController;
use App\Models\AuditLog;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\User;
use App\Rules\UniqueHrCategoryName;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Catégories RH du paramétrage (spécification 002, section 21) : critères
 * HR-1 et HR-11, accès (HR-2) et journal des catégories (LK8).
 */
class HrCategoryTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function roles(): array
    {
        return [
            'super administrateur' => [Role::SuperAdmin],
            'administrateur' => [Role::Admin],
            'utilisateur' => [Role::User],
        ];
    }

    #[DataProvider('roles')]
    public function test_hr1_every_role_manages_categories(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));
        $index = route('settings.hr-categories.index');

        $this->get(route('settings.hr-categories.create'))->assertOk();
        $this->post(route('settings.hr-categories.store'), ['name' => '  Congés ', 'color' => '#009e73'])
            ->assertRedirect($index)->assertSessionHas('status', 'Catégorie RH créée.');
        $category = HrCategory::query()->sole();
        $this->assertSame(['Congés', '#009E73', false], [$category->name, $category->color, $category->isArchived()]);

        $this->get(route('settings.hr-categories.edit', $category))->assertOk()->assertSee('value="Congés"', false);
        $this->put(route('settings.hr-categories.update', $category), ['name' => 'Absence', 'color' => 'custom', 'color_custom' => '1a5f2b'])
            ->assertRedirect($index)->assertSessionHas('status', 'Catégorie RH modifiée.');
        $this->assertSame(['Absence', '#1A5F2B'], [$category->fresh()->name, $category->fresh()->color]);

        $this->get($index)->assertOk()->assertSeeInOrder(['Catégories actives', 'Absence', 'Catégories archivées']);

        $this->delete(route('settings.hr-categories.destroy', $category))
            ->assertRedirect($index)->assertSessionHas('status', 'Catégorie RH supprimée.');
        $this->assertModelMissing($category);
    }

    /** HR-2 : visiteur et compte sans double authentification refusés. */
    public function test_hr2_guest_and_account_without_totp_are_refused(): void
    {
        $category = HrCategory::factory()->create(['name' => 'Congés']);
        $requests = [
            ['GET', route('settings.hr-categories.index')],
            ['GET', route('settings.hr-categories.create')],
            ['GET', route('settings.hr-categories.edit', $category)],
            ['POST', route('settings.hr-categories.store')],
            ['PUT', route('settings.hr-categories.update', $category)],
            ['DELETE', route('settings.hr-categories.destroy', $category)],
            ['POST', route('settings.hr-categories.restore', $category)],
        ];
        $data = ['name' => 'Autre', 'color' => '#0072B2'];
        $withoutTotp = User::factory()->state(['role' => Role::SuperAdmin])->create();

        foreach ($requests as [$method, $uri]) {
            $this->actingAs($withoutTotp)->call($method, $uri, $data)->assertRedirect(route('two-factor.setup'));
        }

        $this->app['auth']->logout();

        foreach ($requests as [$method, $uri]) {
            $this->call($method, $uri, $data)->assertRedirect(route('login'));
        }

        $this->assertSame('Congés', HrCategory::query()->sole()->name);
    }

    public function test_hr1_a_name_already_used_is_refused_even_by_an_archived_category(): void
    {
        HrCategory::factory()->create(['name' => 'Congés']);
        $archived = HrCategory::factory()->archived()->create(['name' => 'Formation']);

        $this->post(route('settings.hr-categories.store'), ['name' => 'CONGES', 'color' => '#0072B2'])
            ->assertSessionHasErrors(['name' => UniqueHrCategoryName::ACTIVE_MESSAGE]);
        $this->post(route('settings.hr-categories.store'), ['name' => 'formation', 'color' => '#0072B2'])
            ->assertSessionHasErrors(['name' => UniqueHrCategoryName::ARCHIVED_MESSAGE]);
        // Son propre nom reste accepté.
        $this->put(route('settings.hr-categories.update', $archived), ['name' => 'FORMATION', 'color' => '#0072B2'])
            ->assertSessionHasNoErrors();

        // Deux créations simultanées : l'index UNIQUE refuse la seconde.
        try {
            app(CreateHrCategory::class)(['name' => 'Congés', 'color' => '#0072B2'], $this->user);
            $this->fail('Doublon accepté.');
        } catch (ValidationException $exception) {
            $this->assertSame(['name' => [UniqueHrCategoryName::ACTIVE_MESSAGE]], $exception->errors());
        }
    }

    public function test_hr1_name_and_color_are_checked(): void
    {
        $this->post(route('settings.hr-categories.store'), ['name' => str_repeat('é', 51), 'color' => 'red;x:url(1)'])
            ->assertSessionHasErrors(['name', 'color']);
        $this->post(route('settings.hr-categories.store'), ['name' => "Con\ngés"])->assertSessionHasErrors(['name', 'color']);
        $this->assertDatabaseCount('hr_categories', 0);

        $this->expectException(QueryException::class);
        DB::table('hr_categories')->insert(['name' => 'Congés', 'color' => '#abcdef']);
    }

    public function test_a_forged_name_is_refused_without_breaking_the_form(): void
    {
        $form = route('settings.hr-categories.create');

        $this->from($form)->post(route('settings.hr-categories.store'), ['name' => ['x'], 'color' => '#009E73'])
            ->assertRedirect($form)->assertSessionHasErrors('name');
        $this->get($form)->assertOk();
    }

    public function test_hr1_a_used_category_is_archived_then_restored(): void
    {
        $category = HrCategory::factory()->create(['name' => 'Congés']);
        $entry = HrEntry::factory()->for($category, 'category')->create();

        $this->delete(route('settings.hr-categories.destroy', $category))
            ->assertSessionHas('status', HrCategoryController::ARCHIVED_MESSAGE);
        $this->assertTrue($category->fresh()->isArchived());
        $this->assertModelExists($entry);
        $this->get(route('settings.hr-categories.index'))->assertSeeInOrder(['Catégories archivées', 'Congés', 'Rétablir']);

        // Déjà archivée et utilisée : rien ne change, rien n'est journalisé.
        $this->assertTrue(app(DeleteHrCategory::class)($category, $this->user));

        $this->post(route('settings.hr-categories.restore', $category))->assertSessionHas('status', 'Catégorie RH rétablie.');
        $this->assertFalse($category->fresh()->isArchived());

        $this->assertSame(
            [AuditEvent::HrCategoryArchived, AuditEvent::HrCategoryRestored],
            AuditLog::query()->orderBy('id')->get()->pluck('event')->all(),
        );
    }

    public function test_hr1_a_category_deleted_meanwhile_is_reported(): void
    {
        $category = HrCategory::factory()->create();
        $category->delete();

        foreach (['PUT' => 'update', 'DELETE' => 'destroy', 'POST' => 'restore'] as $method => $route) {
            $this->call($method, route("settings.hr-categories.{$route}", $category->id), ['name' => 'A', 'color' => '#0072B2'])
                ->assertRedirect(route('settings.hr-categories.index'))
                ->assertSessionHas('error', SettingsItemMissing::MESSAGE);
        }
    }

    public function test_lk8_changes_are_logged_with_old_and_new_values(): void
    {
        $this->post(route('settings.hr-categories.store'), ['name' => 'Congés', 'color' => '#0072B2']);
        $category = HrCategory::query()->sole();
        $this->put(route('settings.hr-categories.update', $category), ['name' => 'Absence', 'color' => '#0072B2']);
        // Enregistrement sans changement : rien.
        $this->put(route('settings.hr-categories.update', $category), ['name' => 'Absence', 'color' => '#0072B2']);
        $this->delete(route('settings.hr-categories.destroy', $category));

        $this->assertSame([
            [AuditEvent::HrCategoryCreated, ['id' => $category->id, 'label' => 'Congés']],
            [AuditEvent::HrCategoryUpdated, ['id' => $category->id, 'label' => 'Absence', 'name.new' => 'Absence', 'name.old' => 'Congés']],
            [AuditEvent::HrCategoryDeleted, ['id' => $category->id, 'label' => 'Absence']],
        ], AuditLog::query()->orderBy('id')->get()->map(fn (AuditLog $log): array => [$log->event, $log->metadata])->all());

        $this->actingAs($this->accountWithRole(Role::SuperAdmin))->get(route('admin.audit-log.index'))
            ->assertOk()->assertSee('Catégorie RH modifiée')->assertSee('Nom : Congés → Absence');
    }

    public function test_hr11_the_privacy_notice_is_shown_in_the_list_and_the_forms(): void
    {
        $category = HrCategory::factory()->create();

        foreach (['index', 'create', 'edit'] as $page) {
            $this->get(route("settings.hr-categories.{$page}", $page === 'edit' ? $category : []))
                ->assertOk()->assertSee(HrCategory::PRIVACY_NOTICE);
        }

        // Le rappel ne concerne pas les types d'opérations.
        $this->get(route('settings.operation-types.create'))->assertOk()
            ->assertDontSee(HrCategory::PRIVACY_NOTICE)->assertSee('data-sample="Nom du type"', false);
    }
}
