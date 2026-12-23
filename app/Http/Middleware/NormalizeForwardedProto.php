<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Détection du HTTPS derrière la passerelle OVHcloud (DT-002).
 *
 * TrustProxies lit X-Forwarded-Proto, prioritaire sur la variable HTTPS du
 * serveur. Or des échanges du forum OVHcloud (2017-2018) montrent cet en-tête
 * à « http » sur une connexion HTTPS, avec HTTPS=on et X-Forwarded-Port=443.
 * Si l'un de ces deux indices annonce le HTTPS, l'en-tête est corrigé avant
 * TrustProxies (bootstrap/app.php).
 *
 * Un client peut forger ces en-têtes, sans autre effet que sur ses propres
 * réponses (HSTS, adresses en https) : ni l'IP ni l'hôte n'en dépendent.
 */
class NormalizeForwardedProto
{
    public function handle(Request $request, Closure $next): Response
    {
        $https = strtolower((string) $request->server('HTTPS'));

        if (in_array($https, ['on', '1'], true) || $request->headers->get('X-Forwarded-Port') === '443') {
            $request->headers->set('X-Forwarded-Proto', 'https');
        }

        return $next($request);
    }
}
