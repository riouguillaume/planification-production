{{--
    Frise de planification (spécification 002, lot C ; conception, § 3.1).
    Le composant Vue (resources/js/planning/main.js) se monte sur
    #planning-app et charge les données en JSON depuis data-window-url.
    Aucune donnée ni aucun script en ligne (CSP, ADR 0008) : seules des URL
    générées par route() et l'identifiant de l'utilisateur (clé du tri
    personnel mémorisé, D-20) sont transmis, en attributs data-*. L'URL du
    PDF est relative : le téléchargement garde le schéma et l'hôte de la page.

    Mise en page LD14 (sous-lot D.0) : la page occupe la hauteur de la
    fenêtre sans défiler (classes page-frise, page-frise__contenu et
    planning-app, resources/css/planning.css) ; le titre « Planification »
    est dans la barre d'outils de la frise, d'où hide-page-title. Le titre
    ci-dessous ne sert qu'avant le montage du composant ou sans JavaScript.
--}}
@extends('layouts.app')

@section('title', 'Planification')

@section('main-width', 'max-w-none')

@section('main-spacing', 'page-frise__contenu')

@section('body-class', 'page-frise')

@section('hide-page-title', '1')

@section('content')
    <div id="planning-app" class="planning-app"
         data-people-schedule-url="{{ route('planning.people-schedule', absolute: false) }}"
         data-user-id="{{ auth()->id() }}"
         data-window-url="{{ route('planning.window') }}"
         data-refresh-url="{{ route('planning.window.refresh') }}"
         data-orders-url="{{ route('planning.orders.store') }}"
         data-order-reset-url="{{ route('planning.order.reset') }}"
         data-operations-url="{{ route('planning.operations.store') }}"
         data-hr-entries-url="{{ route('planning.hr-entries.store') }}"
         @can('import', App\Models\ManufacturingOrder::class) data-import-preview-url="{{ route('planning.orders.import.preview') }}" data-import-url="{{ route('planning.orders.import') }}" @endcan
         data-login-url="{{ route('login') }}">
        <h1 class="titre-page">Planification</h1>
        <p class="text-sm">Chargement de la frise…</p>
        <noscript>
            <p>La frise de planification nécessite JavaScript.</p>
        </noscript>
    </div>

    @vite('resources/js/planning/main.js')
@endsection
