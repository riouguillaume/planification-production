<script setup>
/*
 * Barre d'une opération, en lecture seule au lot C (C-8, C-11) : ni clic,
 * ni focus, ni touche Entrée. Nom et couleur actuels du type ; le texte
 * accessible et l'info-bulle donnent le type, le numéro d'OF et la période
 * réelle ; repère au bord si l'opération continue hors de la fenêtre (C-10).
 *
 * Position : variables CSS posées par :style en objet, que Vue applique par
 * le CSSOM (style.setProperty) et non par un attribut style : compatible
 * avec la CSP style-src 'self' (ADR 0008, 0009).
 */
import { computed } from 'vue';
import { periodLabel } from './time.js';

const props = defineProps({
    bar: { type: Object, required: true },
    type: { type: Object, default: null },
    orderNumber: { type: String, required: true },
    windowStart: { type: Number, required: true },
});

const name = computed(() => props.type?.name ?? 'Type inconnu');

// Clé de palette du lot A (sky_blue) → classe couleur-operation-sky-blue.
const colorClass = computed(() => `couleur-operation-${(props.type?.color ?? 'gray').replace(/_/g, '-')}`);

const description = computed(() => {
    const { operation, continuesBefore, continuesAfter } = props.bar;
    let text = `${name.value}, OF ${props.orderNumber}, ${periodLabel(operation.start, operation.end)}`;

    if (continuesBefore && continuesAfter) {
        text += ' (déborde de la période affichée des deux côtés)';
    } else if (continuesBefore) {
        text += ' (commence avant la période affichée)';
    } else if (continuesAfter) {
        text += ' (se poursuit après la période affichée)';
    }

    return text;
});

const position = computed(() => ({
    '--start': props.bar.start - props.windowStart,
    '--span': props.bar.end - props.bar.start,
    '--track': props.bar.track,
}));
</script>

<template>
    <li
        class="planning-bar"
        :class="[
            colorClass,
            { 'continues-before': bar.continuesBefore, 'continues-after': bar.continuesAfter },
        ]"
        :style="position"
        :title="description"
    >
        <span v-if="bar.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <span class="planning-bar__name" aria-hidden="true">{{ name }}</span>
        <span class="sr-only">{{ description }}</span>
        <span v-if="bar.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
    </li>
</template>
