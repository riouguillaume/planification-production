@extends('layouts.guest')

@section('title', 'Configuration de la double authentification')

@section('card_width', 'max-w-lg')

@section('content')
    @if ($step === 'start')
        <p class="mb-6">La double authentification est obligatoire. Installez une application d'authentification (TOTP) sur votre téléphone, puis lancez la configuration.</p>

        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button type="submit" class="bouton bouton-principal w-full">Configurer la double authentification</button>
        </form>
    @elseif ($step === 'confirm')
        <ol class="mb-6 list-decimal space-y-1 pl-5">
            <li>Scannez ce QR code avec votre application d'authentification.</li>
            <li>Saisissez ensuite le code à 6 chiffres affiché.</li>
        </ol>

        {{-- Fond blanc et marge de silence autour du QR code pour garantir sa lecture. --}}
        <div class="mb-4 flex justify-center">
            <div class="rounded-champ border border-bordure bg-fond p-4">{!! $qrCodeSvg !!}</div>
        </div>

        <div class="mb-6">
            <p class="aide">Impossible de scanner ? Saisie manuelle de la clé :</p>
            <p><code class="block rounded-champ bg-fond-alt px-3 py-2 text-center font-mono text-base tracking-wider break-all text-encre select-all">{{ $secretKey }}</code></p>
        </div>

        <x-form-errors bag="confirmTwoFactorAuthentication" />

        <form method="POST" action="{{ route('two-factor.confirm') }}">
            @csrf
            <x-form.field name="code" label="Code à 6 chiffres" bag="confirmTwoFactorAuthentication" icone="telephone" inputmode="numeric" autocomplete="one-time-code" required autofocus class="font-mono tracking-widest" />
            <button type="submit" class="bouton bouton-principal w-full">Confirmer</button>
        </form>
    @else
        <x-alerte type="alerte">
            <p class="font-semibold">Conservez ces codes de secours en lieu sûr.</p>
            <p class="mt-1">La double authentification est activée. Chacun de ces codes permet une seule connexion si vous perdez votre téléphone.</p>
        </x-alerte>

        @include('partials.recovery-codes', ['codes' => $recoveryCodes])

        <p><a href="{{ route('planning.index') }}" class="bouton bouton-principal w-full">Accéder à l'application</a></p>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
        @csrf
        <button type="submit" class="lien">Se déconnecter</button>
    </form>
@endsection
