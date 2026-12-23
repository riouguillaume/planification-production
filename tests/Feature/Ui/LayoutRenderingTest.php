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

    public function test_guest_layout_shows_the_workshop_image_and_the_application_name(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Connexion — Planification de production</title>', false)
            ->assertSeeInOrder(['images/login-atelier.jpg', 'alt="Damsteel"', 'Chaudronnerie industrielle</p>', 'Planification de production</p>', '<main'], false);
    }

    public function test_login_button_uses_the_primary_button_style(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="bouton bouton-principal w-full"', false);
    }

    /**
     * Connexion : exemple d'adresse, lien « Mot de passe oublié ? » à côté du
     * libellé, œil masqué tant que le script ne l'a pas branché.
     */
    public function test_login_fields_have_example_forgotten_password_link_and_hidden_reveal_button(): void
    {
        $html = $this->get(route('login'))
            ->assertOk()
            ->assertSee('placeholder="prenom.nom@damsteel.fr"', false)
            ->assertSeeInOrder(['<label for="password"', 'type="password"', 'spellcheck="false"', 'href="'.route('password.request').'"', 'Mot de passe oublié ?', 'Rester connecté sur cet appareil (30 jours)', 'Se connecter'], false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<button type="button"[^>]*data-password-reveal[^>]*aria-controls="password"[^>]*aria-label="Afficher le mot de passe"[^>]*\shidden>/', $html);
    }

    /**
     * Même habillage pour le mot de passe oublié et la réinitialisation.
     */
    public function test_password_pages_share_the_workshop_layout(): void
    {
        foreach ([route('password.request'), route('password.reset', ['token' => 'jeton', 'email' => 'a@example.com'])] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('images/login-atelier.jpg', false)
                ->assertSee('class="accueil__contenu"', false);
        }
    }

    public function test_guest_pages_have_no_inline_script_handler_or_style(): void
    {
        $this->withoutVite();

        foreach ([route('login'), route('password.request')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertDoesNotMatchRegularExpression('/<script\b|<style\b|\sstyle\s*=|\son[a-z]+\s*=/i', $html);
        }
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

    /**
     * Icône du site sur les trois gabarits ; fichiers présents et non vides.
     */
    public function test_every_layout_declares_the_site_icons(): void
    {
        $pages = [
            $this->get(route('login'))->assertOk(),
            $this->get('/adresse-inexistante')->assertNotFound(),
            $this->actingAs($this->accountWithRole(Role::User))->get(route('account.security'))->assertOk(),
        ];

        foreach (['favicon.ico' => "\x00\x00\x01\x00\x03\x00", 'favicon.svg' => '<svg', 'apple-touch-icon.png' => "\x89PNG"] as $file => $signature) {
            $this->assertStringStartsWith($signature, (string) file_get_contents(public_path($file)));
            foreach ($pages as $page) {
                $page->assertSee('href="'.asset($file).'"', false);
            }
        }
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
