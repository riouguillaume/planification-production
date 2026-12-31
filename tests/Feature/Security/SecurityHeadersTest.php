<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * En-têtes HTTP de sécurité (audit M1), cookie de session « Secure » par
 * défaut en production (M3), hôtes de confiance (F2).
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const CSP = "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; "
        ."font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function test_pages_carry_the_security_headers(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy', self::CSP);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'same-origin');
        $response->assertHeader('Permissions-Policy');
        $response->assertHeaderMissing('X-Powered-By');
        // Requête HTTP : pas de HSTS.
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_error_and_redirect_responses_carry_the_headers(): void
    {
        // Redirection produite par un middleware du groupe web.
        $this->get(route('planning.index'))
            ->assertRedirect(route('login'))
            ->assertHeader('Content-Security-Policy', self::CSP);

        // Page d'erreur rendue sous la CSP (403 d'un compte utilisateur).
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->get(route('admin.accounts.index'))
            ->assertForbidden()
            ->assertHeader('Content-Security-Policy', self::CSP)
            ->assertSee('css/erreurs.css', false);
    }

    /**
     * Audit du 2026-12-22 (F2) : pages montrant un secret TOTP ou des codes
     * de secours, jamais gardées par le navigateur. Les autres pages gardent
     * la valeur par défaut.
     */
    public function test_pages_showing_secrets_are_never_stored(): void
    {
        $confirmed = ['auth.password_confirmed_at' => time()];

        $enrolling = User::factory()->create();
        $this->actingAs($enrolling)->withSession($confirmed);
        $this->post(route('two-factor.enable'))->assertRedirect();

        foreach (['two-factor.setup', 'two-factor.qr-code', 'two-factor.secret-key'] as $name) {
            $this->assertNotStored($this->get(route($name))->assertOk());
        }

        $this->actingAs(User::factory()->withTwoFactor()->create())->withSession($confirmed);
        $this->from(route('account.security'))->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect();
        $this->assertNotStored($this->get(route('account.security'))->assertOk());

        $this->assertStringNotContainsString('no-store', $this->get(route('planning.index'))->headers->get('Cache-Control'));
    }

    /**
     * Audit du 2026-12-30 (L3) : absences nominatives (spécification 002, LK9).
     */
    public function test_nominative_schedules_are_never_stored(): void
    {
        $this->actingAs(User::factory()->withTwoFactor()->create());

        $this->assertNotStored($this->getJson(route('planning.window'))->assertOk());
        $this->assertNotStored($this->getJson(route('planning.window.refresh'))->assertOk());
        $this->assertNotStored($this->get(route('planning.people-schedule', ['view' => 'day', 'start' => 19600]))->assertOk());
    }

    private function assertNotStored(TestResponse $response): void
    {
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    /**
     * Réponses hors groupe web (URL inconnue, route de santé /up) : le
     * middleware est global.
     */
    public function test_responses_outside_the_web_group_carry_the_headers(): void
    {
        $this->get('/adresse-qui-n-existe-pas')
            ->assertNotFound()
            ->assertHeader('Content-Security-Policy', self::CSP)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By');

        $this->get('/up')
            ->assertOk()
            ->assertHeader('Content-Security-Policy', self::CSP)
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    /**
     * La CSP interdit scripts et styles en ligne : aucune vue ne doit en
     * contenir, sans quoi la page s'afficherait mal ou ne fonctionnerait plus.
     * Seule exception, pour les styles : le gabarit PDF, lu par dompdf et
     * jamais envoyé au navigateur (ADR 0017).
     */
    public function test_views_contain_no_inline_script_or_style(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $content = $file->getContents();
            $name = str_replace('\\', '/', $file->getRelativePathname());

            if ($name !== 'pdf/people-schedule.blade.php') {
                $this->assertDoesNotMatchRegularExpression('/<style\b/i', $content, "Balise <style> dans {$name}");
                $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $content, "Attribut style dans {$name}");
            }

            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)/i', $content, "Script en ligne dans {$name}");
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $content, "Gestionnaire d'événement en ligne dans {$name}");
            $this->assertDoesNotMatchRegularExpression('/javascript:/i', $content, "URL javascript: dans {$name}");
        }

        $this->assertFileExists(public_path('css/erreurs.css'));
    }

    public function test_vite_dev_server_is_allowed_only_in_local_environment(): void
    {
        // Vite réel (TestCase le remplace par un simulacre).
        $this->withVite();

        $hotFile = storage_path('framework/testing-vite-hot');
        File::put($hotFile, 'http://localhost:5173');
        Vite::useHotFile($hotFile);

        try {
            // Environnement de test : serveur Vite ignoré.
            $this->assertSame(self::CSP, $this->get(route('login'))->headers->get('Content-Security-Policy'));

            $this->app['env'] = 'local';
            $csp = (string) $this->get(route('login'))->headers->get('Content-Security-Policy');

            $this->assertStringContainsString("script-src 'self' http://localhost:5173", $csp);
            $this->assertStringContainsString('connect-src', $csp);
            $this->assertStringContainsString('ws://localhost:5173', $csp);
        } finally {
            File::delete($hotFile);
        }
    }

    public function test_session_cookie_is_secure_by_default_in_production_only(): void
    {
        $this->assertTrue($this->sessionSecureFor('production', null));
        $this->assertTrue($this->sessionSecureFor('production', ''));
        $this->assertFalse($this->sessionSecureFor('local', null));
        $this->assertFalse($this->sessionSecureFor('testing', ''));
        // Une valeur explicite l'emporte.
        $this->assertTrue($this->sessionSecureFor('local', 'true'));
        $this->assertFalse($this->sessionSecureFor('production', 'false'));
    }

    public function test_env_example_leaves_the_secure_cookie_to_its_default(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^SESSION_SECURE_COOKIE=/m', (string) file_get_contents(base_path('.env.example')));
    }

    public function test_trusted_hosts_are_enforced_outside_local_and_tests(): void
    {
        $this->assertTrue($this->app->make(Kernel::class)->hasMiddleware(TrustHosts::class));

        config(['app.url' => 'https://planification.example.fr']);
        $hosts = (new TrustHosts($this->app))->hosts();

        $this->assertSame(['^(.+\.)?planification\.example\.fr$'], $hosts);
    }

    public function test_generated_links_use_app_url_in_production(): void
    {
        config(['app.url' => 'https://planification.example.fr']);
        $this->app['env'] = 'production';

        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('https://planification.example.fr/login', route('login'));
    }

    public function test_middleware_is_global_and_not_repeated_in_the_web_group(): void
    {
        $kernel = $this->app->make(Kernel::class);

        $this->assertContains(SecurityHeaders::class, $kernel->getGlobalMiddleware());
        $this->assertNotContains(SecurityHeaders::class, $kernel->getMiddlewareGroups()['web']);
    }

    private function sessionSecureFor(string $appEnv, ?string $secureCookie): bool
    {
        $saved = [
            'APP_ENV' => [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null, getenv('APP_ENV')],
            'SESSION_SECURE_COOKIE' => [$_SERVER['SESSION_SECURE_COOKIE'] ?? null, $_ENV['SESSION_SECURE_COOKIE'] ?? null, getenv('SESSION_SECURE_COOKIE')],
        ];

        try {
            $this->setEnv('APP_ENV', $appEnv);
            $this->setEnv('SESSION_SECURE_COOKIE', $secureCookie);

            return (require config_path('session.php'))['secure'];
        } finally {
            foreach ($saved as $name => [$server, $env, $process]) {
                $this->setEnv($name, $server ?? $env ?? ($process === false ? null : $process));
            }
        }
    }

    private function setEnv(string $name, ?string $value): void
    {
        if ($value === null) {
            unset($_SERVER[$name], $_ENV[$name]);
            putenv($name);

            return;
        }

        $_SERVER[$name] = $_ENV[$name] = $value;
        putenv("{$name}={$value}");
    }
}
