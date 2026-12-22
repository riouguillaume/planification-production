<script setup>
/*
 * Info-bulle d'un geste en cours (LD13) : type et période prévue, à côté du
 * pointeur. Seul composant à lire la position du pointeur (`position`,
 * fonction qui lit une référence du parent) : un mouvement de souris ne
 * redessine que cette info-bulle, pas la frise.
 *
 * Position par variables CSS posées via le CSSOM (CSP, ADR 0008). Ignorée
 * par le pointeur et par les lecteurs d'écran (le résultat est annoncé par
 * la région aria-live de la frise).
 */
import { computed } from 'vue';

const props = defineProps({
    text: { type: String, required: true },
    color: { type: String, default: null },
    // () => { x, y } : coordonnées du pointeur dans la fenêtre.
    position: { type: Function, required: true },
});

const style = computed(() => {
    const { x, y } = props.position();

    return { '--x': `${x}px`, '--y': `${y}px` };
});

const colorClass = computed(() => (props.color ? `couleur-operation-${props.color.replace(/_/g, '-')}` : null));
</script>

<template>
    <div class="planning-gesture-tip" :class="colorClass" :style="style" aria-hidden="true">{{ text }}</div>
</template>
