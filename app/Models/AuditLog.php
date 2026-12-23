<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Entrée du journal d'audit (P10, C8). Le journal est en ajout seul :
 * aucune entrée n'est modifiée après écriture, sauf par detachAccount().
 *
 * @property int $id
 * @property AuditEvent $event
 * @property int|null $actor_id
 * @property int|null $target_user_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 */
#[Fillable(['event', 'actor_id', 'target_user_id', 'ip_address', 'user_agent', 'metadata'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory, MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Durée de conservation des entrées (C8, critère 21).
     */
    public const RETENTION_MONTHS = 12;

    /**
     * Entrées à purger, supprimées par lots par « model:prune » (tâche
     * quotidienne cron/daily.php, ADR 0006).
     *
     * @return Builder<AuditLog>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Une entrée du journal d\'audit ne peut pas être modifiée.');
        });
    }

    /**
     * Seule modification admise du journal (ADR 0015) : avant la suppression
     * d'un compte sans historique, les entrées qui le concernent (création,
     * envoi du lien...) le désignent par son numéro, au lieu d'une clé
     * étrangère qui interdirait la suppression. Rien d'autre ne change.
     */
    public static function detachAccount(User $account): void
    {
        DB::update(
            "UPDATE audit_logs SET metadata = JSON_SET(COALESCE(metadata, JSON_OBJECT()), '$.label', ?), target_user_id = NULL WHERE target_user_id = ?",
            [$account->auditLabel(), $account->getKey()],
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
