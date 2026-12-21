@extends('layouts.guest')

@section('title', 'Configuration de la double authentification')

@section('content')
    @if ($step === 'start')
        <p>La double authentification est obligatoire. Installez une application d'authentification (TOTP) sur votre téléphone, puis lancez la configuration.</p>

        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button type="submit">Configurer la double authentification</button>
        </form>
    @elseif ($step === 'confirm')
        <p>Scannez ce QR code avec votre application d'authentification, puis saisissez le code à 6 chiffres affiché.</p>

        <div>{!! $qrCodeSvg !!}</div>

        <p>Saisie manuelle de la clé : <code>{{ $secretKey }}</code></p>

        @if ($errors->confirmTwoFactorAuthentication->any())
            <ul role="alert">
                @foreach ($errors->confirmTwoFactorAuthentication->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('two-factor.confirm') }}">
            @csrf
            <p>
                <label for="code">Code à 6 chiffres</label>
                <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus>
            </p>
            <button type="submit">Confirmer</button>
        </form>
    @else
        <p>La double authentification est activée. Conservez ces codes de secours en lieu sûr : chacun permet une seule connexion si vous perdez votre téléphone.</p>

        <ul>
            @foreach ($recoveryCodes as $code)
                <li><code>{{ $code }}</code></li>
            @endforeach
        </ul>

        <p><a href="{{ route('dashboard') }}">Accéder à l'application</a></p>
    @endif

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Se déconnecter</button>
    </form>
@endsection
