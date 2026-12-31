@extends('layouts.app')

@section('title', 'Catégories RH')

@section('title-count', $activeCategories->count() + $archivedCategories->count())

@section('page-actions')
    <a href="{{ route('settings.hr-categories.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer une catégorie RH</a>
@endsection

@section('content')
    @php($list = [
        'routes' => 'settings.hr-categories',
        'icone' => 'absence',
        'noun' => 'la catégorie',
        'confirm' => 'de la catégorie RH',
        'noMatch' => 'Aucune catégorie RH ne correspond à la recherche.',
    ])

    @include('settings.partials.tabs')

    <p class="mb-4 text-sm text-texte-discret">Périodes sans OF posées sur une personne dans le planning des ressources humaines : congés, absence, formation…</p>

    <x-alerte type="info">{{ App\Models\HrCategory::PRIVACY_NOTICE }}</x-alerte>

    <div class="carte" data-list>
        @include('settings.partials.search', ['label' => 'Rechercher une catégorie RH'])

        <h2 class="titre-section">Catégories actives</h2>

        <div class="relative mb-8 overflow-x-auto">
            @include('settings.color-labels.table', [...$list, 'items' => $activeCategories, 'empty' => 'Aucune catégorie RH active.'])
        </div>

        <h2 class="titre-section">Catégories archivées</h2>
        <p class="mb-4 text-sm text-texte-discret">Une catégorie archivée n'est plus proposée pour les nouvelles entrées ; son nom reste réservé. Elle peut être rétablie.</p>

        <div class="relative overflow-x-auto">
            @include('settings.color-labels.table', [...$list, 'items' => $archivedCategories, 'empty' => 'Aucune catégorie RH archivée.'])
        </div>
    </div>
@endsection
