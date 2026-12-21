@extends('layouts.app')

@section('title', 'Journal')

@section('content')
    <p>Événements des 12 derniers mois, du plus récent au plus ancien. Heures de Paris.</p>

    <table>
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Événement</th>
                <th scope="col">Auteur</th>
                <th scope="col">Compte concerné</th>
                <th scope="col">Adresse IP</th>
                <th scope="col">Détails</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s') }}</time></td>
                    <td>{{ $entry->event->label() }}</td>
                    <td>{{ $entry->actor?->fullName() ?? '—' }}</td>
                    <td>{{ $entry->targetUser?->fullName() ?? '—' }}</td>
                    <td>{{ $entry->ip_address ?? '—' }}</td>
                    <td>
                        @foreach ($entry->metadata ?? [] as $key => $value)
                            {{ $key }} : {{ is_bool($value) ? ($value ? 'oui' : 'non') : $value }}@if (! $loop->last), @endif
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Aucun événement.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('partials.pagination', ['paginator' => $entries])
@endsection
