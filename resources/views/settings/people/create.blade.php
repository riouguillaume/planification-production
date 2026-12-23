@extends('layouts.app')

@section('title', 'Créer une personne')

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <p class="mb-6 text-sm text-texte-discret">Une personne peut être planifiée sans avoir de compte dans l'application. Un utilisateur ou un administrateur figure déjà dans la liste : sa personne est créée avec son compte.</p>

        <form method="POST" action="{{ route('settings.people.store') }}">
            @csrf

            @include('settings.people.partials.fields', ['person' => null])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Créer la personne</button>
                <a href="{{ route('settings.people.index') }}" class="lien">Retour aux personnes</a>
            </div>
        </form>
    </div>
@endsection
