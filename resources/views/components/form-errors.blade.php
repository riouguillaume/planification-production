{{--
    Récapitulatif des erreurs d'un formulaire, annoncé par les lecteurs d'écran.
    Chaque message est aussi affiché sous le champ concerné ; le récapitulatif
    couvre en plus les erreurs sans champ visible (jeton expiré, limite d'essais…).
--}}
@props(['bag' => 'default'])
@if ($errors->getBag($bag)->any())
    <x-alerte type="erreur" role="alert">
        <p class="font-semibold">Le formulaire contient des erreurs :</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->getBag($bag)->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-alerte>
@endif
