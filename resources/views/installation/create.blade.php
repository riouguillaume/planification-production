@extends('layouts.guest')

@section('title', 'Installation')

@section('card_width', 'max-w-lg')

@section('content')
    <p class="mb-6">Création du premier super administrateur. Cette page disparaît dès qu'un super administrateur existe.</p>

    <form method="POST" action="{{ route('installation.store') }}">
        @csrf

        <x-form.field name="token" type="password" label="Jeton d'installation" required autocomplete="off" />

        @include('admin.accounts.partials.fields', ['account' => null])

        <x-form.field name="password" type="password" label="Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)" required minlength="12" autocomplete="new-password" />

        <x-form.field name="password_confirmation" type="password" label="Confirmation du mot de passe" required minlength="12" autocomplete="new-password" />

        <button type="submit" class="bouton bouton-principal w-full">Créer le super administrateur</button>
    </form>
@endsection
