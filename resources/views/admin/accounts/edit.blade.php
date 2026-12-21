@extends('layouts.app')

@section('title', 'Modifier le compte')

@section('content')
    <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
        @csrf
        @method('PUT')

        @include('admin.accounts.partials.fields', ['account' => $account])

        <button type="submit">Enregistrer</button>
    </form>

    <p><a href="{{ route('admin.accounts.show', $account) }}">Retour au compte</a></p>
@endsection
