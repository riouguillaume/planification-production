<script setup>
/*
 * Ascenseur vertical d'une zone de la frise, posé juste à droite de la
 * colonne des noms (demande de l'utilisateur, 2026-12-22). Une barre native
 * ne peut être qu'au bord droit de la zone et disparaît sur tablette : elle
 * est masquée (planning.css) et remplacée par celui-ci, toujours visible
 * quand la zone défile.
 *
 * Réservé au pointeur (aria-hidden) : molette, doigt et clavier font défiler
 * la zone elle-même, dont l'ascenseur suit la position.
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    // Zone qui défile ; son premier enfant porte tout le contenu.
    target: { type: Object, default: null },
    // En-tête fixe de la zone : l'ascenseur commence en dessous.
    headerSelector: { type: String, required: true },
});

const MIN_THUMB = 32;
const LINE_HEIGHT = 40;

const size = ref({ header: 0, view: 0, content: 0 });
const top = ref(0);
const drag = ref(null);
const rail = ref(null);

const maxScroll = computed(() => size.value.content - size.value.view);
const scrollable = computed(() => maxScroll.value > 1);
const track = computed(() => Math.max(0, size.value.view - size.value.header));
const thumb = computed(() => {
    const share = track.value / Math.max(1, size.value.content - size.value.header);

    return Math.min(track.value, Math.max(MIN_THUMB, track.value * share));
});
const offset = computed(() =>
    scrollable.value ? (Math.min(top.value, maxScroll.value) / maxScroll.value) * (track.value - thumb.value) : 0,
);

function measure() {
    const element = props.target;

    if (element) {
        size.value = {
            header: element.querySelector(props.headerSelector)?.offsetHeight ?? 0,
            view: element.clientHeight,
            content: element.scrollHeight,
        };
        top.value = element.scrollTop;
    }
}

function follow() {
    top.value = props.target.scrollTop;
}

function onPointerDown(event) {
    if (event.button !== 0) {
        return;
    }

    event.preventDefault();

    // Hors du curseur : une page vers le haut ou vers le bas.
    if (!event.target.closest('.planning-rail__thumb')) {
        const y = event.clientY - rail.value.getBoundingClientRect().top;
        props.target.scrollTop += (y < offset.value ? -1 : 1) * track.value;

        return;
    }

    rail.value.setPointerCapture?.(event.pointerId);
    drag.value = { pointerId: event.pointerId, y: event.clientY, top: props.target.scrollTop };
}

function onPointerMove(event) {
    const travel = track.value - thumb.value;

    if (drag.value?.pointerId === event.pointerId && travel > 0) {
        props.target.scrollTop = drag.value.top + ((event.clientY - drag.value.y) * maxScroll.value) / travel;
    }
}

function onPointerEnd() {
    drag.value = null;
}

// La molette au-dessus de l'ascenseur fait défiler la zone (deltaMode : pixels, lignes ou pages).
function onWheel(event) {
    props.target.scrollTop += event.deltaY * [1, LINE_HEIGHT, track.value][event.deltaMode];
}

let detach = () => {};

// La zone n'est connue qu'après le premier affichage du parent.
watch(
    () => props.target,
    (element) => {
        detach();

        if (!element) {
            detach = () => {};

            return;
        }

        measure();
        element.addEventListener('scroll', follow, { passive: true });
        const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(measure) : null;
        observer?.observe(element);
        observer?.observe(element.firstElementChild);
        detach = () => {
            element.removeEventListener('scroll', follow);
            observer?.disconnect();
        };
    },
    { immediate: true, flush: 'post' },
);

onBeforeUnmount(() => detach());
</script>

<template>
    <div
        v-show="scrollable"
        ref="rail"
        class="planning-rail"
        :class="{ 'is-dragging': drag }"
        :style="{ '--rail-top': `${size.header}px`, '--thumb-top': `${offset}px`, '--thumb-height': `${thumb}px` }"
        aria-hidden="true"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerEnd"
        @pointercancel="onPointerEnd"
        @wheel.passive="onWheel"
    >
        <div class="planning-rail__thumb"></div>
    </div>
</template>
