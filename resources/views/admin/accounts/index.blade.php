@extends('layouts.app')

@section('title', 'Comptes')

@section('title-count', $accounts->total())

@can('create', App\Models\User::class)
    @section('page-actions')
        <a href="{{ route('admin.accounts.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer un compte</a>
    @endsection
@endcan

@section('content')
    <div class="carte overflow-x-auto">
        <table class="tableau tableau--liste">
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
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="pastille-ligne pastille-ligne--neutre"><x-icone nom="personne" /></span>
                                <a href="{{ route('admin.accounts.show', $account) }}" class="lien font-semibold">{{ $account->last_name }} {{ $account->first_name }}</a>
                            </div>
                        </td>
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
