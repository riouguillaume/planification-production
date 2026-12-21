{{--
    Gabarit des pages d'erreur (C11 : français). Autonome : pas de @vite ni
    de base de données, pour s'afficher même quand l'application est en
    panne. Couleurs reprises de DESIGN_SYSTEM.md (fond encre, carte blanche).
    Aucun détail technique n'est affiché (les erreurs restent dans les journaux).
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2.5rem 1rem; background: #111111; color: #333333; font-family: Montserrat, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.5; }
        img { width: 12rem; height: auto; margin-bottom: 2rem; }
        main { width: 100%; max-width: 28rem; background: #ffffff; border-radius: 2px; padding: 2rem; }
        .code { margin: 0; color: #6b7280; font-size: .875rem; font-weight: 600; letter-spacing: .05em; }
        h1 { margin: .25rem 0 1rem; color: #111111; font-size: 1.5rem; }
        p { margin: 0 0 1.5rem; }
        a { color: #c55305; font-weight: 600; }
        a:hover { color: #a94704; }
        a:focus-visible { outline: 2px solid #ec6608; outline-offset: 2px; }
    </style>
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
