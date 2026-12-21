{{--
    Sous-navigation du paramétrage (réponse O5) : une page par élément.
    Ouverte à tous les rôles (A9, G1).
--}}
<nav aria-label="Paramétrage" class="-mt-2 mb-8 overflow-x-auto border-b border-bordure">
    <ul class="flex">
        <li><a href="{{ route('settings.operation-types.index') }}" class="onglet" @if (request()->routeIs('settings.operation-types.*')) aria-current="page" @endif>Types d'opérations</a></li>
    </ul>
</nav>
