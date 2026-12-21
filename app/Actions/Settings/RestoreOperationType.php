<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\OperationType;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Rétablissement d'un type d'opération archivé (A3, A-11) : il redevient
 * actif, quelle que soit sa couleur (QA1 et QA2 sans objet).
 *
 * Un type déjà actif (rétabli entre-temps par un autre utilisateur) est
 * laissé tel quel, sans entrée de journal (réponse O2).
 */
class RestoreOperationType
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(OperationType $operationType, User $actor): void
    {
        DB::transaction(function () use ($operationType, $actor): void {
            $type = OperationType::query()->lockForUpdate()->find($operationType->getKey())
                ?? throw new SettingsItemMissing('settings.operation-types.index');

            if (! $type->isArchived()) {
                return;
            }

            $type->forceFill(['archived_at' => null])->save();

            $this->logger->record(AuditEvent::OperationTypeRestored, $actor, null, [
                'id' => $type->id,
                'label' => $type->name,
            ]);
        });
    }
}
