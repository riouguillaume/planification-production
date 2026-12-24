{{--
    Pastille d'une couleur quelconque « #RRGGBB » (ADR 0016). La couleur est
    un attribut de présentation SVG : la CSP interdit les styles en ligne
    (ADR 0008). Contenu facultatif : une icône, noire ou blanche selon le fond.
--}}
@props(['couleur'])
<span {{ $attributes->class(['pastille-couleur', 'pastille-couleur--texte-sombre' => App\Support\HexColor::needsDarkText($couleur)]) }}>
    <svg class="pastille-couleur__fond" aria-hidden="true" focusable="false"><rect width="100%" height="100%" fill="{{ $couleur }}" /></svg>
    {{ $slot }}
</span>
