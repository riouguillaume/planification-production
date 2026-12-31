{{--
    Icône décorative (masquée aux lecteurs d'écran) : le sens est toujours
    porté par le texte voisin. Tracés intégrés à la page, sans bibliothèque
    ni service externe ; les plus récents reprennent ceux de Lucide (licence
    ISC), dont la grille et le trait sont les mêmes. Un nom inconnu affiche l'icône d'information.
--}}
@props(['nom'])
@php
    $traces = [
        'erreur' => '<circle cx="12" cy="12" r="9.5" /><path d="M12 7.5v5.5M12 16.5v.01" />',
        'succes' => '<circle cx="12" cy="12" r="9.5" /><path d="m7.5 12.5 3 3 6-6.5" />',
        'alerte' => '<path d="M12 3.5 2.5 20h19z" /><path d="M12 10v4.5M12 17.5v.01" />',
        'planification' => '<rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4M7 14h6M11 17.5h6" />',
        'parametrage' => '<path d="M4 7h9M19 7h1M4 17h1M11 17h9" /><circle cx="16" cy="7" r="2.5" /><circle cx="8" cy="17" r="2.5" />',
        'administration' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8 7.5 9.5 4.4-1.5 7.5-4.9 7.5-9.5V6z" /><path d="m9 12 2.2 2.2L15.2 10" />',
        'comptes' => '<circle cx="9" cy="8" r="3.5" /><path d="M2.5 20c.4-3.7 3-6 6.5-6s6.1 2.3 6.5 6M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.6c2 .9 3.2 2.8 3.5 5.4" />',
        'journal' => '<rect x="4.5" y="3" width="15" height="18" rx="2" /><path d="M8.5 8h7M8.5 12h7M8.5 16h4" />',
        'cadenas' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2" /><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />',
        'deconnexion' => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M15.5 8l4 4-4 4M19.5 12H9.5" />',
        'courriel' => '<rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3.5 7 8.5 6 8.5-6" />',
        'cle' => '<circle cx="8" cy="15.5" r="4.5" /><path d="M11.3 12.2 20 3.5M16.5 7l3 3" />',
        'telephone' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2" /><path d="M11 18h2" />',
        'oeil' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" /><circle cx="12" cy="12" r="3" />',
        'oeil-barre' => '<path d="M10 5.7a9 9 0 0 1 2-.2c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.3M6.4 7.2A16 16 0 0 0 2.5 12S6 18.5 12 18.5a9 9 0 0 0 4.7-1.3M9.9 9.9a3 3 0 0 0 4.2 4.2M4 4l16 16" />',
        'fleche' => '<path d="M5 12h14M13 6l6 6-6 6" />',
        'type' => '<path d="M12 3.5 3.5 8l8.5 4.5L20.5 8zM3.5 12l8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5" />',
        'personne' => '<circle cx="12" cy="8" r="4" /><path d="M4.5 20.5c.6-4 3.6-6.5 7.5-6.5s6.9 2.5 7.5 6.5" />',
        'absence' => '<rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4M9.5 13.5l5 4.5M14.5 13.5l-5 4.5" />',
        'machine' => '<circle cx="12" cy="12" r="2.8" /><path d="M10.2 5.6L10.4 2.9L13.6 2.9L13.8 5.6L15.3 6.3L17.3 4.5L19.5 6.7L17.7 8.7L18.4 10.2L21.1 10.4L21.1 13.6L18.4 13.8L17.7 15.3L19.5 17.3L17.3 19.5L15.3 17.7L13.8 18.4L13.6 21.1L10.4 21.1L10.2 18.4L8.7 17.7L6.7 19.5L4.5 17.3L6.3 15.3L5.6 13.8L2.9 13.6L2.9 10.4L5.6 10.2L6.3 8.7L4.5 6.7L6.7 4.5L8.7 6.3z" />',
        'ordinateur' => '<rect x="3" y="4" width="18" height="12" rx="2" /><path d="M8.5 20h7M12 16v4" />',
        'crayon' => '<path d="M4 20l1-4.5L16.5 4a2 2 0 0 1 3 0l.5.5a2 2 0 0 1 0 3L8.5 19z" /><path d="m14.5 6 3.5 3.5" />',
        'corbeille' => '<path d="M4 6.5h16M9 6.5V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M6 6.5l1 13a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-13M10 10.5v6M14 10.5v6" />',
        'fusion' => '<path d="M6 3.5v4a4.5 4.5 0 0 0 4.5 4.5h3A4.5 4.5 0 0 0 18 7.5v-4M12 12v8.5M8.5 17l3.5 3.5 3.5-3.5" />',
        'retablir' => '<path d="M4 4.5v5h5" /><path d="M4.5 9.5A8 8 0 1 1 4 13.5" />',
        'recherche' => '<circle cx="10.5" cy="10.5" r="6" /><path d="m15 15 5 5" />',
        'plus' => '<path d="M12 5v14M5 12h14" />',
        'coche' => '<path d="M20 6 9 17l-5-5" />',
        'retour' => '<path d="m12 19-7-7 7-7M19 12H5" />',
        'palette' => '<path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.44-.18-.83-.44-1.12-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.56-2.5 5.56-5.55C22 6 17.5 2 12 2z" /><path d="M13.5 6.5v.01M17.5 10.5v.01M8.5 7.5v.01M6.5 12.5v.01" />',
        'attente' => '<circle cx="12" cy="12" r="9.5" /><path d="M12 6.5V12l3.5 2" />',
        'inactif' => '<circle cx="12" cy="12" r="9.5" /><path d="m5.3 5.3 13.4 13.4" />',
        'compte-bloque' => '<circle cx="9" cy="7" r="4" /><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M17 8l5 5M22 8l-5 5" />',
    ];
@endphp
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $traces[$nom] ?? '<circle cx="12" cy="12" r="9.5" /><path d="M12 11v5.5M12 7.5v.01" />' !!}</svg>
