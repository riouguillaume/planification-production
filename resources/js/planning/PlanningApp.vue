<script setup>
/*
 * Frise de planification en consultation (sous-lot C.1).
 * État : fenêtre affichée, filtre des OF terminés, chargement, erreur.
 * Position de navigation et filtre propres à l'onglet, jamais mémorisés
 * (C-37) : à chaque ouverture, semaine courante et filtre désactivé.
 */
import { computed, onMounted, ref } from 'vue';
import { fetchWindow, sessionExpiredUrl } from './api.js';
import { groupByOrder, stackRow } from './stacking.js';
import { HALF_DAYS_PER_WEEK, windowColumns, windowLabel } from './time.js';
import PlanningToolbar from './PlanningToolbar.vue';
import TimeScale from './TimeScale.vue';
import OrderRow from './OrderRow.vue';

const props = defineProps({
    windowUrl: { type: String, required: true },
    loginUrl: { type: String, required: true },
});

const data = ref(null);
const showCompleted = ref(false);
const loading = ref(false);
const error = ref('');
const announcement = ref('');

// Numéro de la dernière requête : une réponse plus ancienne est ignorée
// (clics de navigation rapprochés).
let requestNumber = 0;

async function load(start) {
    const current = ++requestNumber;
    loading.value = true;
    error.value = '';

    try {
        const response = await fetchWindow(props.windowUrl, { start, completed: showCompleted.value });

        if (current !== requestNumber) {
            return;
        }

        data.value = response;
        announcement.value = `Période affichée : ${windowLabel(response.window.start, response.window.end)}.`;
    } catch (failure) {
        if (current !== requestNumber) {
            return;
        }

        if (failure.kind === 'session') {
            window.location.assign(sessionExpiredUrl(props.loginUrl));

            return;
        }

        error.value = failure.message || 'Le chargement de la frise a échoué.';
    } finally {
        if (current === requestNumber) {
            loading.value = false;
        }
    }
}

const windowStart = computed(() => data.value?.window.start ?? null);

function previousWeek() {
    load(windowStart.value - HALF_DAYS_PER_WEEK);
}

function nextWeek() {
    load(windowStart.value + HALF_DAYS_PER_WEEK);
}

function today() {
    // Fenêtre par défaut calculée par le serveur (heure de Paris, C-4).
    load(null);
}

function toggleCompleted(value) {
    showCompleted.value = value;
    load(windowStart.value);
}

function retry() {
    load(windowStart.value);
}

const columns = computed(() =>
    data.value ? windowColumns(data.value.window.start, data.value.window.end, data.value.window.today) : [],
);

const typesById = computed(() => new Map((data.value?.operation_types ?? []).map((type) => [type.id, type])));

const rows = computed(() => {
    if (!data.value) {
        return [];
    }

    const { start, end } = data.value.window;
    const byOrder = groupByOrder(data.value.operations);

    return data.value.manufacturing_orders
        .filter((order) => showCompleted.value || !order.completed)
        .map((order) => ({ order, ...stackRow(byOrder.get(order.id) ?? [], start, end) }));
});

onMounted(() => load(null));
</script>

<template>
    <div class="planning">
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>

        <PlanningToolbar
            v-if="data"
            :window-start="data.window.start"
            :window-end="data.window.end"
            :show-completed="showCompleted"
            :busy="loading"
            @previous="previousWeek"
            @next="nextWeek"
            @today="today"
            @update:show-completed="toggleCompleted"
        />

        <div v-if="error" class="planning-message planning-message--error" role="alert">
            <span>{{ error }}</span>
            <button type="button" class="bouton bouton-secondaire" @click="retry">Réessayer</button>
        </div>

        <p v-if="loading && !data" class="planning-message">Chargement de la frise…</p>

        <div
            v-if="data"
            class="planning-scroll"
            :class="{ 'planning-scroll--busy': loading }"
            :aria-busy="loading ? 'true' : 'false'"
        >
            <div class="planning-grid">
                <TimeScale :window-start="data.window.start" :window-end="data.window.end" :today="data.window.today" />

                <div v-if="rows.length" class="planning-body">
                    <!-- Fond commun à toutes les lignes : demi-journées, week-ends, jour courant. -->
                    <div class="planning-background" aria-hidden="true">
                        <div
                            v-for="column in columns"
                            :key="column.index"
                            :class="{ 'is-weekend': column.weekend, 'is-today': column.today, 'is-morning': column.morning }"
                        ></div>
                    </div>
                    <ul class="planning-rows" aria-label="Ordres de fabrication">
                        <OrderRow
                            v-for="row in rows"
                            :key="row.order.id"
                            :order="row.order"
                            :bars="row.bars"
                            :track-count="row.trackCount"
                            :types-by-id="typesById"
                            :window-start="data.window.start"
                        />
                    </ul>
                </div>
                <p v-else class="planning-empty">Aucun OF à afficher.</p>
            </div>
        </div>
    </div>
</template>
