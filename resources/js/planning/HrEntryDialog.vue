<script setup>
/*
 * Fenêtre « Entrée RH » (section 21, LK3) : création (`entry` nul) ou
 * modification d'une période sans OF posée sur une personne. À la
 * modification, la personne est en lecture seule et « Supprimer… » est
 * proposé. Aucun champ libre : un motif d'absence n'a pas à être saisi (LK2).
 *
 * Les règles (chevauchement, catégorie archivée, durée) sont vérifiées par le
 * serveur, dont les erreurs 422 s'affichent sous les champs. Après une
 * modification concurrente, la saisie reste dans les champs, à côté des
 * valeurs enregistrées (`conflict`).
 */
import { computed, ref, useId } from 'vue';
import FieldError from './FieldError.vue';
import LineIcon from './LineIcon.vue';
import ModalDialog from './ModalDialog.vue';
import PeriodFields from './PeriodFields.vue';
import { isInactive, personLabel } from './resources.js';
import { periodLabel } from './time.js';

const props = defineProps({
    entry: { type: Object, default: null },
    // Valeurs proposées à la création : { personId (ou null), start, end }.
    defaults: { type: Object, default: null },
    people: { type: Array, required: true },
    // Toutes les catégories reçues, archivées comprises.
    categories: { type: Array, required: true },
    saving: { type: Boolean, default: false },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: '' },
    conflict: { type: Object, default: null },
});

const emit = defineEmits(['submit', 'delete', 'close']);

const id = useId();
const initialCategory = props.entry?.hr_category_id ?? '';
const personId = ref(props.entry?.person_id ?? props.defaults?.personId ?? '');
const categoryId = ref(initialCategory);
const { start, end } = props.entry ?? props.defaults;
const period = ref({ start, end });

const activePeople = computed(() => props.people.filter((person) => !isInactive(person)));
const personName = computed(() => {
    // Lue dans l'entrée : une fusion de fiches peut changer sa personne (LR10).
    const person = props.people.find((item) => item.id === props.entry?.person_id);

    return person ? personLabel(person) : 'Personne inconnue';
});
// Catégories actives, et celle de l'entrée même si elle a été archivée.
const choices = computed(() => props.categories.filter((item) => !item.archived || item.id === initialCategory));
const noCategory = computed(() => choices.value.length === 0);

function categoryName(value) {
    return props.categories.find((item) => item.id === value)?.name ?? 'Catégorie inconnue';
}

function describedBy(field) {
    return props.errors[field] ? `${id}-${field}-erreur` : null;
}

function submit() {
    if (props.saving || noCategory.value) {
        return;
    }

    emit('submit', { personId: personId.value || null, categoryId: categoryId.value || null, ...period.value });
}
</script>

<template>
    <ModalDialog :title="entry ? 'Entrée RH' : 'Ajouter une entrée RH'" :busy="saving" class="planning-dialog--hr" @close="emit('close')">
        <div v-if="message" class="planning-dialog__alert" role="alert">{{ message }}</div>
        <div v-if="noCategory" class="planning-dialog__alert" role="alert">
            Aucune catégorie RH active : créez-en une dans le paramétrage.
        </div>

        <form class="planning-dialog__form" novalidate @submit.prevent="submit">
            <dl v-if="entry" class="planning-dialog__summary">
                <dt>Personne</dt>
                <dd class="planning-dialog__value">{{ personName }}</dd>
            </dl>
            <div v-else class="planning-dialog__field">
                <label :for="`${id}-person`" class="libelle">Personne</label>
                <select
                    :id="`${id}-person`"
                    v-model="personId"
                    class="champ"
                    :autofocus="personId === ''"
                    required
                    :aria-invalid="errors.person_id ? 'true' : null"
                    :aria-describedby="describedBy('person_id')"
                >
                    <option value="" disabled>Choisir une personne</option>
                    <option v-for="person in activePeople" :key="person.id" :value="person.id">{{ personLabel(person) }}</option>
                </select>
                <FieldError v-if="errors.person_id" :id="`${id}-person_id-erreur`" :message="errors.person_id" />
            </div>

            <div class="planning-dialog__field">
                <label :for="`${id}-category`" class="libelle">Catégorie</label>
                <select
                    :id="`${id}-category`"
                    v-model="categoryId"
                    class="champ"
                    :autofocus="personId !== ''"
                    required
                    :disabled="noCategory"
                    :aria-invalid="errors.hr_category_id ? 'true' : null"
                    :aria-describedby="describedBy('hr_category_id')"
                >
                    <option value="" disabled>Choisir une catégorie</option>
                    <option v-for="category in choices" :key="category.id" :value="category.id">
                        {{ category.name }}{{ category.archived ? ' (archivée)' : '' }}
                    </option>
                </select>
                <FieldError v-if="errors.hr_category_id" :id="`${id}-hr_category_id-erreur`" :message="errors.hr_category_id" />
            </div>

            <PeriodFields v-model="period" class="planning-dialog__field" :errors="errors" />

            <section v-if="conflict" class="planning-dialog__current planning-dialog__field" :aria-labelledby="`${id}-current`">
                <p :id="`${id}-current`" class="planning-dialog__column-title">Valeurs enregistrées entre-temps</p>
                <dl>
                    <dt>Catégorie</dt>
                    <dd class="planning-dialog__value">{{ categoryName(conflict.hr_category_id) }}</dd>
                    <dt>Période</dt>
                    <dd class="planning-dialog__value">{{ periodLabel(conflict.start, conflict.end) }}</dd>
                </dl>
                <p class="aide">Corrigez votre saisie si besoin, puis enregistrez de nouveau.</p>
            </section>

            <div class="planning-dialog__actions">
                <button
                    v-if="entry"
                    type="button"
                    class="bouton bouton-secondaire planning-dialog__delete"
                    :disabled="saving"
                    @click="emit('delete')"
                >
                    <LineIcon name="trash" />
                    Supprimer…
                </button>
                <button type="button" class="bouton bouton-secondaire" :disabled="saving" @click="emit('close')">Annuler</button>
                <button type="submit" class="bouton bouton-principal" :disabled="saving || noCategory">
                    {{ saving ? 'Enregistrement…' : entry ? 'Enregistrer' : 'Ajouter' }}
                </button>
            </div>
        </form>
    </ModalDialog>
</template>
