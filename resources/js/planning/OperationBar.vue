<script setup>
/*
 * Barre d'une opération (C-8, C-11 ; édition au lot D). Nom et couleur
 * actuels du type ; le texte accessible et l'info-bulle donnent le type, le
 * numéro d'OF et la période réelle ; repère au bord si l'opération continue
 * hors de la fenêtre (C-10).
 *
 * Édition (lot D, si `editable`) : la barre est un bouton focalisable.
 * - pointeur sur le corps : déplacement (LD4) ou clic (LD5), selon le
 *   déplacement du pointeur (décidé par useOperationEditing) ;
 * - pointeur sur une poignée de bord : étirement (LD3). Un bord situé hors
 *   de la période affichée n'a pas de poignée ;
 * - Entrée (ou Espace) : fenêtre « Opération » (LD5) ; Suppr : confirmation
 *   de suppression (LD6).
 * `touch-action: none` sur la barre et les poignées (LD12, planning.css) :
 * le doigt pilote le geste au lieu de faire défiler la frise.
 * `busy` : opération en cours d'enregistrement, aucun geste possible.
 *
 * `preview` : période affichée pendant un geste (LD13), à la place de la
 * période enregistrée.
 *
 * `conflict` (lot E, LE4) : texte du repère de double affectation
 * (« double affectation : Nom Prénom »), ajouté à l'info-bulle et au texte
 * accessible ; pastille ocre au début de la barre (DoubleAssignmentMark).
 *
 * Commentaire (LG2) : coin replié en haut à droite, sans prendre de place
 * au nom (visible même sur une demi-journée) ; texte complet dans
 * l'info-bulle, simple mention dans le texte accessible, pour que le nom de
 * la barre reste court (l'info-bulle le complète comme description).
 *
 * Personnes affectées (LI1 à LI3) : initiales de la première, puis « +N »
 * pour les autres. Masquées par le CSS sur une barre courte, où le nom du
 * type garde la place ; noms complets dans l'info-bulle, nombre dans le
 * texte accessible.
 *
 * Position : variables CSS posées par :style en objet, que Vue applique par
 * le CSSOM (style.setProperty) et non par un attribut style : compatible
 * avec la CSP style-src 'self' (ADR 0008, 0009).
 */
import { computed, ref } from 'vue';
import { periodLabel } from './time.js';
import { assignedPeople, personInitials, personLabel } from './resources.js';
import DoubleAssignmentMark from './DoubleAssignmentMark.vue';

const props = defineProps({
    bar: { type: Object, required: true },
    type: { type: Object, default: null },
    orderNumber: { type: String, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, default: null },
    editable: { type: Boolean, default: false },
    busy: { type: Boolean, default: false },
    preview: { type: Object, default: null },
    conflict: { type: String, default: '' },
    // Personnes du paramétrage, Map(id → personne), dans l'ordre du serveur.
    peopleById: { type: Map, default: () => new Map() },
});

const emit = defineEmits(['gesture', 'open', 'remove']);

const element = ref(null);

const name = computed(() => props.type?.name ?? 'Type inconnu');

// Clé de palette du lot A (sky_blue) → classe couleur-operation-sky-blue.
const colorClass = computed(() => `couleur-operation-${(props.type?.color ?? 'gray').replace(/_/g, '-')}`);

// Période dessinée : celle du geste en cours, tronquée à la fenêtre, ou celle de l'empilement.
const shown = computed(() => {
    const { preview, bar, windowStart, windowEnd } = props;

    if (!preview || windowEnd === null) {
        return bar;
    }

    return {
        start: Math.max(preview.start, windowStart),
        end: Math.min(preview.end, windowEnd),
        continuesBefore: preview.start < windowStart,
        continuesAfter: preview.end > windowEnd,
    };
});

const description = computed(() => {
    const { operation, continuesBefore, continuesAfter } = props.bar;
    let text = `${name.value}, OF ${props.orderNumber}, ${periodLabel(operation.start, operation.end)}`;

    if (continuesBefore && continuesAfter) {
        text += ' (déborde de la période affichée des deux côtés)';
    } else if (continuesBefore) {
        text += ' (commence avant la période affichée)';
    } else if (continuesAfter) {
        text += ' (se poursuit après la période affichée)';
    }

    return props.conflict ? `${text}, ${props.conflict}` : text;
});

const comment = computed(() => props.bar.operation.comment ?? '');
const people = computed(() => assignedPeople(props.bar.operation.people, props.peopleById));

const peopleMark = computed(() => {
    const [first, ...others] = people.value;

    if (!first) {
        return '';
    }

    return others.length ? `${personInitials(first)} +${others.length}` : personInitials(first);
});

const peopleCount = computed(() =>
    people.value.length > 1 ? `${people.value.length} personnes affectées` : '1 personne affectée',
);

const title = computed(() => {
    const lines = [description.value];

    if (people.value.length) {
        lines.push(`${people.value.length > 1 ? 'Personnes' : 'Personne'} : ${people.value.map(personLabel).join(', ')}`);
    }

    if (comment.value) {
        lines.push(`Commentaire : ${comment.value}`);
    }

    return lines.join('\n');
});

const position = computed(() => ({
    '--start': shown.value.start - props.windowStart,
    '--span': Math.max(0, shown.value.end - shown.value.start),
    '--track': props.bar.track,
}));

const handles = computed(() => props.editable && !props.busy);

function onPointerDown(kind, event) {
    if (props.editable && !props.busy) {
        emit('gesture', kind, event, element.value);
    }
}

function onKeydown(event) {
    if (!props.editable || event.target !== element.value) {
        return;
    }

    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();

        if (!props.busy) {
            emit('open', element.value);
        }
    } else if (event.key === 'Delete') {
        event.preventDefault();

        if (!props.busy) {
            emit('remove', element.value);
        }
    }
}
</script>

<template>
    <div
        ref="element"
        class="planning-bar"
        :class="[
            colorClass,
            {
                'continues-before': shown.continuesBefore,
                'continues-after': shown.continuesAfter,
                'is-editable': editable,
                'is-busy': busy,
                'is-previewing': preview !== null,
                'is-out-of-view': shown.end <= shown.start,
                'has-conflict': conflict !== '',
                'has-comment': comment !== '',
            },
        ]"
        :style="position"
        :title="title"
        :role="editable ? 'button' : null"
        :tabindex="editable ? 0 : null"
        :aria-disabled="editable && busy ? 'true' : null"
        :aria-keyshortcuts="editable ? 'Enter Delete' : null"
        :data-operation-id="bar.operation.id"
        @pointerdown="onPointerDown('move', $event)"
        @keydown="onKeydown"
    >
        <span
            v-if="handles && !shown.continuesBefore"
            class="planning-bar__handle planning-bar__handle--start"
            aria-hidden="true"
            @pointerdown.stop="onPointerDown('resize-start', $event)"
        ></span>
        <span v-if="shown.continuesBefore" class="planning-bar__marker" aria-hidden="true">◀</span>
        <DoubleAssignmentMark v-if="conflict" :label="conflict" :announce="false" />
        <span class="planning-bar__name" aria-hidden="true">{{ name }}</span>
        <span v-if="peopleMark" class="planning-bar__people" data-people-mark aria-hidden="true">{{ peopleMark }}</span>
        <span class="sr-only">{{ description }}<template v-if="peopleMark">, {{ peopleCount }}</template><template v-if="comment">, avec un commentaire</template></span>
        <span v-if="comment" class="planning-bar__comment" data-comment-mark aria-hidden="true"></span>
        <span v-if="shown.continuesAfter" class="planning-bar__marker" aria-hidden="true">▶</span>
        <span
            v-if="handles && !shown.continuesAfter"
            class="planning-bar__handle planning-bar__handle--end"
            aria-hidden="true"
            @pointerdown.stop="onPointerDown('resize-end', $event)"
        ></span>
    </div>
</template>
