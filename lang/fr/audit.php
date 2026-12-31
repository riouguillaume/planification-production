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
            'current_password' => "mot de passe d'un compte connecté",
        ],
        'assignments' => [
            'changed' => 'modifiées',
        ],
        'comment' => [
            'changed' => 'modifié',
        ],
        'category' => [
            'changed' => 'modifiée',
        ],
        'scope' => [
            'all' => 'toutes les sessions',
            'others' => 'autres sessions',
        ],
        'source' => [
            'console' => 'ligne de commande',
            'installation' => "page d'installation",
            'password_confirmation' => 'confirmation du mot de passe',
            'password_change' => 'changement de mot de passe',
            'account_removal' => "suppression d'un compte",
        ],
    ],

    // Champs cités par metadata.fields (modification d'un compte ou d'une personne).
    'account_fields' => [
        'last_name' => 'nom',
        'first_name' => 'prénom',
        'email' => 'adresse e-mail',
    ],

];
