# 0008 — En-têtes de sécurité HTTP et CSP stricte

- Date : 2026-12-21
- Statut : Proposée (appliquée sur `feat/authentification` à la suite de l'audit de sécurité ; à valider par l'utilisateur)

## Contexte

L'audit de sécurité du 2026-12-21 a constaté l'absence d'en-têtes de sécurité : l'administration des comptes pouvait être chargée dans un cadre (clickjacking). L'hébergement OVH mutualisé ne garantit pas le contrôle de la configuration Apache.

## Problème

Où et comment poser les en-têtes de sécurité, pour qu'ils couvrent toutes les réponses quel que soit le serveur ?

## Solutions envisagées

1. Directives `Header set` dans `public/.htaccess` (dépend de `mod_headers`).
2. Middleware applicatif global posant les en-têtes sur toutes les réponses, y compris les erreurs.

## Solution retenue

Solution 2 : middleware `App\Http\Middleware\SecurityHeaders`, global (premier de la pile) :
- `Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'` (serveur Vite de développement autorisé seulement en local quand il tourne) ;
- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, Permissions-Policy minimale ;
- `Strict-Transport-Security` uniquement sur une requête HTTPS ;
- retrait de `X-Powered-By` (aussi `Header unset` dans `.htaccess`).

## Raisons du choix

- Indépendant de la configuration Apache d'OVH, testable automatiquement.
- Couvre aussi les 404 et les réponses hors groupe web.

## Conséquences

- **Aucun style ni script en ligne** dans les vues : tout passe par les fichiers construits par Vite ou par `public/`. Les pages d'erreur utilisent `public/css/erreurs.css`.
- Toute ressource externe future (bibliothèque de frise, police, CDN) demandera d'ajuster la CSP, donc une décision explicite.
