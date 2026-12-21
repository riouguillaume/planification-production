<script setup>
/*
 * Barre d'outils de la frise : période en toutes lettres (C-7), navigation
 * par semaine sans borne (C-5), filtre des OF terminés (C-18, C-19),
 * création d'un OF (C-13, LC3), « Rétablir le tri par numéro » (C-24 ; la
 * confirmation est ouverte par le parent). Pendant une recherche active
 * (C-47, QC39), ce bouton reste visible mais aria-disabled, avec explication.
 * Actualisation (C-28, C-38) : heure de la dernière actualisation, bouton
 * « Actualiser maintenant », échec signalé discrètement (role="status").
 */
import { computed } from 'vue';
import { REORDER_DISABLED_HINT } from './ordering.js';
import { windowLabel } from './time.js';

const props = defineProps({
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    showCompleted: { type: Boolean, required: true },
    busy: { type: Boolean, default: false },
    // Bouton affiché seulement si l'URL de rétablissement est fournie.
    canResetOrder: { type: Boolean, default: false },
    // Requête d'ordre en cours ou réordonnancement interdit : clic ignoré.
    resetBlocked: { type: Boolean, default: false },
    reorderDisabled: { type: Boolean, default: false },
    reorderHintId: { type: String, default: null },
    // Heure de la dernière actualisation (« 10:15 ») ; vide avant la première.
    lastRefresh: { type: String, default: '' },
    refreshFailed: { type: Boolean, default: false },
});

const emit = defineEmits(['previous', 'next', 'today', 'update:showCompleted', 'create', 'reset-order', 'refresh']);

function resetOrder() {
    if (!props.resetBlocked && !props.reorderDisabled) {
        emit('reset-order');
    }
}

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

        <button
            v-if="canResetOrder"
            type="button"
            class="bouton bouton-secondaire planning-toolbar__button"
            :aria-disabled="resetBlocked || reorderDisabled ? 'true' : null"
            :aria-describedby="reorderDisabled && reorderHintId ? reorderHintId : null"
            :title="reorderDisabled ? REORDER_DISABLED_HINT : null"
            @click="resetOrder"
        >
            Rétablir le tri par numéro
        </button>

        <div class="planning-toolbar__refresh">
            <p v-if="lastRefresh" class="planning-toolbar__refresh-time">Actualisé à {{ lastRefresh }}</p>
            <button
                type="button"
                class="bouton bouton-secondaire planning-toolbar__button"
                :aria-disabled="busy ? 'true' : null"
                @click="emit('refresh')"
            >
                Actualiser maintenant
            </button>
            <p class="planning-toolbar__refresh-error" role="status">
                <template v-if="refreshFailed">
                    Actualisation automatique impossible ; nouvelle tentative dans une minute.
                </template>
            </p>
        </div>
    </div>
</template>
