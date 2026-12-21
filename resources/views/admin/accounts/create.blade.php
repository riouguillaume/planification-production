@extends('layouts.app')

@section('title', 'Créer un compte')

@section('content')
    <p>Un lien d'activation sera envoyé à l'adresse e-mail saisie. L'administrateur ne connaît jamais le mot de passe du compte.</p>

    <form method="POST" action="{{ route('admin.accounts.store') }}">
        @csrf

        @include('admin.accounts.partials.fields', ['account' => null])

        <p>
            <label for="role">Rôle</label>
            <select id="role" name="role" required>
                <option value="">Choisir un rôle</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </p>

        <button type="submit">Créer le compte</button>
    </form>
@endsection
