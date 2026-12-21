@extends('layouts.guest')

@section('title', 'Confirmation du mot de passe')

@section('content')
    <p>Cette action nécessite de confirmer votre mot de passe.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <p>
            <label for="password">Mot de passe</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
        </p>

        <button type="submit">Confirmer</button>
    </form>
@endsection
