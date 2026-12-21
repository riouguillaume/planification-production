<?php

namespace Tests\Feature\Ui;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Habillage des écrans (lot 8, DESIGN_SYSTEM.md) : langue, logo, case
 * « Rester connecté » décochée (critère 11), erreurs reliées aux champs,
 * entrée de navigation active.
 */
class LayoutRenderingTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_login_page_uses_the_guest_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('images/damsteel-logo.png', false)
            ->assertSee('alt="Damsteel"', false)
            ->assertSee('<label for="email"', false)
            ->assertSee('<label for="password"', false)
            ->assertSee('<label for="remember"', false)
            ->assertDontSee('checked', false);
    }

    public function test_guest_layout_shows_the_application_name_in_title_and_under_the_logo(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Connexion — Planification de production</title>', false)
            ->assertSeeInOrder(['alt="Damsteel"', 'Planification de production</p>', '<main'], false);
    }

    public function test_login_button_uses_the_primary_button_style(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="bouton bouton-principal w-full"', false);
    }

    public function test_validation_error_is_shown_under_the_field_and_linked_to_it(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inconnu@example.com',
            'password' => 'un-mot-de-passe-quelconque',
        ])->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('aria-describedby="email-erreur"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="email-erreur"', false)
            ->assertSee('role="alert"', false);
    }

    public function test_application_layout_shows_the_logo_and_marks_the_active_entry(): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('images/damsteel-logo.png', false)
            ->assertSee('— Planification de production</title>', false)
            ->assertSee('aria-label="Navigation principale"', false)
            ->assertSeeInOrder(['aria-current="page"', 'Sécurité du compte'], false);
    }

    public function test_destructive_account_actions_ask_for_confirmation(): void
    {
        $superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($superAdmin)
            ->get(route('admin.accounts.show', $target))
            ->assertOk()
            ->assertSee('data-confirm="Confirmer la désactivation de ce compte ?"', false)
            ->assertSee('bouton-destructif', false);
    }
}
