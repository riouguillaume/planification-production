<script setup>
/*
 * Fenêtre de création ou de modification d'un OF (C-13, C-14, C-16 ; QC14).
 * Numéro obligatoire, description facultative : les règles (longueur,
 * caractères, unicité) sont vérifiées par le serveur, dont les erreurs 422
 * s'affichent sous les champs.
 *
 * Refus pour modification concurrente (C-26) : la saisie de l'utilisateur
 * reste dans les champs, à côté des valeurs enregistrées entre-temps
 * (prop conflict) ; le parent a mis à jour la version, un nouvel
 * enregistrement repart de ces valeurs.
 */
import { computed, ref, useId } from 'vue';
import ModalDialog from './ModalDialog.vue';
import FieldError from './FieldError.vue';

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

const id = useId();
const numberId = `${id}-number`;
const descriptionId = `${id}-description`;

const title = computed(() => (props.mode === 'create' ? 'Nouvel OF' : `Modifier l'OF ${props.order?.number ?? ''}`));

function describedBy(field) {
    return [`${field}-aide`, props.errors[field] ? `${field}-erreur` : null]
        .filter(Boolean)
        .map((suffix) => `${id}-${suffix}`)
        .join(' ');
}

function submit() {
    if (!props.saving) {
        emit('submit', { number: number.value, description: description.value });
    }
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
                            :aria-invalid="errors.number ? 'true' : null"
                            :aria-describedby="describedBy('number')"
                        />
                        <FieldError v-if="errors.number" :id="`${id}-number-erreur`" :message="errors.number" />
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
                            :aria-invalid="errors.description ? 'true' : null"
                            :aria-describedby="describedBy('description')"
                        />
                        <FieldError
                            v-if="errors.description"
                            :id="`${id}-description-erreur`"
                            :message="errors.description"
                        />
                    </div>
                </div>

                <section v-if="conflict" class="planning-dialog__current" :aria-labelledby="`${id}-current`">
                    <p :id="`${id}-current`" class="planning-dialog__column-title">Valeurs enregistrées entre-temps</p>
                    <dl>
                        <dt>Numéro</dt>
                        <dd class="planning-dialog__value">{{ conflict.number }}</dd>
                        <dt>Description</dt>
                        <dd class="planning-dialog__value">{{ conflict.description || 'Aucune' }}</dd>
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
