{{-- Icône décorative (masquée aux lecteurs d'écran) : le sens est toujours porté par le texte voisin. --}}
@props(['nom'])
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($nom)
        @case('erreur')
            <circle cx="12" cy="12" r="9.5" />
            <path d="M12 7.5v5.5M12 16.5v.01" />
            @break
        @case('succes')
            <circle cx="12" cy="12" r="9.5" />
            <path d="m7.5 12.5 3 3 6-6.5" />
            @break
        @case('alerte')
            <path d="M12 3.5 2.5 20h19z" />
            <path d="M12 10v4.5M12 17.5v.01" />
            @break
        @default
            <circle cx="12" cy="12" r="9.5" />
            <path d="M12 11v5.5M12 7.5v.01" />
    @endswitch
</svg>
