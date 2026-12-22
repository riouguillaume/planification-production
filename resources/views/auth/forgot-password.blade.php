@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <x-form.field name="email" type="email" label="Adresse e-mail" :value="old('email')" required autofocus icone="courriel" placeholder="prenom.nom@damsteel.fr" autocomplete="username" />

        <button type="submit" class="bouton bouton-principal w-full">Recevoir un lien de réinitialisation</button>
    </form>

    <p class="mt-6 text-center"><a href="{{ route('login') }}" class="lien">Retour à la connexion</a></p>
@endsection
