<?php

namespace Tests\Feature\Ui;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Menu principal (spécification 002, C-52 à C-54, C-59 ; DESIGN_SYSTEM.md,
 * « Menu principal ») : structure selon le rôle, menu du compte,
 * déconnexion en POST, aucun script ni style en ligne (CSP, ADR 0008).
 * Le comportement (ouverture, Échap, repli) relève de navigation.js et du
 * contrôle visuel dans un navigateur.
 */
class MainNavigationTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_user_sees_the_left_entries_without_administration(): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-nav-primary',
                'href="'.route('planning.index').'"', 'Planification',
                'href="'.route('settings.operation-types.index').'"', 'Paramétrage',
            ], false)
            ->assertDontSee('Accueil</a>', false)
            ->assertDontSee('sous-menu-administration', false)
            ->assertDontSee('Administration</button>', false)
            ->assertDontSee('href="'.route('admin.accounts.index').'"', false)
            ->assertDontSee('href="'.route('admin.audit-log.index').'"', false);
    }

    public function test_administrators_see_accounts_and_audit_log_under_administration(): void
    {
        foreach ([Role::Admin, Role::SuperAdmin] as $role) {
            $this->actingAs($this->accountWithRole($role))
                ->get(route('settings.operation-types.index'))
                ->assertOk()
                ->assertSeeInOrder([
                    'Paramétrage',
                    'aria-controls="sous-menu-administration"',
                    'Administration</button>',
                    'id="sous-menu-administration"',
                    'href="'.route('admin.accounts.index').'"', 'Comptes',
                    'href="'.route('admin.audit-log.index').'"', 'Journal',
                    '</ul>',
                    'aria-controls="sous-menu-compte"',
                ], false);
        }
    }

    public function test_administration_parent_is_marked_active_on_its_pages(): void
    {
        $admin = $this->accountWithRole(Role::Admin);

        $html = $this->actingAsConfirmed($admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertSeeInOrder(['aria-current="page"', 'Comptes'], false)
            ->getContent();

        $this->assertMatchesRegularExpression('/aria-controls="sous-menu-administration"\s+data-actif\s*><svg\b.*?<\/svg>\s*Administration</s', $html);

        $this->actingAsConfirmed($admin)
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertDontSee('data-actif', false);
    }

    public function test_account_menu_holds_security_and_post_logout_with_csrf(): void
    {
        $user = $this->accountWithRole(Role::User);

        $this->actingAs($user)
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-nav-disclosure aria-expanded="false" aria-controls="sous-menu-compte"',
                'class="menu-initiales" aria-hidden="true">'.e($user->initials()).'<',
                e($user->fullName()),
                'id="sous-menu-compte"',
                'href="'.route('account.security').'"', 'Sécurité du compte',
                '<form method="POST" action="'.route('logout').'">',
                'name="_token"',
                '<button type="submit" class="nav-lien">', 'Se déconnecter</button>',
            ], false);
    }

    public function test_collapse_button_and_measurement_hooks_are_present(): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSee('data-nav-root', false)
            ->assertSee('<nav aria-label="Navigation principale" data-nav>', false)
            ->assertSee('data-nav-toggle aria-expanded="false" aria-controls="menu-principal"', false)
            ->assertSee('id="menu-principal"', false);
    }

    public function test_user_name_is_escaped(): void
    {
        $user = $this->accountWithRole(Role::User);
        $user->forceFill(['first_name' => '<b>Jean</b>'])->save();

        $this->actingAs($user)
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertDontSee('<b>Jean</b>', false)
            ->assertSee('&lt;b&gt;Jean&lt;/b&gt;', false);
    }

    public function test_layout_has_no_inline_script_handler_or_style(): void
    {
        $html = $this->actingAs($this->accountWithRole(Role::SuperAdmin))
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<script\b/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<style\b/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }

    /**
     * C-59 : plus d'entrée « Accueil » ; le logo mène à la frise, dont
     * l'entrée « Planification » est marquée active.
     */
    public function test_logo_leads_to_the_planning_and_its_entry_is_active_there(): void
    {
        $html = $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('planning.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-nav-root',
                '<a href="'.route('planning.index').'" class="shrink-0 py-1">',
                'data-nav-primary',
            ], false)
            ->assertDontSee('Accueil</a>', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '#<ul class="menu-liste" data-nav-primary>\s*(?:\{\{--.*?--\}\}\s*)?<li><a href="'.preg_quote(route('planning.index'), '#').'"\s+aria-current="page"#s',
            $html,
        );
    }
}
