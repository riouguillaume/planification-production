@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    {{--
        Renvoi par la frise après une session expirée (C-30 ; conception du
        lot C, § 3.3). Texte fixe : rien de l'adresse n'est réaffiché.
    --}}
    @if (request()->query('session') === 'expired')
        <x-alerte type="alerte" role="status">Votre session a expiré. Reconnectez-vous.</x-alerte>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <x-form.field name="email" type="email" label="Adresse e-mail" :value="old('email')" required autofocus icone="courriel" placeholder="prenom.nom@damsteel.fr" autocomplete="username" />

        <x-form.field name="password" type="password" label="Mot de passe" icone="cadenas" reveal="Afficher le mot de passe" required autocomplete="current-password">
            <x-slot:action>
                <a href="{{ route('password.request') }}" class="lien text-sm">Mot de passe oublié ?</a>
            </x-slot:action>
        </x-form.field>

        {{-- Décochée par défaut (P7 bis, critère 11). --}}
        <div class="mb-6 flex items-start gap-3">
            <input id="remember" type="checkbox" name="remember" value="1" class="mt-0.5 size-5 shrink-0 accent-marque-fonce">
            <label for="remember">Rester connecté sur cet appareil (30 jours)</label>
        </div>

        <button type="submit" class="bouton bouton-principal w-full">Se connecter<x-icone nom="fleche" /></button>
    </form>
@endsection
