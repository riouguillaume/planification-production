<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ferme les sessions d'un compte (P7 bis, R7, critère 6).
 *
 * Deux opérations indissociables (docs/DATABASE.md, « Table sessions ») :
 * suppression des sessions enregistrées en base, et renouvellement du
 * jeton « Rester connecté », sans quoi le cookie de 30 jours recréerait une
 * session à la requête suivante. Le renouvellement vaut pour tous les
 * appareils du compte (Q7), y compris celui qui garde sa session lorsque
 * l'on ferme ses propres autres sessions.
 */
class CloseAccountSessions
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * Fermeture demandée (à distance par un administrateur, ou par le
     * titulaire pour ses autres sessions), journalisée (Q4, R7, D2).
     */
    public function __invoke(User $target, User $actor, ?string $keepSessionId = null): void
    {
        DB::transaction(function () use ($target, $actor, $keepSessionId): void {
            $this->terminate($target, $keepSessionId);

            $this->logger->record(AuditEvent::SessionsClosed, $actor, $target, [
                'scope' => $keepSessionId === null ? 'all' : 'others',
            ]);
        });
    }

    /**
     * Fermeture sans journalisation propre, utilisée par d'autres actions
     * (désactivation, réinitialisation du TOTP, changement et réinitialisation
     * du mot de passe, M2) qui journalisent leur événement.
     */
    public function terminate(User $target, ?string $keepSessionId = null): void
    {
        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $target->getKey())
            ->when($keepSessionId !== null, fn ($query) => $query->where('id', '!=', $keepSessionId))
            ->delete();

        $target->setRememberToken(Str::random(60));
        $target->save();
    }
}
