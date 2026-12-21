@extends('layouts.app')

@section('title', 'Comptes')

@section('content')
    @can('create', App\Models\User::class)
        <p><a href="{{ route('admin.accounts.create') }}">Créer un compte</a></p>
    @endcan

    <table>
        <thead>
            <tr>
                <th scope="col">Nom</th>
                <th scope="col">Adresse e-mail</th>
                <th scope="col">Rôle</th>
                <th scope="col">État</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($accounts as $account)
                <tr>
                    <td><a href="{{ route('admin.accounts.show', $account) }}">{{ $account->last_name }} {{ $account->first_name }}</a></td>
                    <td>{{ $account->email }}</td>
                    <td>{{ $account->role->label() }}</td>
                    <td>@include('admin.accounts.partials.state', ['account' => $account])</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('partials.pagination', ['paginator' => $accounts])
@endsection
