@extends('layouts.app')

@section('title', "Créer un type d'opération")

@section('content')
    @include('settings.partials.tabs')

    @include('settings.operation-types.partials.editor', ['operationType' => null])
@endsection
