@extends('layouts.app')

@section('title', 'Machines')

@section('content')
    @include('settings.partials.tabs')

    <p class="mb-6"><a href="{{ route('settings.machines.create') }}" class="bouton bouton-principal">Créer une machine</a></p>

    <div class="overflow-x-auto">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Descriptif</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($machines as $machine)
                    <tr>
                        <td class="font-semibold break-words">{{ $machine->name }}</td>
                        <td class="break-words">{{ $machine->description ?? '—' }}</td>
                        <td>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('settings.machines.edit', $machine) }}" class="bouton bouton-secondaire">Modifier<span class="sr-only"> la machine {{ $machine->name }}</span></a>
                                <form method="POST" action="{{ route('settings.machines.destroy', $machine) }}"
                                    data-confirm="Confirmer la suppression de la machine « {{ $machine->name }} » ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bouton bouton-destructif">Supprimer<span class="sr-only"> la machine {{ $machine->name }}</span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">Aucune machine.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
