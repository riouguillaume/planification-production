<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * HTTPS derrière la passerelle OVHcloud (DT-002) : détection du protocole,
 * sans jamais croire l'adresse IP ni l'hôte transmis dans les en-têtes, et
 * redirection de public/.htaccess.
 */
class HttpsDetectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_https', fn () => [
            'secure' => request()->isSecure(),
            'ip' => request()->ip(),
            'host' => request()->getHost(),
            'url' => request()->url(),
        ]);
    }

    /**
     * @return array<string, array{array<string, string>, bool}>
     */
    public static function connections(): array
    {
        return [
            'HTTP direct' => [[], false],
            'HTTP annoncé par la passerelle' => [['HTTP_X_FORWARDED_PROTO' => 'http', 'HTTP_X_FORWARDED_PORT' => '80'], false],
            'HTTPS annoncé par la passerelle' => [['HTTP_X_FORWARDED_PROTO' => 'https'], true],
            'protocole faux, port 443' => [['HTTP_X_FORWARDED_PROTO' => 'http', 'HTTP_X_FORWARDED_PORT' => '443'], true],
            'protocole faux, variable HTTPS' => [['HTTP_X_FORWARDED_PROTO' => 'http', 'HTTPS' => 'on'], true],
            'variable HTTPS seule' => [['HTTPS' => 'on'], true],
        ];
    }

    /**
     * @param  array<string, string>  $server
     */
    #[DataProvider('connections')]
    public function test_https_is_detected_behind_the_gateway(array $server, bool $secure): void
    {
        // Request::create() déduit la variable HTTPS du serveur de l'adresse demandée.
        $url = (isset($server['HTTPS']) ? 'https' : 'http').'://localhost/_https';
        $response = $this->call('GET', $url, server: $server)->assertJson(['secure' => $secure]);

        $this->assertSame($secure, $response->headers->has('Strict-Transport-Security'));
        $this->assertStringStartsWith($secure ? 'https://' : 'http://', $response->json('url'));
    }

    /**
     * Une IP forgée contournerait les limites de tentatives et fausserait le journal.
     */
    public function test_forwarded_ip_and_host_are_never_trusted(): void
    {
        $this->call('GET', '/_https', server: [
            'REMOTE_ADDR' => '192.0.2.10',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
            'HTTP_X_FORWARDED_HOST' => 'pirate.example',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->assertJson(['secure' => true, 'ip' => '192.0.2.10', 'host' => parse_url((string) config('app.url'), PHP_URL_HOST)]);
    }

    /**
     * Comportement vérifié à part sous Apache ; ici, la règle reste présente,
     * avant celles de Laravel.
     */
    public function test_htaccess_redirects_production_to_https_before_the_laravel_rules(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $redirect = strpos($htaccess, 'RewriteRule ^ https://planification.damsteel.fr%{REQUEST_URI} [L,NE,R=301]');

        $this->assertNotFalse($redirect);
        $this->assertLessThan(strpos($htaccess, '# Handle Authorization Header'), $redirect);
    }
}
