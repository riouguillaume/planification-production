<?php

namespace App\Enums;

/**
 * Rôles de l'application (spécification 001, P12).
 * Les valeurs sont stockées dans users.role et ne doivent pas être traduites.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Admin => 'Administrateur',
            self::User => 'Utilisateur',
        };
    }
}
