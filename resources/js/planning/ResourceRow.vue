<script setup>
/*
 * Ligne d'une ressource dans le tableau des ressources (LE3) : colonne fixe
 * à gauche (nom, descriptif d'une machine, repère de double affectation,
 * LE4) et piste des barres empilées, sur la même échelle que la frise.
 * Consultation seule pour les opérations (E-5) ; les barres d'entrées RH
 * s'ouvrent, et un clic sur une case vide en propose une nouvelle (LK3 ;
 * au clavier, bouton « + Entrée RH » de ResourceTable).
 */
import { computed } from 'vue';
import HrEntryBar from './HrEntryBar.vue';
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
    hrCategoriesById: { type: Map, default: () => new Map() },
    // Une entrée RH peut être posée sur cette ligne (personne active).
    canAddHr: { type: Boolean, default: false },
});

const emit = defineEmits(['hr-add', 'hr-open']);

// Case vide : le clic atteint la piste elle-même, pas une barre.
function onTrackClick(event) {
    if (!props.canAddHr || event.target.closest('.planning-resource-bar')) {
        return;
    }

    const { left, width } = event.currentTarget.getBoundingClientRect();
    const columns = props.windowEnd - props.windowStart;
    const column = Math.floor(((event.clientX - left) / width) * columns);

    emit('hr-add', props.windowStart + Math.min(columns - 1, Math.max(0, column)));
}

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
        <div class="planning-resource-row__track" :class="{ 'can-add': canAddHr }" @click="onTrackClick">
            <div v-if="row.bars.length" role="group" :aria-label="`Planning de ${row.label}`">
                <template v-for="bar in row.bars" :key="bar.operation.id">
                    <HrEntryBar
                        v-if="bar.operation.hrEntry"
                        :bar="bar"
                        :category="hrCategoriesById.get(bar.operation.hrEntry.hr_category_id)"
                        :window-start="windowStart"
                        @open="(entry, element) => emit('hr-open', entry, element)"
                    />
                    <ResourceBar
                        v-else
                        :bar="bar"
                        :type="typesById.get(bar.operation.operation_type_id)"
                        :order="ordersById.get(bar.operation.manufacturing_order_id)"
                        :window-start="windowStart"
                        :window-end="windowEnd"
                        :preview="previewFor(bar.operation.id)"
                        :conflict="row.conflictIds.has(bar.operation.id) ? conflict : ''"
                    />
                </template>
            </div>
        </div>
    </li>
</template>
