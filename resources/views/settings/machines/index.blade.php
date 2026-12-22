@extends('layouts.app')

@section('title', 'Machines')

@section('title-count', $machines->count())

@section('page-actions')
    <a href="{{ route('settings.machines.create') }}" class="bouton bouton-principal"><x-icone nom="plus" />Créer une machine</a>
@endsection

@section('content')
    @include('settings.partials.tabs')

    <div class="carte" data-list>
        @include('settings.partials.search', ['label' => 'Rechercher une machine'])

        <div class="relative overflow-x-auto">
            <table class="tableau tableau--liste" data-list-table>
                <thead>
                    <tr>
                        <th scope="col" data-sort aria-sort="ascending">Nom</th>
                        <th scope="col" data-sort>Descriptif</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($machines as $machine)
                        <tr data-search="{{ $machine->name }}|{{ $machine->description }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="pastille-ligne pastille-ligne--neutre"><x-icone nom="machine" /></span>
                                    <span class="min-w-0 font-semibold break-words text-encre">{{ $machine->name }}</span>
                                </div>
                            </td>
                            <td class="break-words" data-sort-value="{{ $machine->description }}">{{ $machine->description ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    @include('settings.partials.row-actions', [
                                        'element' => 'la machine '.$machine->name,
                                        'editUrl' => route('settings.machines.edit', $machine),
                                        'destroyUrl' => route('settings.machines.destroy', $machine),
                                        'confirm' => "Confirmer la suppression de la machine « {$machine->name} » ?",
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">Aucune machine.</td>
                        </tr>
                    @endforelse
                    <tr data-list-empty hidden>
                        <td colspan="3">Aucune machine ne correspond à la recherche.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
