{{--
    Gabarit des pages hors session applicative (connexion, double
    authentification, mot de passe, activation, installation).
    DESIGN_SYSTEM.md, « Page de connexion » : fond encre, logo au-dessus,
    mention « Planification de production » sous le logo, carte blanche
    centrée verticalement. Largeur de carte ajustable par @section('card_width').
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-encre font-sans text-texte antialiased">
    {{--
        Bloc logo + carte centré verticalement. Le centrage passe par my-auto
        (et non justify-center) : si la carte dépasse la hauteur de l'écran,
        le conteneur s'allonge et rien n'est coupé en haut.
    --}}
    <div class="flex min-h-screen flex-col items-center px-4 py-10 sm:py-16">
        <div class="my-auto flex w-full flex-col items-center">
            <header class="mb-8 flex flex-col items-center gap-3">
                <img src="{{ asset('images/damsteel-logo.png') }}" alt="Damsteel" width="1182" height="454" class="h-auto w-48 sm:w-56">
                <p class="font-titre text-sm font-medium tracking-wide text-fond uppercase">{{ config('app.name') }}</p>
            </header>

                <main class="w-full @yield('card_width', 'max-w-md') rounded-xs bg-fond p-6 sm:p-8">
                <h1 class="titre-page">@yield('title')</h1>

                {{-- Les codes de statut de Fortify (password-updated...) sont traduits par lang/fr.json. --}}
                @if (session('status'))
                    <x-alerte type="succes" role="status">{{ __(session('status')) }}</x-alerte>
                @endif

                <x-form-errors />

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
