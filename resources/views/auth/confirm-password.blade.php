@extends('layouts.guest')

@section('title', 'Confirmation du mot de passe')

@section('content')
    <p class="mb-5">Cette action nécessite de confirmer votre mot de passe.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <x-form.field name="password" type="password" label="Mot de passe" icone="cadenas" reveal="Afficher le mot de passe" required autofocus autocomplete="current-password" />

        <button type="submit" class="bouton bouton-principal w-full">Confirmer</button>
    </form>
@endsection
