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
 * La période est saisie par PeriodFields. Les règles (fin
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
import PeriodFields from './PeriodFields.vue';
import { colorStyle } from './colors.js';
import { busyResourceIds, isInactive, machineLabel, personLabel } from './resources.js';
import { COMMENT_MAX_LENGTH } from './comments.js';
import { periodLabel } from './time.js';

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

const period = ref({ start: props.operation.start, end: props.operation.end });
const selectedPeople = ref([...(props.operation.people ?? [])]);
const selectedMachines = ref([...(props.operation.machines ?? [])]);
const comment = ref(props.operation.comment ?? '');

const id = useId();
const typeName = computed(() => props.type?.name ?? 'Type inconnu');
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

const edited = computed(() => ({ id: props.operation.id, ...period.value }));
const busyPeople = computed(() => busyResourceIds(props.operations, 'people', edited.value));
const busyMachines = computed(() => busyResourceIds(props.operations, 'machines', edited.value));

function submit() {
    if (props.saving) {
        return;
    }

    emit('submit', {
        ...period.value,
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
                <span class="planning-dialog__swatch couleur-type" :style="colorStyle(type?.color)" aria-hidden="true"></span>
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

                        <PeriodFields v-model="period" :errors="errors" focus-start />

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
