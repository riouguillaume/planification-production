{{-- Gabarit minimal sans mise en forme : habillé au lot 8 (DESIGN_SYSTEM.md). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
</head>
<body>
    <header>
        <p>{{ auth()->user()?->fullName() }}</p>
        <nav aria-label="Navigation principale">
            <ul>
                <li><a href="{{ route('dashboard') }}">Accueil</a></li>
                @can('viewAny', App\Models\User::class)
                    <li><a href="{{ route('admin.accounts.index') }}">Comptes</a></li>
                @endcan
                @can('viewAny', App\Models\AuditLog::class)
                    <li><a href="{{ route('admin.audit-log.index') }}">Journal</a></li>
                @endcan
                <li><a href="{{ route('account.security') }}">Sécurité du compte</a></li>
            </ul>
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Se déconnecter</button>
        </form>
    </header>

    <main>
        <h1>@yield('title')</h1>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>
