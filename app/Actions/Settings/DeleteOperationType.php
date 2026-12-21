<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\OperationType;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Suppression d'un type d'opération (E15, A3, A-10).
 *
 * Au lot A, aucune opération n'existe : tout type est « jamais utilisé » et
 * sa suppression est toujours réelle (QA4). L'archivage d'un type utilisé
 * (E16, A-12) sera ajouté ici au lot D.
 */
class DeleteOperationType
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(OperationType $operationType, User $actor): void
    {
        DB::transaction(function () use ($operationType, $actor): void {
            $type = OperationType::query()->lockForUpdate()->find($operationType->getKey())
                ?? throw new SettingsItemMissing('settings.operation-types.index');

            $type->delete();

            $this->logger->record(AuditEvent::OperationTypeDeleted, $actor, null, [
                'id' => $type->id,
                'label' => $type->name,
            ]);
        });
    }
}
