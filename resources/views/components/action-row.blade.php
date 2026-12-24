{{--
    Ligne d'action d'une page de réglages : icône, titre et courte description
    à gauche, action à droite (sous le texte sur écran étroit). Contenu : la
    description ; « action » : le bouton, le lien ou le formulaire ; « suite » :
    contenu facultatif sur toute la largeur, sous la ligne.
--}}
@props(['icone', 'titre', 'action' => null, 'suite' => null])
<div {{ $attributes->class('ligne-action') }} data-action-row>
    <span class="ligne-action__icone"><x-icone :nom="$icone" /></span>
    <div class="ligne-action__texte">
        <h3 class="ligne-action__titre">{{ $titre }}</h3>
        <p class="ligne-action__description">{{ $slot }}</p>
    </div>
    @if ($action)
        <div class="ligne-action__action">{{ $action }}</div>
    @endif
    @if ($suite)
        <div class="ligne-action__suite">{{ $suite }}</div>
    @endif
</div>
