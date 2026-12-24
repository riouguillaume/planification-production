{{--
    Champ de formulaire : libellé visible au-dessus, aide facultative, message
    d'erreur sous le champ relié par aria-describedby (DESIGN_SYSTEM.md, « Champs »).
    Les attributs supplémentaires (required, autocomplete…) sont transmis à l'input.
    « bag » désigne le sac d'erreurs nommé éventuel (ex. updatePassword).
    « icone » : icône décorative à gauche dans le champ.
    « reveal » : libellé du bouton œil d'un mot de passe (« Afficher le mot de
    passe ») ; bouton masqué sans JavaScript (resources/js/password-reveal.js).
    « compteur » : nombre de caractères saisis, à droite dans le champ
    (demande « maxlength » ; affiché par resources/js/char-counter.js).
    Contenu « action » : lien aligné à droite du libellé.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'bag' => 'default',
    'icone' => null,
    'reveal' => null,
    'action' => null,
    'compteur' => false,
])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $hintId = $hint ? $id.'-aide' : null;
    $errorId = $error ? $id.'-erreur' : null;
    $describedBy = trim($hintId.' '.$errorId);
@endphp
<div class="relative mb-5">
    <label for="{{ $id }}" class="libelle">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $hintId }}" class="aide">{{ $hint }}</p>
    @endif
    <div @class(['champ-zone', 'champ-zone--icone' => $icone, 'champ-zone--oeil' => $reveal, 'champ-zone--compteur' => $compteur])>
        @if ($icone)
            <x-icone :nom="$icone" class="champ-zone__icone" />
        @endif
        <input
            id="{{ $id }}"
            type="{{ $type }}"
            name="{{ $name }}"
            @if ($value !== null) value="{{ $value }}" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{-- Mot de passe affichable : ni correcteur (envoi possible à un service tiers) ni majuscule automatique. --}}
            @if ($reveal) spellcheck="false" autocapitalize="off" autocorrect="off" @endif
            {{ $attributes->class('champ') }}
        >
        @if ($compteur)
            <span class="champ-zone__compteur" data-char-counter aria-hidden="true" hidden></span>
        @endif
        @if ($reveal)
            <button type="button" class="champ-zone__oeil" data-password-reveal aria-controls="{{ $id }}" aria-pressed="false" aria-label="{{ $reveal }}" title="{{ $reveal }}" hidden>
                <x-icone nom="oeil" class="icone-oeil" />
                <x-icone nom="oeil-barre" class="icone-oeil-barre" />
            </button>
        @endif
    </div>
    @if ($error)
        <x-form.error :id="$errorId" :message="$error" />
    @endif
    {{-- Après le champ : Tab va de l'e-mail au mot de passe sans passer par le lien. --}}
    @if ($action)
        <div class="absolute top-0 right-0">{{ $action }}</div>
    @endif
</div>
