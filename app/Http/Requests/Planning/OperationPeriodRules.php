<?php

namespace App\Http\Requests\Planning;

/**
 * Bornes des demi-journées d'une opération (conception des lots D et E,
 * § 3) : même borne de sécurité que la navigation (QC3), partagée par la
 * création et la modification.
 */
final class OperationPeriodRules
{
    public const LIMIT = PlanningWindowRequest::START_LIMIT;

    /**
     * @return list<string>
     */
    public static function halfDay(int $max = self::LIMIT): array
    {
        return ['bail', 'required', 'integer', 'between:'.-self::LIMIT.','.$max];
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
