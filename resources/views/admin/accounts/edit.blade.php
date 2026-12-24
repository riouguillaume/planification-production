@extends('layouts.app')

@section('title', 'Modifier le compte')

@section('content')
    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
            @csrf
            @method('PUT')

            @include('admin.accounts.partials.fields', ['account' => $account])

            <div class="pied-formulaire">
                <a href="{{ route('admin.accounts.show', $account) }}" class="bouton bouton-neutre">Retour au compte</a>
                <button type="submit" class="bouton bouton-principal">Enregistrer</button>
            </div>
        </form>
    </div>
@endsection
