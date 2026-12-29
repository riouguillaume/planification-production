<script setup>
/*
 * « Exporter PDF » (spécification 002, section 20) : planning des ressources
 * humaines de la journée ou de la semaine affichée, composé par le serveur.
 * En vue « Mois », sans export (LP2), le bouton est aria-disabled et
 * l'explique. Placé dans la bande de la palette : la barre d'outils est
 * pleine à 1440 px (V-6).
 */
import { computed } from 'vue';
import { windowLabel } from './time.js';

const props = defineProps({
    url: { type: String, required: true },
    view: { type: String, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    // Bascule « OF terminés » : l'export suit l'écran (LP6).
    showCompleted: { type: Boolean, required: true },
});

const UNAVAILABLE = 'Planning des ressources humaines : choisir la vue « Jour » ou « Semaine »';

const href = computed(() => {
    const parameters = new URLSearchParams({
        view: props.view,
        start: props.windowStart,
        completed: props.showCompleted ? 1 : 0,
    });

    return `${props.url}?${parameters}`;
});
const title = computed(() => `Planning des ressources humaines, ${windowLabel(props.windowStart, props.windowEnd)}`);
</script>

<template>
    <a v-if="view !== 'month'" class="bouton bouton-secondaire planning-export" :href="href" :title="title">
        Exporter PDF
    </a>
    <button v-else type="button" class="bouton bouton-secondaire planning-export" aria-disabled="true" :title="UNAVAILABLE">
        Exporter PDF
        <span class="sr-only">({{ UNAVAILABLE }})</span>
    </button>
</template>
