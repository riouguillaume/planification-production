@extends('layouts.app')

@section('title', 'Personnes')

@section('title-count', $activePeople->count() + $inactivePeople->count())

@section('page-actions')
    <a href="{{ route('settings.people.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer une personne</a>
@endsection

@section('content')
    @include('settings.partials.tabs')

    <div class="carte" data-list>
        @include('settings.partials.search', ['label' => 'Rechercher une personne'])

        <h2 class="titre-section">Personnes actives</h2>

        <div class="relative overflow-x-auto">
            @include('settings.people.partials.table', ['people' => $activePeople, 'empty' => 'Aucune personne.'])
        </div>

        @if ($inactivePeople->isNotEmpty())
            <h2 class="titre-section mt-8">Personnes inactives</h2>
            <p class="mb-4 text-sm text-texte-discret">Elles ne sont plus proposées aux nouvelles affectations ; leurs affectations existantes sont conservées.</p>

            <div class="relative overflow-x-auto">
                @include('settings.people.partials.table', ['people' => $inactivePeople, 'empty' => ''])
            </div>
        @endif
    </div>
@endsection
