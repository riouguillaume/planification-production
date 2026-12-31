<?php

namespace App\Http\Requests\Settings;

use App\Rules\SingleLinePrintableText;
use App\Support\HexColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisie d'un nom unique et d'une couleur : type d'opération (E15, E16 bis,
 * A3, A5, A6, QA12) ou catégorie RH (LK1). Tous les rôles y ont droit (A9, G1) : l'accès est contrôlé par
 * le middleware auth et les contrôles globaux (compte actif, TOTP).
 *
 * Les espaces de début et de fin sont retirés par le middleware TrimStrings
 * avant validation : la longueur est comptée après ce retrait (QA12).
 *
 * Couleur (ADR 0016) : « color » porte une teinte prédéfinie ou « custom »,
 * auquel cas la couleur est lue dans « color_custom ».
 */
abstract class ColorLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    abstract protected function uniqueName(): ValidationRule;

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
        return [
            'name' => [
                'bail', 'required', 'string', 'max:50', new SingleLinePrintableText, $this->uniqueName(),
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
    public function colorLabelData(): array
    {
        return [
            'name' => $this->validated('name'),
            'color' => $this->validated('color'),
        ];
    }
}
