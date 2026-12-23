{{--
    Gabarit des pages d'erreur (C11 : français). Autonome : pas de @vite ni
    de base de données, pour s'afficher même quand l'application est en
    panne. Styles dans public/css/erreurs.css (fichier statique), couleurs
    reprises de DESIGN_SYSTEM.md (fond anthracite, carte blanche).
    Aucun détail technique n'est affiché (les erreurs restent dans les journaux).
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @include('layouts.partials.favicon')
    {{-- Feuille externe (public/css/erreurs.css) : la politique de sécurité
         du contenu interdit les styles en ligne. --}}
    <link rel="stylesheet" href="{{ asset('css/erreurs.css') }}">
</head>
<body>
    <img src="{{ asset('images/damsteel-logo.png') }}" alt="Damsteel" width="1182" height="454">
    <main>
        <p class="code">Erreur @yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Retour à l'accueil</a>
    </main>
</body>
</html>
