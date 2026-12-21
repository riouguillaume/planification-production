<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Délai d'inactivité de l'utilisateur (spécification 002, G9 et sa note,
 * QC28, C-30 ; conception du lot C, § 3.4).
 *
 * Le pilote de session « database » réécrit last_activity à chaque requête :
 * l'actualisation automatique de la frise (toutes les 60 secondes)
 * maintiendrait donc la session indéfiniment. Ce middleware tient en
 * session, côté serveur, l'heure de la dernière action de l'utilisateur ;
 * les routes passives (listées par nom) ne la mettent pas à jour.
 *
 * Au-delà de session.lifetime minutes sans action, la session est invalidée
 * (nouvel identifiant, nouveau jeton CSRF, données effacées) sans
 * Auth::logout() : le cookie « Rester connecté » n'est pas supprimé, et le
 * garde reconnecte l'utilisateur qui l'a coché (P7 bis de 001, événement de
 * connexion « session prolongée »), comme à l'expiration naturelle de la
 * session. Différence assumée : le contrôle passant après la vérification
 * CSRF, une écriture envoyée avec un jeton valide après l'expiration est
 * exécutée une fois l'utilisateur reconnecté par ce cookie, là où
 * l'expiration naturelle la refuserait en 419. Sans ce cookie, la requête devient anonyme : le
 * middleware auth répond 401 (JSON) ou renvoie vers la connexion.
 *
 * Placé après StartSession et PreventRequestForgery, et avant
 * l'authentification (bootstrap/app.php) : le garde ne doit pas avoir lu
 * l'utilisateur de la session avant l'invalidation.
 */
class TrackUserActivity
{
    /**
     * Clé de session : horodatage Unix de la dernière action de l'utilisateur.
     */
    public const SESSION_KEY = 'last_user_activity_at';

    /**
     * Routes appelées sans action de l'utilisateur : elles ne remettent pas
     * le délai à zéro. Lot E : ajouter la route d'actualisation du tableau
     * des ressources.
     *
     * @var list<string>
     */
    public const PASSIVE_ROUTES = [
        'planning.window.refresh',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $lastActivity = $session->get(self::SESSION_KEY);
        $now = now()->getTimestamp();

        if (is_int($lastActivity) && $lastActivity < $now - $this->lifetimeInSeconds()) {
            $session->invalidate();
            $session->regenerateToken();
            $lastActivity = null;
        }

        // Session neuve (ou valeur absente, par exemple une session ouverte
        // avant la mise en place de ce contrôle) : le délai part de cette
        // requête, même passive, pour que le contrôle s'applique ensuite.
        if (! is_int($lastActivity) || ! $this->isPassive($request)) {
            $session->put(self::SESSION_KEY, $now);
        }

        return $next($request);
    }

    private function isPassive(Request $request): bool
    {
        return $request->routeIs(...self::PASSIVE_ROUTES);
    }

    private function lifetimeInSeconds(): int
    {
        return (int) config('session.lifetime') * 60;
    }
}
