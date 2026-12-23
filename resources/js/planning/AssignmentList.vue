<script setup>
/*
 * Affectation des ressources dans la fenêtre « Opération » (lot E, LE1) :
 * « Personnes » ou « Machines ». Les ressources affectées sont affichées en
 * étiquettes retirables ; dessous, un champ de filtre ouvre une liste
 * déroulante des autres ressources (modèle ARIA « combobox » à liste, focus
 * conservé dans le champ, option active par aria-activedescendant).
 *
 * - Focus, clic ou saisie : ouvre la liste. Flèches haut et bas : option
 *   active ; Entrée : l'ajoute (la liste reste ouverte, sélection
 *   multiple) ; Échap : ferme la liste, puis, liste fermée, la fenêtre.
 * - Entrée n'enregistre jamais la fenêtre depuis ce champ.
 * - Une ressource déjà affectée n'est pas proposée.
 * - Filtre : même normalisation que la recherche des OF (search.js) ;
 *   chaque mot doit figurer dans le libellé ou le complément.
 *
 * La liste est en position fixe : la zone de saisie de la fenêtre défile et
 * la rognerait. Sa place (sous le champ, ou au-dessus s'il manque de la
 * place, clavier virtuel compris) est posée par variables CSS (CSSOM, CSP).
 *
 * `items` : [{ id, label, detail, inactive }], dans l'ordre du serveur. Un
 * élément inactif (ADR 0014) garde son étiquette, mais n'est pas proposé.
 * `modelValue` : identifiants affectés (v-model), dans l'ordre de `items`,
 * puis les inconnus de `items` (ressource supprimée, ou personne devenue
 * inactive, pendant que la fenêtre est ouverte), étiquetés comme tels : le serveur refuse
 * l'enregistrement tant qu'ils ne sont pas retirés.
 * `conflictIds` : ressources en double affectation (LE4), repère sur
 * l'étiquette.
 */
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import LineIcon from './LineIcon.vue';
import DoubleAssignmentMark from './DoubleAssignmentMark.vue';
import FieldError from './FieldError.vue';
import { doubleAssignmentLabel } from './resources.js';
import { normalizeSearchText, searchTerms } from './search.js';

const props = defineProps({
    legend: { type: String, required: true },
    /** Icône de la légende (LineIcon) : « people » ou « machine ». */
    icon: { type: String, required: true },
    filterLabel: { type: String, required: true },
    emptyText: { type: String, required: true },
    noMatchText: { type: String, required: true },
    // Nom d'une ressource disparue : « Personne » → « Personne n° 12 (indisponible) ».
    missingLabel: { type: String, required: true },
    items: { type: Array, required: true },
    modelValue: { type: Array, required: true },
    conflictIds: { type: Set, default: () => new Set() },
    error: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const MAX_HEIGHT = 256;
const MIN_HEIGHT = 140;
const GAP = 4;

const id = useId();
const root = ref(null);
const input = ref(null);
const list = ref(null);
const filter = ref('');
const open = ref(false);
const activeIndex = ref(-1);
const placement = ref({});
const announcement = ref('');

/* ---------- Sélection et options ---------- */

const selected = computed(() => new Set(props.modelValue));

const tags = computed(() => {
    const known = new Set(props.items.map((item) => item.id));

    return [
        ...props.items.filter((item) => selected.value.has(item.id)),
        ...props.modelValue
            .filter((value) => !known.has(value))
            .map((value) => ({ id: value, label: `${props.missingLabel} n° ${value} (indisponible)`, missing: true })),
    ];
});

const assignable = computed(() => props.items.filter((item) => !item.inactive));

const keys = computed(() =>
    assignable.value.map((item) => ({ item, key: normalizeSearchText(`${item.label} ${item.detail ?? ''}`) })),
);

const options = computed(() => {
    const terms = searchTerms(filter.value);

    return keys.value
        .filter(({ item, key }) => !selected.value.has(item.id) && terms.every((term) => key.includes(term)))
        .map(({ item }) => item);
});

const emptyMessage = computed(() => {
    if (!assignable.value.length) {
        return props.emptyText;
    }

    return searchTerms(filter.value).length ? props.noMatchText : 'Toutes sont déjà sélectionnées.';
});

const countLabel = computed(() => {
    const count = props.modelValue.length;

    return count === 0 ? 'aucune sélectionnée' : `${count} sélectionnée${count > 1 ? 's' : ''}`;
});

const optionId = (item) => `${id}-option-${item.id}`;
const activeOption = computed(() => (open.value ? (options.value[activeIndex.value] ?? null) : null));

function resultLabel() {
    const count = options.value.length;

    return count ? `${count} proposition${count > 1 ? 's' : ''}` : emptyMessage.value;
}

/* ---------- Ouverture et place de la liste ---------- */

function place() {
    if (!input.value) {
        return;
    }

    const box = input.value.getBoundingClientRect();
    const viewport = window.visualViewport;
    const top = viewport?.offsetTop ?? 0;
    const bottom = top + (viewport?.height ?? window.innerHeight);
    const below = bottom - box.bottom - 2 * GAP;
    const above = box.top - top - 2 * GAP;
    const upwards = below < MIN_HEIGHT && above > below;

    placement.value = {
        '--list-left': `${box.left}px`,
        '--list-width': `${box.width}px`,
        '--list-top': upwards ? 'auto' : `${box.bottom + GAP}px`,
        '--list-bottom': upwards ? `${window.innerHeight - box.top + GAP}px` : 'auto',
        '--list-height': `${Math.max(0, Math.min(MAX_HEIGHT, upwards ? above : below))}px`,
    };
}

function onScroll(event) {
    if (event.target !== list.value) {
        place();
    }
}

function listen(active) {
    const method = active ? 'addEventListener' : 'removeEventListener';
    window[method]('scroll', onScroll, true);
    window[method]('resize', place);
    window.visualViewport?.[method]('resize', place);
}

function show() {
    if (open.value || props.disabled) {
        return;
    }

    open.value = true;
    activeIndex.value = -1;
    announcement.value = resultLabel();
    place();
    listen(true);
}

function hide() {
    if (open.value) {
        open.value = false;
        activeIndex.value = -1;
        listen(false);
    }
}

onBeforeUnmount(() => listen(false));

// Les étiquettes et l'erreur déplacent le champ : la liste le suit.
watch(
    () => [props.modelValue, props.error],
    () => open.value && place(),
    { flush: 'post' },
);

/* ---------- Actions ---------- */

async function activate(index) {
    activeIndex.value = index;
    await nextTick();
    list.value?.querySelector('[data-active]')?.scrollIntoView?.({ block: 'nearest' });
}

// Pas de v-model : il ignore la saisie pendant une composition (claviers
// virtuels Android), et la liste ne se filtrerait qu'au mot validé.
function onInput(event) {
    filter.value = event.target.value;
    show();
    // Option proposée d'office pendant la saisie : Entrée l'ajoute.
    activate(searchTerms(filter.value).length && options.value.length ? 0 : -1);
    announcement.value = resultLabel();
}

function step(direction) {
    const count = options.value.length;

    if (!open.value) {
        show();
    }

    if (count) {
        const from = activeIndex.value === -1 && direction < 0 ? 0 : activeIndex.value;
        activate((from + direction + count) % count);
    }
}

function onKeydown(event) {
    if (event.isComposing) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        step(event.key === 'ArrowDown' ? 1 : -1);
    } else if (event.key === 'Enter') {
        event.preventDefault();

        if (activeOption.value) {
            add(activeOption.value);
        }
    } else if (event.key === 'Escape' && open.value) {
        // Ferme la liste seulement : la fenêtre (ModalDialog) reste ouverte.
        event.preventDefault();
        event.stopPropagation();
        hide();
    }
}

async function add(item) {
    const next = new Set([...props.modelValue, item.id]);
    const known = props.items.filter((entry) => next.has(entry.id)).map((entry) => entry.id);
    const unknown = tags.value.filter((tag) => tag.missing).map((tag) => tag.id);

    emit('update:modelValue', [...known, ...unknown]);
    filter.value = '';
    activeIndex.value = -1;
    await nextTick();
    announcement.value = `${item.label} : ajout. ${countLabel.value}.`;
}

async function remove(tag, index) {
    emit(
        'update:modelValue',
        props.modelValue.filter((value) => value !== tag.id),
    );
    await nextTick();

    // Le bouton utilisé a disparu : focus sur l'étiquette voisine, sinon sur
    // le champ, sans ouvrir la liste.
    const buttons = root.value?.querySelectorAll('[data-remove]') ?? [];

    if (buttons.length) {
        buttons[Math.min(index, buttons.length - 1)].focus();
    } else {
        input.value?.focus();
        hide();
    }

    // Après le focus, dont l'ouverture de la liste écrit sa propre annonce.
    announcement.value = `${tag.label} : retrait. ${countLabel.value}.`;
}
</script>

<template>
    <fieldset ref="root" class="planning-assign" :aria-describedby="error ? `${id}-erreur` : null">
        <legend class="libelle planning-assign__legend">
            <LineIcon :name="icon" />
            {{ legend }} <span class="planning-assign__count">({{ countLabel }})</span>
        </legend>

        <ul v-if="tags.length" class="planning-assign__tags" :aria-label="`${legend} sélectionnées`">
            <li
                v-for="(tag, index) in tags"
                :key="tag.id"
                class="planning-assign__tag"
                :class="{ 'is-missing': tag.missing }"
                :data-tag-id="tag.id"
            >
                <DoubleAssignmentMark v-if="conflictIds.has(tag.id)" :label="doubleAssignmentLabel([tag.label])" />
                <span class="planning-assign__tag-label" :title="tag.label">{{ tag.label }}</span>
                <button
                    type="button"
                    class="planning-assign__remove"
                    :aria-label="`Retirer ${tag.label}`"
                    :disabled="disabled"
                    data-remove
                    @click="remove(tag, index)"
                >
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
                        <path d="M4 4l8 8M12 4l-8 8" />
                    </svg>
                </button>
            </li>
        </ul>

        <label :for="`${id}-filtre`" class="sr-only">{{ filterLabel }}</label>
        <input
            :id="`${id}-filtre`"
            ref="input"
            :value="filter"
            type="text"
            role="combobox"
            class="champ planning-assign__filter-input"
            :placeholder="`${filterLabel}…`"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            aria-autocomplete="list"
            aria-haspopup="listbox"
            :aria-expanded="open && options.length > 0 ? 'true' : 'false'"
            :aria-controls="open && options.length > 0 ? `${id}-liste` : null"
            :aria-activedescendant="activeOption ? optionId(activeOption) : null"
            :aria-invalid="error ? 'true' : null"
            :aria-describedby="error ? `${id}-erreur` : null"
            :disabled="disabled"
            @focus="show"
            @click="show"
            @blur="hide"
            @input="onInput"
            @keydown="onKeydown"
        />

        <!-- mousedown neutralisé : le focus reste dans le champ. -->
        <template v-if="open">
            <ul
                v-if="options.length"
                :id="`${id}-liste`"
                ref="list"
                class="planning-assign__list"
                role="listbox"
                :aria-label="legend"
                :style="placement"
                @mousedown.prevent
            >
                <li
                    v-for="(item, index) in options"
                    :id="optionId(item)"
                    :key="item.id"
                    class="planning-assign__option"
                    role="option"
                    :aria-selected="index === activeIndex ? 'true' : 'false'"
                    :data-active="index === activeIndex ? '' : null"
                    @click="add(item)"
                >
                    <span class="planning-assign__label">{{ item.label }}</span>
                    <span v-if="item.detail" class="planning-assign__detail">{{ item.detail }}</span>
                </li>
            </ul>
            <p v-else class="planning-assign__list planning-assign__empty" :style="placement" @mousedown.prevent>
                {{ emptyMessage }}
            </p>
        </template>

        <span class="sr-only" role="status" data-assign-status>{{ announcement }}</span>
        <FieldError v-if="error" :id="`${id}-erreur`" :message="error" />
    </fieldset>
</template>
