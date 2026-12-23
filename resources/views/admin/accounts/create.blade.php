@extends('layouts.app')

@section('title', 'Créer un compte')

@section('content')
    <div class="carte max-w-xl">
        <p class="mb-6">Un lien d'activation sera envoyé à l'adresse e-mail saisie. L'administrateur ne connaît jamais le mot de passe du compte.</p>

        <form method="POST" action="{{ route('admin.accounts.store') }}">
            @csrf

            @include('admin.accounts.partials.fields', ['account' => null])

            <x-form.select name="role" label="Rôle" required>
                <option value="">Choisir un rôle</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </x-form.select>

            @if ($homonyms->isNotEmpty())
                @include('admin.accounts.partials.person-choice')
            @endif

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-principal">Créer le compte</button>
                <a href="{{ route('admin.accounts.index') }}" class="lien">Annuler</a>
            </div>
        </form>
    </div>
@endsection
