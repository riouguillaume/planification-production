@extends('layouts.app')

@section('title', "Modifier un type d'opération")

@section('content')
    @include('settings.partials.tabs')

    @if ($operationType->isArchived())
        <x-alerte type="info" role="status">Ce type est archivé : il reste modifiable et peut être rétabli depuis la liste.</x-alerte>
    @endif

    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('settings.operation-types.update', $operationType) }}">
            @csrf
            @method('PUT')

            @include('settings.operation-types.partials.fields', ['operationType' => $operationType])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Enregistrer</button>
                <a href="{{ route('settings.operation-types.index') }}" class="lien">Retour aux types d'opérations</a>
            </div>
        </form>
    </div>
@endsection
