<?php

namespace App\Http\Requests\Planning;

use App\Models\ManufacturingOrder;
use App\Rules\SingleLinePrintableText;
use App\Rules\UniqueManufacturingOrderNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'un OF (E1, G5, G6, QC13, C-14, C-15). Tous les
 * rôles y ont droit (G1) : l'accès est contrôlé par le middleware auth et
 * les contrôles globaux (compte actif, TOTP).
 *
 * Les espaces de début et de fin sont retirés par le middleware TrimStrings
 * avant validation : la longueur est comptée après ce retrait (C-14). Une
 * description vide devient nulle (ConvertEmptyStringsToNull).
 *
 * La modification exige la version affichée (concurrence optimiste, G8).
 */
class ManufacturingOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $current = $this->currentOrder();

        $rules = [
            'number' => [
                'bail', 'required', 'string', 'max:50', new SingleLinePrintableText,
                new UniqueManufacturingOrderNumber($current),
            ],
            'description' => ['bail', 'nullable', 'string', 'max:255', new SingleLinePrintableText],
        ];

        if ($current !== null) {
            $rules['version'] = VersionRequest::versionRules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number' => 'numéro',
            'description' => 'description',
        ];
    }

    /**
     * @return array{number: string, description: string|null}
     */
    public function manufacturingOrderData(): array
    {
        return [
            'number' => $this->validated('number'),
            'description' => $this->validated('description'),
        ];
    }

    public function displayedVersion(): int
    {
        return (int) $this->validated('version');
    }

    private function currentOrder(): ?ManufacturingOrder
    {
        $order = $this->route('manufacturing_order');

        return $order instanceof ManufacturingOrder ? $order : null;
    }
}
