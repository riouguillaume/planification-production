<script setup>
/*
 * Barre d'une opération dans le tableau des ressources (LE3) : couleur du
 * type, libellé « numéro d'OF · client · intitulé » (client ou intitulé
 * absent : omis), tronqué si la barre est étroite, empilée comme sur la frise.
 * Consultation seule (E-5) : ni focus, ni geste, ni fenêtre ; l'info-bulle
 * et le texte accessible donnent le libellé entier, le type, la période réelle, le débordement et, le
 * cas échéant, la double affectation de la ressource (LE4).
 *
 * `preview` : période prévue pendant un geste sur la frise (lot D), dessinée
 * à la place de la période enregistrée ; l'empilement et le repère de double
 * affectation sont recalculés à l'enregistrement.
 *
 * Position par variables CSS posées en :style objet (CSSOM, CSP, ADR 0008).
 */
import { computed } from 'vue';
import { periodLabel } from './time.js';
import DoubleAssignmentMark from './DoubleAssignmentMark.vue';

const props = defineProps({
    bar: { type: Object, required: true },
    type: { type: Object, default: null },
    order: { type: Object, default: null },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    preview: { type: Object, default: null },
    // Texte du repère de double affectation, ou chaîne vide.
    conflict: { type: String, default: '' },
});

const typeName = computed(() => props.type?.name ?? 'Type inconnu');
const name = computed(() =>
    [props.order?.number, props.order?.customer, props.order?.description].filter(Boolean).join(' · '),
);
const colorClass = computed(() => `couleur-operation-${(props.type?.color ?? 'gray').replace(/_/g, '-')}`);

const shown = computed(() => {
    const { preview, bar, windowStart, windowEnd } = props;

    if (!preview) {
        return bar;
    }

    return {
        start: Math.max(preview.start, windowStart),
        end: Math.min(preview.end, windowEnd),
        continuesBefore: preview.start < windowStart,
        continuesAfter: preview.end > windowEnd,
    };
});

const description = computed(() => {
    const { operation, continuesBefore, continuesAfter } = props.bar;
    let text = `${name.value}, ${typeName.value}, ${periodLabel(operation.start, operation.end)}`;

    if (continuesBefore && continuesAfter) {
        text += ' (déborde de la période affichée des deux côtés)';
    } else if (continuesBefore) {
        text += ' (commence avant la période affichée)';
    } else if (continuesAfter) {
        text += ' (se poursuit après la période affichée)';
    }

    return props.conflict ? `${text}, ${props.conflict}` : text;
});

const position = computed(() => ({
    '--start': shown.value.start - props.windowStart,
    '--span': Math.max(0, shown.value.end - shown.value.start),
    '--track': props.bar.track,
}));
</script>

<template>
    <div
        class="planning-resource-bar"
        :class="[
            colorClass,
            {
                'continues-before': shown.continuesBefore,
                'continues-after': shown.continuesAfter,
                'is-previewing': preview !== null,
                'is-out-of-view': shown.end <= shown.start,
                'has-conflict': conflict !== '',
            },
        ]"
        :style="position"
        :title="description"
        :data-resource-operation-id="bar.operation.id"
    >
        <span v-if="shown.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <DoubleAssignmentMark v-if="conflict" :label="conflict" :announce="false" />
        <span class="planning-bar__name" aria-hidden="true">{{ name }}</span>
        <span class="sr-only">{{ description }}</span>
        <span v-if="shown.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
    </div>
</template>
