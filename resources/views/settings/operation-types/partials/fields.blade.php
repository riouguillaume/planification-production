{{--
    Champs d'un type d'opération : nom (50 caractères, une ligne, unique) et
    couleur de la palette fermée (E16 bis), choisie par boutons radio dont
    chaque libellé montre la couleur et son nom.
--}}
@php
    $selectedColor = old('color', $operationType?->color->value);
    $colorError = $errors->first('color');
@endphp

<x-form.field name="name" label="Nom" :value="old('name', $operationType?->name)" maxlength="50" required
    hint="50 caractères au plus. Deux types ne peuvent pas porter le même nom, même archivés (casse, accents et espaces de début et de fin ignorés)." />

<fieldset class="mb-5" @if ($colorError) aria-describedby="color-erreur" @endif>
    <legend class="libelle">Couleur</legend>
    <p class="aide">Plusieurs types peuvent partager la même couleur.</p>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        @foreach ($colors as $color)
            <label class="flex min-h-10 cursor-pointer items-center gap-2">
                <input type="radio" name="color" value="{{ $color->value }}" @checked($selectedColor === $color->value) required
                    @if ($colorError) aria-invalid="true" @endif>
                <span class="etiquette-operation {{ $color->cssClass() }}">{{ $color->label() }}</span>
            </label>
        @endforeach
    </div>
    @if ($colorError)
        <x-form.error id="color-erreur" :message="$colorError" />
    @endif
</fieldset>
