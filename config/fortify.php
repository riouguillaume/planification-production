<?php

use Laravel\Fortify\Features;

/*
|--------------------------------------------------------------------------
| Laravel Fortify
|--------------------------------------------------------------------------
|
| Choix du projet (spécification 001, conception § 1.2) :
| - pas d'inscription libre (E1, critère 1) ;
| - pas de modification du profil par l'utilisateur ;
| - changement de son propre mot de passe autorisé (R8), le mot de passe
|   actuel étant exigé par App\Actions\Fortify\UpdateUserPassword ;
| - double authentification TOTP avec confirmation par un premier code et
|   confirmation du mot de passe (E2, P4) ;
| - clés d'accès (passkeys) désactivées (hors périmètre).
|
*/

return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    // Page atteinte après une connexion réussie, à défaut de page demandée
    // avant la connexion : la frise (spécification 002, LC15).
    'home' => '/planning',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    /*
    | Limiteurs de tentatives.
    | - login : null pour garder le limiteur natif de Fortify (5 échecs par
    |   minute pour un couple e-mail + adresse IP, C4). La limitation par
    |   adresse IP seule (R2) est ajoutée par App\Providers\FortifyServiceProvider.
    | - two-factor : limiteur nommé défini dans App\Providers\FortifyServiceProvider.
    */
    'limiters' => [
        'login' => null,
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
