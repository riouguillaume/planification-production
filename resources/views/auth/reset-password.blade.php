@extends('layouts.guest')

@section('title', 'Nouveau mot de passe')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.field name="email" type="email" label="Adresse e-mail" :value="old('email', $request->email)" required icone="courriel" placeholder="prenom.nom@damsteel.fr" autocomplete="username" />

        <x-form.field name="password" type="password" label="Nouveau mot de passe (12 caractères minimum)" icone="cadenas" reveal="Afficher le nouveau mot de passe" required autocomplete="new-password" />

        <x-form.field name="password_confirmation" type="password" label="Confirmation du mot de passe" icone="cadenas" reveal="Afficher la confirmation" required autocomplete="new-password" />

        <button type="submit" class="bouton bouton-principal w-full">Enregistrer le mot de passe</button>
    </form>
@endsection
