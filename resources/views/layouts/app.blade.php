{{--
    Gabarit de l'application connectée. DESIGN_SYSTEM.md, « Structure des
    écrans » et « Menu principal » : barre de navigation sur fond encre
    (layouts/partials/navigation.blade.php), contenu sur fond blanc.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- body-class, main-spacing et hide-page-title : sections facultatives,
     utilisées par la frise (pleine hauteur sans défilement de page, titre
     dans sa barre d'outils ; DESIGN_SYSTEM.md, LD14). --}}
<body class="min-h-screen bg-fond font-sans text-texte antialiased @yield('body-class')">
    <a href="#contenu" class="sr-only bg-fond px-4 py-2 text-marque-fonce focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-10">Aller au contenu</a>

    @include('layouts.partials.navigation')

    {{-- Largeur du contenu : max-w-6xl par défaut ; une page peut l'élargir
         par la section main-width (frise de planification). --}}
    <main id="contenu" class="mx-auto @yield('main-width', 'max-w-6xl') @yield('main-spacing', 'px-4 py-8')">
        @sectionMissing('hide-page-title')
            <h1 class="titre-page">@yield('title')</h1>
        @endif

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
