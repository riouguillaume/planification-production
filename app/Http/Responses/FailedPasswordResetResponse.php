<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse as FortifyFailedPasswordResetResponse;

/**
 * Échec du formulaire de nouveau mot de passe (P8, critère 7).
 *
 * Le courtier renvoie « passwords.user » pour une adresse inconnue et
 * « passwords.token » pour un jeton invalide d'un compte existant : deux
 * messages distincts révéleraient l'existence du compte. Les deux cas
 * reçoivent ici le même statut, donc le même message, quelles que soient
 * les traductions et la langue.
 */
class FailedPasswordResetResponse extends FortifyFailedPasswordResetResponse
{
    public function __construct(string $status)
    {
        parent::__construct($status === Password::INVALID_USER ? Password::INVALID_TOKEN : $status);
    }
}
