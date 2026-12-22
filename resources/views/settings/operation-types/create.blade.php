@extends('layouts.app')

@section('title', "Créer un type d'opération")

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('settings.operation-types.store') }}">
            @csrf

            @include('settings.operation-types.partials.fields', ['operationType' => null])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Créer le type</button>
                <a href="{{ route('settings.operation-types.index') }}" class="lien">Retour aux types d'opérations</a>
            </div>
        </form>
    </div>
@endsection
