{{-- Entrée de la navigation principale ; l'entrée active porte aria-current="page". --}}
@props(['href', 'icone', 'actif' => false])
<a href="{{ $href }}" @if ($actif) aria-current="page" @endif {{ $attributes->class('nav-lien') }}><x-icone :nom="$icone" />{{ $slot }}</a>
