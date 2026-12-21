<script setup>
// Palette externe des types d'opérations, à glisser sur la ligne d'un OF (E7).
// Format de transfert imposé par vis-timeline : JSON dans le type « text »,
// avec au moins « content » ; le prototype maison lit le même format.
defineProps({
    types: { type: Array, required: true },
    // Type armé au clavier (prototype maison uniquement), ou null.
    typeArme: { type: Number, default: null },
    avecClavier: { type: Boolean, default: false },
});
const emit = defineEmits(['armer']);

function debutGlisser(event, type) {
    event.dataTransfer.effectAllowed = 'copyMove';
    event.dataTransfer.setData('text', JSON.stringify({ content: type.nom, type: 'range', typeId: type.id }));
}
</script>

<template>
    <aside class="palette" aria-labelledby="titre-palette">
        <h2 id="titre-palette">Types d'opérations</h2>
        <p class="aide">Glisser un type sur la ligne d'un OF.</p>
        <ul>
            <li
                v-for="type in types"
                :key="type.id"
                :class="`couleur-${type.couleur}`"
                draggable="true"
                :tabindex="avecClavier ? 0 : -1"
                :role="avecClavier ? 'button' : undefined"
                :aria-pressed="avecClavier ? String(typeArme === type.id) : undefined"
                @dragstart="debutGlisser($event, type)"
                @keydown.enter.prevent="emit('armer', type.id)"
                @keydown.space.prevent="emit('armer', type.id)"
            >
                {{ type.nom }}
            </li>
        </ul>
        <p v-if="avecClavier" class="aide">
            Au clavier : Entrée sur un type pour l'armer, puis Entrée sur une cellule de la frise.
        </p>
    </aside>
</template>
