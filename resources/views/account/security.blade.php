@extends('layouts.app')

@section('title', 'Sécurité du compte')

@section('content')
    <section aria-labelledby="password-title">
        <h2 id="password-title">Changer de mot de passe</h2>

        @if (session('status') === 'password-updated')
            <p role="status">Votre mot de passe a été modifié.</p>
        @endif

        @if ($errors->updatePassword->any())
            <ul role="alert">
                @foreach ($errors->updatePassword->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('user-password.update') }}">
            @csrf
            @method('PUT')

            <p>
                <label for="current_password">Mot de passe actuel</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
            </p>

            <p>
                <label for="password">Nouveau mot de passe (12 caractères minimum, différent de celui de Microsoft 365)</label>
                <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
            </p>

            <p>
                <label for="password_confirmation">Confirmation du nouveau mot de passe</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
            </p>

            <button type="submit">Changer le mot de passe</button>
        </form>
    </section>

    <section aria-labelledby="recovery-title">
        <h2 id="recovery-title">Codes de secours</h2>

        @if ($recoveryCodes)
            <p role="status">Voici vos nouveaux codes de secours. Conservez-les en lieu sûr : ils ne seront plus affichés. Les anciens ne sont plus valables.</p>
            <ul>
                @foreach ($recoveryCodes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
            @csrf
            <p>Chaque code de secours remplace une fois le code de votre application. En générer de nouveaux invalide les anciens.</p>
            <button type="submit">Générer de nouveaux codes de secours</button>
        </form>
    </section>

    <section aria-labelledby="sessions-title">
        <h2 id="sessions-title">Autres sessions</h2>

        <form method="POST" action="{{ route('account.other-sessions.destroy') }}">
            @csrf
            @method('DELETE')
            <p>Ferme vos sessions ouvertes sur d'autres appareils. « Rester connecté » est annulé sur tous vos appareils.</p>
            <button type="submit">Fermer mes autres sessions</button>
        </form>
    </section>
@endsection
