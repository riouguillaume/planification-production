<script setup>
/*
 * Ligne d'un OF : colonne fixe à gauche (numéro, description tronquée avec
 * info-bulle, mention « Terminé ») et piste des barres empilées (C-9).
 * Un OF sans opération dans la fenêtre est une ligne vide (C-12).
 */
import { computed } from 'vue';
import OperationBar from './OperationBar.vue';

const props = defineProps({
    order: { type: Object, required: true },
    bars: { type: Array, required: true },
    trackCount: { type: Number, required: true },
    typesById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
});

const label = computed(() => {
    const parts = [`OF ${props.order.number}`];

    if (props.order.description) {
        parts.push(props.order.description);
    }

    if (props.order.completed) {
        parts.push('Terminé');
    }

    return parts.join(', ');
});
</script>

<template>
    <li class="planning-row" :class="{ 'is-completed': order.completed }" :style="{ '--tracks': trackCount }">
        <div class="planning-row__label" :title="label">
            <span class="planning-row__number">{{ order.number }}</span>
            <span v-if="order.completed" class="planning-row__completed">Terminé</span>
            <span v-if="order.description" class="planning-row__description">{{ order.description }}</span>
        </div>
        <div class="planning-row__track">
            <ul v-if="bars.length" class="planning-row__bars" :aria-label="`Opérations de l'OF ${order.number}`">
                <OperationBar
                    v-for="bar in bars"
                    :key="bar.operation.id"
                    :bar="bar"
                    :type="typesById.get(bar.operation.operation_type_id)"
                    :order-number="order.number"
                    :window-start="windowStart"
                />
            </ul>
        </div>
    </li>
</template>
