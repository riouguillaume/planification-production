<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Suppression d'un type d'opération (E15, E16, A3, A-10 ; C-42).
 *
 * - Type référencé par au moins une opération, quel que soit l'état de son
 *   OF (QA4) : il est archivé au lieu d'être supprimé (E16, A-12, avancé au
 *   lot C par QC30), journalisé « Type d'opération archivé ». Un type
 *   utilisé déjà archivé est laissé tel quel, sans journal (QA5 : pas de
 *   suppression définitive tant qu'il est utilisé).
 * - Type jamais utilisé, actif ou archivé : suppression réelle (A-10).
 *
 * Le contrôle se fait sous verrou du type. Filet : la clé étrangère
 * operations.operation_type_id (ON DELETE RESTRICT) refuse la suppression
 * d'un type référencé ; ce refus se traduit aussi en archivage.
 */
class DeleteOperationType
{
    /**
     * Code d'erreur MySQL d'une ligne parente encore référencée.
     */
    private const MYSQL_ROW_IS_REFERENCED = 1451;

    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return bool vrai si le type a été archivé (utilisé), faux s'il a été
     *              réellement supprimé
     */
    public function __invoke(OperationType $operationType, User $actor): bool
    {
        return DB::transaction(function () use ($operationType, $actor): bool {
            $type = OperationType::query()->lockForUpdate()->find($operationType->getKey())
                ?? throw new SettingsItemMissing('settings.operation-types.index');

            if (Operation::query()->where('operation_type_id', $type->id)->exists()) {
                $this->archive($type, $actor);

                return true;
            }

            try {
                $type->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[1] ?? null) !== self::MYSQL_ROW_IS_REFERENCED) {
                    throw $exception;
                }

                $this->archive($type, $actor);

                return true;
            }

            $this->logger->record(AuditEvent::OperationTypeDeleted, $actor, null, [
                'id' => $type->id,
                'label' => $type->name,
            ]);

            return false;
        });
    }

    private function archive(OperationType $type, User $actor): void
    {
        if ($type->isArchived()) {
            return;
        }

        $type->forceFill(['archived_at' => now()])->save();

        $this->logger->record(AuditEvent::OperationTypeArchived, $actor, null, [
            'id' => $type->id,
            'label' => $type->name,
        ]);
    }
}
