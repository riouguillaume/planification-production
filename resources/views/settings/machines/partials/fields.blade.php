{{--
    Champs d'une machine : nom unique de 100 caractères, descriptif
    facultatif de 255 caractères sur une seule ligne (E14 ter, réponse O1).
--}}
<x-form.field name="name" label="Nom" :value="old('name', $machine?->name)" maxlength="100" required autocomplete="off"
    hint="100 caractères au plus. Deux machines ne peuvent pas porter le même nom (casse, accents et espaces de début et de fin ignorés)." />
<x-form.field name="description" label="Descriptif (facultatif)" :value="old('description', $machine?->description)" maxlength="255" autocomplete="off"
    hint="255 caractères au plus, sur une seule ligne." />
