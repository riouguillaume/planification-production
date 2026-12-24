@extends('layouts.app')

@section('title', "Modifier un type d'opération")

@section('content')
    @include('settings.partials.tabs')

    @if ($operationType->isArchived())
        <x-alerte type="info" role="status">Ce type est archivé : il reste modifiable et peut être rétabli depuis la liste.</x-alerte>
    @endif

    @include('settings.operation-types.partials.editor', ['operationType' => $operationType])
@endsection
