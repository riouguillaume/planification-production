<script setup>
/*
 * Fenêtre « Double affectation » d'une personne (LE4, E-6 bis) : une carte par
 * paire d'opérations qui se chevauchent, avec la période commune et sa durée,
 * puis l'OF et la période réelle de chacune. Consultation seule.
 *
 * `pairs` : résultat de overlapPairs(). Vide si le conflit a disparu depuis
 * l'ouverture (actualisation).
 */
import { computed } from 'vue';
import ModalDialog from './ModalDialog.vue';
import { orderLabel } from './orderLabel.js';
import { durationLabel, periodLabel } from './time.js';

const props = defineProps({
    name: { type: String, required: true },
    pairs: { type: Array, required: true },
    typesById: { type: Map, required: true },
    ordersById: { type: Map, required: true },
});

const emit = defineEmits(['close']);

const summary = computed(() => {
    const count = props.pairs.length;

    if (count === 0) {
        return 'Plus aucune double affectation sur la période affichée.';
    }

    return count === 1 ? '1 chevauchement sur la période affichée.' : `${count} chevauchements sur la période affichée.`;
});
</script>

<template>
    <ModalDialog :title="`Double affectation : ${name}`" dismissible @close="emit('close')">
        <!-- Focus initial en tête : sur « Fermer », une longue liste s'ouvrirait en bas. -->
        <p class="planning-conflicts__summary" tabindex="-1" autofocus>{{ summary }}</p>
        <ul class="planning-conflicts">
            <li v-for="pair in pairs" :key="pair.operations.map(({ id }) => id).join('-')" class="planning-conflicts__item">
                <p class="planning-conflicts__overlap">
                    <strong>Chevauchement : {{ durationLabel(pair.end - pair.start) }}</strong><br />
                    {{ periodLabel(pair.start, pair.end) }}
                </p>
                <ul class="planning-conflicts__orders">
                    <li v-for="operation in pair.operations" :key="operation.id">
                        <strong>OF {{ orderLabel(ordersById.get(operation.manufacturing_order_id)) || 'inconnu' }}</strong><br />
                        {{ typesById.get(operation.operation_type_id)?.name ?? 'Type inconnu' }},
                        {{ periodLabel(operation.start, operation.end) }}
                    </li>
                </ul>
            </li>
        </ul>
        <div class="planning-dialog__actions">
            <button type="button" class="bouton bouton-neutre" @click="emit('close')">Fermer</button>
        </div>
    </ModalDialog>
</template>
