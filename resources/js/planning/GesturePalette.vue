<script setup>
/*
 * Palette de pastilles à glisser sur une ligne : types d'opération, au-dessus
 * de la frise (LD1, LD14), et catégories RH, sur la ligne des onglets du
 * tableau des ressources (section 21, LK3). Une pastille par élément actif
 * (nom et couleur), dans l'ordre reçu (paletteItems de gestures.js).
 *
 * pointerdown est transmis au parent, qui pilote le geste
 * (useTimelineGestures.js). Les pastilles ne sont pas focalisables : au
 * clavier, la création passe par une fenêtre, ce que rappelle l'aide reliée.
 * `touch-action: none` (planning.css) : le doigt glisse la pastille (LD12).
 */
import { useId } from 'vue';
import { colorStyle } from './colors.js';
import LineIcon from './LineIcon.vue';

// Deux racines : la classe du parent va sur la liste.
defineOptions({ inheritAttrs: false });

defineProps({
    items: { type: Array, default: () => [] },
    label: { type: String, required: true },
    hint: { type: String, required: true },
    // Info-bulle d'une pastille : (nom) => texte.
    titleOf: { type: Function, required: true },
    // Attribut qui porte l'identifiant d'une pastille.
    idAttribute: { type: String, required: true },
    // Icône à la couleur de l'élément, sur fond blanc ; vide : pastille de couleur pleine.
    icon: { type: String, default: '' },
});

const emit = defineEmits(['start']);

const hintId = useId();

function onPointerDown(item, event) {
    emit('start', item, event);
}
</script>

<template>
    <ul class="planning-palette" v-bind="$attrs" :aria-label="label" :aria-describedby="items.length ? hintId : null">
        <li
            v-for="item in items"
            :key="item.id"
            class="planning-palette__item"
            :class="icon ? 'planning-palette__item--icon' : 'couleur-type'"
            :style="colorStyle(item.color)"
            :title="titleOf(item.name)"
            v-bind="{ [idAttribute]: item.id }"
            @pointerdown="onPointerDown(item, $event)"
        >
            <LineIcon v-if="icon" :name="icon" />
            {{ item.name }}
        </li>
    </ul>
    <p v-if="items.length" :id="hintId" class="sr-only">{{ hint }}</p>
</template>
