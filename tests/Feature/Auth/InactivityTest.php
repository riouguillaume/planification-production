<?php

namespace Tests\Feature\Auth;

use App\Enums\AuditEvent;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\TrackUserActivity;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Délai d'inactivité de 2 heures que l'actualisation automatique ne prolonge
 * pas (spécification 002, G9 et sa note, QC28, C-30 ; conception du lot C,
 * § 3.4 ; middleware TrackUserActivity).
 *
 * Sessions réelles en base (pilote « database », comme en production) : à
 * chaque requête, le navigateur simulé ne présente que ses cookies ; le
 * garde et la session en mémoire sont oubliés entre deux requêtes.
 */
class InactivityTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    /**
     * Cookies du navigateur simulé, par nom.
     *
     * @var array<string, string>
     */
    private array $browserCookies = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);

        // Horloge figée dès la connexion : une seconde écoulée avant le premier
        // déplacement dans le temps ferait dépasser le délai de 2 heures.
        $this->freezeSecond();
    }

    public function test_activity_check_runs_after_session_and_csrf_and_before_authentication(): void
    {
        $this->app->make(HttpKernel::class);
        $middleware = app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName('planning.window.refresh'));

        $position = fn (string $class): int|false => array_search($class, $middleware, true);

        $this->assertNotFalse($position(TrackUserActivity::class));
        $this->assertLessThan($position(TrackUserActivity::class), $position(StartSession::class));
        $this->assertLessThan($position(TrackUserActivity::class), $position(PreventRequestForgery::class));
        $this->assertLessThan($position(Authenticate::class), $position(TrackUserActivity::class));
        $this->assertLessThan($position(EnsureAccountIsActive::class), $position(Authenticate::class));
        $this->assertLessThan($position(SubstituteBindings::class), $position(EnsureAccountIsActive::class));
    }

    public function test_login_initialises_the_last_activity(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->travel(5)->minutes();
        $this->login($user);

        $this->assertSame(now()->getTimestamp(), session(TrackUserActivity::SESSION_KEY));
    }

    /**
     * C-30, sans « Rester connecté » : actualisations toutes les 60
     * secondes pendant 2 heures, la session reste ouverte ; la suivante,
     * à 2 h 01, reçoit 401 et le compte n'est plus connecté.
     */
    public function test_passive_refreshes_do_not_extend_the_session(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user);

        for ($minute = 1; $minute <= 120; $minute++) {
            $this->travel(60)->seconds();
            $this->refresh()->assertOk();
        }

        $this->travel(60)->seconds();
        $this->refresh()
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
        $this->assertGuest();

        // Aucune session du compte ne subsiste ; la frise renvoie à la connexion.
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->browse(fn () => $this->get(route('planning.index')))->assertRedirect(route('login'));
    }

    /**
     * Une session expirée sans « Rester connecté » ne permet aucune
     * écriture : la requête devient anonyme et reçoit 401. (La vérification
     * CSRF étant désactivée dans les tests, le cas du jeton valide n'est
     * pas exercé ici.)
     */
    public function test_an_action_after_expiry_is_refused_and_writes_nothing(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user);

        $this->travel(121)->minutes();
        $this->browse(fn () => $this->postJson(route('planning.orders.store'), ['number' => 'OF-1']))
            ->assertUnauthorized();

        $this->assertSame(0, ManufacturingOrder::query()->count());
    }

    /**
     * C-30 : une action de l'utilisateur (navigation dans la frise, appel
     * de planning.window) remet le délai à zéro ; l'actualisation ne le
     * fait pas.
     */
    public function test_a_user_action_resets_the_delay(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user);

        $this->passiveRefreshesFor(minutes: 100);
        $this->travel(1)->minutes();
        $this->browse(fn () => $this->getJson(route('planning.window')))->assertOk(); // t = 101 min

        $this->passiveRefreshesFor(minutes: 120);              // t = 221 min
        $this->assertAuthenticatedAs($user);

        $this->travel(2)->minutes();                           // t = 223 min
        $this->refresh()->assertUnauthorized();
    }

    /**
     * C-30 et P7 bis : avec « Rester connecté », après 2 heures sans
     * action, la requête suivante reconnecte l'utilisateur par son cookie
     * (« session prolongée », R9), dans une nouvelle session ; la frise
     * continue de s'actualiser.
     */
    public function test_with_remember_the_next_request_reconnects_after_two_hours(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user, remember: true);
        $recaller = Auth::guard('web')->getRecallerName();
        $this->assertArrayHasKey($recaller, $this->browserCookies);
        $sessionBefore = $this->browserCookies[config('session.cookie')];

        $this->passiveRefreshesFor(minutes: 120);
        $this->assertSame(0, $this->rememberedLogins($user));

        $this->travel(1)->minutes();
        $response = $this->refresh()->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::guard('web')->viaRemember());
        $this->assertSame(1, $this->rememberedLogins($user));
        $this->assertNotSame($sessionBefore, $this->browserCookies[config('session.cookie')]);
        // Le cookie « Rester connecté » n'est ni supprimé ni remplacé.
        $this->assertNull($this->cookieNamed($response->headers->getCookies(), $recaller));
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->passiveRefreshesFor(minutes: 30);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Les autres pages ne sont pas concernées : une navigation régulière
     * garde la session ouverte au-delà de 2 heures, comme avant.
     */
    public function test_regular_navigation_keeps_the_session_open(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user);

        foreach ([route('settings.operation-types.index'), route('account.security'), route('planning.index'), route('settings.people.index')] as $url) {
            $this->travel(60)->minutes();
            $this->browse(fn () => $this->get($url))->assertOk();
        }

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Une session ouverte avant la mise en place du contrôle (sans valeur
     * enregistrée) n'est pas fermée d'office : le délai part de la
     * première requête, même passive, puis s'applique.
     */
    public function test_a_session_without_recorded_activity_starts_the_delay(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->login($user);

        // Retrait de la valeur dans la session enregistrée en base.
        $store = $this->app['session']->driver();
        $store->flush();
        $store->setId(DB::table('sessions')->where('user_id', $user->id)->value('id'));
        $store->start();
        $this->assertTrue($store->has(Auth::guard('web')->getName()));
        $store->forget(TrackUserActivity::SESSION_KEY);
        $store->save();

        $this->travel(100)->minutes();
        $this->refresh()->assertOk();

        $this->passiveRefreshesFor(minutes: 120);
        $this->travel(2)->minutes();
        $this->refresh()->assertUnauthorized();
    }

    public function test_login_page_shows_the_expired_session_message(): void
    {
        $message = 'Votre session a expiré. Reconnectez-vous.';

        $this->get(route('login', ['session' => 'expired']))->assertOk()->assertSee($message);
        $this->get(route('login'))->assertOk()->assertDontSee($message);
        $this->get(route('login', ['session' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee($message)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('alert(1)');
    }

    /**
     * Connexion complète (mot de passe et TOTP) ; le navigateur simulé
     * garde les cookies reçus.
     */
    private function login(User $user, bool $remember = false): void
    {
        $this->submitPassword($user, remember: $remember);
        $response = $this->submitTwoFactor(['code' => $this->currentOtp($user)]);
        $response->assertRedirect(route('planning.index'));

        $this->keepCookies($response);
    }

    private function refresh(): TestResponse
    {
        return $this->browse(fn () => $this->getJson(route('planning.window.refresh')));
    }

    private function passiveRefreshesFor(int $minutes): void
    {
        for ($i = 1; $i <= $minutes; $i += 10) {
            $this->travel(min(10, $minutes - $i + 1))->minutes();
            $this->refresh()->assertOk();
        }
    }

    /**
     * Une requête du navigateur simulé : seuls ses cookies sont présentés.
     *
     * @param  callable(): TestResponse  $request
     */
    private function browse(callable $request): TestResponse
    {
        Auth::forgetGuards();
        $this->app['cookie']->flushQueuedCookies();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->driver()->flush();
        $this->flushSession();

        // Les requêtes JSON du client de test ne présentent les cookies
        // qu'avec withCredentials(), comme axios sur la même origine.
        $this->withCredentials();

        foreach ($this->browserCookies as $name => $value) {
            $this->withUnencryptedCookie($name, $value);
        }

        $response = $request();
        $this->keepCookies($response);

        return $response;
    }

    private function keepCookies(TestResponse $response): void
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getExpiresTime() !== 0 && $cookie->isCleared()) {
                unset($this->browserCookies[$cookie->getName()]);

                continue;
            }

            $this->browserCookies[$cookie->getName()] = $cookie->getValue();
        }
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function cookieNamed(array $cookies, string $name): ?Cookie
    {
        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $name) {
                return $cookie;
            }
        }

        return null;
    }

    private function rememberedLogins(User $user): int
    {
        return AuditLog::query()
            ->where('event', AuditEvent::LoginSucceeded)
            ->where('target_user_id', $user->id)
            ->where('metadata->remembered', true)
            ->count();
    }
}
