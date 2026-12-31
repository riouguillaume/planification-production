<?php

namespace App\Http\Requests\Planning;

/**
 * Modification de la catégorie et de la période d'une entrée RH (section 21,
 * LK3), avec la version affichée. La personne ne change pas.
 */
class UpdateHrEntryRequest extends VersionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [...parent::rules(), ...HrEntryRules::categoryAndPeriod($this->input('start'))];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return HrEntryRules::attributes();
    }
}
