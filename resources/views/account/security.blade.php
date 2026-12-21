@extends('layouts.app')

@section('title', 'Sécurité du compte')

@section('content')
    <div class="max-w-2xl space-y-12">
        <section aria-labelledby="password-title">
            <h2 id="password-title" class="titre-section">Changer de mot de passe</h2>

            @if (session('status') === 'password-updated')
                <x-alerte type="succes" role="status">Votre mot de passe a été modifié.</x-alerte>
            @endif

            <x-form-errors bag="updatePassword" />

            <form method="POST" action="{{ route('user-password.update') }}">
                @csrf
                @method('PUT')

                <x-form.field name="current_password" type="password" label="Mot de passe actuel" bag="updatePassword" required autocomplete="current-password" />

                <x-form.field name="password" type="password" label="Nouveau mot de passe (12 caractères minimum, différent de celui de Microsoft 365)" bag="updatePassword" required minlength="12" autocomplete="new-password" />

                <x-form.field name="password_confirmation" type="password" label="Confirmation du nouveau mot de passe" bag="updatePassword" required minlength="12" autocomplete="new-password" />

                <button type="submit" class="bouton bouton-principal">Changer le mot de passe</button>
            </form>
        </section>

        <section aria-labelledby="recovery-title">
            <h2 id="recovery-title" class="titre-section">Codes de secours</h2>

            @if ($recoveryCodes)
                <x-alerte type="alerte" role="status">
                    Voici vos nouveaux codes de secours. Conservez-les en lieu sûr : ils ne seront plus affichés. Les anciens ne sont plus valables.
                </x-alerte>

                @include('partials.recovery-codes', ['codes' => $recoveryCodes])
            @endif

            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}"
                data-confirm="Générer de nouveaux codes de secours ? Les anciens ne seront plus valables.">
                @csrf
                <p class="mb-4">Chaque code de secours remplace une fois le code de votre application. En générer de nouveaux invalide les anciens.</p>
                <button type="submit" class="bouton bouton-secondaire">Générer de nouveaux codes de secours</button>
            </form>
        </section>

        <section aria-labelledby="sessions-title">
            <h2 id="sessions-title" class="titre-section">Autres sessions</h2>

            <form method="POST" action="{{ route('account.other-sessions.destroy') }}"
                data-confirm="Confirmer la fermeture de vos sessions ouvertes sur d'autres appareils ?">
                @csrf
                @method('DELETE')
                <p class="mb-4">Ferme vos sessions ouvertes sur d'autres appareils. « Rester connecté » est annulé sur tous vos appareils.</p>
                <button type="submit" class="bouton bouton-secondaire">Fermer mes autres sessions</button>
            </form>
        </section>
    </div>
@endsection
