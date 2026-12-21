<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * Aides de test pour la gestion des comptes (lot 6).
 */
trait ManagesAccounts
{
    /**
     * Compte enrôlé (TOTP confirmé) du rôle demandé.
     */
    protected function accountWithRole(Role $role): User
    {
        return User::factory()->withTwoFactor()->state(['role' => $role])->create();
    }

    /**
     * Connecte le compte avec une confirmation de mot de passe récente (C5).
     */
    protected function actingAsConfirmed(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->unix()]);
    }

    /**
     * Jeton contenu dans le dernier e-mail du type donné reçu par le compte
     * (Notification::fake() requis).
     *
     * @param  class-string  $notificationClass
     */
    protected function tokenSentTo(User $user, string $notificationClass): string
    {
        $token = null;

        Notification::assertSentTo($user, $notificationClass, function ($notification) use ($user, &$token) {
            $url = $notification->toMail($user)->actionUrl;
            $token = basename((string) parse_url($url, PHP_URL_PATH));

            return true;
        });

        $this->assertIsString($token);

        return $token;
    }
}
