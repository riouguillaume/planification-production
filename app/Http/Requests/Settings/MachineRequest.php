<?php

namespace App\Http\Requests\Settings;

use App\Models\Machine;
use App\Rules\SingleLinePrintableText;
use App\Rules\UniqueMachineName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'une machine (E14 ter, A4, A5, A6, QA12) : nom
 * unique de 100 caractères, descriptif facultatif de 255 caractères sur une
 * seule ligne (réponse O1). Tous les rôles y ont droit (A9, G1).
 */
class MachineRequest extends FormRequest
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
        $current = $this->route('machine');

        return [
            'name' => [
                'bail', 'required', 'string', 'max:100', new SingleLinePrintableText,
                new UniqueMachineName($current instanceof Machine ? $current : null),
            ],
            'description' => ['bail', 'nullable', 'string', 'max:255', new SingleLinePrintableText],
        ];
    }

    /**
     * @return array{name: string, description: string|null}
     */
    public function machineData(): array
    {
        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
        ];
    }
}
