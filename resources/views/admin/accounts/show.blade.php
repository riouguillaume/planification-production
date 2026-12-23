@extends('layouts.app')

@section('title', $account->fullName())

@section('content')
    <dl class="carte mb-8 grid max-w-4xl grid-cols-1 gap-x-8 gap-y-1 sm:grid-cols-[12rem_1fr] sm:gap-y-3">
        <dt class="font-semibold text-encre">Nom</dt>
        <dd class="mb-2 sm:mb-0">{{ $account->last_name }}</dd>
        <dt class="font-semibold text-encre">Prénom</dt>
        <dd class="mb-2 sm:mb-0">{{ $account->first_name }}</dd>
        <dt class="font-semibold text-encre">Adresse e-mail</dt>
        <dd class="mb-2 break-all sm:mb-0">{{ $account->email }}</dd>
        <dt class="font-semibold text-encre">Rôle</dt>
        <dd class="mb-2 sm:mb-0">{{ $account->role->label() }}</dd>
        <dt class="font-semibold text-encre">État</dt>
        <dd class="mb-2 sm:mb-0">@include('admin.accounts.partials.state', ['account' => $account])</dd>
        @if ($account->deactivated_at)
            <dt class="font-semibold text-encre">Désactivé le</dt>
            <dd>{{ $account->deactivated_at->timezone(config('app.display_timezone'))->format('d/m/Y à H:i') }}</dd>
        @endif
    </dl>

    <section aria-labelledby="actions-title" class="carte max-w-4xl">
        <h2 id="actions-title" class="titre-section">Actions</h2>

        <div class="grid gap-4 md:grid-cols-2">
            @can('update', $account)
                <div class="bloc">
                    <p><a href="{{ route('admin.accounts.edit', $account) }}" class="bouton bouton-secondaire">Modifier le nom, le prénom ou l'adresse e-mail</a></p>
                </div>
            @endcan

            @can('changeRole', $account)
                <form method="POST" action="{{ route('admin.accounts.role.update', $account) }}" class="bloc">
                    @csrf
                    @method('PUT')
                    <x-form.select name="role" label="Rôle" required>
                        @foreach (App\Enums\Role::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $account->role->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </x-form.select>
                    <button type="submit" class="bouton bouton-secondaire">Changer le rôle</button>
                </form>
            @endcan

            @if (! $account->isActivated() && $account->isActive())
                @can('resendActivation', $account)
                    <form method="POST" action="{{ route('admin.accounts.activation-link.store', $account) }}" class="bloc">
                        @csrf
                        <button type="submit" class="bouton bouton-secondaire">Renvoyer le lien d'activation</button>
                    </form>
                @endcan
            @endif

            @if ($account->isActivated() && $account->isActive())
                @can('closeSessions', $account)
                    <form method="POST" action="{{ route('admin.accounts.sessions.destroy', $account) }}" class="bloc"
                        data-confirm="Confirmer la fermeture des sessions de ce compte ?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bouton bouton-secondaire">Fermer les sessions du compte</button>
                    </form>
                @endcan

                @can('resetTwoFactor', $account)
                    <form method="POST" action="{{ route('admin.accounts.two-factor.reset', $account) }}" class="bloc"
                        data-confirm="Confirmer la réinitialisation de la double authentification de ce compte ? Son mot de passe sera aussi invalidé et ses sessions fermées.">
                        @csrf
                        <p class="mb-4 text-sm">La réinitialisation invalide aussi le mot de passe du compte et ferme ses sessions ; un lien lui est envoyé pour en choisir un nouveau.</p>
                        <button type="submit" class="bouton bouton-destructif">Réinitialiser la double authentification</button>
                    </form>
                @endcan
            @endif

            @if ($account->isActive())
                @can('deactivate', $account)
                    <form method="POST" action="{{ route('admin.accounts.deactivate', $account) }}" class="bloc"
                        data-confirm="Confirmer la désactivation de ce compte ?">
                        @csrf
                        <button type="submit" class="bouton bouton-destructif">Désactiver le compte</button>
                    </form>
                @endcan
            @elseif (! $account->isAnonymized())
                @can('reactivate', $account)
                    <form method="POST" action="{{ route('admin.accounts.reactivate', $account) }}" class="bloc">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bouton bouton-secondaire">Réactiver le compte</button>
                    </form>
                @endcan
            @endif

            @if (! $account->isAnonymized())
                @can('remove', $account)
                    <div class="bloc">
                        <p><a href="{{ route('admin.accounts.remove', $account) }}" class="bouton bouton-destructif">Supprimer le compte…</a></p>
                    </div>
                @endcan
            @endif
        </div>

        <p class="mt-8"><a href="{{ route('admin.accounts.index') }}" class="lien">Retour à la liste des comptes</a></p>
    </section>
@endsection
