@extends('layouts.app')

@section('title', "Types d'opérations")

@section('title-count', $activeTypes->count() + $archivedTypes->count())

@section('page-actions')
    <a href="{{ route('settings.operation-types.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer un type d'opération</a>
@endsection

@section('content')
    @php($list = [
        'routes' => 'settings.operation-types',
        'icone' => 'type',
        'noun' => 'le type',
        'confirm' => "du type d'opération",
        'noMatch' => "Aucun type d'opération ne correspond à la recherche.",
    ])

    @include('settings.partials.tabs')

    {{-- Une seule recherche pour les deux tableaux, actifs et archivés. --}}
    <div class="carte" data-list>
        @include('settings.partials.search', ['label' => "Rechercher un type d'opération"])

        <h2 class="titre-section">Types actifs</h2>

        <div class="relative mb-8 overflow-x-auto">
            @include('settings.color-labels.table', [...$list, 'items' => $activeTypes, 'empty' => "Aucun type d'opération actif."])
        </div>

        <h2 class="titre-section">Types archivés</h2>
        <p class="mb-4 text-sm text-texte-discret">Un type archivé n'est plus proposé pour les nouvelles opérations ; son nom reste réservé. Il peut être rétabli.</p>

        <div class="relative overflow-x-auto">
            @include('settings.color-labels.table', [...$list, 'items' => $archivedTypes, 'empty' => "Aucun type d'opération archivé."])
        </div>
    </div>
@endsection
