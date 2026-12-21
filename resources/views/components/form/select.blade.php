{{-- Liste déroulante : mêmes règles que x-form.field ; les options sont passées dans le contenu. --}}
@props([
    'name',
    'label',
    'id' => null,
    'bag' => 'default',
])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $errorId = $error ? $id.'-erreur' : null;
@endphp
<div class="mb-5">
    <label for="{{ $id }}" class="libelle">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-describedby="{{ $errorId }}" aria-invalid="true" @endif
        {{ $attributes->class('champ') }}
    >
        {{ $slot }}
    </select>
    @if ($error)
        <x-form.error :id="$errorId" :message="$error" />
    @endif
</div>
