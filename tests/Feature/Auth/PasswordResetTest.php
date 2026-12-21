<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Responses\PasswordResetLinkRequestedResponse;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Mot de passe oublié : critère 7 (formulaire), critère 16 (C3), P8, Q2.
 */
class PasswordResetTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private const NEW_PASSWORD = 'un-nouveau-mot-de-passe-solide';

    public function test_forgot_password_page_is_displayed_with_csrf_token(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false);
    }

    public function test_responses_are_identical_whatever_the_account(): void
    {
        Notification::fake();

        $active = User::factory()->withTwoFactor()->create();
        $notActivated = User::factory()->notActivated()->create();
        $deactivated = User::factory()->withTwoFactor()->deactivated()->create();

        $cases = [
            'compte actif' => $active->email,
            'compte inconnu' => 'inconnu@example.com',
            'compte non activé' => $notActivated->email,
            'compte désactivé' => $deactivated->email,
            'compte actif, demande répétée dans la minute' => $active->email,
        ];

        $observed = [];

        foreach ($cases as $label => $email) {
            $response = $this->requestLink($email);

            $observed[$label] = [
                'status' => $response->getStatusCode(),
                'location' => $response->headers->get('Location'),
                'message' => session('status'),
                'errors' => $this->sessionErrors(),
                'old_input' => session('_old_input'),
            ];

            $this->flushSession();
        }

        $reference = $observed['compte actif'];
        $this->assertSame(302, $reference['status']);
        $this->assertSame(route('password.request'), $reference['location']);
        $this->assertSame(PasswordResetLinkRequestedResponse::message(), $reference['message']);
        $this->assertSame([], $reference['errors']);

        foreach ($observed as $label => $result) {
            $this->assertSame($reference, $result, "Réponse différente pour : {$label}");
        }
    }

    public function test_json_responses_are_identical_whatever_the_account(): void
    {
        Notification::fake();

        $active = User::factory()->create();

        $known = $this->postJson(route('password.email'), ['email' => $active->email]);
        $unknown = $this->postJson(route('password.email'), ['email' => 'inconnu@example.com']);

        $known->assertOk();
        $this->assertSame($known->json(), $unknown->json());
        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
    }

    public function test_link_is_sent_only_to_an_activated_and_active_account(): void
    {
        Notification::fake();

        $active = User::factory()->create(['email' => 'actif@damsteel.fr']);
        $notActivated = User::factory()->notActivated()->create();
        $deactivated = User::factory()->deactivated()->create();

        $this->requestLink('Actif@Damsteel.FR');
        $this->requestLink($notActivated->email);
        $this->requestLink($deactivated->email);
        $this->requestLink('inconnu@example.com');

        Notification::assertSentToTimes($active, ResetPasswordNotification::class, 1);
        Notification::assertNotSentTo([$notActivated, $deactivated], ResetPasswordNotification::class);
        Notification::assertCount(1);

        // Q2 : aucun jeton n'est créé pour un compte non activé ou désactivé.
        $this->assertSame(['actif@damsteel.fr'], DB::table('password_reset_tokens')->pluck('email')->all());
    }

    public function test_notification_is_written_in_french_with_a_link_valid_60_minutes(): void
    {
        Notification::fake();

        $user = User::factory()->create(['first_name' => 'Camille']);

        $this->requestLink($user->email);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $mail = $notification->toMail($user);
            $text = implode("\n", [...$mail->introLines, ...$mail->outroLines]);

            $this->assertSame(['mail'], $notification->via($user));
            $this->assertSame('Réinitialisation de votre mot de passe', $mail->subject);
            $this->assertSame('Bonjour Camille,', $mail->greeting);
            $this->assertStringContainsString('valable 60 minutes', $text);
            $this->assertStringContainsString('double authentification', $text);
            $this->assertStringStartsWith(url('/reset-password').'/', $mail->actionUrl);
            $this->assertStringContainsString('email='.urlencode($user->email), $mail->actionUrl);
            // L'expéditeur vient de la configuration (MAIL_FROM_ADDRESS), jamais du code.
            $this->assertSame([], $mail->from);

            return true;
        });
    }

    public function test_reset_link_works_within_60_minutes_and_only_once(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $token = $this->requestTokenFor($user);

        $this->travel(59)->minutes();

        $this->resetPassword($user, $token)
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertGuest();

        // Second usage du même lien : refusé.
        $this->flushSession();
        $this->resetPassword($user, $token, 'encore-un-autre-mot-de-passe')
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_reset_link_is_refused_after_60_minutes(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $token = $this->requestTokenFor($user);

        $this->travel(61)->minutes();

        $this->resetPassword($user, $token)->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_reset_renews_the_remember_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $previousRememberToken = $user->remember_token;
        $token = $this->requestTokenFor($user);

        $this->resetPassword($user, $token)->assertSessionHasNoErrors();

        $this->assertNotSame($previousRememberToken, $user->fresh()->remember_token);
    }

    public function test_new_password_must_have_at_least_12_characters(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $token = $this->requestTokenFor($user);

        $this->resetPassword($user, $token, 'trop-court')->assertSessionHasErrors('password');

        // Le lien reste utilisable après une erreur de saisie.
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_does_not_bypass_two_factor(): void
    {
        Notification::fake();

        $user = User::factory()->withTwoFactor()->create();
        $token = $this->requestTokenFor($user);

        $this->resetPassword($user, $token)->assertSessionHasNoErrors();
        $this->assertGuest();

        $this->submitPassword($user->fresh(), self::NEW_PASSWORD)
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_use_a_token_issued_before_deactivation(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);

        $user->forceFill(['deactivated_at' => now()])->save();

        $this->resetPassword($user, $token)->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    /**
     * Critère 7 et P8 sur la seconde étape (formulaire du nouveau mot de
     * passe) : sans jeton valide, la réponse ne doit pas révéler si
     * l'adresse saisie correspond à un compte. Défaut révélé au lot 9 : le
     * courtier renvoie « passwords.user » pour une adresse inconnue et
     * « passwords.token » pour un compte existant.
     */
    public function test_new_password_form_does_not_reveal_whether_the_account_exists(): void
    {
        $this->assertNewPasswordFormDoesNotRevealAccounts();
    }

    /**
     * Même contrôle avec la langue anglaise, dont les messages « user » et
     * « token » diffèrent : le critère 7 ne dépend pas des traductions.
     */
    public function test_new_password_form_does_not_reveal_whether_the_account_exists_whatever_the_locale(): void
    {
        $this->assertNotSame(trans('passwords.user', [], 'en'), trans('passwords.token', [], 'en'));

        app()->setLocale('en');

        $this->assertNewPasswordFormDoesNotRevealAccounts();
    }

    private function assertNewPasswordFormDoesNotRevealAccounts(): void
    {
        $known = User::factory()->withTwoFactor()->create();
        $deactivated = User::factory()->withTwoFactor()->deactivated()->create();
        $deactivatedToken = Password::broker('users')->createToken($deactivated);

        $cases = [
            'compte existant, jeton invalide' => [$known->email, 'jeton-invalide'],
            'compte inconnu' => ['inconnu@example.com', 'jeton-invalide'],
            'compte désactivé, jeton valide' => [$deactivated->email, $deactivatedToken],
        ];

        $observed = [];

        foreach ($cases as $label => [$email, $token]) {
            $response = $this->from(route('password.reset', ['token' => $token]))
                ->post(route('password.update'), [
                    'token' => $token,
                    'email' => $email,
                    'password' => self::NEW_PASSWORD,
                    'password_confirmation' => self::NEW_PASSWORD,
                ]);

            $observed[$label] = [
                'status' => $response->getStatusCode(),
                'errors' => $this->sessionErrors(),
            ];

            $this->flushSession();
        }

        $reference = $observed['compte existant, jeton invalide'];
        $this->assertSame(302, $reference['status']);
        $this->assertSame(['email' => [trans('passwords.token')]], $reference['errors']);

        foreach ($observed as $label => $result) {
            $this->assertSame($reference, $result, "Réponse différente pour : {$label}");
        }
    }

    public function test_requests_are_limited_per_ip_with_the_same_response(): void
    {
        Notification::fake();

        $this->assertSame(5, PasswordResetLinkController::MAX_REQUESTS_PER_IP);

        for ($i = 1; $i <= 5; $i++) {
            $this->requestLink("inconnu{$i}@example.com", '10.0.0.7');
            $this->flushSession();
        }

        // 6e demande depuis la même adresse : même réponse, aucun e-mail.
        $user = User::factory()->withTwoFactor()->create();
        $response = $this->requestLink($user->email, '10.0.0.7');

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', PasswordResetLinkRequestedResponse::message());
        $response->assertSessionHasNoErrors();
        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // Une autre adresse IP n'est pas concernée.
        $this->flushSession();
        $this->requestLink($user->email, '10.0.0.8');
        Notification::assertSentTo($user, ResetPasswordNotification::class);

        // La limite est temporaire.
        $this->travel(61)->seconds();
        $other = User::factory()->withTwoFactor()->create();
        $this->requestLink($other->email, '10.0.0.7');
        Notification::assertSentTo($other, ResetPasswordNotification::class);
    }

    private function requestLink(string $email, string $ip = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => $email]);
    }

    private function requestTokenFor(User $user): string
    {
        $this->requestLink($user->email)->assertSessionHasNoErrors();

        $token = null;

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user, &$token) {
            $url = $notification->toMail($user)->actionUrl;
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $token = basename((string) parse_url($url, PHP_URL_PATH));

            return ($query['email'] ?? null) === $user->email;
        });

        $this->assertIsString($token);

        return $token;
    }

    private function resetPassword(User $user, string $token, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ]);
    }
}
