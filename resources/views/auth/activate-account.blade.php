@extends('layouts.guest')

@section('title', 'Activation de votre compte')

@section('content')
    <p>Choisissez le mot de passe de votre compte : 12 caractères minimum.</p>
    <p><strong>Choisissez un mot de passe différent de celui de votre compte Microsoft 365.</strong></p>

    <form method="POST" action="{{ route('account.activation.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <p>
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
        </p>

        <p>
            <label for="password">Mot de passe (12 caractères minimum)</label>
            <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
        </p>

        <p>
            <label for="password_confirmation">Confirmation du mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
        </p>

        <button type="submit">Activer mon compte</button>
    </form>
@endsection
