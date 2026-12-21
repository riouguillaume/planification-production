<script setup>
/*
 * Recherche d'OF, dans la barre d'outils (sous-lot C.4 ; LC7, C-44 à C-50 ;
 * mise en page LD14). Filtrage au fil de la saisie, sans validation : le
 * parent filtre les lignes à chaque modification de la valeur.
 *
 * Compacte (LD14) : loupe et indication « Rechercher un OF… » dans le
 * champ ; le libellé « Rechercher un OF » reste dans le code, visuellement
 * masqué, pour les lecteurs d'écran ; le texte d'aide est en info-bulle
 * (title) et reste relié au champ par aria-describedby. Bouton d'effacement
 * à icône dans le champ (C-48), qui rend le focus au champ ; Échap dans le
 * champ efface aussi.
 *
 * L'explication du réordonnancement désactivé pendant une recherche (C-47,
 * QC40) n'est plus affichée ici : elle est dans la bande sous la barre
 * d'outils (PlanningApp), pour garder la barre sur une ligne.
 * La recherche n'est jamais mémorisée (C-50) : l'état vit dans le parent.
 */
import { ref, useId } from 'vue';
import { SEARCH_HELP } from './search.js';

defineProps({
    modelValue: { type: String, required: true },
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
        <label :for="inputId" class="sr-only">Rechercher un OF</label>
        <p :id="helpId" class="sr-only">{{ SEARCH_HELP }}</p>
        <div class="planning-search__field">
            <svg class="planning-icon planning-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" aria-hidden="true" focusable="false">
                <circle cx="10.5" cy="10.5" r="6" />
                <path d="M15 15l5 5" />
            </svg>
            <input
                :id="inputId"
                ref="input"
                type="search"
                class="champ planning-search__input"
                placeholder="Rechercher un OF…"
                autocomplete="off"
                spellcheck="false"
                :title="SEARCH_HELP"
                :value="modelValue"
                :aria-describedby="helpId"
                @input="emit('update:modelValue', $event.target.value)"
                @keydown="onKeydown"
            />
            <button
                v-if="modelValue !== ''"
                type="button"
                class="planning-search__clear"
                title="Effacer la recherche"
                @click="clear"
            >
                <span class="sr-only">Effacer la recherche</span>
                <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    aria-hidden="true" focusable="false">
                    <path d="M7 7l10 10M17 7L7 17" />
                </svg>
            </button>
        </div>
    </div>
</template>
