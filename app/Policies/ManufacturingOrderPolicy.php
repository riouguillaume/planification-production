<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Import des OF (spécification 003, I10, Q1) : administrateurs et super
 * administrateurs seulement. Dérogation à G1, limitée à l'import : toutes les
 * autres actions sur les OF restent ouvertes aux trois rôles.
 */
class ManufacturingOrderPolicy
{
    public function import(User $actor): Response
    {
        return in_array($actor->role, [Role::SuperAdmin, Role::Admin], true)
            ? Response::allow()
            : Response::deny("L'import des OF est réservé aux administrateurs.");
    }
}
