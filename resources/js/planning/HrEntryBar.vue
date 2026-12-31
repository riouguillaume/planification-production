<script setup>
/*
 * Barre d'une entrée RH dans le tableau des ressources (section 21, LK5) :
 * couleur pleine de la catégorie, bords hachurés, nom de la catégorie seul.
 * Contrairement à une opération (ResourceBar), c'est un bouton : clic ou
 * Entrée ouvre la fenêtre « Entrée RH » (LK3).
 *
 * Position par variables CSS posées en :style objet (CSSOM, CSP, ADR 0008).
 */
import { computed } from 'vue';
import { colorStyle } from './colors.js';
import { overflowLabel } from './resources.js';
import { periodLabel } from './time.js';

const props = defineProps({
    bar: { type: Object, required: true },
    category: { type: Object, default: null },
    windowStart: { type: Number, required: true },
});

const emit = defineEmits(['open']);

const entry = computed(() => props.bar.operation.hrEntry);
const name = computed(() => props.category?.name ?? 'Catégorie inconnue');
const description = computed(
    () => `${name.value}, ${periodLabel(entry.value.start, entry.value.end)}${overflowLabel(props.bar)}`,
);
const position = computed(() => ({
    ...colorStyle(props.category?.color),
    '--start': props.bar.start - props.windowStart,
    '--span': props.bar.end - props.bar.start,
    '--track': props.bar.track,
}));
</script>

<template>
    <button
        type="button"
        class="planning-resource-bar planning-hr-bar couleur-type"
        :class="{ 'continues-before': bar.continuesBefore, 'continues-after': bar.continuesAfter }"
        :style="position"
        :title="description"
        :aria-label="`${description}. Modifier`"
        :data-hr-entry-id="entry.id"
        @click="emit('open', entry, $event.currentTarget)"
    >
        <span v-if="bar.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <span class="planning-bar__name">{{ name }}</span>
        <span v-if="bar.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
    </button>
</template>
