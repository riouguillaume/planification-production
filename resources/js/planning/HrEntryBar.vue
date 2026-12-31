<script setup>
/*
 * Barre d'une entrée RH dans le tableau des ressources (section 21, LK5) :
 * couleur pleine de la catégorie, icône de calendrier, nom de la catégorie seul.
 * Contrairement à une opération (ResourceBar), c'est un bouton : clic ou
 * Entrée ouvre la fenêtre « Entrée RH » (LK3). Si `editable`, elle se déplace
 * par le corps et s'étire par les poignées de bord, comme une opération sur
 * la frise (OperationBar) ; poignées visibles au survol, ou au doigt sur la
 * barre sélectionnée (planning.css) ; `preview` : période prévue pendant ce geste ;
 * `busy` : enregistrement en cours, aucun geste.
 *
 * Le clic du pointeur est décidé par le geste (moins de 4 px) ; l'événement
 * click ne sert qu'au clavier et aux aides techniques (detail à 0).
 *
 * Position par variables CSS posées en :style objet (CSSOM, CSP, ADR 0008).
 */
import { computed, ref } from 'vue';
import { colorStyle } from './colors.js';
import LineIcon from './LineIcon.vue';
import { shownPeriod } from './gestures.js';
import { overflowLabel } from './resources.js';
import { periodLabel } from './time.js';

const props = defineProps({
    bar: { type: Object, required: true },
    category: { type: Object, default: null },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    editable: { type: Boolean, default: false },
    busy: { type: Boolean, default: false },
    preview: { type: Object, default: null },
});

const emit = defineEmits(['open', 'gesture']);

const element = ref(null);

const entry = computed(() => props.bar.operation.hrEntry);
const name = computed(() => props.category?.name ?? 'Catégorie inconnue');
const description = computed(
    () => `${name.value}, ${periodLabel(entry.value.start, entry.value.end)}${overflowLabel(props.bar)}`,
);
const shown = computed(() => shownPeriod(props.bar, props.preview, props.windowStart, props.windowEnd));
const handles = computed(() => props.editable && !props.busy);

const position = computed(() => ({
    ...colorStyle(props.category?.color),
    '--start': shown.value.start - props.windowStart,
    '--span': Math.max(0, shown.value.end - shown.value.start),
    '--track': props.bar.track,
}));

function onPointerDown(kind, event) {
    if (handles.value) {
        emit('gesture', kind, entry.value, event, element.value);
    }
}

function onClick(event) {
    if (event.detail === 0 && !props.busy) {
        emit('open', entry.value, element.value);
    }
}
</script>

<template>
    <button
        ref="element"
        type="button"
        class="planning-resource-bar planning-hr-bar couleur-type"
        :class="{
            'continues-before': shown.continuesBefore,
            'continues-after': shown.continuesAfter,
            'is-editable': editable,
            'is-busy': busy,
            'is-previewing': preview !== null,
            'is-out-of-view': shown.end <= shown.start,
        }"
        :style="position"
        :title="description"
        :aria-label="`${description}. Modifier`"
        :data-hr-entry-id="entry.id"
        :aria-disabled="busy ? 'true' : null"
        @pointerdown="onPointerDown('move', $event)"
        @click="onClick"
    >
        <span
            v-if="handles && !shown.continuesBefore"
            class="planning-bar__handle planning-bar__handle--start"
            aria-hidden="true"
            @pointerdown.stop="onPointerDown('resize-start', $event)"
        ></span>
        <span v-if="shown.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <LineIcon name="calendar" />
        <span class="planning-bar__name">{{ name }}</span>
        <span v-if="shown.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
        <span
            v-if="handles && !shown.continuesAfter"
            class="planning-bar__handle planning-bar__handle--end"
            aria-hidden="true"
            @pointerdown.stop="onPointerDown('resize-end', $event)"
        ></span>
    </button>
</template>
