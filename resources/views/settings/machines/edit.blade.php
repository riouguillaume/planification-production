@extends('layouts.app')

@section('title', 'Modifier une machine')

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('settings.machines.update', $machine) }}">
            @csrf
            @method('PUT')

            @include('settings.machines.partials.fields', ['machine' => $machine])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Enregistrer</button>
                <a href="{{ route('settings.machines.index') }}" class="lien">Retour aux machines</a>
            </div>
        </form>
    </div>
@endsection
