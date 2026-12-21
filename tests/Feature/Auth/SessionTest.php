<?php

namespace Tests\Feature\Auth;

use App\Actions\Accounts\DeactivateAccount;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Session et cookies : critères 9, 11 et 25 (P7, P7 bis, D4), contrôle du
 * compte actif à chaque requête (EnsureAccountIsActive).
 */
class SessionTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    public function test_forms_are_protected_against_csrf(): void
    {
        $this->enableCsrfProtection();
        $this->withoutExceptionHandling();

        $user = User::factory()->withTwoFactor()->create();

        $this->expectException(TokenMismatchException::class);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'x']);
    }

    /**
     * Critère 9, « tous les formulaires » : toute route qui modifie l'état
     * (POST, PUT, PATCH, DELETE) passe par la protection CSRF, sans
     * exception déclarée.
     */
    public function test_every_state_changing_route_is_protected_against_csrf(): void
    {
        // Le noyau HTTP enregistre les groupes (web...) auprès du routeur.
        $this->app->make(HttpKernel::class);
        $router = app('router');
        $checked = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']) === []) {
                continue;
            }

            $this->assertContains(
                PreventRequestForgery::class,
                $router->gatherRouteMiddleware($route),
                "Route sans protection CSRF : {$route->uri()}",
            );
            $checked[] = $route->uri();
        }

        $this->assertContains('login', $checked);
        $this->assertContains('admin/accounts', $checked);
        $this->assertGreaterThanOrEqual(15, count($checked));
        $this->assertSame([], app(PreventRequestForgery::class)->getExcludedPaths());
    }

    public function test_csrf_failure_on_an_administration_form_changes_nothing(): void
    {
        $this->enableCsrfProtection();

        $admin = User::factory()->withTwoFactor()->admin()->create();
        $target = User::factory()->withTwoFactor()->create();

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->post(route('admin.accounts.deactivate', $target))
            ->assertStatus(419);

        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_remember_cookie_has_the_same_attributes_as_the_session_cookie(): void
    {
        config(['session.secure' => true]);
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $cookie = $this->recallerCookie($this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies());

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $cookie = $this->sessionCookie($this->get(route('login'))->headers->getCookies());

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertFalse($cookie->isSecure());
    }

    public function test_session_cookie_is_secure_when_configured(): void
    {
        config(['session.secure' => true]);

        $cookie = $this->sessionCookie($this->get(route('login'))->headers->getCookies());

        $this->assertTrue($cookie->isSecure());
    }

    public function test_session_identifier_is_regenerated_at_login(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->get(route('login'));
        $before = session()->getId();

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => $this->currentOtp($user)]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_inactivity_and_remember_durations_are_configured(): void
    {
        $this->assertSame(120, config('session.lifetime'));
        $this->assertFalse((bool) config('session.expire_on_close'));
        $this->assertSame(43200, config('auth.guards.web.remember'));
        $this->assertSame(900, config('auth.password_timeout'));
    }

    public function test_session_expires_after_two_hours_of_inactivity(): void
    {
        $handler = $this->app['session']->driver('database')->getHandler();
        $handler->write('session-de-test', 'donnees');

        $this->travel(119)->minutes();
        $this->assertSame('donnees', $handler->read('session-de-test'));

        $this->travel(2)->minutes();
        $this->assertSame('', $handler->read('session-de-test'));
    }

    public function test_remember_cookie_is_not_set_when_unchecked(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $response = $this->submitTwoFactor(['code' => $this->currentOtp($user)]);

        $this->assertNull($this->recallerCookie($response->headers->getCookies()));
    }

    public function test_remember_cookie_lasts_thirty_days_and_survives_the_session(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $response = $this->submitTwoFactor(['code' => $this->currentOtp($user)]);

        $cookie = $this->recallerCookie($response->headers->getCookies());
        $this->assertNotNull($cookie);
        $this->assertEqualsWithDelta(now()->addDays(30)->getTimestamp(), $cookie->getExpiresTime(), 5);
        $this->assertTrue($cookie->isHttpOnly());

        // Nouvelle session (navigateur rouvert, session expirée) : le cookie reconnecte.
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/')
            ->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_without_remember_cookie_a_new_session_is_a_guest(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => $this->currentOtp($user)]);
        $this->assertAuthenticatedAs($user);

        $this->startNewBrowserSession();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_deactivated_account_is_logged_out_at_next_request(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->get('/')->assertOk();

        $user->forceFill(['deactivated_at' => now()])->save();

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_remember_cookie_of_a_deactivated_account_is_rejected(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $cookie = $this->recallerCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );

        $user->forceFill(['deactivated_at' => now()])->save();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * Session réelle (pilote « database », comme en production) : la
     * désactivation supprime l'enregistrement de session, le cookie de
     * session présenté ensuite n'ouvre plus rien (critère 6).
     */
    public function test_real_database_session_is_unusable_after_deactivation(): void
    {
        config(['session.driver' => 'database']);

        $admin = User::factory()->withTwoFactor()->admin()->create();
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $sessionCookie = $this->sessionCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        // Le cookie de session seul rouvre bien la session.
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get('/')
            ->assertOk();
        $this->assertAuthenticatedAs($user);

        app(DeactivateAccount::class)($user, $admin);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * D4 : un jeton « Rester connecté » sans date d'émission (donnée
     * antérieure ou altérée) est refusé.
     */
    public function test_remember_cookie_without_issue_date_is_refused(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $cookie = $this->rememberedLogin($user);

        DB::table('users')->where('id', $user->id)->update(['remember_token_issued_at' => null]);

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_remember_cookie_issued_29_days_ago_is_accepted(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $cookie = $this->rememberedLogin($user);

        $this->travel(29)->days();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/')
            ->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_cookie_issued_31_days_ago_is_refused_even_if_presented(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $cookie = $this->rememberedLogin($user);

        $this->travel(31)->days();

        // Le navigateur présente encore le cookie (horloge du poste modifiée, cookie copié...).
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_new_remembered_login_after_expiry_issues_a_fresh_cookie(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $oldCookie = $this->rememberedLogin($user);

        $this->travel(31)->days();
        $this->startNewBrowserSession();

        $newCookie = $this->rememberedLogin($user);
        $this->assertNotSame($oldCookie->getValue(), $newCookie->getValue());
        $this->assertEqualsWithDelta(now()->getTimestamp(), $user->fresh()->remember_token_issued_at->getTimestamp(), 5);

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($newCookie->getName(), $newCookie->getValue())
            ->get('/')
            ->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Connexion complète (mot de passe et TOTP) avec « Rester connecté ».
     */
    private function rememberedLogin(User $user): Cookie
    {
        $this->submitPassword($user, remember: true);
        $cookie = $this->recallerCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );
        $this->assertNotNull($cookie);

        return $cookie;
    }

    /**
     * Rend au middleware CSRF son comportement réel (désactivé par défaut en test).
     */
    private function enableCsrfProtection(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    /**
     * Oublie l'utilisateur en mémoire et vide la session, comme un nouveau navigateur.
     */
    private function startNewBrowserSession(): void
    {
        Auth::forgetGuards();
        $this->app['session']->driver()->flush();
        $this->flushSession();
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function sessionCookie(array $cookies): Cookie
    {
        foreach ($cookies as $cookie) {
            if ($cookie->getName() === config('session.cookie')) {
                return $cookie;
            }
        }

        $this->fail('Cookie de session absent.');
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function recallerCookie(array $cookies): ?Cookie
    {
        $name = Auth::guard('web')->getRecallerName();

        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $name) {
                return $cookie;
            }
        }

        return null;
    }
}
