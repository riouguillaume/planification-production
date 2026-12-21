<p>
    <label for="last_name">Nom</label>
    <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $account?->last_name) }}" required maxlength="100" autocomplete="off">
</p>

<p>
    <label for="first_name">Prénom</label>
    <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $account?->first_name) }}" required maxlength="100" autocomplete="off">
</p>

<p>
    <label for="email">Adresse e-mail Microsoft 365</label>
    <input id="email" type="email" name="email" value="{{ old('email', $account?->email) }}" required maxlength="255" autocomplete="off">
</p>
