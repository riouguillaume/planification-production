<script setup>
/*
 * Ligne d'une ressource dans le tableau des ressources (LE3) : colonne fixe
 * à gauche (nom, descriptif d'une machine, repère de double affectation,
 * LE4) et piste des barres empilées, sur la même échelle que la frise.
 * Consultation seule (E-5).
 */
import { computed } from 'vue';
import ResourceBar from './ResourceBar.vue';
import DoubleAssignmentMark from './DoubleAssignmentMark.vue';
import { doubleAssignmentLabel } from './resources.js';

const props = defineProps({
    row: { type: Object, required: true },
    detail: { type: String, default: '' },
    typesById: { type: Map, required: true },
    ordersById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    // Période affichée d'une barre pendant un geste sur la frise : (id) => { start, end } | null.
    previewFor: { type: Function, default: () => null },
});

const conflict = computed(() => (props.row.conflictIds.size ? doubleAssignmentLabel([props.row.label]) : ''));

const title = computed(() => {
    const parts = [props.row.label];

    if (props.detail) {
        parts.push(props.detail);
    }

    return parts.join(', ');
});
</script>

<template>
    <li
        class="planning-resource-row"
        :class="{ 'has-conflict': conflict !== '' }"
        :style="{ '--tracks': row.trackCount }"
    >
        <div class="planning-resource-row__label">
            <div class="planning-resource-row__text" :title="title">
                <span class="planning-resource-row__name">{{ row.label }}</span>
                <span v-if="detail" class="planning-resource-row__detail">{{ detail }}</span>
            </div>
            <DoubleAssignmentMark v-if="conflict" :label="conflict" />
        </div>
        <div class="planning-resource-row__track">
            <div v-if="row.bars.length" role="group" :aria-label="`Opérations de ${row.label}`">
                <ResourceBar
                    v-for="bar in row.bars"
                    :key="bar.operation.id"
                    :bar="bar"
                    :type="typesById.get(bar.operation.operation_type_id)"
                    :order-number="ordersById.get(bar.operation.manufacturing_order_id)?.number ?? ''"
                    :window-start="windowStart"
                    :window-end="windowEnd"
                    :preview="previewFor(bar.operation.id)"
                    :conflict="row.conflictIds.has(bar.operation.id) ? conflict : ''"
                />
            </div>
        </div>
    </li>
</template>
