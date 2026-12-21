<script setup>
// Navigation par semaine (E6) et état de l'actualisation périodique (G9).
import { libelleFenetre, libelleHeure } from './temps.js';

defineProps({
    debutFenetre: { type: Number, required: true },
    derniereActualisation: { type: Date, default: null },
    message: { type: String, default: '' },
});
const emit = defineEmits(['decaler', 'aujourdhui', 'actualiser', 'retablir-tri']);
</script>

<template>
    <div class="bandeau">
        <button type="button" class="bouton" @click="emit('decaler', -1)">Semaine précédente</button>
        <button type="button" class="bouton" @click="emit('aujourdhui')">Aujourd'hui</button>
        <button type="button" class="bouton" @click="emit('decaler', 1)">Semaine suivante</button>
        <span class="periode" aria-live="polite">{{ libelleFenetre(debutFenetre) }}</span>
        <button type="button" class="bouton" @click="emit('retablir-tri')">Rétablir le tri par numéro</button>
        <span class="etat-actualisation" aria-live="polite">
            <template v-if="derniereActualisation">Actualisé à {{ libelleHeure(derniereActualisation) }}. </template>
            {{ message }}
        </span>
        <button type="button" class="bouton" @click="emit('actualiser')">Actualiser maintenant</button>
    </div>
</template>
