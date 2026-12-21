{{-- Entrée de la navigation principale ; l'entrée active porte aria-current="page". --}}
@props(['href', 'actif' => false])
<a href="{{ $href }}" @if ($actif) aria-current="page" @endif {{ $attributes->class('nav-lien') }}>{{ $slot }}</a>
