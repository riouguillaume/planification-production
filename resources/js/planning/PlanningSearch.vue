<script setup>
/*
 * Barre de recherche au-dessus de la frise (sous-lot C.4 ; LC7, C-44 à C-50).
 * Filtrage au fil de la saisie, sans validation : le parent filtre les
 * lignes à chaque modification de la valeur. Libellé visible (design
 * system : libellé au-dessus du champ). Bouton d'effacement (C-48), qui
 * rend le focus au champ ; Échap dans le champ efface aussi.
 * Pendant une recherche active, l'explication du réordonnancement
 * désactivé (C-47, QC40) est affichée sous le champ ; son identifiant est
 * repris par aria-describedby sur les boutons d'ordre.
 * La recherche n'est jamais mémorisée (C-50) : l'état vit dans le parent.
 */
import { ref, useId } from 'vue';
import { REORDER_DISABLED_HINT } from './ordering.js';

defineProps({
    modelValue: { type: String, required: true },
    reorderDisabled: { type: Boolean, default: false },
    reorderHintId: { type: String, default: null },
});

const emit = defineEmits(['update:modelValue']);

const inputId = useId();
const helpId = useId();
const input = ref(null);

function clear() {
    emit('update:modelValue', '');
    input.value?.focus();
}

function onKeydown(event) {
    if (event.key === 'Escape' && event.target.value !== '') {
        event.preventDefault();
        clear();
    }
}

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="planning-search" role="search" aria-label="Recherche d'OF">
        <label :for="inputId" class="libelle">Rechercher un OF</label>
        <p :id="helpId" class="aide">Numéro ou description, sans tenir compte des majuscules, accents ni tirets.</p>
        <div class="planning-search__field">
            <input
                :id="inputId"
                ref="input"
                type="search"
                class="champ planning-search__input"
                autocomplete="off"
                spellcheck="false"
                :value="modelValue"
                :aria-describedby="helpId"
                @input="emit('update:modelValue', $event.target.value)"
                @keydown="onKeydown"
            />
            <button
                v-if="modelValue !== ''"
                type="button"
                class="bouton bouton-secondaire planning-search__clear"
                @click="clear"
            >
                Effacer la recherche
            </button>
        </div>
        <p v-if="reorderDisabled" :id="reorderHintId" class="aide planning-search__hint">
            {{ REORDER_DISABLED_HINT }}.
        </p>
    </div>
</template>
