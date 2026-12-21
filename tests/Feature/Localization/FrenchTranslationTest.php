<?php

namespace Tests\Feature\Localization;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\OperationType;
use App\Models\Person;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\TwoFactorResetNotification;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Critère 23 (C11) : pages, messages de validation et d'erreur, e-mails de
 * l'authentification en français, avec des traductions écrites dans le
 * projet (lang/fr, lang/fr.json), sans paquet tiers.
 *
 * Méthode : recherche, dans le texte visible des pages et des e-mails, de
 * chaînes anglaises connues (libellés par défaut de Laravel et Fortify,
 * codes de statut bruts). Une page en anglais non listée ici échapperait au
 * test : la liste couvre les textes que le framework affiche par défaut.
 */
class FrenchTranslationTest extends TestCase
{
    use InteractsWithTwoFactor, ManagesAccounts, RefreshDatabase;

    /**
     * Chaînes anglaises connues (sensibles à la casse, mots entiers).
     */
    private const ENGLISH_PATTERNS = [
        'Login', 'Log in', 'Log out', 'Logout', 'Password', 'Email', 'E-Mail Address',
        'Remember me', 'Forgot your password', 'Reset Password', 'Submit', 'Register',
        'Dashboard', 'Confirm', 'Cancel', 'Save', 'Name', 'Role', 'Status',
        'Whoops', 'Regards', 'Hello', 'All rights reserved', 'having trouble clicking',
        'copy and paste', 'Not Found', 'Forbidden', 'Page Expired', 'Too Many', 'Server Error',
        'Service Unavailable', 'Unauthorized', 'unauthorized', 'These credentials', 'two factor',
        'recovery code', 'The provided', 'field is required', 'must be', 'Showing', 'Previous',
        'Next', 'results', 'password-updated', 'recovery-codes-generated',
        'two-factor-authentication-enabled', 'two-factor-authentication-confirmed',
        'verification-link-sent', 'passwords.reset', 'validation.', 'auth.',
    ];

    private const NAMES = ['last_name' => 'Martin', 'first_name' => 'Claire'];

    // ------------------------------------------------------------------
    // Fichiers de traduction
    // ------------------------------------------------------------------

    public function test_application_locale_is_french(): void
    {
        $this->assertSame('fr', config('app.locale'));
        $this->assertSame('fr', app()->getLocale());
    }

    public function test_every_english_key_has_a_french_translation(): void
    {
        $files = glob(lang_path('en/*.php'));
        $this->assertNotEmpty($files, 'lang/en absent : lancer « php artisan lang:publish ».');

        foreach ($files as $file) {
            $group = basename($file, '.php');
            $frenchFile = lang_path("fr/{$group}.php");
            $this->assertFileExists($frenchFile, "Fichier de traduction manquant : lang/fr/{$group}.php");

            $english = Arr::dot(Arr::except(require $file, ['custom', 'attributes']));
            $french = Arr::dot(require $frenchFile);

            foreach ($english as $key => $value) {
                $this->assertArrayHasKey($key, $french, "Clé {$group}.{$key} non traduite.");
                $this->assertIsString($french[$key]);
                $this->assertNotSame('', trim($french[$key]), "Clé {$group}.{$key} vide.");
                $this->assertNotSame($value, $french[$key], "Clé {$group}.{$key} restée en anglais.");
            }
        }
    }

    public function test_validation_attributes_have_french_names(): void
    {
        $expected = [
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
            'current_password' => 'mot de passe actuel',
            'last_name' => 'nom',
            'first_name' => 'prénom',
            'role' => 'rôle',
            'code' => 'code de double authentification',
            'recovery_code' => 'code de secours',
        ];

        foreach ($expected as $attribute => $name) {
            $this->assertSame($name, trans("validation.attributes.{$attribute}"));
        }
    }

    public function test_json_translations_are_valid_and_translated(): void
    {
        $translations = json_decode((string) file_get_contents(lang_path('fr.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($translations as $english => $french) {
            $this->assertIsString($french);
            $this->assertNotSame('', trim($french));
            $this->assertNotSame($english, $french, "Chaîne non traduite : {$english}");
        }
    }

    /**
     * Toute chaîne traduisible littérale de Laravel Fortify a une traduction
     * française : protège contre une mise à jour de Fortify qui ajouterait
     * un message.
     */
    public function test_every_fortify_message_has_a_french_translation(): void
    {
        $keys = [];

        foreach ($this->phpFiles(base_path('vendor/laravel/fortify/src')) as $file) {
            preg_match_all("/\\b(?:__|trans)\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", (string) file_get_contents($file), $matches);
            array_push($keys, ...array_map('stripslashes', $matches[1]));
        }

        $keys = array_unique($keys);
        $this->assertGreaterThanOrEqual(10, count($keys), 'Extraction des messages de Fortify inopérante.');

        foreach ($keys as $key) {
            $this->assertTrue(Lang::hasForLocale($key, 'fr'), "Message de Fortify sans traduction française : {$key}");
        }
    }

    public function test_fortify_status_codes_are_translated(): void
    {
        foreach ([
            'password-updated', 'recovery-codes-generated', 'two-factor-authentication-enabled',
            'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'verification-link-sent',
        ] as $status) {
            $this->assertTrue(Lang::hasForLocale($status, 'fr'), "Statut Fortify non traduit : {$status}");
        }
    }

    // ------------------------------------------------------------------
    // Pages
    // ------------------------------------------------------------------

    public function test_guest_pages_are_in_french(): void
    {
        config(['installation.token' => 'jeton-d-installation-de-test-0123456789abcdef']);

        $pages = [
            route('login'),
            route('password.request'),
            route('password.reset', ['token' => 'jeton', 'email' => 'claire.martin@example.com']),
            route('account.activation', ['token' => 'jeton', 'email' => 'claire.martin@example.com']),
            route('installation.create'),
        ];

        foreach ($pages as $page) {
            $this->assertFrenchPage($this->get($page)->assertOk(), $page);
        }

        $user = $this->enrolledUser();
        $this->submitPassword($user);
        $this->assertFrenchPage($this->get(route('two-factor.login'))->assertOk(), 'two-factor.login');
    }

    public function test_pages_of_a_user_without_totp_are_in_french(): void
    {
        $user = User::factory()->state(self::NAMES)->create();

        $this->actingAs($user);
        $this->assertFrenchPage($this->get(route('password.confirm'))->assertOk(), 'password.confirm');

        $this->actingAsConfirmed($user);
        $this->assertFrenchPage($this->get(route('two-factor.setup'))->assertOk(), 'two-factor.setup (début)');
    }

    public function test_connected_pages_are_in_french(): void
    {
        $superAdmin = $this->enrolledUser(Role::SuperAdmin);
        $target = $this->enrolledUser(Role::User);
        AuditLog::factory()->count(3)->create();
        $operationType = OperationType::factory()->create(['name' => 'Usinage']);
        OperationType::factory()->archived()->create(['name' => 'Pliage']);
        $person = Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $machine = Machine::factory()->create(['name' => 'Tour', 'description' => 'Commande numérique']);

        $pages = [
            route('planning.index'),
            route('account.security'),
            route('admin.accounts.index'),
            route('admin.accounts.create'),
            route('admin.accounts.show', $target),
            route('admin.accounts.edit', $target),
            route('admin.audit-log.index'),
            // Paramétrage de la planification (spécification 002, A-26).
            route('settings.operation-types.index'),
            route('settings.operation-types.create'),
            route('settings.operation-types.edit', $operationType),
            route('settings.people.index'),
            route('settings.people.create'),
            route('settings.people.edit', $person),
            route('settings.machines.index'),
            route('settings.machines.create'),
            route('settings.machines.edit', $machine),
        ];

        foreach ($pages as $page) {
            $this->assertFrenchPage($this->actingAsConfirmed($superAdmin)->get($page)->assertOk(), $page);
        }
    }

    // ------------------------------------------------------------------
    // Codes de statut Fortify (affichés bruts avant le lot 9)
    // ------------------------------------------------------------------

    public function test_two_factor_enrolment_statuses_are_shown_in_french(): void
    {
        $user = User::factory()->state(self::NAMES)->create();

        $response = $this->actingAsConfirmed($user)
            ->from(route('two-factor.setup'))
            ->followingRedirects()
            ->post(route('two-factor.enable'))
            ->assertOk()
            ->assertSee('Scannez le QR code puis saisissez le code affiché pour terminer la configuration.');
        $this->assertFrenchPage($response, 'two-factor.enable');

        $response = $this->from(route('two-factor.setup'))
            ->followingRedirects()
            ->post(route('two-factor.confirm'), ['code' => $this->currentOtp($user->fresh())])
            ->assertOk()
            ->assertSee('La double authentification est activée.');
        $this->assertFrenchPage($response, 'two-factor.confirm');
    }

    public function test_security_page_statuses_are_shown_in_french_and_once(): void
    {
        $user = $this->enrolledUser();

        $response = $this->actingAsConfirmed($user)
            ->from(route('account.security'))
            ->followingRedirects()
            ->post(route('two-factor.regenerate-recovery-codes'))
            ->assertOk()
            ->assertSee('De nouveaux codes de secours ont été générés.');
        $this->assertFrenchPage($response, 'two-factor.regenerate-recovery-codes');

        $response = $this->from(route('account.security'))
            ->followingRedirects()
            ->put(route('user-password.update'), [
                'current_password' => UserFactory::PASSWORD,
                'password' => 'un-nouveau-mot-de-passe-long',
                'password_confirmation' => 'un-nouveau-mot-de-passe-long',
            ])
            ->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'Votre mot de passe a été modifié.'));
        $this->assertFrenchPage($response, 'user-password.update');
    }

    public function test_password_reset_status_is_in_french(): void
    {
        $this->assertSame(
            'Votre mot de passe a été réinitialisé. Connectez-vous avec votre nouveau mot de passe.',
            trans('passwords.reset'),
        );
    }

    // ------------------------------------------------------------------
    // Messages de validation et d'erreur
    // ------------------------------------------------------------------

    public function test_login_validation_messages_are_in_french(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Le champ adresse e-mail est obligatoire.',
                'password' => 'Le champ mot de passe est obligatoire.',
            ]);

        $this->assertFrenchPage($this->get(route('login')), 'login (erreurs)');
    }

    public function test_forgot_password_validation_message_is_in_french(): void
    {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => ''])
            ->assertSessionHasErrors(['email' => 'Le champ adresse e-mail est obligatoire.']);
    }

    public function test_reset_password_validation_messages_are_in_french(): void
    {
        $user = $this->enrolledUser();
        $token = Password::broker('users')->createToken($user);

        $this->from(route('password.reset', ['token' => $token]))->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'court',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $messages = $this->sessionErrors()['password'];
        $this->assertContains('Le champ mot de passe doit contenir au moins 12 caractères.', $messages);
        $this->assertContains('La confirmation du champ mot de passe ne correspond pas.', $messages);
    }

    public function test_activation_validation_messages_are_in_french(): void
    {
        $this->from(route('account.activation', ['token' => 'jeton']))->post(route('account.activation.store'), [
            'token' => 'jeton',
            'email' => 'pas-une-adresse',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertSessionHasErrors([
            'email' => 'Le champ adresse e-mail doit être une adresse e-mail valide.',
            'password' => 'Le champ mot de passe doit contenir au moins 12 caractères.',
        ]);
    }

    public function test_two_factor_challenge_errors_are_in_french(): void
    {
        $user = $this->enrolledUser();
        $this->submitPassword($user);

        $this->submitTwoFactor(['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Le code de double authentification est invalide.']);

        $this->submitTwoFactor(['recovery_code' => 'code-inexistant'])
            ->assertSessionHasErrors(['recovery_code' => 'Le code de secours est invalide.']);

        $this->assertFrenchPage($this->get(route('two-factor.login')), 'two-factor.login (erreurs)');
    }

    public function test_enrolment_confirmation_error_is_in_french(): void
    {
        $user = User::factory()->state(self::NAMES)->create();
        $this->actingAsConfirmed($user)->post(route('two-factor.enable'));

        $this->from(route('two-factor.setup'))->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', [
                'code' => 'Le code de double authentification est invalide.',
            ]);

        $this->assertFrenchPage($this->get(route('two-factor.setup')), 'two-factor.setup (erreur)');
    }

    public function test_password_confirmation_error_is_in_french(): void
    {
        $user = $this->enrolledUser();

        $this->actingAs($user)->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => 'mauvais-mot-de-passe'])
            ->assertSessionHasErrors(['password' => 'Le mot de passe est incorrect.']);
    }

    public function test_own_password_change_errors_are_in_french(): void
    {
        $user = $this->enrolledUser();

        $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => 'mauvais-mot-de-passe',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertSessionHasErrorsIn('updatePassword', [
            'current_password' => 'Le mot de passe saisi ne correspond pas à votre mot de passe actuel.',
            'password' => 'Le champ mot de passe doit contenir au moins 12 caractères.',
        ]);

        $this->assertFrenchPage($this->get(route('account.security')), 'account.security (erreurs)');
    }

    public function test_account_form_validation_messages_are_in_french(): void
    {
        $superAdmin = $this->enrolledUser(Role::SuperAdmin);
        $existing = $this->enrolledUser();

        $this->actingAsConfirmed($superAdmin)->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'last_name' => '',
            'first_name' => str_repeat('a', 101),
            'email' => 'pas-une-adresse',
            'role' => 'inconnu',
        ])->assertSessionHasErrors([
            'last_name' => 'Le champ nom est obligatoire.',
            'first_name' => 'Le champ prénom ne doit pas dépasser 100 caractères.',
            'email' => 'Le champ adresse e-mail doit être une adresse e-mail valide.',
            'role' => 'La valeur sélectionnée pour rôle est invalide.',
        ]);

        $this->assertFrenchPage($this->get(route('admin.accounts.create')), 'admin.accounts.create (erreurs)');

        $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'last_name' => 'Durand',
            'first_name' => 'Paul',
            'email' => $existing->email,
            'role' => Role::User->value,
        ])->assertSessionHasErrors(['email' => 'La valeur du champ adresse e-mail est déjà utilisée.']);
    }

    public function test_throttle_message_is_in_french(): void
    {
        $this->assertSame('Trop de tentatives. Veuillez réessayer dans 42 secondes.', trans('auth.throttle', ['seconds' => 42]));
        $this->assertSame('Identifiants incorrects.', trans('auth.failed'));
    }

    // ------------------------------------------------------------------
    // Pages d'erreur
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{int, string}>
     */
    public static function errorPages(): array
    {
        return [
            '401' => [401, 'Non authentifié'],
            '403' => [403, 'Accès refusé'],
            '404' => [404, 'Page introuvable'],
            '419' => [419, 'Page expirée'],
            '429' => [429, 'Trop de requêtes'],
            '500' => [500, 'Erreur du serveur'],
            '503' => [503, 'Service indisponible'],
            '4xx' => [418, 'Requête impossible'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_error_pages_are_in_french(int $status, string $title): void
    {
        Route::middleware('web')->get('/_test/erreur/{status}', fn (int $status) => abort($status));

        $response = $this->get("/_test/erreur/{$status}")->assertStatus($status);

        $response->assertSee('<html lang="fr">', false)->assertSee($title)->assertSee("Retour à l'accueil", false);
        $this->assertFrenchPage($response, "erreur {$status}");
    }

    public function test_unexpected_exception_shows_a_french_page_without_details(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test/panne', fn () => throw new RuntimeException('Detail technique secret'));

        $response = $this->get('/_test/panne')->assertStatus(500)->assertSee('Erreur du serveur');

        $response->assertDontSee('Detail technique secret');
        $this->assertFrenchPage($response, 'exception');
    }

    public function test_real_403_404_and_419_are_in_french(): void
    {
        $this->assertFrenchPage($this->get('/page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable'), '404 réelle');

        $user = $this->enrolledUser();
        $this->assertFrenchPage(
            $this->actingAs($user)->get(route('admin.accounts.index'))->assertForbidden()->assertSee('Accès refusé'),
            '403 réelle',
        );

        // Jeton CSRF absent : 419 (critère 9).
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $this->assertFrenchPage(
            $this->post(route('logout'))->assertStatus(419)->assertSee('Page expirée'),
            '419 réelle',
        );
    }

    // ------------------------------------------------------------------
    // E-mails
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{class-string, string, string}>
     */
    public static function notifications(): array
    {
        return [
            'activation' => [ActivateAccountNotification::class, 'Activation de votre compte', 'Activer mon compte'],
            'mot de passe oublié' => [ResetPasswordNotification::class, 'Réinitialisation de votre mot de passe', 'Choisir un nouveau mot de passe'],
            'réinitialisation TOTP' => [TwoFactorResetNotification::class, 'Réinitialisation de votre double authentification', 'Choisir un nouveau mot de passe'],
        ];
    }

    /**
     * @param  class-string  $notificationClass
     */
    #[DataProvider('notifications')]
    public function test_emails_are_rendered_in_french(string $notificationClass, string $subject, string $action): void
    {
        $user = User::factory()->state(self::NAMES)->create();

        /** @var MailMessage $mail */
        $mail = (new $notificationClass('jeton-de-test'))->toMail($user);
        $this->assertSame($subject, $mail->subject);

        $html = (string) $mail->render();
        $text = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());

        foreach (['html' => $html, 'texte' => $text] as $format => $content) {
            $visible = $this->visibleText($content);

            $this->assertStringContainsString('Bonjour Claire,', $visible, $format);
            $this->assertStringContainsString('Cordialement,', $visible, $format);
            $this->assertStringContainsString('Tous droits réservés.', $visible, $format);
            $this->assertEnglishFree($visible, "e-mail {$notificationClass} ({$format})");
        }

        $this->assertStringContainsString(
            "Si le bouton « {$action} » ne fonctionne pas, copiez et collez l'adresse ci-dessous",
            $this->visibleText($html),
        );
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    private function enrolledUser(Role $role = Role::User): User
    {
        return User::factory()->withTwoFactor()->state([...self::NAMES, 'role' => $role])->create();
    }

    private function assertFrenchPage(TestResponse $response, string $page): void
    {
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<html lang="fr">', $content, "{$page} : langue du document");
        $this->assertEnglishFree($this->visibleText($content), $page);
    }

    private function assertEnglishFree(string $text, string $context): void
    {
        foreach (self::ENGLISH_PATTERNS as $english) {
            $pattern = '/(?<![\p{L}\-])'.preg_quote($english, '/').'(?![\p{L}\-])/u';

            $this->assertDoesNotMatchRegularExpression($pattern, $text, "{$context} : chaîne anglaise « {$english} » trouvée.");
        }
    }

    /**
     * Texte visible : balises, scripts, styles et SVG retirés, entités décodées.
     */
    private function visibleText(string $html): string
    {
        $html = (string) preg_replace('#<(script|style|svg)\b.*?</\1>#si', ' ', $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
