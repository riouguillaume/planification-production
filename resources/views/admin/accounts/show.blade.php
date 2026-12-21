@extends('layouts.app')

@section('title', $account->fullName())

@section('content')
    <dl>
        <dt>Nom</dt>
        <dd>{{ $account->last_name }}</dd>
        <dt>Prénom</dt>
        <dd>{{ $account->first_name }}</dd>
        <dt>Adresse e-mail</dt>
        <dd>{{ $account->email }}</dd>
        <dt>Rôle</dt>
        <dd>{{ $account->role->label() }}</dd>
        <dt>État</dt>
        <dd>@include('admin.accounts.partials.state', ['account' => $account])</dd>
        @if ($account->deactivated_at)
            <dt>Désactivé le</dt>
            <dd>{{ $account->deactivated_at->timezone(config('app.display_timezone'))->format('d/m/Y à H:i') }}</dd>
        @endif
    </dl>

    <h2>Actions</h2>

    @can('update', $account)
        <p><a href="{{ route('admin.accounts.edit', $account) }}">Modifier le nom, le prénom ou l'adresse e-mail</a></p>
    @endcan

    @can('changeRole', $account)
        <form method="POST" action="{{ route('admin.accounts.role.update', $account) }}">
            @csrf
            @method('PUT')
            <p>
                <label for="role">Rôle</label>
                <select id="role" name="role" required>
                    @foreach (App\Enums\Role::cases() as $role)
                        <option value="{{ $role->value }}" @selected($account->role === $role)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </p>
            <button type="submit">Changer le rôle</button>
        </form>
    @endcan

    @if (! $account->isActivated() && $account->isActive())
        @can('resendActivation', $account)
            <form method="POST" action="{{ route('admin.accounts.activation-link.store', $account) }}">
                @csrf
                <button type="submit">Renvoyer le lien d'activation</button>
            </form>
        @endcan
    @endif

    @if ($account->isActivated() && $account->isActive())
        @can('resetTwoFactor', $account)
            <form method="POST" action="{{ route('admin.accounts.two-factor.reset', $account) }}">
                @csrf
                <p>La réinitialisation invalide aussi le mot de passe du compte et ferme ses sessions ; un lien lui est envoyé pour en choisir un nouveau.</p>
                <button type="submit">Réinitialiser la double authentification</button>
            </form>
        @endcan

        @can('closeSessions', $account)
            <form method="POST" action="{{ route('admin.accounts.sessions.destroy', $account) }}">
                @csrf
                @method('DELETE')
                <button type="submit">Fermer les sessions du compte</button>
            </form>
        @endcan
    @endif

    @if ($account->isActive())
        @can('deactivate', $account)
            <form method="POST" action="{{ route('admin.accounts.deactivate', $account) }}">
                @csrf
                <button type="submit">Désactiver le compte</button>
            </form>
        @endcan
    @elseif (! $account->isAnonymized())
        @can('reactivate', $account)
            <form method="POST" action="{{ route('admin.accounts.reactivate', $account) }}">
                @csrf
                @method('DELETE')
                <button type="submit">Réactiver le compte</button>
            </form>
        @endcan
    @endif

    <p><a href="{{ route('admin.accounts.index') }}">Retour à la liste des comptes</a></p>
@endsection
