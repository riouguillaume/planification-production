{{--
    Message d'état (erreur, succès, alerte, information). L'état n'est jamais
    porté par la couleur seule : icône et texte l'accompagnent toujours.
    Le rôle ARIA (status ou alert) est fourni par l'appelant.
--}}
@props(['type' => 'info'])
@php
    $couleur = [
        'erreur' => 'border-erreur text-erreur',
        'succes' => 'border-succes text-succes',
        'alerte' => 'border-alerte text-alerte',
        'info' => 'border-info text-info',
    ][$type] ?? 'border-info text-info';
@endphp
<div {{ $attributes->class(['mb-6 flex gap-3 rounded-champ border-l-4 bg-fond p-4 shadow-carte', $couleur]) }}>
    <x-icone :nom="$type" class="mt-0.5" />
    <div class="min-w-0 flex-1 text-texte">{{ $slot }}</div>
</div>
