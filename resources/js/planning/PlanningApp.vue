<script setup>
/*
 * Frise de planification (sous-lots C.1 et C.2).
 * État : fenêtre affichée, filtre des OF terminés, chargement, erreur,
 * fenêtre ouverte (création, modification, suppression d'un OF).
 * Position de navigation et filtre propres à l'onglet, jamais mémorisés
 * (C-37) : à chaque ouverture, semaine courante et filtre désactivé.
 *
 * Actions sur les OF (§ 3.3 de la conception) : après succès, la liste est
 * mise à jour sur place puis la fenêtre est rechargée (opérations, ordre
 * réel). Les règles et autorisations restent vérifiées par le serveur.
 */
import { computed, nextTick, onMounted, ref } from 'vue';
import {
    completeOrder,
    createOrder,
    deleteOrder,
    fetchWindow,
    reopenOrder,
    sessionExpiredUrl,
    updateOrder,
} from './api.js';
import { groupByOrder, stackRow } from './stacking.js';
import { HALF_DAYS_PER_WEEK, windowColumns, windowLabel } from './time.js';
import PlanningToolbar from './PlanningToolbar.vue';
import TimeScale from './TimeScale.vue';
import OrderRow from './OrderRow.vue';
import OrderDialog from './OrderDialog.vue';
import ConfirmDialog from './ConfirmDialog.vue';

const props = defineProps({
    windowUrl: { type: String, required: true },
    ordersUrl: { type: String, required: true },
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

async function load(start, { announce = true } = {}) {
    const current = ++requestNumber;
    loading.value = true;
    error.value = '';

    try {
        const response = await fetchWindow(props.windowUrl, { start, completed: showCompleted.value });

        if (current !== requestNumber) {
            return;
        }

        data.value = response;

        if (announce) {
            announcement.value = `Période affichée : ${windowLabel(response.window.start, response.window.end)}.`;
        }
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
    notice.value = null;
    load(windowStart.value - HALF_DAYS_PER_WEEK);
}

function nextWeek() {
    notice.value = null;
    load(windowStart.value + HALF_DAYS_PER_WEEK);
}

function today() {
    // Fenêtre par défaut calculée par le serveur (heure de Paris, C-4).
    notice.value = null;
    load(null);
}

function toggleCompleted(value) {
    showCompleted.value = value;
    notice.value = null;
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

/* ---------- Gestion des OF (sous-lot C.2) ---------- */

const root = ref(null);
// Message de résultat d'une action, visible au-dessus de la frise :
// { type: 'success' | 'error', text }. Le succès est annoncé par la région
// aria-live ; l'erreur porte role="alert".
const notice = ref(null);
// Fenêtre ouverte : { kind: 'create' | 'edit' | 'delete', order, returnTo,
// saving, errors, message, conflict }.
const dialog = ref(null);
// Action sans fenêtre en cours (marquer terminé, rouvrir).
const acting = ref(false);

function success(text) {
    notice.value = { type: 'success', text };
    announcement.value = text;
}

function failure(text) {
    notice.value = { type: 'error', text };
}

function replaceOrder(order) {
    if (data.value) {
        data.value.manufacturing_orders = data.value.manufacturing_orders.map((item) =>
            item.id === order.id ? order : item,
        );
    }
}

function removeOrder(id) {
    if (data.value) {
        data.value.manufacturing_orders = data.value.manufacturing_orders.filter((item) => item.id !== id);
    }
}

function reload() {
    load(windowStart.value, { announce: false });
}

// Rend le focus à l'élément d'origine, ou au conteneur de la frise si cet
// élément a disparu (ligne supprimée, OF terminé masqué).
async function restoreFocus(target) {
    await nextTick();

    if (target && target.isConnected && typeof target.focus === 'function') {
        target.focus();
    } else {
        root.value?.focus();
    }
}

function openDialog(kind, order = null) {
    notice.value = null;
    dialog.value = {
        kind,
        order,
        returnTo: document.activeElement,
        saving: false,
        errors: {},
        message: '',
        conflict: null,
    };
}

function closeDialog() {
    const returnTo = dialog.value?.returnTo ?? null;
    dialog.value = null;
    restoreFocus(returnTo);
}

/*
 * Réaction commune aux refus (tableau des erreurs, § 3.3). Renvoie true si
 * l'erreur a été traitée hors de la fenêtre (qui doit alors se fermer).
 */
function handleCommonError(error, order) {
    if (error.kind === 'session') {
        window.location.assign(sessionExpiredUrl(props.loginUrl));

        return true;
    }

    if (error.kind === 'missing') {
        // C-27 : l'OF a été supprimé entre-temps.
        if (order) {
            removeOrder(order.id);
        }

        failure(error.message);
        reload();

        return true;
    }

    if (error.kind === 'conflict') {
        // LC8 : action sans saisie refusée ; OF rechargé, rien n'est relancé.
        if (error.manufacturingOrder) {
            replaceOrder(error.manufacturingOrder);
        }

        failure(error.message);
        reload();

        return true;
    }

    return false;
}

function openCreate() {
    openDialog('create');
}

function openEdit(order) {
    openDialog('edit', order);
}

function openDelete(order) {
    openDialog('delete', order);
}

async function submitOrder(values) {
    const current = dialog.value;

    if (!current || current.saving) {
        return;
    }

    current.saving = true;
    current.errors = {};
    current.message = '';

    try {
        if (current.kind === 'create') {
            const order = await createOrder(props.ordersUrl, values);

            // Nouvel OF en fin de liste (C-13, QC15).
            if (data.value) {
                data.value.manufacturing_orders = [...data.value.manufacturing_orders, order];
            }

            closeDialog();
            success(`OF ${order.number} créé.`);
        } else {
            const order = await updateOrder(props.ordersUrl, current.order, values);
            replaceOrder(order);
            closeDialog();
            success(`OF ${order.number} modifié.`);
        }

        reload();
    } catch (error) {
        if (dialog.value !== current) {
            return;
        }

        current.saving = false;

        if (error.kind === 'validation') {
            current.errors = error.errors;
            // Message général seulement s'il ne se rapporte à aucun champ affiché.
            current.message = error.errors.number || error.errors.description ? '' : error.message;
        } else if (error.kind === 'conflict' && current.kind === 'edit' && error.manufacturingOrder) {
            // C-26 : saisie conservée, nouvelles valeurs à côté, version à jour.
            current.order = error.manufacturingOrder;
            current.conflict = error.manufacturingOrder;
            current.message = error.message;
            replaceOrder(error.manufacturingOrder);
            reload();
        } else if (handleCommonError(error, current.order)) {
            closeDialog();
        } else {
            // Limite atteinte (C-33), réseau, serveur : rien d'enregistré,
            // la fenêtre reste ouverte avec la saisie.
            current.message = error.message;
        }
    }
}

async function confirmDelete() {
    const current = dialog.value;

    if (!current || current.saving) {
        return;
    }

    current.saving = true;
    current.message = '';
    const order = current.order;

    try {
        const deleted = await deleteOrder(props.ordersUrl, order);
        removeOrder(order.id);
        closeDialog();
        success(`OF ${order.number} supprimé${deleted > 0 ? ` avec ${operationsLabel(deleted)}` : ''}.`);
        reload();
    } catch (error) {
        if (dialog.value !== current) {
            return;
        }

        current.saving = false;

        if (handleCommonError(error, order)) {
            closeDialog();
        } else {
            current.message = error.message;
        }
    }
}

async function changeCompletion(order, complete) {
    if (acting.value) {
        return;
    }

    const returnTo = document.activeElement;
    acting.value = true;
    notice.value = null;

    try {
        const updated = complete ? await completeOrder(props.ordersUrl, order) : await reopenOrder(props.ordersUrl, order);
        replaceOrder(updated);
        success(complete ? `OF ${updated.number} marqué terminé.` : `OF ${updated.number} rouvert.`);
        reload();
    } catch (error) {
        if (!handleCommonError(error, order)) {
            failure(error.message);
        }
    } finally {
        acting.value = false;
        restoreFocus(returnTo);
    }
}

function operationsLabel(count) {
    return count === 1 ? '1 opération' : `${count} opérations`;
}

const deleteSummary = computed(() => {
    const order = dialog.value?.kind === 'delete' ? dialog.value.order : null;

    if (!order) {
        return '';
    }

    const count = order.operations_count ?? 0;

    if (count === 0) {
        return `L'OF ${order.number} sera supprimé. Il n'a aucune opération.`;
    }

    return `L'OF ${order.number} sera supprimé avec ${count === 1 ? 'son opération' : `ses ${count} opérations`}.`;
});

onMounted(() => load(null));
</script>

<template>
    <div ref="root" class="planning" tabindex="-1">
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
            @create="openCreate"
        />

        <div
            v-if="notice"
            class="planning-message"
            :class="notice.type === 'error' ? 'planning-message--error' : 'planning-message--success'"
            :role="notice.type === 'error' ? 'alert' : null"
        >
            <span>{{ notice.text }}</span>
        </div>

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
                            :busy="acting"
                            @edit="openEdit"
                            @complete="changeCompletion($event, true)"
                            @reopen="changeCompletion($event, false)"
                            @delete="openDelete"
                        />
                    </ul>
                </div>
                <p v-else class="planning-empty">Aucun OF à afficher.</p>
            </div>
        </div>

        <OrderDialog
            v-if="dialog && (dialog.kind === 'create' || dialog.kind === 'edit')"
            :mode="dialog.kind"
            :order="dialog.order"
            :saving="dialog.saving"
            :errors="dialog.errors"
            :message="dialog.message"
            :conflict="dialog.conflict"
            @submit="submitOrder"
            @close="closeDialog"
        />

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'delete'"
            :title="`Supprimer l'OF ${dialog.order.number} ?`"
            confirm-label="Supprimer"
            destructive
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="confirmDelete"
            @close="closeDialog"
        >
            <p>{{ deleteSummary }}</p>
            <p>Cette suppression est définitive.</p>
        </ConfirmDialog>
    </div>
</template>
