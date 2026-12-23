<script setup>
/*
 * Poignée entre la colonne des OF et la timeline (D-21) : on la tire (souris,
 * doigt) ou on la déplace au clavier (flèches ; Début et Fin pour les bornes).
 * Échap annule un glissement en cours (useResizeHandle.js).
 *
 * La largeur est posée en variable CSS sur la racine de la frise, sans passer
 * par PlanningApp : les lignes ne sont pas recalculées pendant le geste. Le
 * choix est mémorisé par utilisateur ; une fenêtre étroite borne l'affichage
 * sans modifier ce choix.
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { clampSize, parseSize, widthLimits } from './frameSizes.js';
import { useResizeHandle } from './useResizeHandle.js';
import { readPreference, writePreference } from './userPreferences.js';

const props = defineProps({
    // Racine de la frise, qui porte --planning-order-width.
    target: { type: Object, default: null },
    userId: { type: String, default: '' },
});

const PREFERENCE = 'order-column-width';
const VARIABLE = '--planning-order-width';
const FALLBACK_REM = 15;

const chosen = ref(parseSize(readPreference(PREFERENCE, props.userId)));
const rem = ref(16);
const defaultWidth = ref(FALLBACK_REM * rem.value);
const frameWidth = ref(Infinity);

const limits = computed(() => widthLimits(rem.value, defaultWidth.value, frameWidth.value));
const width = computed(() => clampSize(chosen.value ?? defaultWidth.value, limits.value));

const { drag, onPointerDown, onPointerMove, onPointerUp, cancelDrag, onKeydown } = useResizeHandle({
    chosen,
    size: width,
    limits,
    step: rem,
    coordinate: 'clientX',
    sign: 1,
    less: 'ArrowLeft',
    more: 'ArrowRight',
    save: () => writePreference(PREFERENCE, props.userId, chosen.value),
});

let observer = null;

onMounted(() => {
    const element = props.target;

    if (!element) {
        return;
    }

    // Largeur par défaut : celle de planning.css, lue avant de la remplacer.
    rem.value = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    defaultWidth.value = (parseFloat(getComputedStyle(element).getPropertyValue(VARIABLE)) || FALLBACK_REM) * rem.value;
    frameWidth.value = element.clientWidth || Infinity;

    if (typeof ResizeObserver === 'function') {
        observer = new ResizeObserver(() => {
            frameWidth.value = element.clientWidth || Infinity;
        });
        observer.observe(element);
    }

    watch(
        () => (chosen.value === null ? null : width.value),
        (value) => {
            if (value === null) {
                element.style.removeProperty(VARIABLE);
            } else {
                element.style.setProperty(VARIABLE, `${value}px`);
            }
        },
        { immediate: true },
    );
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div
        class="planning-resizer"
        :class="{ 'is-dragging': drag }"
        role="separator"
        tabindex="0"
        aria-orientation="vertical"
        aria-label="Largeur de la colonne des OF"
        :aria-valuemin="limits.min"
        :aria-valuemax="limits.max"
        :aria-valuenow="width"
        :aria-valuetext="`${width} pixels`"
        title="Glisser pour changer la largeur de la colonne des OF (ou flèches gauche et droite)"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerUp"
        @pointercancel="cancelDrag"
        @keydown="onKeydown"
    ></div>
</template>
