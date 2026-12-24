<?php

namespace App\Http\Requests\Settings;

use App\Models\OperationType;
use App\Rules\SingleLinePrintableText;
use App\Rules\UniqueOperationTypeName;
use App\Support\HexColor;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'un type d'opération (E15, E16 bis, A3, A5,
 * A6, QA12). Tous les rôles y ont droit (A9, G1) : l'accès est contrôlé par
 * le middleware auth et les contrôles globaux (compte actif, TOTP).
 *
 * Les espaces de début et de fin sont retirés par le middleware TrimStrings
 * avant validation : la longueur est comptée après ce retrait (QA12).
 *
 * Couleur (ADR 0016) : « color » porte une teinte prédéfinie ou « custom »,
 * auquel cas la couleur est lue dans « color_custom ».
 */
class OperationTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $color = $this->input('color') === 'custom' ? $this->input('color_custom') : $this->input('color');

        $this->merge(['color' => is_string($color) ? HexColor::normalize($color) : $color]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $current = $this->route('operation_type');

        return [
            'name' => [
                'bail', 'required', 'string', 'max:50', new SingleLinePrintableText,
                new UniqueOperationTypeName($current instanceof OperationType ? $current : null),
            ],
            'color' => ['bail', 'required', 'string', 'regex:'.HexColor::PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['color.regex' => 'La couleur doit être un code hexadécimal à 6 chiffres, par exemple #1A5F2B.'];
    }

    /**
     * @return array{name: string, color: string}
     */
    public function operationTypeData(): array
    {
        return [
            'name' => $this->validated('name'),
            'color' => $this->validated('color'),
        ];
    }
}
