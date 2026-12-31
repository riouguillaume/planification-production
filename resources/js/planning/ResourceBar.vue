<script setup>
/*
 * Barre d'une opération dans le tableau des ressources (LE3) : couleur du
 * type, libellé « numéro d'OF · client · intitulé » (client ou intitulé
 * absent, ou client déjà cité dans l'intitulé : omis), tronqué si la barre est étroite, empilée comme sur la frise.
 * Consultation seule (E-5) : ni focus, ni geste, ni fenêtre ; l'info-bulle
 * et le texte accessible donnent le libellé entier, le type, la période réelle, le débordement et, le
 * cas échéant, la double affectation de la ressource (LE4).
 *
 * `preview` : période prévue pendant un geste sur la frise (lot D), dessinée
 * à la place de la période enregistrée ; l'empilement et le repère de double
 * affectation sont recalculés à l'enregistrement.
 *
 * `mark` : repère « ! » et mention dans l'info-bulle (machines). Pour une
 * personne, le badge de la ligne et sa fenêtre les remplacent ; seul le texte
 * accessible garde la mention.
 *
 * `overlaps` : périodes en double affectation d'une personne, soulignées dans
 * la barre ; masquées pendant un geste sur cette opération, et recalculées à
 * l'enregistrement pour les autres.
 *
 * Position par variables CSS posées en :style objet (CSSOM, CSP, ADR 0008).
 */
import { computed } from 'vue';
import { colorStyle } from './colors.js';
import { shownPeriod } from './gestures.js';
import { orderLabel, orderLabelDetails } from './orderLabel.js';
import { overflowLabel } from './resources.js';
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
    mark: { type: Boolean, default: true },
    // [{ start, end }]
    overlaps: { type: Array, default: () => [] },
});

const typeName = computed(() => props.type?.name ?? 'Type inconnu');
const name = computed(() => orderLabel(props.order));

const shown = computed(() => shownPeriod(props.bar, props.preview, props.windowStart, props.windowEnd));

const description = computed(() => {
    const { operation } = props.bar;

    return `${name.value}, ${typeName.value}, ${periodLabel(operation.start, operation.end)}${overflowLabel(props.bar)}`;
});

// Position dans la barre, limitée à la période affichée.
const underlines = computed(() => {
    const { start, end } = shown.value;

    return props.preview
        ? []
        : props.overlaps
              .map((overlap) => ({ from: Math.max(overlap.start, start), to: Math.min(overlap.end, end) }))
              .filter(({ from, to }) => to > from)
              .map(({ from, to }) => ({ '--from': from - start, '--length': to - from }));
});

const accessibleText = computed(() => (props.conflict ? `${description.value}, ${props.conflict}` : description.value));

const position = computed(() => ({
    ...colorStyle(props.type?.color),
    '--start': shown.value.start - props.windowStart,
    '--span': Math.max(0, shown.value.end - shown.value.start),
    '--track': props.bar.track,
}));
</script>

<template>
    <div
        class="planning-resource-bar couleur-type"
        :class="[
            {
                'continues-before': shown.continuesBefore,
                'continues-after': shown.continuesAfter,
                'is-previewing': preview !== null,
                'is-out-of-view': shown.end <= shown.start,
                'has-conflict': conflict !== '',
            },
        ]"
        :style="position"
        :title="mark ? accessibleText : description"
        :data-resource-operation-id="bar.operation.id"
    >
        <span v-if="shown.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <DoubleAssignmentMark v-if="conflict && mark" :label="conflict" :announce="false" />
        <span class="planning-bar__name" aria-hidden="true"><span class="planning-bar__reference">{{ order?.number }}</span>{{ orderLabelDetails(order) }}</span>
        <span class="sr-only">{{ accessibleText }}</span>
        <span v-if="shown.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
        <span
            v-for="underline in underlines"
            :key="underline['--from']"
            class="planning-bar__overlap"
            :style="underline"
            data-overlap
            aria-hidden="true"
        ></span>
    </div>
</template>
