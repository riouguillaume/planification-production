<script setup>
/*
 * Période saisie par une date et un créneau pour le début et pour la fin
 * (fenêtres « Opération », LD5, et « Entrée RH », LK3).
 *
 * v-model : { start, end } en demi-journées, fin exclusive (convention de
 * time.js) ; null pour une date vide ou invalide, que le serveur refuse avec
 * un message sous le champ. La fin affichée est la dernière demi-journée
 * incluse.
 */
import { ref, useId, watch } from 'vue';
import FieldError from './FieldError.vue';
import { indexFromIsoDate, isoDateOf, slotOf } from './time.js';

const props = defineProps({
    errors: { type: Object, default: () => ({}) },
    // Focus sur la date de début à l'ouverture de la fenêtre.
    focusStart: { type: Boolean, default: false },
});

const period = defineModel({ type: Object, required: true });

const startDate = ref(isoDateOf(period.value.start));
const startSlot = ref(String(slotOf(period.value.start)));
const endDate = ref(isoDateOf(period.value.end - 1));
const endSlot = ref(String(slotOf(period.value.end - 1)));

watch(
    [startDate, startSlot, endDate, endSlot],
    () => {
        const last = indexFromIsoDate(endDate.value, Number(endSlot.value));
        period.value = {
            start: indexFromIsoDate(startDate.value, Number(startSlot.value)),
            end: last === null ? null : last + 1,
        };
    },
    { flush: 'sync' },
);

const id = useId();

function describedBy(field) {
    return props.errors[field] ? `${id}-${field}-erreur` : null;
}
</script>

<template>
    <div class="planning-dialog__periods">
        <fieldset class="planning-dialog__period">
            <legend class="libelle">Début</legend>
            <div class="planning-dialog__inline">
                <label :for="`${id}-start-date`" class="sr-only">Date de début</label>
                <input
                    :id="`${id}-start-date`"
                    v-model="startDate"
                    type="date"
                    class="champ"
                    :autofocus="focusStart"
                    required
                    :aria-invalid="errors.start ? 'true' : null"
                    :aria-describedby="describedBy('start')"
                />
                <label :for="`${id}-start-slot`" class="sr-only">Créneau de début</label>
                <select :id="`${id}-start-slot`" v-model="startSlot" class="champ">
                    <option value="0">Matin</option>
                    <option value="1">Après-midi</option>
                </select>
            </div>
            <FieldError v-if="errors.start" :id="`${id}-start-erreur`" :message="errors.start" />
        </fieldset>

        <fieldset class="planning-dialog__period">
            <legend class="libelle">Fin (dernière demi-journée incluse)</legend>
            <div class="planning-dialog__inline">
                <label :for="`${id}-end-date`" class="sr-only">Date de fin</label>
                <input
                    :id="`${id}-end-date`"
                    v-model="endDate"
                    type="date"
                    class="champ"
                    required
                    :aria-invalid="errors.end ? 'true' : null"
                    :aria-describedby="describedBy('end')"
                />
                <label :for="`${id}-end-slot`" class="sr-only">Créneau de fin</label>
                <select :id="`${id}-end-slot`" v-model="endSlot" class="champ">
                    <option value="0">Matin</option>
                    <option value="1">Après-midi</option>
                </select>
            </div>
            <FieldError v-if="errors.end" :id="`${id}-end-erreur`" :message="errors.end" />
        </fieldset>
    </div>
</template>
