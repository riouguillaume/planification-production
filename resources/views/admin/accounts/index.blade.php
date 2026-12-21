@extends('layouts.app')

@section('title', 'Comptes')

@section('content')
    @can('create', App\Models\User::class)
        <p class="mb-6"><a href="{{ route('admin.accounts.create') }}" class="bouton bouton-principal">Créer un compte</a></p>
    @endcan

    <div class="overflow-x-auto">
        <table class="tableau">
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
                        <td><a href="{{ route('admin.accounts.show', $account) }}" class="lien font-semibold">{{ $account->last_name }} {{ $account->first_name }}</a></td>
                        <td class="break-all">{{ $account->email }}</td>
                        <td class="whitespace-nowrap">{{ $account->role->label() }}</td>
                        <td>@include('admin.accounts.partials.state', ['account' => $account])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $accounts])
@endsection
