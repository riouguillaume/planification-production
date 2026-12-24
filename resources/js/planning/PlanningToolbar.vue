<script setup>
/*
 * Barre d'outils de la frise, sur une ligne (LD14, D-16 ; deux lignes au plus
 * à 1024 px). De gauche à droite :
 *
 * - titre « Planification » (h1 de la page : le gabarit ne l'affiche pas sur
 *   cette page) ;
 * - « Nouvel OF » (C-13, LC3), bouton principal compact ;
 * - « Importer » (003, I3), pour les administrateurs seulement (Q1) ;
 * - vue « Jour », « Semaine » ou « Mois » (section 17) ;
 * - navigation d'une période de la vue, sans borne (C-5) : flèche
 *   précédente, « Aujourd'hui », flèche suivante ; période en texte court, complète
 *   pour les lecteurs d'écran et en info-bulle (C-7) ;
 * - recherche (emplacement `search`, PlanningSearch) ;
 * - à droite : filtre des OF terminés (C-18, C-19), actualisation (C-28,
 *   C-38 : heure en petit, bouton à icône, échec signalé discrètement en
 *   role="status"), menu « ⋮ » contenant « Rétablir le tri par numéro »
 *   (C-24 ; la confirmation est ouverte par le parent). Pendant une
 *   recherche active (C-47, QC39), cette entrée reste visible mais
 *   aria-disabled, avec l'explication reliée. Pendant un tri personnel
 *   (D-20), le menu propose aussi « Revenir à l'ordre manuel ».
 *
 * Tout bouton réduit à une icône a un libellé accessible (texte
 * visuellement masqué) et une info-bulle (title).
 */
import { computed } from 'vue';
import { REORDER_DISABLED_HINT } from './ordering.js';
import { shortWindowLabel, windowLabel } from './time.js';
import { VIEWS } from './usePlanningView.js';
import { useDisclosureMenu } from './useDisclosureMenu.js';

const props = defineProps({
    view: { type: String, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    showCompleted: { type: Boolean, required: true },
    busy: { type: Boolean, default: false },
    // Bouton « Importer » affiché seulement si l'URL d'aperçu est fournie.
    canImport: { type: Boolean, default: false },
    // Menu « ⋮ » affiché seulement si l'URL de rétablissement est fournie.
    canResetOrder: { type: Boolean, default: false },
    // Requête d'ordre en cours ou réordonnancement interdit : clic ignoré.
    resetBlocked: { type: Boolean, default: false },
    reorderDisabled: { type: Boolean, default: false },
    reorderHintId: { type: String, default: null },
    // Tri personnel choisi (D-20) : le menu « ⋮ » permet de le retirer.
    sorted: { type: Boolean, default: false },
    // Heure de la dernière actualisation (« 10:15 ») ; vide avant la première.
    lastRefresh: { type: String, default: '' },
    refreshFailed: { type: Boolean, default: false },
});

const emit = defineEmits(['change-view', 'previous', 'next', 'today', 'update:showCompleted', 'create', 'import', 'reset-order', 'clear-sort', 'refresh']);

const REFRESH_FAILED = 'Actualisation automatique impossible ; nouvelle tentative dans une minute.';

const { menuId, open, wrapper, toggle, menu, closeMenu, onToggle, onMenuKeydown, onFocusOut } = useDisclosureMenu();

const resetDisabled = computed(() => props.resetBlocked || props.reorderDisabled);

function resetOrder() {
    if (resetDisabled.value) {
        return;
    }

    // Focus rendu au bouton « ⋮ » avant l'émission : le parent le retrouve
    // comme élément d'origine à la fermeture de la confirmation.
    closeMenu(true);
    emit('reset-order');
}

// L'entrée disparaît avec le tri : le focus revient d'abord au bouton « ⋮ ».
function clearSort() {
    closeMenu(true);
    emit('clear-sort');
}

const currentView = computed(() => VIEWS.find(({ id }) => id === props.view));
const period = computed(() => windowLabel(props.windowStart, props.windowEnd));
const shortPeriod = computed(() => shortWindowLabel(props.windowStart, props.windowEnd));
</script>

<template>
    <div class="planning-toolbar">
        <h1 class="planning-toolbar__title">Planification</h1>

        <button type="button" class="bouton bouton-principal bouton-compact" @click="emit('create')">
            <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                aria-hidden="true" focusable="false">
                <path d="M12 5v14M5 12h14" />
            </svg>
            Nouvel OF
        </button>
        <button v-if="canImport" type="button" class="bouton bouton-secondaire bouton-compact" @click="emit('import')">
            Importer
        </button>

        <div class="planning-toolbar__views" role="group" aria-label="Affichage">
            <button
                v-for="item in VIEWS"
                :key="item.id"
                type="button"
                class="bouton bouton-secondaire bouton-compact"
                :aria-pressed="item.id === view ? 'true' : 'false'"
                @click="emit('change-view', item.id)"
            >
                {{ item.label }}
            </button>
        </div>

        <div class="planning-toolbar__nav" role="group" aria-label="Navigation dans le temps">
            <button
                type="button"
                class="bouton bouton-secondaire bouton-icone"
                :title="currentView.previous"
                @click="emit('previous')"
            >
                <span class="sr-only">{{ currentView.previous }}</span>
                <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    aria-hidden="true" focusable="false">
                    <path d="M15 6l-6 6 6 6" />
                </svg>
            </button>
            <button type="button" class="bouton bouton-secondaire bouton-compact" @click="emit('today')">
                Aujourd'hui
            </button>
            <button
                type="button"
                class="bouton bouton-secondaire bouton-icone"
                :title="currentView.next"
                @click="emit('next')"
            >
                <span class="sr-only">{{ currentView.next }}</span>
                <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    aria-hidden="true" focusable="false">
                    <path d="M9 6l6 6-6 6" />
                </svg>
            </button>
        </div>

        <p class="planning-toolbar__period" :title="`Période ${period}`">
            <span aria-hidden="true">{{ shortPeriod }}</span>
            <span class="sr-only">Période {{ period }}</span>
            <span v-if="busy" class="sr-only">(chargement…)</span>
        </p>

        <slot name="search" />

        <div class="planning-toolbar__end">
            <label class="planning-toolbar__filter" title="N'afficher que les OF terminés">
                <input
                    type="checkbox"
                    :checked="showCompleted"
                    @change="emit('update:showCompleted', $event.target.checked)"
                />
                <span><span class="sr-only">N'afficher que les </span>OF terminés</span>
            </label>

            <div class="planning-toolbar__refresh">
                <button
                    type="button"
                    class="bouton bouton-secondaire bouton-icone planning-toolbar__refresh-button"
                    title="Actualiser maintenant"
                    :aria-disabled="busy ? 'true' : null"
                    @click="emit('refresh')"
                >
                    <span class="sr-only">Actualiser maintenant</span>
                    <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" aria-hidden="true" focusable="false">
                        <path d="M20 12a8 8 0 1 1-2.34-5.66" />
                        <path d="M20 4v5h-5" />
                    </svg>
                </button>
                <span v-if="lastRefresh" class="planning-toolbar__refresh-time">Actualisé à {{ lastRefresh }}</span>
                <p class="planning-toolbar__refresh-error" role="status" :title="refreshFailed ? REFRESH_FAILED : null">
                    <template v-if="refreshFailed">
                        <span aria-hidden="true">Échec</span>
                        <span class="sr-only">{{ REFRESH_FAILED }}</span>
                    </template>
                </p>
            </div>

            <div v-if="canResetOrder" ref="wrapper" class="planning-toolbar__menu" @focusout="onFocusOut">
                <button
                    ref="toggle"
                    type="button"
                    class="bouton bouton-secondaire bouton-icone"
                    title="Autres actions"
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-controls="menuId"
                    @click="onToggle"
                >
                    <span class="sr-only">Autres actions</span>
                    <svg class="planning-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"
                        focusable="false">
                        <circle cx="12" cy="5" r="2" />
                        <circle cx="12" cy="12" r="2" />
                        <circle cx="12" cy="19" r="2" />
                    </svg>
                </button>

                <ul v-show="open" :id="menuId" ref="menu" class="planning-menu" @keydown="onMenuKeydown">
                    <li v-if="sorted">
                        <button type="button" class="planning-menu__item" @click="clearSort">
                            Revenir à l'ordre manuel
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            class="planning-menu__item"
                            :aria-disabled="resetDisabled ? 'true' : null"
                            :aria-describedby="reorderDisabled && reorderHintId ? reorderHintId : null"
                            :title="reorderDisabled ? REORDER_DISABLED_HINT : null"
                            @click="resetOrder"
                        >
                            Rétablir le tri par numéro
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
