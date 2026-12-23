{{--
    Gabarit des pages hors session applicative (connexion, double
    authentification, mot de passe, activation, installation).
    DESIGN_SYSTEM.md, « Page de connexion » : image de l'atelier avec logo et
    nom de l'application à gauche, formulaire sur fond blanc à droite ; sous
    1024 px, l'image devient un bandeau au-dessus du formulaire (styles
    accueil-* dans app.css). Largeur du formulaire ajustable par
    @section('card_width').
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @include('layouts.partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fond font-sans text-texte antialiased">
    <div class="accueil">
        <header class="accueil__visuel">
            {{-- Image d'ambiance, sans information : texte de remplacement vide. --}}
            <img src="{{ asset('images/login-atelier.jpg') }}" alt="" width="1254" height="1254" class="accueil__image">
            <img src="{{ asset('images/damsteel-logo.png') }}" alt="Damsteel" width="1182" height="454" class="accueil__logo">
            <div class="accueil__texte">
                <span class="accueil__filet" aria-hidden="true"></span>
                <p class="accueil__activite">Chaudronnerie industrielle</p>
                <p class="accueil__nom">{{ config('app.name') }}</p>
            </div>
        </header>

        {{--
            Centrage vertical par my-auto (et non align-items) : un formulaire
            plus haut que l'écran allonge la page, rien n'est coupé en haut.
        --}}
        <div class="accueil__contenu">
            <main class="mx-auto w-full lg:my-auto @yield('card_width', 'max-w-md')">
                <h1 class="mb-6 font-titre text-3xl font-semibold text-encre">@yield('title')</h1>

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
