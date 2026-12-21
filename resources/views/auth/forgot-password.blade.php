@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <p>
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </p>

        <button type="submit">Recevoir un lien de réinitialisation</button>
    </form>

    <p><a href="{{ route('login') }}">Retour à la connexion</a></p>
@endsection
