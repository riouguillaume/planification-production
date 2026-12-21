{{--
    Gabarit de l'application connectée. DESIGN_SYSTEM.md, « Structure des
    écrans » : barre de navigation sur fond encre, logo à gauche, entrée
    active soulignée en marque ; contenu sur fond blanc.
    L'affichage des entrées suit les autorisations serveur (@can) : il ne les
    remplace pas, chaque route reste protégée côté serveur.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fond font-sans text-texte antialiased">
    <a href="#contenu" class="sr-only bg-fond px-4 py-2 text-marque-fonce focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-10">Aller au contenu</a>

    <header class="bg-encre text-fond">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-1 px-4 py-2">
            <a href="{{ route('dashboard') }}" class="shrink-0 py-1">
                <img src="{{ asset('images/damsteel-logo.png') }}" alt="Damsteel — accueil" width="1182" height="454" class="h-8 w-auto sm:h-9">
            </a>

            <nav aria-label="Navigation principale" class="order-last -mx-4 w-[calc(100%+2rem)] overflow-x-auto px-1 md:order-none md:mx-0 md:w-auto md:flex-1 md:px-0">
                <ul class="flex">
                    <li><x-nav.lien :href="route('dashboard')" :actif="request()->routeIs('dashboard')">Accueil</x-nav.lien></li>
                    {{-- Planification : tous les rôles (spécification 002, C-39), sans @can. --}}
                    <li><x-nav.lien :href="route('planning.index')" :actif="request()->routeIs('planning.*')">Planification</x-nav.lien></li>
                    {{-- Paramétrage : tous les rôles (spécification 002, A9, G1), sans @can. --}}
                    <li><x-nav.lien :href="route('settings.operation-types.index')" :actif="request()->routeIs('settings.*')">Paramétrage</x-nav.lien></li>
                    @can('viewAny', App\Models\User::class)
                        <li><x-nav.lien :href="route('admin.accounts.index')" :actif="request()->routeIs('admin.accounts.*')">Comptes</x-nav.lien></li>
                    @endcan
                    @can('viewAny', App\Models\AuditLog::class)
                        <li><x-nav.lien :href="route('admin.audit-log.index')" :actif="request()->routeIs('admin.audit-log.*')">Journal</x-nav.lien></li>
                    @endcan
                    <li><x-nav.lien :href="route('account.security')" :actif="request()->routeIs('account.security')">Sécurité du compte</x-nav.lien></li>
                </ul>
            </nav>

            <div class="ml-auto flex items-center gap-3 md:ml-0">
                <p class="hidden text-sm sm:block">{{ auth()->user()?->fullName() }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-lien">Se déconnecter</button>
                </form>
            </div>
        </div>
    </header>

    {{-- Largeur du contenu : max-w-6xl par défaut ; une page peut l'élargir
         par la section main-width (frise de planification). --}}
    <main id="contenu" class="mx-auto @yield('main-width', 'max-w-6xl') px-4 py-8">
        <h1 class="titre-page">@yield('title')</h1>

        {{-- Les codes de statut de Fortify (password-updated...) sont traduits par lang/fr.json. --}}
        @if (session('status'))
            <x-alerte type="succes" role="status">{{ __(session('status')) }}</x-alerte>
        @endif

        {{-- Refus sans formulaire en cause (élément supprimé entre-temps, QA9). --}}
        @if (session('error'))
            <x-alerte type="erreur" role="alert">{{ session('error') }}</x-alerte>
        @endif

        <x-form-errors />

        @yield('content')
    </main>
</body>
</html>
