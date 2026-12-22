@extends('layouts.app')

@section('title', 'Journal')

@section('content')
    <div class="carte">
        <p class="mb-6 text-texte-discret">Événements des 12 derniers mois, du plus récent au plus ancien. Heures de Paris.</p>

        {{-- Filtre par type d'événement (spécification 002, A2, A-24). --}}
        <form method="GET" action="{{ route('admin.audit-log.index') }}" class="mb-6 flex max-w-2xl flex-wrap items-end gap-x-4">
            <div class="min-w-64 flex-1">
                <x-form.select name="event" label="Type d'événement">
                    <option value="">Tous les événements</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->value }}" @selected($selectedEvent === $event)>{{ $event->label() }}</option>
                    @endforeach
                </x-form.select>
            </div>
            <div class="mb-5 flex flex-wrap items-center gap-4">
                <button type="submit" class="bouton bouton-secondaire"><x-icone nom="recherche" />Filtrer</button>
                @if ($selectedEvent)
                    <a href="{{ route('admin.audit-log.index') }}" class="lien">Afficher tous les événements</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="tableau">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Événement</th>
                        <th scope="col">Auteur</th>
                        <th scope="col">Compte ou élément concerné</th>
                        <th scope="col">Adresse IP</th>
                        <th scope="col">Détails</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="whitespace-nowrap"><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s') }}</time></td>
                            <td>{{ $entry->event->label() }}</td>
                            <td>{{ $entry->actor?->fullName() ?? '—' }}</td>
                            <td class="break-words">{{ $entry->targetUser?->fullName() ?? $formatter->element($entry) ?? '—' }}</td>
                            <td class="font-mono whitespace-nowrap">{{ $entry->ip_address ?? '—' }}</td>
                            <td class="break-words text-texte-discret">
                                @foreach ($formatter->details($entry) as $detail)
                                    {{ $detail }}@if (! $loop->last)<br>@endif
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
        </div>

        @include('partials.pagination', ['paginator' => $entries])
    </div>
@endsection
