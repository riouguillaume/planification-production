{{--
    Formulaire d'un type d'opération (création et modification) : champs à
    gauche, aperçu à droite, l'un sous l'autre sous 1024 px
    (resources/css/type-editor.css).
--}}
<form method="POST" class="carte editeur-type" data-type-editor
    action="{{ $operationType ? route('settings.operation-types.update', $operationType) : route('settings.operation-types.store') }}">
    @csrf
    @if ($operationType)
        @method('PUT')
    @endif

    <div class="editeur-type__champs">
        @include('settings.operation-types.partials.fields')

        <div class="pied-formulaire">
            <a href="{{ route('settings.operation-types.index') }}" class="bouton bouton-neutre">Annuler</a>
            <button type="submit" class="bouton bouton-principal">{{ $operationType ? 'Enregistrer' : 'Créer le type' }}</button>
        </div>
    </div>

    @include('settings.operation-types.partials.preview')
</form>
