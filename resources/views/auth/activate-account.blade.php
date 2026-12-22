@extends('layouts.guest')

@section('title', 'Activation de votre compte')

@section('content')
    <p class="mb-4">Choisissez le mot de passe de votre compte : 12 caractères minimum.</p>

    <x-alerte type="alerte">
        <p><strong>Choisissez un mot de passe différent de celui de votre compte Microsoft 365.</strong></p>
    </x-alerte>

    <form method="POST" action="{{ route('account.activation.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.field name="email" type="email" label="Adresse e-mail" :value="old('email', $email)" required icone="courriel" placeholder="prenom.nom@damsteel.fr" autocomplete="username" />

        <x-form.field name="password" type="password" label="Mot de passe (12 caractères minimum)" icone="cadenas" reveal="Afficher le mot de passe" required minlength="12" autocomplete="new-password" />

        <x-form.field name="password_confirmation" type="password" label="Confirmation du mot de passe" icone="cadenas" reveal="Afficher la confirmation" required minlength="12" autocomplete="new-password" />

        <button type="submit" class="bouton bouton-principal w-full">Activer mon compte</button>
    </form>
@endsection
