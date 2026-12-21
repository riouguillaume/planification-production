{{-- Message d'erreur sous un champ, relié à celui-ci par aria-describedby. --}}
@props(['id', 'message'])
<p id="{{ $id }}" class="erreur-champ">
    <x-icone nom="erreur" class="mt-px size-4" />
    <span>{{ $message }}</span>
</p>
