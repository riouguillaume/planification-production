<?php

namespace Tests\Feature\Installation;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\InstallationAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Page d'installation : critère 14 (C1), R6, Q4.
 */
class InstallationPageTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private const TOKEN = 'jeton-d-installation-de-test-0123456789abcdef';

    private const PASSWORD = 'mot-de-passe-du-premier-super-admin';

    protected function setUp(): void
    {
        parent::setUp();

        config(['installation.token' => self::TOKEN]);
    }

    public function test_page_is_not_found_without_configured_token(): void
    {
        foreach ([null, ''] as $token) {
            config(['installation.token' => $token]);

            $this->get(route('installation.create'))->assertNotFound();
            $this->install(['token' => ''])->assertNotFound();
            $this->install(['token' => self::TOKEN])->assertNotFound();
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_page_is_not_found_with_a_token_shorter_than_32_characters(): void
    {
        $this->assertSame(32, InstallationAccess::MIN_TOKEN_LENGTH);

        $short = str_repeat('a', 31);
        config(['installation.token' => $short]);

        $this->get(route('installation.create'))->assertNotFound();
        $this->install(['token' => $short])->assertNotFound();
        $this->assertSame(0, User::query()->count());

        config(['installation.token' => str_repeat('a', 32)]);
        $this->get(route('installation.create'))->assertOk();
    }

    public function test_installation_token_is_empty_in_env_example(): void
    {
        $this->assertMatchesRegularExpression('/^INSTALLATION_TOKEN=$/m', (string) file_get_contents(base_path('.env.example')));
    }

    public function test_page_is_not_found_once_a_super_admin_exists(): void
    {
        User::factory()->superAdmin()->deactivated()->create();

        $this->get(route('installation.create'))->assertNotFound();
        $this->install()->assertNotFound();

        $this->assertSame(1, User::query()->count());
    }

    public function test_wrong_token_gives_not_found_without_validation_messages(): void
    {
        $this->install(['token' => 'mauvais-jeton', 'email' => 'pas-une-adresse'])
            ->assertNotFound()
            ->assertSessionHasNoErrors();

        $this->install(['token' => null])->assertNotFound();

        $this->assertSame(0, User::query()->count());
    }

    public function test_form_is_displayed_with_the_token_as_a_post_field(): void
    {
        $this->get(route('installation.create'))
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('name="token"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee(self::TOKEN);

        // Le jeton passé dans l'URL n'est jamais lu.
        $withoutToken = $this->validData();
        unset($withoutToken['token']);
        $this->post(route('installation.store').'?token='.self::TOKEN, $withoutToken)->assertNotFound();
        $this->assertSame(0, User::query()->count());
    }

    public function test_attempts_are_limited(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->install(['token' => "mauvais-{$i}"])->assertNotFound();
        }

        // 6e tentative dans la minute, même avec le bon jeton : refusée.
        $this->install()->assertNotFound();
        $this->assertSame(0, User::query()->count());

        // La limite est temporaire.
        $this->travel(61)->seconds();
        $this->install()->assertRedirect(route('login'));
    }

    public function test_attempt_limit_is_per_ip(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->install(['token' => "mauvais-{$i}"])->assertNotFound();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.42'])->install()->assertRedirect(route('login'));
        $this->assertSame(1, User::query()->count());
    }

    public function test_correct_token_creates_the_first_super_admin_who_must_enrol_totp(): void
    {
        $this->install()->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $account = User::query()->sole();
        $this->assertSame(Role::SuperAdmin, $account->role);
        $this->assertSame('premier.admin@example.com', $account->email);
        $this->assertTrue($account->isActivated());
        $this->assertNull($account->two_factor_confirmed_at);
        $this->assertGuest();

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::InstallationCompleted)->where('target_user_id', $account->id)->count());
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::UserCreated)->where('target_user_id', $account->id)->count());

        // Le mot de passe saisi (R6) permet de se connecter ; l'enrôlement TOTP est imposé.
        $this->flushSession();
        $this->submitPassword($account, self::PASSWORD)->assertRedirect(route('two-factor.setup'));

        // La page a disparu.
        $this->post(route('logout'));
        $this->get(route('installation.create'))->assertNotFound();
        $this->install(['email' => 'second@example.com'])->assertNotFound();
        $this->assertSame(1, User::query()->count());
    }

    public function test_fields_are_validated_once_the_token_is_correct(): void
    {
        $this->from(route('installation.create'))
            ->install(['email' => 'pas-une-adresse', 'password' => 'court', 'password_confirmation' => 'court'])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(0, User::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function install(array $overrides = []): TestResponse
    {
        return $this->post(route('installation.store'), $this->validData($overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'token' => self::TOKEN,
            'last_name' => 'Premier',
            'first_name' => 'Admin',
            'email' => 'Premier.Admin@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }
}
