<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_roles_are_the_three_roles_of_the_specification(): void
    {
        $this->assertSame(
            ['super_admin', 'admin', 'user'],
            array_map(fn (Role $role) => $role->value, Role::cases()),
        );
    }

    public function test_each_role_has_a_french_label(): void
    {
        $this->assertSame('Super administrateur', Role::SuperAdmin->label());
        $this->assertSame('Administrateur', Role::Admin->label());
        $this->assertSame('Utilisateur', Role::User->label());
    }
}
