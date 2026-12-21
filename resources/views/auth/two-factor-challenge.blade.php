@extends('layouts.guest')

@section('title', 'Double authentification')

@section('content')
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf

        <p>
            <label for="code">Code à 6 chiffres de votre application d'authentification</label>
            <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
        </p>

        <p>
            <label for="recovery_code">Ou un code de secours</label>
            <input id="recovery_code" type="text" name="recovery_code" autocomplete="off">
        </p>

        <button type="submit">Valider</button>
    </form>
@endsection
