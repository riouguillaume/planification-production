@extends('layouts.app')

@section('title', 'Créer une machine')

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <form method="POST" action="{{ route('settings.machines.store') }}">
            @csrf

            @include('settings.machines.partials.fields', ['machine' => null])

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Créer la machine</button>
                <a href="{{ route('settings.machines.index') }}" class="lien">Retour aux machines</a>
            </div>
        </form>
    </div>
@endsection
