{{--
    Champ de formulaire : libellé visible au-dessus, aide facultative, message
    d'erreur sous le champ relié par aria-describedby (DESIGN_SYSTEM.md, « Champs »).
    Les attributs supplémentaires (required, autocomplete…) sont transmis à l'input.
    « bag » désigne le sac d'erreurs nommé éventuel (ex. updatePassword).
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'bag' => 'default',
])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $hintId = $hint ? $id.'-aide' : null;
    $errorId = $error ? $id.'-erreur' : null;
    $describedBy = trim($hintId.' '.$errorId);
@endphp
<div class="mb-5">
    <label for="{{ $id }}" class="libelle">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $hintId }}" class="aide">{{ $hint }}</p>
    @endif
    <input
        id="{{ $id }}"
        type="{{ $type }}"
        name="{{ $name }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class('champ') }}
    >
    @if ($error)
        <x-form.error :id="$errorId" :message="$error" />
    @endif
</div>
