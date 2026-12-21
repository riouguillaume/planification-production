<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/**
 * Consultation du journal (P12, C8) : super administrateur et
 * administrateur, qui voient tout le journal, y compris les événements des
 * super administrateurs (R10).
 */
class AuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, [Role::SuperAdmin, Role::Admin], true);
    }
}
