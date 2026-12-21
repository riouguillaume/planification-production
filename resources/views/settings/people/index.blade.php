@extends('layouts.app')

@section('title', 'Personnes')

@section('content')
    @include('settings.partials.tabs')

    <p class="mb-6"><a href="{{ route('settings.people.create') }}" class="bouton bouton-principal">Créer une personne</a></p>

    <div class="overflow-x-auto">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Prénom</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($people as $person)
                    <tr>
                        <td class="font-semibold break-words">{{ $person->last_name }}</td>
                        <td class="break-words">{{ $person->first_name }}</td>
                        <td>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('settings.people.edit', $person) }}" class="bouton bouton-secondaire">Modifier<span class="sr-only"> {{ $person->fullName() }}</span></a>
                                <form method="POST" action="{{ route('settings.people.destroy', $person) }}"
                                    data-confirm="Confirmer la suppression de la personne « {{ $person->fullName() }} » ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bouton bouton-destructif">Supprimer<span class="sr-only"> {{ $person->fullName() }}</span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">Aucune personne.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
