<?php

namespace App\Http\Requests\Planning;

use App\Models\Operation;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Modification de la période d'une opération : étirement, déplacement ou
 * saisie dans la fenêtre « Opération » (E4, E10, LD3 à LD5 ; conception des
 * lots D et E, § 3). Tous les rôles y ont droit (G1, D-17).
 *
 * - end > start : une opération dure au moins une demi-journée (D-4, D-7) ;
 * - end - start <= 730 demi-journées (G7, LD3) ;
 * - version affichée exigée (concurrence optimiste, LD8).
 */
class UpdateOperationRequest extends FormRequest
{
    public const END_BEFORE_START_MESSAGE = 'La fin doit être postérieure au début.';

    public const TOO_LONG_MESSAGE = "Une opération ne peut pas durer plus d'un an (730 demi-journées).";

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'start' => OperationPeriodRules::halfDay(),
            'end' => [...OperationPeriodRules::halfDay(), $this->periodRule()],
            'version' => VersionRequest::versionRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return OperationPeriodRules::attributes();
    }

    public function start(): int
    {
        return (int) $this->validated('start');
    }

    public function end(): int
    {
        return (int) $this->validated('end');
    }

    public function displayedVersion(): int
    {
        return (int) $this->validated('version');
    }

    /**
     * Fin postérieure au début et durée maximale, contrôlées seulement si
     * le début est lui-même un entier (sinon son erreur suffit).
     */
    private function periodRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $start = $this->input('start');

            if (filter_var($start, FILTER_VALIDATE_INT) === false) {
                return;
            }

            $duration = (int) $value - (int) $start;

            if ($duration <= 0) {
                $fail(self::END_BEFORE_START_MESSAGE);
            } elseif ($duration > Operation::MAX_HALF_DAYS) {
                $fail(self::TOO_LONG_MESSAGE);
            }
        };
    }
}
