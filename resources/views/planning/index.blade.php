{{--
    Frise de planification (spécification 002, lot C ; conception, § 3.1).
    Le composant Vue (resources/js/planning/main.js) se monte sur
    #planning-app et charge les données en JSON depuis data-window-url.
    Aucune donnée ni aucun script en ligne (CSP, ADR 0008) : seules des URL
    générées par route() sont transmises, en attributs data-*.
--}}
@extends('layouts.app')

@section('title', 'Planification')

@section('main-width', 'max-w-none')

@section('content')
    <div id="planning-app"
         data-window-url="{{ route('planning.window') }}"
         data-refresh-url="{{ route('planning.window.refresh') }}"
         data-orders-url="{{ route('planning.orders.store') }}"
         data-order-reset-url="{{ route('planning.order.reset') }}"
         data-login-url="{{ route('login') }}">
        <p class="text-sm">Chargement de la frise…</p>
        <noscript>
            <p>La frise de planification nécessite JavaScript.</p>
        </noscript>
    </div>

    @vite('resources/js/planning/main.js')
@endsection
