@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <p>
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </p>

        <p>
            <label for="password">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
        </p>

        <p>
            {{-- Décochée par défaut (P7 bis, critère 11). --}}
            <input id="remember" type="checkbox" name="remember" value="1">
            <label for="remember">Rester connecté sur cet appareil (30 jours)</label>
        </p>

        <button type="submit">Se connecter</button>
    </form>

    <p><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
@endsection
