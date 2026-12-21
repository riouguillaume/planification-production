<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Envoie une notification après la réponse HTTP, ou à la fin d'une
 * commande Artisan (ADR 0006 : pas de file de travaux sur l'hébergement
 * mutualisé). Un échec d'envoi n'est pas relancé : il est signalé dans le
 * journal applicatif.
 */
class DeferredNotifier
{
    public function send(User $user, Notification $notification): void
    {
        defer(function () use ($user, $notification): void {
            try {
                $user->notify($notification);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
