{{--
    Menu principal (DESIGN_SYSTEM.md, « Menu principal » ; spécification 002,
    C-52 à C-54). À gauche : Accueil, Planification, Paramétrage et le
    sous-menu Administration ; à droite : le menu du compte. Sous 1024 px, les
    entrées se replient derrière le bouton « Menu ».

    Comportement (ouverture, Échap, clic à l'extérieur) : resources/js/navigation.js,
    branché sur les attributs data-nav-*. Attributs stables pour la
    mesure de la largeur : data-nav (nav), data-nav-primary (entrées de
    gauche), data-nav-toggle (bouton de repli). Sans JavaScript, tout reste déplié.

    L'affichage des entrées suit les autorisations serveur (@can) : il ne les
    remplace pas, chaque route reste protégée côté serveur.
--}}
@php
    $voitComptes = auth()->user()?->can('viewAny', App\Models\User::class) ?? false;
    $voitJournal = auth()->user()?->can('viewAny', App\Models\AuditLog::class) ?? false;
    $administrationActive = request()->routeIs('admin.accounts.*', 'admin.audit-log.*');
@endphp
<header class="bg-encre text-fond" data-nav-root>
    <div class="menu-barre mx-auto max-w-6xl px-4 py-2">
        <a href="{{ route('dashboard') }}" class="shrink-0 py-1">
            <img src="{{ asset('images/damsteel-logo.png') }}" alt="Damsteel — accueil" width="1182" height="454" class="h-8 w-auto sm:h-9">
        </a>

        <button type="button" class="nav-lien menu-bascule" data-nav-toggle aria-expanded="false" aria-controls="menu-principal">
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
            Menu
        </button>

        <div id="menu-principal" class="menu-panneau">
            <nav aria-label="Navigation principale" data-nav>
                <ul class="menu-liste" data-nav-primary>
                    <li><x-nav.lien :href="route('dashboard')" :actif="request()->routeIs('dashboard')">Accueil</x-nav.lien></li>
                    {{-- Planification : tous les rôles (spécification 002, C-39), sans @can. --}}
                    <li><x-nav.lien :href="route('planning.index')" :actif="request()->routeIs('planning.*')">Planification</x-nav.lien></li>
                    {{-- Paramétrage : tous les rôles (spécification 002, A9, G1), sans @can. --}}
                    <li><x-nav.lien :href="route('settings.operation-types.index')" :actif="request()->routeIs('settings.*')">Paramétrage</x-nav.lien></li>
                    {{-- Administration : visible si au moins une de ses pages est accessible (C-52). --}}
                    @if ($voitComptes || $voitJournal)
                        <li class="menu-entree">
                            <button type="button" class="nav-lien menu-declencheur" data-nav-disclosure aria-expanded="false" aria-controls="sous-menu-administration" @if ($administrationActive) data-actif @endif>Administration</button>
                            <ul id="sous-menu-administration" class="sous-menu">
                                @if ($voitComptes)
                                    <li><x-nav.lien :href="route('admin.accounts.index')" :actif="request()->routeIs('admin.accounts.*')">Comptes</x-nav.lien></li>
                                @endif
                                @if ($voitJournal)
                                    <li><x-nav.lien :href="route('admin.audit-log.index')" :actif="request()->routeIs('admin.audit-log.*')">Journal</x-nav.lien></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                </ul>
            </nav>

            <div class="menu-compte menu-entree">
                <button type="button" class="nav-lien menu-declencheur" data-nav-disclosure aria-expanded="false" aria-controls="sous-menu-compte" @if (request()->routeIs('account.security')) data-actif @endif>
                    <span class="sr-only">Menu du compte :</span>
                    <span class="menu-nom">{{ auth()->user()?->fullName() ?? 'Mon compte' }}</span>
                </button>
                <ul id="sous-menu-compte" class="sous-menu sous-menu-droite">
                    <li><x-nav.lien :href="route('account.security')" :actif="request()->routeIs('account.security')">Sécurité du compte</x-nav.lien></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-lien">Se déconnecter</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
