{{--
    Sous-navigation du paramétrage (réponse O5) : une page par élément.
    Ouverte à tous les rôles (A9, G1).
--}}
<nav aria-label="Paramétrage" class="mb-6 overflow-x-auto border-b border-bordure">
    <ul class="flex">
        <li><a href="{{ route('settings.operation-types.index') }}" class="onglet" @if (request()->routeIs('settings.operation-types.*')) aria-current="page" @endif><x-icone nom="type" />Types d'opérations</a></li>
        <li><a href="{{ route('settings.people.index') }}" class="onglet" @if (request()->routeIs('settings.people.*')) aria-current="page" @endif><x-icone nom="personne" />Personnes</a></li>
        <li><a href="{{ route('settings.hr-categories.index') }}" class="onglet" @if (request()->routeIs('settings.hr-categories.*')) aria-current="page" @endif><x-icone nom="absence" />Catégories RH</a></li>
        <li><a href="{{ route('settings.machines.index') }}" class="onglet" @if (request()->routeIs('settings.machines.*')) aria-current="page" @endif><x-icone nom="machine" />Machines</a></li>
    </ul>
</nav>
