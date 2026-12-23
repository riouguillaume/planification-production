{{--
    Actions d'une ligne du paramétrage : crayon (modifier) et corbeille
    (supprimer, toujours confirmée : QA8). $element complète le libellé
    accessible (« Modifier la machine Tour ») ; il est aussi en info-bulle.
    $editUrl nul : pas de crayon.
--}}
@if ($editUrl)
<a href="{{ $editUrl }}" class="bouton bouton-secondaire bouton-icone" title="Modifier {{ $element }}"><x-icone nom="crayon" /><span class="sr-only">Modifier {{ $element }}</span></a>
@endif
<form method="POST" action="{{ $destroyUrl }}" data-confirm="{{ $confirm }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="bouton bouton-corbeille bouton-icone" title="Supprimer {{ $element }}"><x-icone nom="corbeille" /><span class="sr-only">Supprimer {{ $element }}</span></button>
</form>
