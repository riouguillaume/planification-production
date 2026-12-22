{{--
    Recherche dans une liste du paramétrage, sur les lignes affichées
    (resources/js/settings-list.js, qui retire l'attribut hidden : sans
    JavaScript, la liste entière reste affichée sans recherche).
--}}
@props(['label'])
<div class="mb-4 max-w-md" role="search" data-list-search hidden>
    <label for="recherche-liste" class="sr-only">{{ $label }}</label>
    <div class="champ-zone champ-zone--icone">
        <x-icone nom="recherche" class="champ-zone__icone" />
        <input id="recherche-liste" type="search" class="champ" placeholder="{{ $label }}…" autocomplete="off" spellcheck="false">
    </div>
    <p class="sr-only" role="status"></p>
</div>
