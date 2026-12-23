{{--
    Gabarit de l'application connectée. DESIGN_SYSTEM.md, « Structure des
    écrans » et « Menu principal » : barre de navigation anthracite
    (layouts/partials/navigation.blade.php), contenu en cartes blanches sur
    fond gris clair. Sections facultatives title-count (nombre d'éléments à
    côté du titre) et page-actions (bouton en haut à droite).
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
{{-- body-class, main-spacing et hide-page-title : sections facultatives,
     utilisées par la frise (pleine hauteur sans défilement de page, titre
     dans sa barre d'outils ; DESIGN_SYSTEM.md, LD14). --}}
<body class="@yield('body-class', 'min-h-screen') bg-fond-page font-sans text-texte antialiased">
    <a href="#contenu" class="sr-only rounded-champ bg-fond px-4 py-2 text-marque-fonce focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-10">Aller au contenu</a>

    @include('layouts.partials.navigation')

    {{-- Largeur du contenu : max-w-6xl par défaut ; une page peut l'élargir
         par la section main-width (frise de planification). --}}
    <main id="contenu" class="mx-auto @yield('main-width', 'max-w-6xl') @yield('main-spacing', 'px-4 py-8')">
        @sectionMissing('hide-page-title')
            <div class="entete-page">
                <h1 class="titre-page">@yield('title')</h1>
                {{-- Pas de @hasSection : il ignorerait un nombre d'éléments égal à 0. --}}
                @if (trim($__env->yieldContent('title-count')) !== '')
                    <p class="compteur"><span data-list-count>@yield('title-count')</span><span class="sr-only"> éléments</span></p>
                @endif
                @hasSection('page-actions')
                    <div class="entete-page__actions">@yield('page-actions')</div>
                @endif
            </div>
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
