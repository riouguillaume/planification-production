{{--
    Personne du même nom déjà saisie à la main (LR9, ADR 0014) : lier le
    compte (choix par défaut) ou créer une nouvelle personne.
--}}
@php
    $newPerson = App\Http\Requests\Admin\StoreAccountRequest::newPersonChoice($homonyms);
    $choice = old('person') === $newPerson ? $newPerson : (string) ($homonyms->firstWhere('id', (int) old('person')) ?? $homonyms->first())->id;
@endphp
<fieldset class="mb-5" @error('person') aria-describedby="person-erreur" @enderror>
    <legend class="libelle">Ressource humaine du planning</legend>
    @foreach ($homonyms as $person)
        <label class="mb-2 flex items-start gap-3">
            <input type="radio" name="person" value="{{ $person->id }}" class="mt-1" required @checked($choice === (string) $person->id)>
            <span class="min-w-0 break-words">Lier le compte à <strong>{{ $person->fullName() }}</strong>, personne n° {{ $person->id }} ({{ App\Support\PlanningCount::label($person->operations_count, $person->hr_entries_count) }} {{ App\Support\PlanningCount::agree($person->operations_count, $person->hr_entries_count, 'conservée') }})</span>
        </label>
    @endforeach
    <label class="mb-2 flex items-start gap-3">
        <input type="radio" name="person" value="{{ $newPerson }}" class="mt-1" required @checked($choice === $newPerson)>
        <span>Créer une nouvelle personne (homonyme)</span>
    </label>
    @error('person')
        <x-form.error id="person-erreur" :message="$message" />
    @enderror
</fieldset>
