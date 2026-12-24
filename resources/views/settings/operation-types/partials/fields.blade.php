{{--
    Champs d'un type d'opération : nom (50 caractères, une ligne, unique) et
    couleur (E16 bis, ADR 0016), une des teintes prédéfinies ou une couleur
    personnalisée. Le champ hexadécimal est seul envoyé pour celle-ci ; le
    sélecteur et l'aperçu demandent JavaScript (resources/js/type-color.js).
--}}
@php
    $choice = old('color', $operationType?->color);
    $isCustom = is_string($choice) && App\Enums\OperationColor::tryFrom($choice) === null;
    $customValue = old('color_custom', $isCustom && $choice !== 'custom' ? $choice : '');
    $colorError = $errors->first('color');
@endphp

<x-form.field name="name" label="Nom" :value="old('name', $operationType?->name)" maxlength="50" required
    hint="50 caractères au plus. Deux types ne peuvent pas porter le même nom, même archivés (casse, accents et espaces de début et de fin ignorés)." />

<fieldset class="mb-5" data-color-field @if ($colorError) aria-describedby="color-erreur" @endif>
    <legend class="libelle">Couleur</legend>
    <p class="aide">Plusieurs types peuvent partager la même couleur. Le texte des barres passe en noir ou en blanc selon la couleur.</p>
    <div class="grid grid-cols-2 gap-x-3 sm:grid-cols-4">
        @foreach ($colors as $color)
            <label class="flex min-h-10 cursor-pointer items-center gap-2">
                <input type="radio" name="color" value="{{ $color->value }}" @checked($choice === $color->value) required
                    @if ($colorError) aria-invalid="true" @endif>
                <x-pastille-couleur :couleur="$color->value" class="size-6" />
                <span class="leading-tight">{{ $color->label() }}</span>
            </label>
        @endforeach
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <label class="flex min-h-10 cursor-pointer items-center gap-2">
            <input type="radio" name="color" value="custom" @checked($isCustom) required data-color-custom
                @if ($colorError) aria-invalid="true" @endif>
            <span>Personnalisée</span>
        </label>
        <input type="color" value="#1a5f2b" class="selecteur-couleur" aria-label="Choisir une couleur personnalisée" data-color-picker hidden>
        <input type="text" name="color_custom" value="{{ is_string($customValue) ? $customValue : '' }}" class="champ champ-hexa" maxlength="7"
            placeholder="#1A5F2B" spellcheck="false" autocomplete="off" aria-label="Code hexadécimal" data-color-hex
            @if ($colorError && $isCustom) aria-invalid="true" @endif
            aria-describedby="color-custom-aide{{ $colorError ? ' color-erreur' : '' }}">
        <span id="color-custom-aide" class="text-sm text-texte-discret">Cocher « Personnalisée », puis 6 chiffres ou lettres de A à F.</span>
    </div>
    @if ($colorError)
        <x-form.error id="color-erreur" :message="$colorError" />
    @endif
    <p class="mt-3 flex flex-wrap items-center gap-2" data-color-preview hidden>
        <span>Aperçu :</span>
        <span class="etiquette-operation couleur-type" data-color-sample></span>
    </p>
</fieldset>
