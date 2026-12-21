<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Enums\OperationColor;
use App\Models\OperationType;
use App\Models\User;
use App\Rules\UniqueOperationTypeName;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'un type d'opération (E15, E16 bis), journalisée (E16 ter, QA13).
 */
class CreateOperationType
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, color: OperationColor}  $data
     */
    public function __invoke(array $data, User $actor): OperationType
    {
        try {
            return DB::transaction(function () use ($data, $actor): OperationType {
                $type = OperationType::create(['name' => $data['name'], 'color' => $data['color']]);

                $this->logger->record(AuditEvent::OperationTypeCreated, $actor, null, [
                    'id' => $type->id,
                    'label' => $type->name,
                ]);

                return $type;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées du même nom : l'index UNIQUE refuse
            // la seconde (docs/DATABASE.md, « Concurrence du paramétrage »).
            throw ValidationException::withMessages(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);
        }
    }
}
