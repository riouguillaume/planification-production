<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes HTTP de sécurité de toutes les réponses (audit M1) : middleware
 * global (bootstrap/app.php), qui couvre aussi les réponses hors groupe
 * web (404 d'une URL inconnue, /up). L'en-tête X-Powered-By ajouté par
 * PHP est retiré de chaque réponse.
 *
 * La politique de sécurité du contenu (CSP) n'autorise que les ressources
 * servies par l'application : aucun script ni style en ligne. Les vues
 * respectent cette règle (le QR code TOTP est un SVG sans attribut style ;
 * les pages d'erreur utilisent public/css/erreurs.css).
 *
 * Exception de développement : en environnement local, quand le serveur
 * Vite tourne (npm run dev), son adresse est autorisée, ainsi que les
 * styles en ligne qu'il injecte pour le rechargement à chaud.
 */
class SecurityHeaders
{
    /**
     * @var array<string, list<string>>
     */
    private const CONTENT_SECURITY_POLICY = [
        'default-src' => ["'self'"],
        'img-src' => ["'self'", 'data:'],
        'style-src' => ["'self'"],
        'script-src' => ["'self'"],
        'font-src' => ["'self'"],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
        'frame-ancestors' => ["'none'"],
    ];

    private const PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=()';

    private const HSTS_MAX_AGE = 31536000;

    /**
     * Routes dont la réponse peut contenir un secret TOTP, des codes de
     * secours ou des absences nominatives (spécification 002, LK9) : le
     * navigateur ne doit pas en garder de copie, qu'une autre personne
     * retrouverait sur un poste partagé.
     */
    private const NEVER_STORED_ROUTES = [
        'account.security',
        'two-factor.setup',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'planning.window',
        'planning.window.refresh',
        'planning.people-schedule',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // En-tête ajouté par PHP (expose_php) : retiré de la réponse native.
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', self::PERMISSIONS_POLICY);

        // HSTS n'a de sens (et n'est pris en compte) que sur une connexion HTTPS.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HSTS_MAX_AGE);
        }

        if ($request->routeIs(...self::NEVER_STORED_ROUTES)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $directives = self::CONTENT_SECURITY_POLICY;

        $devServer = $this->viteDevServer();

        if ($devServer !== null) {
            $websocket = preg_replace('#^http#', 'ws', $devServer);

            $directives['script-src'][] = $devServer;
            $directives['style-src'][] = $devServer;
            $directives['style-src'][] = "'unsafe-inline'";
            $directives['font-src'][] = $devServer;
            $directives['img-src'][] = $devServer;
            $directives['connect-src'] = ["'self'", $devServer, $websocket];
        }

        return collect($directives)
            ->map(fn (array $sources, string $directive) => $directive.' '.implode(' ', $sources))
            ->implode('; ');
    }

    /**
     * Adresse du serveur Vite de développement, en local uniquement.
     */
    private function viteDevServer(): ?string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return null;
        }

        $url = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');

        return preg_match('#^https?://[^\s;\']+$#', $url) === 1 ? $url : null;
    }
}
