{{--
    Formulaire d'un élément nommé et coloré, type d'opération ou catégorie RH
    (création et modification). $item (nul à la création), $routes (préfixe des
    routes), $placeholder, $nameHint, $colorHint, $createLabel, $sample (nom
    d'exemple de l'aperçu), $notice facultatif. Champs à gauche, aperçu à droite, l'un sous l'autre
    sous 1024 px
    (resources/css/type-editor.css).
--}}
<form method="POST" class="carte editeur-type" data-type-editor
    action="{{ $item ? route($routes.'.update', $item) : route($routes.'.store') }}">
    @csrf
    @if ($item)
        @method('PUT')
    @endif

    <div class="editeur-type__champs">
        @isset($notice)
            <x-alerte type="info">{{ $notice }}</x-alerte>
        @endisset

        @include('settings.color-labels.fields')

        <div class="pied-formulaire">
            <a href="{{ route($routes.'.index') }}" class="bouton bouton-neutre">Annuler</a>
            <button type="submit" class="bouton bouton-principal">{{ $item ? 'Enregistrer' : $createLabel }}</button>
        </div>
    </div>

    @include('settings.color-labels.preview')
</form>
