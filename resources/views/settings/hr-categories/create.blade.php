@extends('layouts.app')

@section('title', 'Créer une catégorie RH')

@section('content')
    @include('settings.partials.tabs')

    @include('settings.hr-categories.form', ['hrCategory' => null])
@endsection
