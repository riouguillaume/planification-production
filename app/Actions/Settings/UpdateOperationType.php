<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Enums\OperationColor;
use App\Exceptions\SettingsItemMissing;
use App\Models\OperationType;
use App\Models\User;
use App\Rules\UniqueOperationTypeName;
use App\Services\AuditLogger;
use App\Services\ChangedValues;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification du nom et de la couleur d'un type d'opération, actif ou
 * archivé (E15, QA5).
 *
 * Le dernier enregistrement l'emporte (A8, G8) : pas de contrôle de
 * version. La relecture sous verrou rend exactes les anciennes valeurs
 * journalisées ; un type supprimé entre-temps est signalé (QA9). Un
 * enregistrement sans changement n'est pas journalisé (réponse O3).
 */
class UpdateOperationType
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, color: OperationColor}  $data
     */
    public function __invoke(OperationType $operationType, array $data, User $actor): OperationType
    {
        try {
            return DB::transaction(function () use ($operationType, $data, $actor): OperationType {
                $type = OperationType::query()->lockForUpdate()->find($operationType->getKey())
                    ?? throw new SettingsItemMissing('settings.operation-types.index');

                $type->fill(['name' => $data['name'], 'color' => $data['color']]);

                if (! $type->isDirty()) {
                    return $type;
                }

                $changes = ChangedValues::of($type);
                $type->save();

                $this->logger->record(AuditEvent::OperationTypeUpdated, $actor, null, [
                    'id' => $type->id,
                    'label' => $type->name,
                    ...$changes,
                ]);

                return $type;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);
        }
    }
}
