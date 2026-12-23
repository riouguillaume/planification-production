<?php

namespace Tests\Feature\Auth;

use App\Actions\Accounts\DeactivateAccount;
use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Session et cookies : critères 9, 11 et 25 (P7, P7 bis, D4), contrôle du
 * compte actif à chaque requête (EnsureAccountIsActive), renouvellement du
 * jeton « Rester connecté » à la connexion (M1), fermeture des sessions au
 * changement et à la réinitialisation du mot de passe (M2).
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
        // Une confirmation par session (C5) : bien au-delà de l'inactivité.
        $this->assertSame(2592000, config('auth.password_timeout'));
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
            ->get(route('planning.index'))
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
        $this->get(route('planning.index'))->assertRedirect(route('login'));
    }

    public function test_deactivated_account_is_logged_out_at_next_request(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->get(route('planning.index'))->assertOk();

        $user->forceFill(['deactivated_at' => now()])->save();

        $this->get(route('planning.index'))->assertRedirect(route('login'));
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
            ->get(route('planning.index'))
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
            ->get(route('planning.index'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);

        app(DeactivateAccount::class)($user, $admin);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get(route('planning.index'))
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
            ->get(route('planning.index'))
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
            ->get(route('planning.index'))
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
            ->get(route('planning.index'))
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
            ->get(route('planning.index'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * M1 : chaque connexion avec « Rester connecté » recrée le jeton ; les
     * 30 jours (D4) partent de cette connexion et non du jeton précédent.
     * Jeton émis à la déconnexion du jour 0, reconnexion au jour 20 :
     * cookie valide au jour 49, refusé au jour 51.
     */
    public function test_a_remembered_login_restarts_the_thirty_days(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->rememberedLogin($user);
        $this->post(route('logout'));

        $this->travel(20)->days();
        $this->startNewBrowserSession();
        $cookie = $this->rememberedLogin($user);
        $this->assertEqualsWithDelta(now()->getTimestamp(), $user->fresh()->remember_token_issued_at->getTimestamp(), 5);

        $this->travel(29)->days();
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get(route('planning.index'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);

        $this->travel(2)->days();
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * M1, effet accepté : une connexion avec « Rester connecté » sur un
     * appareil annule le cookie posé sur un autre appareil.
     */
    public function test_a_remembered_login_cancels_remember_on_other_devices(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $firstDevice = $this->rememberedLogin($user);

        $this->travel(2)->minutes(); // Nouveau code TOTP (anti-rejeu de Fortify : 90 secondes).
        $this->startNewBrowserSession();
        $secondDevice = $this->rememberedLogin($user);
        $this->assertNotSame($firstDevice->getValue(), $secondDevice->getValue());

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($firstDevice->getName(), $firstDevice->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($secondDevice->getName(), $secondDevice->getValue())
            ->get(route('planning.index'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * M1 sans effet de bord : un code TOTP erroné ne touche pas au jeton,
     * et le choix « Rester connecté » est conservé pour l'essai suivant.
     */
    public function test_a_wrong_code_keeps_the_token_and_the_remember_choice(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $cookie = $this->rememberedLogin($user);
        $token = $user->fresh()->remember_token;

        $this->startNewBrowserSession();
        $this->submitPassword($user, remember: true);
        $this->submitTwoFactor(['code' => '000000']);
        $this->assertSame($token, $user->fresh()->remember_token);

        $this->travel(2)->minutes();
        $newCookie = $this->recallerCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );
        $this->assertNotNull($newCookie);
        $this->assertNotSame($cookie->getValue(), $newCookie->getValue());
        $this->assertNotSame($token, $user->fresh()->remember_token);
    }

    /**
     * M1 pour un compte sans TOTP configuré, connecté dès le mot de passe
     * (puis dirigé vers l'enrôlement, P4).
     */
    public function test_a_remembered_login_before_enrolment_also_renews_the_token(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user, remember: true)->assertRedirect(route('two-factor.setup'));
        $first = $user->fresh()->remember_token;
        $this->assertNotNull($first);

        $this->travel(1)->days();
        $this->startNewBrowserSession();
        $this->submitPassword($user, remember: true)->assertRedirect(route('two-factor.setup'));

        $this->assertNotSame($first, $user->fresh()->remember_token);
        $this->assertEqualsWithDelta(now()->getTimestamp(), $user->fresh()->remember_token_issued_at->getTimestamp(), 5);
    }

    /**
     * M2, sessions réelles en base : changer son mot de passe ferme les
     * autres sessions du compte et annule « Rester connecté » ; la session
     * en cours reste ouverte, sous un nouvel identifiant (S3).
     */
    public function test_changing_own_password_closes_other_sessions_and_cancels_remember(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->withTwoFactor()->create();
        $other = User::factory()->withTwoFactor()->create();
        DB::table('sessions')->insert(['id' => 'autre-compte', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->unix()]);

        // Appareil A, avec « Rester connecté ».
        $this->submitPassword($user, remember: true);
        $responseA = $this->submitTwoFactor(['code' => $this->currentOtp($user)]);
        $sessionA = $this->sessionCookie($responseA->headers->getCookies());
        $recallerA = $this->recallerCookie($responseA->headers->getCookies());
        $this->assertNotNull($recallerA);

        // Appareil B, sans la case.
        $this->travel(2)->minutes();
        $this->startNewBrowserSession();
        $this->submitPassword($user);
        $sessionB = $this->sessionCookie($this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies());
        $this->assertSame(2, DB::table('sessions')->where('user_id', $user->id)->count());

        // Changement du mot de passe depuis l'appareil B.
        $this->startNewBrowserSession();
        $changed = $this->withUnencryptedCookie($sessionB->getName(), $sessionB->getValue())
            ->from(route('account.security'))
            ->put(route('user-password.update'), [
                'current_password' => UserFactory::PASSWORD,
                'password' => 'un-nouveau-mot-de-passe-solide',
                'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
            ])
            ->assertRedirect(route('account.security'))
            ->assertSessionHasNoErrors();

        // Une seule session conservée : celle de l'appareil B (vérifié ci-dessous).
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::PasswordChanged)->where('target_user_id', $user->id)->count());

        // Appareil A : ni sa session ni son cookie « Rester connecté » ne rouvrent l'accès.
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($sessionA->getName(), $sessionA->getValue())
            ->withUnencryptedCookie($recallerA->getName(), $recallerA->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertSessionWasRenewed($user, $sessionB, $this->sessionCookie($changed->headers->getCookies()));
    }

    /**
     * S3, sessions réelles en base : fermer ses autres sessions renouvelle
     * aussi l'identifiant de la session conservée.
     */
    public function test_closing_other_sessions_renews_the_current_one(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $before = $this->sessionCookie($this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies());

        // Mot de passe à confirmer d'abord (C5).
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($before->getName(), $before->getValue())
            ->post(route('password.confirm.store'), ['password' => UserFactory::PASSWORD])
            ->assertSessionHasNoErrors();
        $this->startNewBrowserSession();
        $response = $this->withUnencryptedCookie($before->getName(), $before->getValue())
            ->delete(route('account.other-sessions.destroy'))
            ->assertRedirect(route('account.security'));

        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSessionWasRenewed($user, $before, $this->sessionCookie($response->headers->getCookies()));
    }

    /**
     * M2, sessions réelles en base : réinitialiser son mot de passe par le
     * lien reçu (« mot de passe oublié » ou R5) ferme toutes les sessions du
     * compte et annule « Rester connecté ».
     */
    public function test_resetting_the_password_closes_all_sessions_and_cancels_remember(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $response = $this->submitTwoFactor(['code' => $this->currentOtp($user)]);
        $session = $this->sessionCookie($response->headers->getCookies());
        $recaller = $this->recallerCookie($response->headers->getCookies());
        $this->assertNotNull($recaller);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        // Lien reçu par e-mail, utilisé depuis un autre navigateur.
        $token = Password::broker('users')->createToken($user);
        $this->startNewBrowserSession();
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();
        $this->assertGuest();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($session->getName(), $session->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($session->getName(), 'session-inconnue')
            ->withUnencryptedCookie($recaller->getName(), $recaller->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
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
     * L'ancien cookie (une copie, par exemple) est refusé ; le nouveau reste connecté.
     */
    private function assertSessionWasRenewed(User $user, Cookie $old, Cookie $new): void
    {
        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($old->getName(), $old->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($new->getName(), $new->getValue())
            ->get(route('planning.index'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);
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
