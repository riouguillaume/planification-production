@extends('layouts.app')

@section('title', 'Modifier une catégorie RH')

@section('content')
    @include('settings.partials.tabs')

    @if ($hrCategory->isArchived())
        <x-alerte type="info" role="status">Cette catégorie est archivée : elle reste modifiable et peut être rétablie depuis la liste.</x-alerte>
    @endif

    @include('settings.hr-categories.form', ['hrCategory' => $hrCategory])
@endsection
