{{-- Champs d'une personne : nom et prénom obligatoires, 100 caractères chacun (E14 ter, QA11). --}}
<x-form.field name="last_name" label="Nom" :value="old('last_name', $person?->last_name)" maxlength="100" required autocomplete="off" />
<x-form.field name="first_name" label="Prénom" :value="old('first_name', $person?->first_name)" maxlength="100" required autocomplete="off" />
