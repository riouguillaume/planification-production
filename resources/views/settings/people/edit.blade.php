@extends('layouts.app')

@section('title', 'Modifier une personne')

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('settings.people.update', $person) }}">
            @csrf
            @method('PUT')

            @include('settings.people.partials.fields', ['person' => $person])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Enregistrer</button>
                <a href="{{ route('settings.people.index') }}" class="lien">Retour aux personnes</a>
            </div>
        </form>
    </div>
@endsection
