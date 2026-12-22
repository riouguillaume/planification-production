<script setup>
/*
 * Palette des types d'opération (LD1 ; emplacement réservé par la refonte
 * LD14). Bande fine entre la barre d'outils et la frise : une pastille par
 * type actif (nom et couleur du type), triée par nom (paletteTypes de
 * useOperationEditing). Un type archivé n'y figure pas.
 *
 * Une pastille se glisse sur la piste d'une ligne d'OF (LD2) : pointerdown
 * transmis au parent, qui pilote le geste. Les pastilles ne sont pas
 * focalisables : au clavier, la création passe par « Ajouter une
 * opération… » du menu d'une ligne (LD7), ce que rappelle l'aide reliée.
 * `touch-action: none` (planning.css) : le doigt glisse la pastille (LD12).
 */
import { useId } from 'vue';

defineProps({
    types: { type: Array, default: () => [] },
});

const emit = defineEmits(['start']);

const hintId = useId();

function colorClass(type) {
    return `couleur-operation-${(type.color ?? 'gray').replace(/_/g, '-')}`;
}

function onPointerDown(type, event) {
    emit('start', type, event);
}
</script>

<template>
    <ul class="planning-palette" aria-label="Types d'opération" :aria-describedby="types.length ? hintId : null">
        <li
            v-for="type in types"
            :key="type.id"
            class="planning-palette__item"
            :class="colorClass(type)"
            :title="`Glisser sur la ligne d'un OF pour créer une opération « ${type.name} » d'une demi-journée`"
            :data-type-id="type.id"
            @pointerdown="onPointerDown(type, $event)"
        >
            {{ type.name }}
        </li>
    </ul>
    <p v-if="types.length" :id="hintId" class="sr-only">
        Glissez un type sur la ligne d'un OF pour créer une opération d'une demi-journée. Au clavier : menu Actions
        d'une ligne, « Ajouter une opération… ».
    </p>
</template>
