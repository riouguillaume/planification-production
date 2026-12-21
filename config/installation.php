<?php

/*
|--------------------------------------------------------------------------
| Page d'installation (spécification 001, C1, R6, critère 14)
|--------------------------------------------------------------------------
|
| Crée le premier super administrateur en production, sans accès SSH.
| La page répond « page introuvable » si ce jeton est vide, si un super
| administrateur existe déjà, ou si le jeton soumis est faux.
| Le jeton est un secret : il vit dans .env, jamais dans le dépôt, et doit
| être vidé après usage.
|
*/

return [

    'token' => env('INSTALLATION_TOKEN'),

    // Échecs de jeton tolérés par minute et par adresse IP ; au-delà, la
    // page répond « page introuvable » jusqu'à la fin de la minute.
    'max_attempts_per_minute' => 5,

];
