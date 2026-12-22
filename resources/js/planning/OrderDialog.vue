<script setup>
/*
 * Fenêtre de création ou de modification d'un OF (C-13, C-14, C-16 ; QC14).
 * Numéro obligatoire ; description, client et délai facultatifs (003, R21) :
 * les règles (longueur, caractères, unicité, dates) sont vérifiées par le
 * serveur, dont les erreurs 422 s'affichent sous les champs. Seule exception,
 * une date incomplète : le navigateur la rend comme vide, elle est donc
 * signalée ici, sinon le délai serait effacé en silence.
 *
 * État (demande de l'utilisateur, 2026-12-22) : case « OF terminé », en
 * modification seulement ; un nouvel OF est toujours ouvert.
 *
 * Refus pour modification concurrente (C-26) : la saisie de l'utilisateur
 * reste dans les champs, à côté des valeurs enregistrées entre-temps
 * (prop conflict) ; le parent a mis à jour la version, un nouvel
 * enregistrement repart de ces valeurs.
 */
import { computed, ref, useId } from 'vue';
import ModalDialog from './ModalDialog.vue';
import FieldError from './FieldError.vue';
import { civilDateLabel } from './time.js';

const props = defineProps({
    mode: { type: String, required: true, validator: (value) => ['create', 'edit'].includes(value) },
    order: { type: Object, default: null },
    saving: { type: Boolean, default: false },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: '' },
    conflict: { type: Object, default: null },
});

const emit = defineEmits(['submit', 'close']);

const number = ref(props.mode === 'edit' ? (props.order?.number ?? '') : '');
const description = ref(props.mode === 'edit' ? (props.order?.description ?? '') : '');
const customer = ref(props.mode === 'edit' ? (props.order?.customer ?? '') : '');
const deliveryDate = ref(props.mode === 'edit' ? (props.order?.delivery_date ?? '') : '');
const completed = ref(props.order?.completed ?? false);
const deliveryDateInput = ref(null);
const incompleteDate = ref(false);

const id = useId();
const numberId = `${id}-number`;
const descriptionId = `${id}-description`;
const customerId = `${id}-customer`;
const deliveryDateId = `${id}-delivery-date`;

const title = computed(() => (props.mode === 'create' ? 'Nouvel OF' : `Modifier l'OF ${props.order?.number ?? ''}`));

const shownErrors = computed(() =>
    incompleteDate.value ? { ...props.errors, delivery_date: 'Date incomplète ou impossible.' } : props.errors,
);

function describedBy(field) {
    return [`${field}-aide`, shownErrors.value[field] ? `${field}-erreur` : null]
        .filter(Boolean)
        .map((suffix) => `${id}-${suffix}`)
        .join(' ');
}

function submit() {
    if (props.saving) {
        return;
    }

    incompleteDate.value = deliveryDateInput.value?.validity?.badInput ?? false;

    if (incompleteDate.value) {
        deliveryDateInput.value.focus();

        return;
    }

    emit(
        'submit',
        {
            number: number.value,
            description: description.value,
            customer: customer.value,
            delivery_date: deliveryDate.value,
        },
        completed.value,
    );
}
</script>

<template>
    <ModalDialog :title="title" :busy="saving" :wide="conflict !== null" @close="emit('close')">
        <div v-if="message" class="planning-dialog__alert" role="alert">{{ message }}</div>

        <form class="planning-dialog__form" novalidate @submit.prevent="submit">
            <div class="planning-dialog__columns" :class="{ 'has-conflict': conflict }">
                <div>
                    <p v-if="conflict" class="planning-dialog__column-title">Votre saisie</p>

                    <div class="planning-dialog__field">
                        <label :for="numberId" class="libelle">Numéro</label>
                        <p :id="`${id}-number-aide`" class="aide">Obligatoire, 50 caractères au maximum.</p>
                        <input
                            :id="numberId"
                            v-model="number"
                            type="text"
                            class="champ"
                            autocomplete="off"
                            autofocus
                            required
                            :aria-invalid="shownErrors.number ? 'true' : null"
                            :aria-describedby="describedBy('number')"
                        />
                        <FieldError v-if="shownErrors.number" :id="`${id}-number-erreur`" :message="shownErrors.number" />
                    </div>

                    <div class="planning-dialog__field">
                        <label :for="descriptionId" class="libelle">Description</label>
                        <p :id="`${id}-description-aide`" class="aide">Facultative, 255 caractères au maximum.</p>
                        <input
                            :id="descriptionId"
                            v-model="description"
                            type="text"
                            class="champ"
                            autocomplete="off"
                            :aria-invalid="shownErrors.description ? 'true' : null"
                            :aria-describedby="describedBy('description')"
                        />
                        <FieldError
                            v-if="shownErrors.description"
                            :id="`${id}-description-erreur`"
                            :message="shownErrors.description"
                        />
                    </div>

                    <div class="planning-dialog__field">
                        <label :for="customerId" class="libelle">Client</label>
                        <p :id="`${id}-customer-aide`" class="aide">Facultatif, 100 caractères au maximum.</p>
                        <input
                            :id="customerId"
                            v-model="customer"
                            type="text"
                            class="champ"
                            autocomplete="off"
                            :aria-invalid="shownErrors.customer ? 'true' : null"
                            :aria-describedby="describedBy('customer')"
                        />
                        <FieldError
                            v-if="shownErrors.customer"
                            :id="`${id}-customer-erreur`"
                            :message="shownErrors.customer"
                        />
                    </div>

                    <div class="planning-dialog__field">
                        <label :for="deliveryDateId" class="libelle">Délai</label>
                        <p :id="`${id}-delivery_date-aide`" class="aide">Facultatif. Date de livraison.</p>
                        <input
                            :id="deliveryDateId"
                            ref="deliveryDateInput"
                            v-model="deliveryDate"
                            type="date"
                            class="champ"
                            autocomplete="off"
                            :aria-invalid="shownErrors.delivery_date ? 'true' : null"
                            :aria-describedby="describedBy('delivery_date')"
                            @input="incompleteDate = false"
                        />
                        <FieldError
                            v-if="shownErrors.delivery_date"
                            :id="`${id}-delivery_date-erreur`"
                            :message="shownErrors.delivery_date"
                        />
                    </div>

                    <label v-if="mode === 'edit'" class="planning-dialog__field planning-dialog__check">
                        <input v-model="completed" type="checkbox" />
                        <span>OF terminé</span>
                    </label>
                </div>

                <section v-if="conflict" class="planning-dialog__current" :aria-labelledby="`${id}-current`">
                    <p :id="`${id}-current`" class="planning-dialog__column-title">Valeurs enregistrées entre-temps</p>
                    <dl>
                        <dt>Numéro</dt>
                        <dd class="planning-dialog__value">{{ conflict.number }}</dd>
                        <dt>Description</dt>
                        <dd class="planning-dialog__value">{{ conflict.description || 'Aucune' }}</dd>
                        <dt>Client</dt>
                        <dd class="planning-dialog__value">{{ conflict.customer || 'Aucun' }}</dd>
                        <dt>Délai</dt>
                        <dd>{{ civilDateLabel(conflict.delivery_date) || 'Aucun' }}</dd>
                        <dt>État</dt>
                        <dd>{{ conflict.completed ? 'Terminé' : 'En cours' }}</dd>
                    </dl>
                    <p class="aide">Corrigez votre saisie si besoin, puis enregistrez de nouveau.</p>
                </section>
            </div>

            <div class="planning-dialog__actions">
                <button type="button" class="bouton bouton-secondaire" :disabled="saving" @click="emit('close')">
                    Annuler
                </button>
                <button type="submit" class="bouton bouton-principal" :disabled="saving">
                    {{ saving ? 'Enregistrement…' : mode === 'create' ? 'Créer' : 'Enregistrer' }}
                </button>
            </div>
        </form>
    </ModalDialog>
</template>
