<script setup>
/*
 * Poignée entre la zone des OF et le tableau des ressources (D-22) :
 * équivalent vertical de ColumnResizer. Vers le haut, le tableau gagne de la
 * place ; la zone des OF, limitée à 10 lignes, en montre moins et défile.
 *
 * Sans choix, le partage automatique de planning.css s'applique. Sinon, la
 * hauteur est posée en variable CSS sur le cadre et la classe `is-set` l'active
 * sur les deux zones voisines, sans passer par PlanningApp. Le choix est
 * mémorisé par utilisateur ; une fenêtre basse borne l'affichage sans le
 * modifier.
 *
 * À placer dans le cadre, entre la zone des OF et le tableau.
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { clampSize, heightLimits, parseSize } from './frameSizes.js';
import { useResizeHandle } from './useResizeHandle.js';
import { readPreference, writePreference } from './userPreferences.js';

const props = defineProps({
    userId: { type: String, default: '' },
});

const PREFERENCE = 'resources-height';
const VARIABLE = '--planning-resources-height';

const handle = ref(null);
const chosen = ref(parseSize(readPreference(PREFERENCE, props.userId)));
const rem = ref(16);
// Hauteur à partager, bornes de la zone des OF et sa hauteur actuelle.
const space = ref({ available: 0, ordersMin: 0, ordersMax: Infinity, orders: 0 });

const limits = computed(() => heightLimits(rem.value, space.value));
const height = computed(() => clampSize(chosen.value ?? space.value.available - space.value.orders, limits.value));

const { drag, onPointerDown, onPointerMove, onPointerUp, cancelDrag, onKeydown } = useResizeHandle({
    chosen,
    size: height,
    limits,
    step: rem,
    coordinate: 'clientY',
    sign: -1,
    less: 'ArrowDown',
    more: 'ArrowUp',
    save: () => writePreference(PREFERENCE, props.userId, chosen.value),
});

let observer = null;
let frame = null;

function measure() {
    const orders = handle.value.previousElementSibling;
    const style = getComputedStyle(orders);
    // Bornes de planning.css : une ligne au moins, dix au plus, sous l'échelle.
    const oneRow = parseFloat(style.minHeight) || 0;
    const tenRows = parseFloat(style.maxHeight) || Infinity;
    const row = Number.isFinite(tenRows) ? (tenRows - oneRow) / 9 : 0;
    const scrollbar = frame.querySelector('.planning-hscroll')?.offsetHeight ?? 0;

    space.value = {
        available: frame.clientHeight - handle.value.offsetHeight - scrollbar,
        // La poignée laisse toujours deux lignes d'OF.
        ordersMin: oneRow + row,
        ordersMax: tenRows,
        orders: orders.offsetHeight,
    };
}

onMounted(() => {
    frame = handle.value.parentElement;
    rem.value = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    measure();

    if (typeof ResizeObserver === 'function') {
        observer = new ResizeObserver(measure);
        [frame, handle.value.previousElementSibling, frame.querySelector('.planning-hscroll')]
            .filter(Boolean)
            .forEach((element) => observer.observe(element));
    }

    watch(height, (value) => frame.style.setProperty(VARIABLE, `${value}px`), { immediate: true });
});

onBeforeUnmount(() => {
    observer?.disconnect();
    frame?.style.removeProperty(VARIABLE);
});
</script>

<template>
    <div
        ref="handle"
        class="planning-splitter"
        :class="{ 'is-dragging': drag, 'is-set': chosen !== null }"
        role="separator"
        tabindex="0"
        aria-orientation="horizontal"
        aria-label="Hauteur du tableau des ressources"
        :aria-valuemin="limits.min"
        :aria-valuemax="limits.max"
        :aria-valuenow="height"
        :aria-valuetext="`${height} pixels`"
        title="Glisser pour changer la hauteur du tableau des ressources (ou flèches haut et bas)"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerUp"
        @pointercancel="cancelDrag"
        @keydown="onKeydown"
    ></div>
</template>
