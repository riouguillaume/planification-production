<?php

// Valeurs de métadonnées du journal d'audit affichées en français dans la
// page Journal (App\Services\AuditMetadataFormatter). Les valeurs stockées
// en base restent les codes techniques ; une valeur absente de ce fichier
// est affichée telle quelle.

return [

    'values' => [
        'reason' => [
            'password' => 'mot de passe',
            'two_factor' => 'double authentification',
            'two_factor_account' => 'double authentification (limite par compte)',
            'inactive_account' => 'compte inactif',
        ],
        'assignments' => [
            'changed' => 'modifiées',
        ],
        'comment' => [
            'changed' => 'modifié',
        ],
        'scope' => [
            'all' => 'toutes les sessions',
            'others' => 'autres sessions',
        ],
        'source' => [
            'console' => 'ligne de commande',
            'installation' => "page d'installation",
        ],
    ],

    // Champs cités par metadata.fields (modification d'un compte ou d'une personne).
    'account_fields' => [
        'last_name' => 'nom',
        'first_name' => 'prénom',
        'email' => 'adresse e-mail',
    ],

];
