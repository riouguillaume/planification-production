@extends('layouts.guest')

@section('title', 'Nouveau mot de passe')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <p>
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
        </p>

        <p>
            <label for="password">Nouveau mot de passe (12 caractères minimum)</label>
            <input id="password" type="password" name="password" required autocomplete="new-password">
        </p>

        <p>
            <label for="password_confirmation">Confirmation du mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </p>

        <button type="submit">Enregistrer le mot de passe</button>
    </form>
@endsection
