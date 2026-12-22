<?php

namespace App\Http\Requests\Planning;

/**
 * Confirmation d'un import (spécification 003, R14, R15) : le même fichier,
 * envoyé de nouveau, et l'empreinte de l'aperçu confirmé.
 */
class ManufacturingOrderImportConfirmationRequest extends ManufacturingOrderImportRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'fingerprint' => ['bail', 'required', 'string', 'size:64']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'fingerprint.*' => "Affichez d'abord l'aperçu de l'import."];
    }

    public function fingerprint(): string
    {
        return $this->validated('fingerprint');
    }
}
