@extends('layouts.app')

@section('title', "Types d'opérations")

@section('content')
    @include('settings.partials.tabs')

    <p class="mb-6"><a href="{{ route('settings.operation-types.create') }}" class="bouton bouton-principal">Créer un type d'opération</a></p>

    <h2 class="titre-section">Types actifs</h2>

    <div class="mb-10 overflow-x-auto">
        @include('settings.operation-types.partials.table', ['operationTypes' => $activeTypes, 'empty' => "Aucun type d'opération actif."])
    </div>

    <h2 class="titre-section">Types archivés</h2>
    <p class="mb-4 text-sm text-texte-discret">Un type archivé n'est plus proposé pour les nouvelles opérations ; son nom reste réservé. Il peut être rétabli.</p>

    <div class="overflow-x-auto">
        @include('settings.operation-types.partials.table', ['operationTypes' => $archivedTypes, 'empty' => "Aucun type d'opération archivé."])
    </div>
@endsection
