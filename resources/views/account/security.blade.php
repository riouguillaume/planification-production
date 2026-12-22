@extends('layouts.app')

@section('title', 'Sécurité du compte')

@section('content')
    {{-- Deux colonnes à partir de 1280 px (mot de passe à gauche, sur toute la hauteur) ; une seule sur tablette et téléphone. --}}
    <div class="grid max-w-2xl gap-6 xl:max-w-none xl:grid-cols-2">
        <section aria-labelledby="password-title" class="carte">
            <div class="carte-entete">
                <span class="carte-entete__icone"><x-icone nom="cadenas" /></span>
                <h2 id="password-title" class="titre-section">Changer de mot de passe</h2>
            </div>

            <x-form-errors bag="updatePassword" />

            <form method="POST" action="{{ route('user-password.update') }}">
                @csrf
                @method('PUT')

                <x-form.field name="current_password" type="password" label="Mot de passe actuel" reveal="Afficher le mot de passe actuel" bag="updatePassword" required autocomplete="current-password" />

                <x-form.field name="password" type="password" label="Nouveau mot de passe" hint="12 caractères minimum. Choisissez un mot de passe différent de celui de Microsoft 365." reveal="Afficher le nouveau mot de passe" bag="updatePassword" required minlength="12" autocomplete="new-password" />

                <x-form.field name="password_confirmation" type="password" label="Confirmation du nouveau mot de passe" reveal="Afficher la confirmation du mot de passe" bag="updatePassword" required minlength="12" autocomplete="new-password" />

                <button type="submit" class="bouton bouton-principal">Modifier le mot de passe</button>
            </form>
        </section>

        <div class="space-y-6">
            <section aria-labelledby="recovery-title" class="carte">
                <div class="carte-entete">
                    <span class="carte-entete__icone"><x-icone nom="cle" /></span>
                    <h2 id="recovery-title" class="titre-section">Codes de secours</h2>
                </div>

                @if ($recoveryCodes)
                    <x-alerte type="alerte" role="status">
                        Voici vos nouveaux codes de secours. Conservez-les en lieu sûr : ils ne seront plus affichés. Les anciens ne sont plus valables.
                    </x-alerte>

                    @include('partials.recovery-codes', ['codes' => $recoveryCodes])
                @endif

                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}"
                    data-confirm="Générer de nouveaux codes de secours ? Les anciens ne seront plus valables.">
                    @csrf
                    <p class="mb-3">Chaque code de secours remplace une fois le code de votre application.</p>
                    <p class="mb-5 flex gap-2 font-semibold text-alerte">
                        <x-icone nom="alerte" class="mt-0.5" />
                        Les nouveaux codes invalident les anciens.
                    </p>
                    <button type="submit" class="bouton bouton-secondaire">Générer de nouveaux codes</button>
                </form>
            </section>

            <section aria-labelledby="sessions-title" class="carte">
                <div class="carte-entete">
                    <span class="carte-entete__icone"><x-icone nom="ordinateur" /></span>
                    <h2 id="sessions-title" class="titre-section">Autres sessions</h2>
                </div>

                <form method="POST" action="{{ route('account.other-sessions.destroy') }}"
                    data-confirm="Confirmer la fermeture de vos sessions ouvertes sur d'autres appareils ?">
                    @csrf
                    @method('DELETE')
                    <p class="mb-5">Ferme vos sessions ouvertes sur d'autres appareils. « Rester connecté » est annulé sur tous vos appareils.</p>
                    <button type="submit" class="bouton bouton-destructif">Fermer les autres sessions</button>
                </form>
            </section>
        </div>
    </div>
@endsection
