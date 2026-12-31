<script setup>
/*
 * Badge « Double affectation » d'une personne du tableau « Ressources
 * humaines » (LE4, révision du 2026-12-31) : bouton qui ouvre la liste des
 * affectations en conflit (ConflictsDialog). La fenêtre
 * « Opération » et les machines gardent le repère DoubleAssignmentMark ; la
 * frise des OF ne signale rien.
 *
 * `name` : personne concernée, pour les lecteurs d'écran.
 */
import LineIcon from './LineIcon.vue';

defineProps({
    name: { type: String, required: true },
});

// open : (bouton), pour lui rendre le focus à la fermeture.
const emit = defineEmits(['open']);
</script>

<template>
    <button
        type="button"
        class="planning-overlap-badge"
        aria-haspopup="dialog"
        data-double-assignment
        @click="emit('open', $event.currentTarget)"
    >
        <LineIcon name="copy" />
        <span class="planning-overlap-badge__text">Double affectation<span class="sr-only"> : {{ name }}, voir le détail</span></span>
    </button>
</template>
