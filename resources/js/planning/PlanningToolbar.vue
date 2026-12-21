<script setup>
/*
 * Barre d'outils de la frise : période en toutes lettres (C-7), navigation
 * par semaine sans borne (C-5), filtre des OF terminés (C-18, C-19),
 * création d'un OF (C-13, LC3).
 */
import { computed } from 'vue';
import { windowLabel } from './time.js';

const props = defineProps({
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    showCompleted: { type: Boolean, required: true },
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['previous', 'next', 'today', 'update:showCompleted', 'create']);

const period = computed(() => windowLabel(props.windowStart, props.windowEnd));
</script>

<template>
    <div class="planning-toolbar">
        <button type="button" class="bouton bouton-principal planning-toolbar__button" @click="emit('create')">
            Nouvel OF
        </button>

        <div class="planning-toolbar__nav" role="group" aria-label="Navigation dans le temps">
            <button type="button" class="bouton bouton-secondaire planning-toolbar__button" @click="emit('previous')">
                <span aria-hidden="true">‹</span> Semaine précédente
            </button>
            <button type="button" class="bouton bouton-secondaire planning-toolbar__button" @click="emit('today')">
                Aujourd'hui
            </button>
            <button type="button" class="bouton bouton-secondaire planning-toolbar__button" @click="emit('next')">
                Semaine suivante <span aria-hidden="true">›</span>
            </button>
        </div>

        <p class="planning-toolbar__period">
            Période {{ period }}
            <span v-if="busy" class="planning-toolbar__busy">(chargement…)</span>
        </p>

        <label class="planning-toolbar__filter">
            <input
                type="checkbox"
                :checked="showCompleted"
                @change="emit('update:showCompleted', $event.target.checked)"
            />
            Afficher les OF terminés
        </label>
    </div>
</template>
