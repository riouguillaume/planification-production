<x-form.field name="last_name" label="Nom" :value="old('last_name', $account?->last_name)" required maxlength="100" autocomplete="off" />

<x-form.field name="first_name" label="Prénom" :value="old('first_name', $account?->first_name)" required maxlength="100" autocomplete="off" />

<x-form.field name="email" type="email" label="Adresse e-mail Microsoft 365" :value="old('email', $account?->email)" required maxlength="255" autocomplete="off" />
