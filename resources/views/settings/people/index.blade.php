@extends('layouts.app')

@section('title', 'Personnes')

@section('title-count', $people->count())

@section('page-actions')
    <a href="{{ route('settings.people.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer une personne</a>
@endsection

@section('content')
    @include('settings.partials.tabs')

    <div class="carte" data-list>
        @include('settings.partials.search', ['label' => 'Rechercher une personne'])

        <div class="relative overflow-x-auto">
            <table class="tableau tableau--liste" data-list-table>
                <thead>
                    <tr>
                        <th scope="col" data-sort aria-sort="ascending">Nom</th>
                        <th scope="col" data-sort>Prénom</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($people as $person)
                        <tr data-search="{{ $person->last_name }}|{{ $person->first_name }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="pastille-ligne pastille-ligne--neutre"><x-icone nom="personne" /></span>
                                    <span class="min-w-0 font-semibold break-words text-encre">{{ $person->last_name }}</span>
                                </div>
                            </td>
                            <td class="break-words">{{ $person->first_name }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    @include('settings.partials.row-actions', [
                                        'element' => $person->fullName(),
                                        'editUrl' => route('settings.people.edit', $person),
                                        'destroyUrl' => route('settings.people.destroy', $person),
                                        'confirm' => "Confirmer la suppression de la personne « {$person->fullName()} » ?",
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">Aucune personne.</td>
                        </tr>
                    @endforelse
                    <tr data-list-empty hidden>
                        <td colspan="3">Aucune personne ne correspond à la recherche.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
