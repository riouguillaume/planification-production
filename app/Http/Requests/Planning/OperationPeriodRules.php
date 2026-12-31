<?php

namespace App\Http\Requests\Planning;

use App\Models\Operation;
use Closure;

/**
 * Bornes des demi-journées d'une opération (conception des lots D et E,
 * § 3) : même borne de sécurité que la navigation (QC3), partagée par la
 * création et la modification.
 */
final class OperationPeriodRules
{
    public const LIMIT = PlanningWindowRequest::START_LIMIT;

    public const END_BEFORE_START_MESSAGE = 'La fin doit être postérieure au début.';

    /**
     * @return list<string>
     */
    public static function halfDay(int $max = self::LIMIT): array
    {
        return ['bail', 'required', 'integer', 'between:'.-self::LIMIT.','.$max];
    }

    /**
     * Fin postérieure au début et durée maximale (G7), contrôlées seulement
     * si le début est lui-même un entier (sinon son erreur suffit).
     */
    public static function endAfterStart(mixed $start, string $tooLongMessage): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($start, $tooLongMessage): void {
            if (filter_var($start, FILTER_VALIDATE_INT) === false) {
                return;
            }

            $duration = (int) $value - (int) $start;

            if ($duration <= 0) {
                $fail(self::END_BEFORE_START_MESSAGE);
            } elseif ($duration > Operation::MAX_HALF_DAYS) {
                $fail($tooLongMessage);
            }
        };
    }

    /**
     * Libellés français des champs (le libellé global de « start » est
     * celui de la fenêtre de la frise).
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'manufacturing_order_id' => 'OF',
            'operation_type_id' => "type d'opération",
            'start' => 'début',
            'end' => 'fin',
            'version' => 'version',
        ];
    }
}
