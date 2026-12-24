{{--
    Champs d'un type d'opération : nom (50 caractères, une ligne, unique) et
    couleur (E16 bis, ADR 0016), une des teintes prédéfinies ou une couleur
    personnalisée. Le champ hexadécimal est seul envoyé pour celle-ci ; le
    sélecteur et l'aperçu demandent JavaScript (resources/js/type-color.js).
    Une tuile est un bouton radio natif, transparent, qui couvre la tuile :
    clavier, lecteurs d'écran et envoi sans JavaScript restent ceux du navigateur.
--}}
@php
    $choice = old('color', $operationType?->color);
    $isCustom = is_string($choice) && App\Enums\OperationColor::tryFrom($choice) === null;
    $customValue = old('color_custom', $isCustom && $choice !== 'custom' ? $choice : '');
    $colorError = $errors->first('color');
@endphp

<x-form.field name="name" label="Nom" :value="old('name', $operationType?->name)" maxlength="50" required compteur autocomplete="off"
    placeholder="Soudure, Pliage, Contrôle…"
    hint="50 caractères au plus. Nom unique, même parmi les types archivés (casse, accents et espaces de début et de fin ignorés)." />

<fieldset data-color-field @if ($colorError) aria-describedby="color-erreur" @endif>
    <legend class="libelle">Couleur</legend>
    <p class="aide">Plusieurs types peuvent partager la même couleur. Le texte des barres passe en noir ou en blanc selon la couleur.</p>
    <div class="tuiles-couleur">
        @foreach ($colors as $color)
            <label class="tuile">
                <input type="radio" name="color" value="{{ $color->value }}" @checked($choice === $color->value) required class="tuile__radio"
                    data-color-label="{{ $color->label() }}" @if ($colorError) aria-invalid="true" @endif>
                <x-pastille-couleur :couleur="$color->value" class="tuile__pastille"><x-icone nom="coche" class="tuile__coche" /></x-pastille-couleur>
                <span class="tuile__texte">{{ $color->label() }}</span>
            </label>
        @endforeach
    </div>
    <div class="tuile tuile--personnalisee">
        <label class="tuile__zone">
            <input type="radio" name="color" value="custom" class="tuile__radio" @checked($isCustom) required data-color-custom
                @if ($colorError) aria-invalid="true" @endif>
            <span class="tuile__pastille tuile__pastille--neutre"><x-icone nom="palette" class="tuile__symbole" /><x-icone nom="coche" class="tuile__coche" /></span>
            <span class="tuile__texte">Personnalisée</span>
        </label>
        <input type="color" value="#1a5f2b" class="selecteur-couleur" aria-label="Choisir une couleur personnalisée" data-color-picker hidden>
        <input type="text" name="color_custom" value="{{ is_string($customValue) ? $customValue : '' }}" class="champ champ-hexa" maxlength="7"
            placeholder="#1A5F2B" spellcheck="false" autocomplete="off" aria-label="Code hexadécimal" data-color-hex
            @if ($colorError && $isCustom) aria-invalid="true" @endif
            aria-describedby="color-custom-aide{{ $colorError ? ' color-erreur' : '' }}">
        <span id="color-custom-aide" class="tuile__aide">Cocher « Personnalisée », puis 6 chiffres ou lettres de A à F.</span>
    </div>
    @if ($colorError)
        <x-form.error id="color-erreur" :message="$colorError" />
    @endif
</fieldset>
