@extends('layouts.app')

@section('title', 'Fusionner une personne')

@section('content')
    @include('settings.partials.tabs')

    <div class="carte max-w-xl">
        <p class="mb-2">Fiche saisie à la main : <strong class="break-words">{{ $person->fullName() }}</strong> ({{ $operations }} {{ $operations > 1 ? 'opérations' : 'opération' }}).</p>
        <p class="mb-6 text-sm text-texte-discret">Ses opérations seront réaffectées à la personne choisie, puis cette fiche sera supprimée. Aucune opération n'est supprimée. La fusion est définitive.</p>

        @if ($targets->isEmpty())
            <p class="mb-6">Aucune personne active n'est liée à un compte.</p>
            <a href="{{ route('settings.people.index') }}" class="lien">Retour aux personnes</a>
        @else
            <form method="POST" action="{{ route('settings.people.merge.store', $person) }}" data-confirm="Confirmer la fusion ? La fiche « {{ $person->fullName() }} » saisie à la main sera supprimée.">
                @csrf

                <x-form.select name="target" label="Fusionner dans la personne liée à un compte" required>
                    <option value="">Choisir une personne</option>
                    @foreach ($targets as $target)
                        <option value="{{ $target->id }}" @selected($selected === $target->id)>{{ $target->fullName() }}, personne n° {{ $target->id }} ({{ $target->operations_count }} {{ $target->operations_count > 1 ? 'opérations' : 'opération' }})</option>
                    @endforeach
                </x-form.select>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" class="bouton bouton-principal">Fusionner</button>
                    <a href="{{ route('settings.people.index') }}" class="lien">Annuler</a>
                </div>
            </form>
        @endif
    </div>
@endsection
