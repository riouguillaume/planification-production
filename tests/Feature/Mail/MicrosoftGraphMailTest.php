<?php

namespace Tests\Feature\Mail;

use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use App\Services\DeferredNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use InnoGE\LaravelMsGraphMail\Exceptions\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Envoi par Microsoft Graph (ADR 0013), API simulée : tout appel réseau non
 * prévu fait échouer le test.
 */
class MicrosoftGraphMailTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN_URL = 'https://login.microsoftonline.com/locataire-test/oauth2/v2.0/token';

    private const SEND_URL = 'https://graph.microsoft.com/v1.0/users/expediteur@example.test/sendMail';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'mail.default' => 'microsoft-graph',
            'mail.from' => ['address' => 'expediteur@example.test', 'name' => 'Planification'],
        ]);
        $this->useCredentials(['tenant_id' => 'locataire-test', 'client_id' => 'client-test', 'client_secret' => 'secret-test']);
    }

    public function test_notification_is_sent_from_the_configured_mailbox(): void
    {
        $this->fakeGraph();
        $user = User::factory()->create();

        $user->notify(new ActivateAccountNotification('jeton-activation'));

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->url() === self::TOKEN_URL
            && $request->isForm()
            && $request->data() === [
                'grant_type' => 'client_credentials',
                'client_id' => 'client-test',
                'scope' => 'https://graph.microsoft.com/.default',
                'client_secret' => 'secret-test',
            ]);
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND_URL
            && $request->hasHeader('Authorization', 'Bearer jeton-graph')
            && $request['message']['subject'] === 'Activation de votre compte'
            && $request['message']['toRecipients'] === [['emailAddress' => ['address' => $user->email]]]
            && $request['message']['body']['contentType'] === 'HTML'
            && str_contains($request['message']['body']['content'], 'jeton-activation')
            // Le lien ne doit pas rester dans « Éléments envoyés ».
            && $request['saveToSentItems'] === false);
    }

    public function test_access_token_is_reused_until_it_expires(): void
    {
        $this->fakeGraph();
        $user = User::factory()->create();

        $user->notify(new ActivateAccountNotification('un'));
        $user->notify(new ActivateAccountNotification('deux'));
        $this->assertCount(1, Http::recorded(fn (Request $request) => $request->url() === self::TOKEN_URL));

        $this->travel(1)->hours();
        $user->notify(new ActivateAccountNotification('trois'));
        $this->assertCount(2, Http::recorded(fn (Request $request) => $request->url() === self::TOKEN_URL));
        $this->assertCount(3, Http::recorded(fn (Request $request) => $request->url() === self::SEND_URL));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function failures(): array
    {
        return [
            'secret expiré ou faux' => [401, 202],
            'boîte non autorisée' => [200, 403],
            'trop de requêtes' => [200, 429],
        ];
    }

    /**
     * Un refus de Microsoft est journalisé, sans le secret ni le jeton, et
     * n'interrompt pas l'utilisateur (ADR 0006).
     */
    #[DataProvider('failures')]
    public function test_failure_is_reported_without_secret(int $tokenStatus, int $sendStatus): void
    {
        Exceptions::fake();
        $this->fakeGraph($tokenStatus, $sendStatus);

        $this->sendDeferred();

        Exceptions::assertReported(fn (RequestException $exception) => ! str_contains($exception->getMessage(), 'secret-test')
            && ! str_contains($exception->getMessage(), 'jeton-graph')
            && ! str_contains($exception->getMessage(), 'jeton-activation'));
    }

    #[DataProvider('credentialKeys')]
    public function test_missing_credential_is_reported_without_any_call(string $key): void
    {
        Exceptions::fake();
        Http::fake();
        $this->useCredentials([$key => null]);

        $this->sendDeferred();

        Exceptions::assertReported(fn (InvalidConfigurationException $exception) => str_contains($exception->getMessage(), $key));
        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function credentialKeys(): array
    {
        return ['locataire' => ['tenant_id'], 'client' => ['client_id'], 'secret' => ['client_secret']];
    }

    /**
     * Les identifiants viennent de config/services.php, réunis au démarrage.
     */
    public function test_mailer_receives_the_credentials_declared_in_services(): void
    {
        $this->refreshApplication();

        $mailer = config('mail.mailers.microsoft-graph');

        $this->assertSame('microsoft-graph', $mailer['transport']);
        $this->assertFalse($mailer['save_to_sent_items']);
        foreach (['tenant_id', 'client_id', 'client_secret'] as $key) {
            $this->assertArrayHasKey($key, $mailer);
            $this->assertSame(config("services.microsoft_graph.{$key}"), $mailer[$key]);
        }
    }

    /**
     * Le secret vit dans le .env du serveur : l'exemple versionné reste vide.
     */
    public function test_example_environment_file_holds_no_credential(): void
    {
        $example = (string) file_get_contents(base_path('.env.example'));

        foreach (['MS_GRAPH_TENANT_ID', 'MS_GRAPH_CLIENT_ID', 'MS_GRAPH_CLIENT_SECRET'] as $name) {
            $this->assertMatchesRegularExpression("/^{$name}=\\r?$/m", $example);
        }
    }

    private function sendDeferred(): void
    {
        app(DeferredNotifier::class)->send(User::factory()->create(), new ActivateAccountNotification('jeton-activation'));
        \Illuminate\Support\defer()->invoke();
    }

    /**
     * @param  array<string, string|null>  $credentials
     */
    private function useCredentials(array $credentials): void
    {
        config(['mail.mailers.microsoft-graph' => [...config('mail.mailers.microsoft-graph'), ...$credentials]]);
        Mail::purge('microsoft-graph');
    }

    private function fakeGraph(int $tokenStatus = 200, int $sendStatus = 202): void
    {
        Http::fake([
            self::TOKEN_URL => Http::response(
                $tokenStatus === 200 ? ['token_type' => 'Bearer', 'expires_in' => 3599, 'access_token' => 'jeton-graph'] : ['error' => 'invalid_client'],
                $tokenStatus,
            ),
            self::SEND_URL => Http::response($sendStatus === 202 ? null : ['error' => ['code' => 'ErrorAccessDenied']], $sendStatus),
        ]);
    }
}
