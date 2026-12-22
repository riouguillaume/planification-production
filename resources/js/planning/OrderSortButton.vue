<script setup>
/*
 * En-tête de la colonne des OF : bouton de tri par numéro (D-20). Flèche
 * ▲ croissant, ▼ décroissant (du plus récent au plus ancien) ; les deux,
 * estompées, quand l'ordre manuel affiché ne suit pas les numéros.
 */
import { computed } from 'vue';

const props = defineProps({
    direction: { type: String, default: null },
});

defineEmits(['toggle']);

const ARROWS = { asc: '▲', desc: '▼' };
const CURRENT = { asc: 'numéro croissant', desc: 'du plus récent au plus ancien' };

const current = computed(() => CURRENT[props.direction] ?? 'ordre manuel');
const next = computed(() => CURRENT[props.direction === 'asc' ? 'desc' : 'asc']);
</script>

<template>
    <button
        type="button"
        class="planning-sort"
        :title="`Tri : ${current}. Cliquer pour trier : ${next}.`"
        :aria-label="`OF, tri : ${current}. Trier : ${next}`"
        :data-direction="direction ?? 'manual'"
        @click="$emit('toggle')"
    >
        <span>OF</span>
        <span class="planning-sort__arrow" aria-hidden="true">{{ ARROWS[direction] ?? '▲▼' }}</span>
    </button>
</template>
