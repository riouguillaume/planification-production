<script setup>
/*
 * Fenêtre « Opération » (LD5, D-6, D-7) : type et OF en lecture seule (le
 * type ne se change pas : supprimer puis recréer), période modifiable par
 * une date et un créneau pour le début et pour la fin (alternative au
 * clavier de l'étirement et du déplacement), bouton « Supprimer… » (LD6).
 *
 * La fin saisie est la dernière demi-journée incluse ; elle est convertie
 * en fin exclusive (convention de time.js) avant l'envoi. Les règles (fin
 * après le début, durée maximale) sont vérifiées par le serveur, dont les
 * erreurs 422 s'affichent sous les champs.
 *
 * Refus pour modification concurrente (LD8, comme C-26) : la saisie reste
 * dans les champs, à côté de la période enregistrée entre-temps (prop
 * conflict) ; le parent a mis à jour la version.
 *
 * Le lot E ajoutera ici les affectations (E13).
 */
import { computed, ref, useId } from 'vue';
import ModalDialog from './ModalDialog.vue';
import FieldError from './FieldError.vue';
import { indexFromIsoDate, isoDateOf, periodLabel, slotOf } from './time.js';

const props = defineProps({
    operation: { type: Object, required: true },
    type: { type: Object, default: null },
    order: { type: Object, required: true },
    saving: { type: Boolean, default: false },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: '' },
    conflict: { type: Object, default: null },
});

const emit = defineEmits(['submit', 'delete', 'close']);

const startDate = ref(isoDateOf(props.operation.start));
const startSlot = ref(String(slotOf(props.operation.start)));
const endDate = ref(isoDateOf(props.operation.end - 1));
const endSlot = ref(String(slotOf(props.operation.end - 1)));

const id = useId();
const typeName = computed(() => props.type?.name ?? 'Type inconnu');
const colorClass = computed(() => `couleur-operation-${(props.type?.color ?? 'gray').replace(/_/g, '-')}`);

function describedBy(field) {
    return props.errors[field] ? `${id}-${field}-erreur` : null;
}

function submit() {
    if (props.saving) {
        return;
    }

    const start = indexFromIsoDate(startDate.value, Number(startSlot.value));
    const last = indexFromIsoDate(endDate.value, Number(endSlot.value));

    // Date vide ou invalide : null, refusé par le serveur avec un message sous le champ.
    emit('submit', { start, end: last === null ? null : last + 1 });
}
</script>

<template>
    <ModalDialog title="Opération" :busy="saving" :wide="conflict !== null" @close="emit('close')">
        <div v-if="message" class="planning-dialog__alert" role="alert">{{ message }}</div>

        <dl class="planning-dialog__summary">
            <dt>Type</dt>
            <dd>
                <span class="planning-dialog__swatch" :class="colorClass" aria-hidden="true"></span>
                {{ typeName }}
            </dd>
            <dt>OF</dt>
            <dd class="planning-dialog__value">
                {{ order.number }}<template v-if="order.description"> — {{ order.description }}</template>
            </dd>
            <dt>Période</dt>
            <dd>{{ periodLabel(operation.start, operation.end) }}</dd>
        </dl>

        <form class="planning-dialog__form" novalidate @submit.prevent="submit">
            <div class="planning-dialog__columns" :class="{ 'has-conflict': conflict }">
                <div>
                    <p v-if="conflict" class="planning-dialog__column-title">Votre saisie</p>

                    <fieldset class="planning-dialog__field planning-dialog__period">
                        <legend class="libelle">Début</legend>
                        <div class="planning-dialog__inline">
                            <label :for="`${id}-start-date`" class="sr-only">Date de début</label>
                            <input
                                :id="`${id}-start-date`"
                                v-model="startDate"
                                type="date"
                                class="champ"
                                autofocus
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

                    <fieldset class="planning-dialog__field planning-dialog__period">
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

                <section v-if="conflict" class="planning-dialog__current" :aria-labelledby="`${id}-current`">
                    <p :id="`${id}-current`" class="planning-dialog__column-title">Valeurs enregistrées entre-temps</p>
                    <dl>
                        <dt>Période</dt>
                        <dd class="planning-dialog__value">{{ periodLabel(conflict.start, conflict.end) }}</dd>
                    </dl>
                    <p class="aide">Corrigez votre saisie si besoin, puis enregistrez de nouveau.</p>
                </section>
            </div>

            <div class="planning-dialog__actions">
                <button
                    type="button"
                    class="bouton bouton-secondaire planning-dialog__delete"
                    :disabled="saving"
                    @click="emit('delete')"
                >
                    Supprimer…
                </button>
                <button type="button" class="bouton bouton-secondaire" :disabled="saving" @click="emit('close')">
                    Annuler
                </button>
                <button type="submit" class="bouton bouton-principal" :disabled="saving">
                    {{ saving ? 'Enregistrement…' : 'Enregistrer' }}
                </button>
            </div>
        </form>
    </ModalDialog>
</template>
