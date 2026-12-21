@extends('layouts.guest')

@section('title', 'Installation')

@section('content')
    <p>Création du premier super administrateur. Cette page disparaît dès qu'un super administrateur existe.</p>

    <form method="POST" action="{{ route('installation.store') }}">
        @csrf

        <p>
            <label for="token">Jeton d'installation</label>
            <input id="token" type="password" name="token" required autocomplete="off">
        </p>

        @include('admin.accounts.partials.fields', ['account' => null])

        <p>
            <label for="password">Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)</label>
            <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
        </p>

        <p>
            <label for="password_confirmation">Confirmation du mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
        </p>

        <button type="submit">Créer le super administrateur</button>
    </form>
@endsection
