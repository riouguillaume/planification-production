<script setup>
/*
 * Fenêtre « Opération » (LD5, D-6, D-7 ; lot E : LE1, LE2, E-1 à E-3) :
 * type et OF en lecture seule (le type ne se change pas : supprimer puis
 * recréer), période modifiable par une date et un créneau pour le début et
 * pour la fin (alternative au clavier de l'étirement et du déplacement),
 * affectations par deux champs à liste déroulante (AssignmentList,
 * « Personnes » et « Machines »), commentaire libre facultatif sur plusieurs
 * lignes (LG1), bouton « Supprimer… » (LD6). Un seul bouton « Enregistrer »
 * envoie la période, les affectations et le commentaire.
 *
 * La fin saisie est la dernière demi-journée incluse ; elle est convertie
 * en fin exclusive (convention de time.js) avant l'envoi. Les règles (fin
 * après le début, durée maximale, ressources existantes) sont vérifiées
 * par le serveur, dont les erreurs 422 s'affichent sous les champs et sous
 * les listes.
 *
 * Refus pour modification concurrente (LD8, LE2, comme C-26) : la saisie
 * (période, affectations, commentaire) reste dans les champs, à côté des valeurs
 * enregistrées entre-temps (prop conflict, noms lisibles) ; le parent a mis
 * à jour la version.
 *
 * Hauteur bornée (utilisable à 1024 × 768) : le résumé et les boutons
 * restent visibles, la zone de saisie défile (planning.css,
 * .planning-dialog--operation).
 *
 * Double affectation (LE4) : repère sur l'étiquette d'une ressource occupée
 * par une autre opération chargée (`operations`) pendant la période en
 * cours de saisie. Informatif : l'enregistrement n'est jamais bloqué.
 */
import { computed, ref, useId } from 'vue';
import LineIcon from './LineIcon.vue';
import ModalDialog from './ModalDialog.vue';
import FieldError from './FieldError.vue';
import AssignmentList from './AssignmentList.vue';
import { busyResourceIds, isInactive, machineLabel, personLabel } from './resources.js';
import { COMMENT_MAX_LENGTH } from './comments.js';
import { indexFromIsoDate, isoDateOf, periodLabel, slotOf } from './time.js';

const props = defineProps({
    operation: { type: Object, required: true },
    type: { type: Object, default: null },
    order: { type: Object, required: true },
    // Toutes les personnes et machines (lecture de la fenêtre, lot E).
    people: { type: Array, default: () => [] },
    machines: { type: Array, default: () => [] },
    // Opérations chargées qui passent le filtre des OF terminés (LE4).
    operations: { type: Array, default: () => [] },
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
const selectedPeople = ref([...(props.operation.people ?? [])]);
const selectedMachines = ref([...(props.operation.machines ?? [])]);
const comment = ref(props.operation.comment ?? '');

const id = useId();
const typeName = computed(() => props.type?.name ?? 'Type inconnu');
const colorClass = computed(() => `couleur-operation-${(props.type?.color ?? 'gray').replace(/_/g, '-')}`);

// Une personne inactive (ADR 0014) garde son étiquette, sans être proposée.
const peopleItems = computed(() =>
    props.people.map((person) => {
        const inactive = isInactive(person);

        return { id: person.id, label: `${personLabel(person)}${inactive ? ' (inactive)' : ''}`, inactive };
    }),
);
const machineItems = computed(() =>
    props.machines.map((machine) => ({ id: machine.id, label: machineLabel(machine), detail: machine.description ?? '' })),
);

// Noms lisibles des affectations enregistrées entre-temps (LE2).
function names(ids, items, missing) {
    if (!ids?.length) {
        return 'Aucune';
    }

    const byId = new Map(items.map((item) => [item.id, item.label]));

    return ids.map((value) => byId.get(value) ?? `${missing} n° ${value}`).join(', ');
}

const conflictPeople = computed(() => names(props.conflict?.people, peopleItems.value, 'Personne'));
const conflictMachines = computed(() => names(props.conflict?.machines, machineItems.value, 'Machine'));

function describedBy(field) {
    return props.errors[field] ? `${id}-${field}-erreur` : null;
}

// Période saisie, fin exclusive ; null si une date est vide ou invalide.
const period = computed(() => {
    const last = indexFromIsoDate(endDate.value, Number(endSlot.value));

    return {
        id: props.operation.id,
        start: indexFromIsoDate(startDate.value, Number(startSlot.value)),
        end: last === null ? null : last + 1,
    };
});

const busyPeople = computed(() => busyResourceIds(props.operations, 'people', period.value));
const busyMachines = computed(() => busyResourceIds(props.operations, 'machines', period.value));

function submit() {
    if (props.saving) {
        return;
    }

    const { start, end } = period.value;

    // Date vide ou invalide : null, refusé par le serveur avec un message sous le champ.
    emit('submit', {
        start,
        end,
        people: [...selectedPeople.value],
        machines: [...selectedMachines.value],
        comment: comment.value,
    });
}
</script>

<template>
    <ModalDialog title="Opération" :busy="saving" wide class="planning-dialog--operation" @close="emit('close')">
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
            <div class="planning-dialog__scroll">
                <div class="planning-dialog__columns" :class="{ 'has-conflict': conflict }">
                    <div class="planning-dialog__entry">
                        <p v-if="conflict" class="planning-dialog__column-title">Votre saisie</p>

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

                        <div class="planning-dialog__assignments">
                            <AssignmentList
                                v-model="selectedPeople"
                                legend="Personnes"
                                icon="people"
                                filter-label="Filtrer les personnes"
                                empty-text="Aucune personne dans le paramétrage."
                                no-match-text="Aucune personne ne correspond au filtre."
                                missing-label="Personne"
                                :items="peopleItems"
                                :conflict-ids="busyPeople"
                                :error="errors.people ?? ''"
                                :disabled="saving"
                            />
                            <AssignmentList
                                v-model="selectedMachines"
                                legend="Machines"
                                icon="machine"
                                filter-label="Filtrer les machines"
                                empty-text="Aucune machine dans le paramétrage."
                                no-match-text="Aucune machine ne correspond au filtre."
                                missing-label="Machine"
                                :items="machineItems"
                                :conflict-ids="busyMachines"
                                :error="errors.machines ?? ''"
                                :disabled="saving"
                            />
                        </div>

                        <div class="planning-dialog__comment">
                            <label :for="`${id}-comment`" class="libelle">Commentaire</label>
                            <p :id="`${id}-comment-aide`" class="aide">
                                Facultatif, {{ COMMENT_MAX_LENGTH }} caractères au maximum ({{ comment.length }} saisis).
                            </p>
                            <textarea
                                :id="`${id}-comment`"
                                v-model="comment"
                                class="champ"
                                rows="3"
                                :maxlength="COMMENT_MAX_LENGTH"
                                :aria-invalid="errors.comment ? 'true' : null"
                                :aria-describedby="[`${id}-comment-aide`, describedBy('comment')].filter(Boolean).join(' ')"
                            ></textarea>
                            <FieldError v-if="errors.comment" :id="`${id}-comment-erreur`" :message="errors.comment" />
                        </div>
                    </div>

                    <section v-if="conflict" class="planning-dialog__current" :aria-labelledby="`${id}-current`">
                        <p :id="`${id}-current`" class="planning-dialog__column-title">Valeurs enregistrées entre-temps</p>
                        <dl>
                            <dt>Période</dt>
                            <dd class="planning-dialog__value">{{ periodLabel(conflict.start, conflict.end) }}</dd>
                            <dt>Personnes</dt>
                            <dd class="planning-dialog__value" data-conflict="people">{{ conflictPeople }}</dd>
                            <dt>Machines</dt>
                            <dd class="planning-dialog__value" data-conflict="machines">{{ conflictMachines }}</dd>
                            <dt>Commentaire</dt>
                            <dd class="planning-dialog__value planning-dialog__value--lines" data-conflict="comment">{{ conflict.comment || 'Aucun' }}</dd>
                        </dl>
                        <p class="aide">Corrigez votre saisie si besoin, puis enregistrez de nouveau.</p>
                    </section>
                </div>
            </div>

            <div class="planning-dialog__actions">
                <button
                    type="button"
                    class="bouton bouton-secondaire planning-dialog__delete"
                    :disabled="saving"
                    @click="emit('delete')"
                >
                    <LineIcon name="trash" />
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
