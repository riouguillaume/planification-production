<script setup>
/*
 * Liste à cocher filtrable de la fenêtre « Opération » (lot E, LE1) :
 * « Personnes » ou « Machines ». Le filtre ne fait que masquer des lignes :
 * une ressource cochée puis masquée reste cochée (le nombre de ressources
 * cochées est rappelé à côté du titre). Même normalisation que la recherche
 * des OF (search.js : sans majuscules, accents ni ponctuation ; chaque mot
 * saisi doit figurer dans le libellé ou le complément).
 *
 * `items` : [{ id, label, detail }], dans l'ordre du serveur.
 * `modelValue` : identifiants cochés (v-model), dans l'ordre de `items`, les
 * identifiants inconnus de `items` étant conservés tels quels.
 * `error` : refus du serveur (422), affiché sous la liste.
 */
import { computed, ref, useId } from 'vue';
import FieldError from './FieldError.vue';
import { normalizeSearchText, searchTerms } from './search.js';

const props = defineProps({
    legend: { type: String, required: true },
    filterLabel: { type: String, required: true },
    emptyText: { type: String, required: true },
    noMatchText: { type: String, required: true },
    items: { type: Array, required: true },
    modelValue: { type: Array, required: true },
    error: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const id = useId();
const filter = ref('');

const keys = computed(() =>
    props.items.map((item) => ({ item, key: normalizeSearchText(`${item.label} ${item.detail ?? ''}`) })),
);

const shown = computed(() => {
    const terms = searchTerms(filter.value);

    return terms.length
        ? keys.value.filter(({ key }) => terms.every((term) => key.includes(term))).map(({ item }) => item)
        : props.items;
});

const selected = computed(() => new Set(props.modelValue));

const countLabel = computed(() => {
    const count = props.modelValue.length;

    return count === 0 ? 'aucune sélectionnée' : `${count} sélectionnée${count > 1 ? 's' : ''}`;
});

function toggle(item, checked) {
    const next = new Set(props.modelValue);

    if (checked) {
        next.add(item.id);
    } else {
        next.delete(item.id);
    }

    // Ordre stable : celui de la liste, puis les identifiants inconnus.
    const known = props.items.filter((entry) => next.has(entry.id)).map((entry) => entry.id);
    const unknown = props.modelValue.filter((value) => next.has(value) && !props.items.some((entry) => entry.id === value));
    emit('update:modelValue', [...known, ...unknown]);
}
</script>

<template>
    <fieldset
        class="planning-assign"
        :aria-invalid="error ? 'true' : null"
        :aria-describedby="error ? `${id}-erreur` : null"
    >
        <legend class="libelle planning-assign__legend">
            {{ legend }} <span class="planning-assign__count">({{ countLabel }})</span>
        </legend>

        <div v-if="items.length" class="planning-assign__filter">
            <label :for="`${id}-filtre`" class="sr-only">{{ filterLabel }}</label>
            <input
                :id="`${id}-filtre`"
                v-model="filter"
                type="search"
                class="champ planning-assign__filter-input"
                :placeholder="`${filterLabel}…`"
                autocomplete="off"
                :disabled="disabled"
            />
        </div>

        <ul v-if="shown.length" class="planning-assign__list" :aria-label="legend">
            <li v-for="item in shown" :key="item.id" class="planning-assign__item">
                <label class="planning-assign__option">
                    <input
                        type="checkbox"
                        :value="item.id"
                        :checked="selected.has(item.id)"
                        :disabled="disabled"
                        @change="toggle(item, $event.target.checked)"
                    />
                    <span class="planning-assign__label">{{ item.label }}</span>
                    <span v-if="item.detail" class="planning-assign__detail">{{ item.detail }}</span>
                </label>
            </li>
        </ul>
        <p v-else class="planning-assign__empty">{{ items.length ? noMatchText : emptyText }}</p>

        <FieldError v-if="error" :id="`${id}-erreur`" :message="error" />
    </fieldset>
</template>
