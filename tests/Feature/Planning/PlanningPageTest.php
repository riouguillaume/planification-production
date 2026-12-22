<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Page de la frise (conception du lot C, § 3.1) : élément de montage du
 * composant Vue, URL transmises en attributs data-*, aucune donnée ni
 * script en ligne (CSP, ADR 0008), entrée de menu active (C-39).
 */
class PlanningPageTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_page_contains_the_mount_element_with_its_urls(): void
    {
        $this->withoutVite();

        $user = $this->accountWithRole(Role::User);

        $this->actingAs($user)
            ->get(route('planning.index'))
            ->assertOk()
            ->assertSee('data-user-id="'.$user->id.'"', false)
            ->assertSee('<title>Planification — Planification de production</title>', false)
            ->assertSee('<div id="planning-app"', false)
            ->assertSee('data-window-url="'.route('planning.window').'"', false)
            ->assertSee('data-refresh-url="'.route('planning.window.refresh').'"', false)
            ->assertSee('data-login-url="'.route('login').'"', false)
            ->assertSee('data-orders-url="'.route('planning.orders.store').'"', false)
            ->assertSee('data-order-reset-url="'.route('planning.order.reset').'"', false)
            ->assertSee('data-operations-url="'.route('planning.operations.store').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('class="mx-auto max-w-none page-frise__contenu"', false)
            ->assertSee('<body class="page-frise bg-fond-page', false);
    }

    public function test_page_has_no_inline_script_or_style(): void
    {
        $this->withoutVite();

        $html = $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('planning.index'))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<style\b/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
    }

    /**
     * Les autres pages gardent la largeur par défaut.
     */
    public function test_other_pages_keep_the_default_width(): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSee('class="mx-auto max-w-6xl px-4 py-8"', false);
    }
}
