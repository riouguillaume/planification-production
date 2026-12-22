@extends('layouts.app')

@section('title', 'Modifier le compte')

@section('content')
    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
            @csrf
            @method('PUT')

            @include('admin.accounts.partials.fields', ['account' => $account])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Enregistrer</button>
                <a href="{{ route('admin.accounts.show', $account) }}" class="lien">Retour au compte</a>
            </div>
        </form>
    </div>
@endsection
