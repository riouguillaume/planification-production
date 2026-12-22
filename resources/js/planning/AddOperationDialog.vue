<script setup>
/*
 * « Ajouter une opération… » (LD7, D-9) : création au clavier, sans
 * glisser, d'une opération d'une demi-journée sur un OF. Type choisi parmi
 * les types actifs (comme la palette, LD1), date et créneau de début.
 * Même règle que le dépôt d'une pastille (LD2) ; les refus du serveur
 * (422 : type archivé ou inexistant, début invalide) s'affichent sous les
 * champs.
 */
import { computed, ref, useId } from 'vue';
import ModalDialog from './ModalDialog.vue';
import FieldError from './FieldError.vue';
import { indexFromIsoDate, isoDateOf, slotOf } from './time.js';

const props = defineProps({
    order: { type: Object, required: true },
    types: { type: Array, required: true },
    // Demi-journée proposée par défaut.
    defaultStart: { type: Number, required: true },
    saving: { type: Boolean, default: false },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'close']);

const typeId = ref(props.types[0] ? String(props.types[0].id) : '');
const date = ref(isoDateOf(props.defaultStart));
const slot = ref(String(slotOf(props.defaultStart)));

const id = useId();
const title = computed(() => `Ajouter une opération à l'OF ${props.order.number}`);
const noType = computed(() => props.types.length === 0);

function describedBy(field) {
    return props.errors[field] ? `${id}-${field}-erreur` : null;
}

function submit() {
    if (props.saving || noType.value) {
        return;
    }

    emit('submit', {
        operationTypeId: typeId.value === '' ? null : Number(typeId.value),
        start: indexFromIsoDate(date.value, Number(slot.value)),
    });
}
</script>

<template>
    <ModalDialog :title="title" :busy="saving" @close="emit('close')">
        <div v-if="message" class="planning-dialog__alert" role="alert">{{ message }}</div>
        <div v-if="noType" class="planning-dialog__alert" role="alert">
            Aucun type d'opération actif : créez-en un dans le paramétrage.
        </div>

        <form class="planning-dialog__form" novalidate @submit.prevent="submit">
            <div class="planning-dialog__field">
                <label :for="`${id}-type`" class="libelle">Type d'opération</label>
                <select
                    :id="`${id}-type`"
                    v-model="typeId"
                    class="champ"
                    autofocus
                    required
                    :disabled="noType"
                    :aria-invalid="errors.operation_type_id ? 'true' : null"
                    :aria-describedby="describedBy('operation_type_id')"
                >
                    <option v-for="type in types" :key="type.id" :value="String(type.id)">{{ type.name }}</option>
                </select>
                <FieldError
                    v-if="errors.operation_type_id"
                    :id="`${id}-operation_type_id-erreur`"
                    :message="errors.operation_type_id"
                />
            </div>

            <fieldset class="planning-dialog__field planning-dialog__period">
                <legend class="libelle">Début</legend>
                <p :id="`${id}-aide`" class="aide">L'opération dure une demi-journée ; étirez-la ensuite si besoin.</p>
                <div class="planning-dialog__inline">
                    <label :for="`${id}-date`" class="sr-only">Date de début</label>
                    <input
                        :id="`${id}-date`"
                        v-model="date"
                        type="date"
                        class="champ"
                        required
                        :aria-invalid="errors.start ? 'true' : null"
                        :aria-describedby="[`${id}-aide`, describedBy('start')].filter(Boolean).join(' ')"
                    />
                    <label :for="`${id}-slot`" class="sr-only">Créneau de début</label>
                    <select :id="`${id}-slot`" v-model="slot" class="champ">
                        <option value="0">Matin</option>
                        <option value="1">Après-midi</option>
                    </select>
                </div>
                <FieldError v-if="errors.start" :id="`${id}-start-erreur`" :message="errors.start" />
            </fieldset>

            <div class="planning-dialog__actions">
                <button type="button" class="bouton bouton-secondaire" :disabled="saving" @click="emit('close')">
                    Annuler
                </button>
                <button type="submit" class="bouton bouton-principal" :disabled="saving || noType">
                    {{ saving ? 'Création…' : 'Créer' }}
                </button>
            </div>
        </form>
    </ModalDialog>
</template>
