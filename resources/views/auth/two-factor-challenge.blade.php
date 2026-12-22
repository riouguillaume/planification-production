@extends('layouts.guest')

@section('title', 'Double authentification')

@section('content')
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf

        <x-form.field name="code" label="Code à 6 chiffres de votre application d'authentification" icone="telephone" inputmode="numeric" autocomplete="one-time-code" autofocus class="font-mono tracking-widest" />

        <x-form.field name="recovery_code" label="Ou un code de secours" icone="cle" autocomplete="off" class="font-mono" />

        <button type="submit" class="bouton bouton-principal w-full">Valider<x-icone nom="fleche" /></button>
    </form>
@endsection
