<?php

namespace App\Services\Altior;

use RuntimeException;

/**
 * Fichier d'import refusé en entier (spécification 003, R2, R16, R17). Le
 * message, en français, est montré à l'utilisateur : il ne reprend du
 * fichier qu'une référence d'OF, et n'est jamais consigné dans un journal.
 */
class AltiorFileRefused extends RuntimeException
{
    public static function unreadable(): self
    {
        return new self("Le fichier n'est pas un classeur Excel .xlsx lisible.");
    }
}
