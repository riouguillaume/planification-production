<?php

namespace App\Http\Requests\Planning;

use App\Models\ManufacturingOrder;
use App\Rules\SingleLinePrintableText;
use App\Rules\UniqueManufacturingOrderNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * Création et modification d'un OF (E1, G5, G6, QC13, C-14, C-15). Tous les
 * rôles y ont droit (G1) : l'accès est contrôlé par le middleware auth et
 * les contrôles globaux (compte actif, TOTP).
 *
 * Les espaces de début et de fin sont retirés par le middleware TrimStrings
 * avant validation : la longueur est comptée après ce retrait (C-14). Une
 * description vide devient nulle (ConvertEmptyStringsToNull), comme le client
 * et le délai, facultatifs eux aussi (003, R21).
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
            'customer' => ['bail', 'nullable', 'string', 'max:100', new SingleLinePrintableText],
            // Années 2000 à 2100 (003, R4) : écarte les fautes de frappe.
            'delivery_date' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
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
            'customer' => 'client',
            'delivery_date' => 'délai',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_date.date_format' => "Le délai n'est pas une date valide.",
            'delivery_date.after_or_equal' => 'Le délai doit être compris entre 2000 et 2100.',
            'delivery_date.before_or_equal' => 'Le délai doit être compris entre 2000 et 2100.',
        ];
    }

    /**
     * Client et délai ne sont transmis que s'ils figurent dans la requête :
     * un onglet ouvert avant l'ajout de ces champs ne doit pas les effacer.
     * Un champ vidé est présent, à null : il est bien effacé.
     *
     * @return array{number: string, description: string|null, customer?: string|null, delivery_date?: string|null}
     */
    public function manufacturingOrderData(): array
    {
        return [
            'number' => $this->validated('number'),
            'description' => $this->validated('description'),
            ...Arr::only($this->validated(), ['customer', 'delivery_date']),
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
