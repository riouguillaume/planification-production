<script setup>
/*
 * Frise de planification (sous-lots C.1 à C.5). Découpage en composables
 * prévu au début du lot D (TECHNICAL_DEBT.md).
 * État : fenêtre affichée, filtre des OF terminés, chargement, erreur,
 * fenêtre ouverte (création, modification, suppression d'un OF).
 * Position de navigation et filtre propres à l'onglet, jamais mémorisés
 * (C-37) : à chaque ouverture, semaine courante et filtre désactivé.
 *
 * Actions sur les OF (§ 3.3 de la conception) : après succès, la liste est
 * mise à jour sur place puis la fenêtre est rechargée (opérations, ordre
 * réel). Les règles et autorisations restent vérifiées par le serveur.
 *
 * Ordre manuel (sous-lot C.3, § 2.3) : le client envoie une ancre (ligne
 * affichée voisine) ; la liste n'est réordonnée qu'après la réponse, avec
 * l'ordre complet renvoyé par le serveur. Une seule requête d'ordre à la
 * fois ; actions d'ordre ignorées pendant un chargement, pour qu'une
 * réponse de fenêtre plus ancienne n'écrase pas l'ordre à jour.
 *
 * Recherche (sous-lot C.4, LC7, C-44 à C-51) : filtre local des lignes,
 * combiné au filtre des OF terminés, sans changer l'ordre. Pendant une
 * recherche active, le réordonnancement est désactivé (C-47). La saisie vit
 * dans cet état seulement : conservée lors de la navigation et des
 * rechargements, jamais mémorisée entre deux visites (C-50).
 *
 * Actualisation (sous-lot C.5, § 3.4 et § 3.5) : toutes les 60 s, lecture
 * passive (data-refresh-url, qui ne compte pas comme activité, C-30),
 * différée pendant une fenêtre, un glisser ou une autre requête (C-29, LC9).
 * Fenêtre de temps, filtre, recherche, défilement et focus sont conservés.
 * Un échec est signalé discrètement, le dernier affichage reste (C-38).
 * « Actualiser maintenant » est une action de l'utilisateur (data-window-url).
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import {
    completeOrder,
    createOrder,
    deleteOrder,
    fetchWindow,
    moveOrder,
    reopenOrder,
    resetOrder,
    sessionExpiredUrl,
    updateOrder,
} from './api.js';
import {
    applyPositions,
    displayedRank,
    dropTarget,
    moveDownTarget,
    moveUpTarget,
    placementFromPointer,
} from './ordering.js';
import { createRefreshScheduler, refreshTimeLabel } from './refresh.js';
import { matchesSearch, searchTerms } from './search.js';
import { groupByOrder, stackRow } from './stacking.js';
import { HALF_DAYS_PER_WEEK, windowColumns, windowLabel } from './time.js';
import PlanningToolbar from './PlanningToolbar.vue';
import PlanningSearch from './PlanningSearch.vue';
import TimeScale from './TimeScale.vue';
import OrderRow from './OrderRow.vue';
import OrderDialog from './OrderDialog.vue';
import ConfirmDialog from './ConfirmDialog.vue';

const props = defineProps({
    windowUrl: { type: String, required: true },
    ordersUrl: { type: String, required: true },
    loginUrl: { type: String, required: true },
    // Rétablir le tri (C-24) : POST sur data-order-reset-url. Absente : bouton masqué.
    orderResetUrl: { type: String, default: '' },
    // Actualisation automatique passive (C-28). Absente : pas d'actualisation
    // automatique (le bouton « Actualiser maintenant » reste disponible).
    refreshUrl: { type: String, default: '' },
});

const data = ref(null);
const showCompleted = ref(false);
const loading = ref(false);
const error = ref('');
const announcement = ref('');

// Heure de la dernière actualisation réussie (C-28) et échec de la dernière
// actualisation automatique (C-38).
const lastRefresh = ref('');
const refreshFailed = ref(false);

// Numéro de la dernière requête : une réponse plus ancienne est ignorée
// (clics de navigation rapprochés).
let requestNumber = 0;
// Compteur des modifications locales de la liste (action de l'utilisateur) :
// une actualisation automatique partie avant l'une d'elles est ignorée, pour
// ne pas écraser un état plus récent.
let mutationCount = 0;

/*
 * Lecture de la fenêtre. `passive` : actualisation automatique (route
 * passive, sans indicateur de chargement ni message d'erreur bloquant).
 * `preserveView` : défilement et focus rétablis après la mise à jour.
 * Renvoie true si la réponse a été appliquée.
 */
async function load(start, { announce = true, passive = false, preserveView = passive } = {}) {
    const current = ++requestNumber;
    const mutations = mutationCount;
    const view = preserveView ? captureView() : null;

    if (!passive) {
        loading.value = true;
        error.value = '';
    }

    try {
        const response = await fetchWindow(passive ? props.refreshUrl : props.windowUrl, {
            start,
            completed: showCompleted.value,
        });

        if (current !== requestNumber || (passive && mutations !== mutationCount)) {
            return false;
        }

        data.value = response;
        lastRefresh.value = refreshTimeLabel(response.generated_at);
        refreshFailed.value = false;
        error.value = '';

        if (view) {
            restoreView(view);
        }

        if (announce) {
            announcement.value = `Période affichée : ${windowLabel(response.window.start, response.window.end)}.`;
        }

        if (!passive) {
            scheduler?.restart();
        }

        return true;
    } catch (failure) {
        if (current !== requestNumber) {
            return false;
        }

        if (failure.kind === 'session') {
            window.location.assign(sessionExpiredUrl(props.loginUrl));

            return false;
        }

        if (passive) {
            // C-38 : message discret, dernier affichage conservé.
            refreshFailed.value = true;

            return false;
        }

        error.value = failure.message || 'Le chargement de la frise a échoué.';

        return false;
    } finally {
        if (current === requestNumber && !passive) {
            loading.value = false;
        }
    }
}

/* Défilement du cadre et focus, conservés après une actualisation (C-29). */
function captureView() {
    return {
        top: scroller.value?.scrollTop ?? 0,
        left: scroller.value?.scrollLeft ?? 0,
        focused: document.activeElement,
    };
}

async function restoreView(view) {
    await nextTick();
    const element = scroller.value;

    if (element) {
        element.scrollTop = view.top;
        element.scrollLeft = view.left;
    }

    const focused = view.focused;

    if (!focused || focused === document.body || document.activeElement === focused) {
        return;
    }

    if (focused.isConnected) {
        focused.focus();
    } else if (root.value && !root.value.contains(document.activeElement)) {
        // Élément disparu (OF supprimé ou masqué par un autre utilisateur).
        root.value.focus();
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

// « Actualiser maintenant » (C-28) : action de l'utilisateur, route habituelle.
async function refreshNow() {
    if (loading.value) {
        return;
    }

    const applied = await load(windowStart.value, { announce: false, preserveView: true });

    if (applied) {
        announce(`Frise actualisée à ${lastRefresh.value}.`);
    }
}

const columns = computed(() =>
    data.value ? windowColumns(data.value.window.start, data.value.window.end, data.value.window.today) : [],
);

const typesById = computed(() => new Map((data.value?.operation_types ?? []).map((type) => [type.id, type])));

/* ---------- Recherche (sous-lot C.4) ---------- */

const query = ref('');
const terms = computed(() => searchTerms(query.value));
const searchActive = computed(() => terms.value.length > 0);

// Lignes affichées : filtre des OF terminés ET recherche (C-45), dans
// l'ordre enregistré (C-46).
const visibleOrders = computed(() =>
    (data.value?.manufacturing_orders ?? []).filter(
        (order) => (showCompleted.value || !order.completed) && matchesSearch(order, terms.value),
    ),
);

// OF terminés masqués par le filtre mais correspondant à la recherche (C-49).
const hiddenCompletedMatches = computed(() =>
    searchActive.value && !showCompleted.value
        ? (data.value?.manufacturing_orders ?? []).filter(
              (order) => order.completed && matchesSearch(order, terms.value),
          ).length
        : 0,
);

const rows = computed(() => {
    if (!data.value) {
        return [];
    }

    const { start, end } = data.value.window;
    const byOrder = groupByOrder(data.value.operations);

    return visibleOrders.value.map((order) => ({ order, ...stackRow(byOrder.get(order.id) ?? [], start, end) }));
});

function rowCountLabel(count) {
    return count === 1 ? '1 OF affiché' : `${count} OF affichés`;
}

function clearSearch() {
    query.value = '';

    if (notice.value?.action === 'clear-search') {
        notice.value = null;
    }
}

/*
 * Nombre de lignes annoncé aux lecteurs d'écran à chaque changement de la
 * recherche ou du nombre de lignes pendant une recherche (C-49, QC42).
 */
watch(
    [() => terms.value.join(' '), () => (searchActive.value ? rows.value.length : null)],
    (current, [previousKey]) => {
        if (!data.value) {
            return;
        }

        if (!searchActive.value) {
            if (previousKey !== '') {
                announce(`Recherche effacée : ${rowCountLabel(rows.value.length)}.`);
            }
        } else if (rows.value.length === 0) {
            announce(
                hiddenCompletedMatches.value > 0
                    ? 'Aucun OF ne correspond à la recherche. Des OF terminés correspondent : cochez Afficher les OF terminés.'
                    : 'Aucun OF ne correspond à la recherche.',
            );
        } else {
            announce(`${rowCountLabel(rows.value.length)} pour la recherche.`);
        }
    },
);

// OF créé ou modifié masqué par la recherche active (C-51, QC41).
function hiddenBySearch(order) {
    return searchActive.value && !matchesSearch(order, terms.value);
}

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

function success(text, action = null) {
    notice.value = { type: 'success', text, action };
    announcement.value = text;
}

// Message de succès complété si l'OF est masqué par la recherche (C-51).
function orderSaved(order, text) {
    if (hiddenBySearch(order)) {
        success(`${text} Il est masqué par la recherche en cours.`, 'clear-search');
    } else {
        success(text);
    }
}

function failure(text) {
    notice.value = { type: 'error', text };
}

function replaceOrder(order) {
    mutationCount++;

    if (data.value) {
        data.value.manufacturing_orders = data.value.manufacturing_orders.map((item) =>
            item.id === order.id ? order : item,
        );
    }
}

function removeOrder(id) {
    mutationCount++;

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
                mutationCount++;
                data.value.manufacturing_orders = [...data.value.manufacturing_orders, order];
            }

            closeDialog();
            orderSaved(order, `OF ${order.number} créé.`);
        } else {
            const order = await updateOrder(props.ordersUrl, current.order, values);
            replaceOrder(order);
            closeDialog();
            orderSaved(order, `OF ${order.number} modifié.`);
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

/* ---------- Ordre manuel des lignes (sous-lot C.3) ---------- */

// Réordonnancement interdit pendant une recherche active (C-47, QC39, QC40) :
// boutons aria-disabled, glisser impossible, aucune requête envoyée.
const reorderDisabled = computed(() => searchActive.value);
const reorderHintId = useId();

const visibleIds = computed(() => rows.value.map((row) => row.order.id));
// Requête de déplacement ou de rétablissement en cours.
const ordering = ref(false);
const orderingBlocked = computed(() => ordering.value || loading.value || acting.value);
const rowsList = ref(null);
const scroller = ref(null);

function announce(text) {
    // Remise à vide d'abord : deux annonces identiques successives sont lues.
    announcement.value = '';
    nextTick(() => {
        announcement.value = text;
    });
}

function applyOrder(positions) {
    if (!data.value) {
        return;
    }

    const { orders, unknown } = applyPositions(data.value.manufacturing_orders, positions);
    mutationCount++;
    data.value.manufacturing_orders = orders;

    if (unknown > 0) {
        // OF créés entre-temps par un autre utilisateur : affichés au rechargement.
        reload();
    }
}

function handleOrderError(error, order) {
    if (error.kind === 'order_changed') {
        failure(error.message);
        reload();
    } else if (!handleCommonError(error, order)) {
        // Limite atteinte (C-33), réseau, serveur : rien d'enregistré.
        failure(error.message);
    }
}

/*
 * Focus après « monter / descendre » (QC21) : sur le même bouton de la ligne
 * déplacée, ou sur l'autre bouton s'il est désormais désactivé (extrémité).
 */
async function focusMovedRow(id, direction) {
    await nextTick();
    const line = rowsList.value?.querySelector(`[data-order-id="${id}"]`);
    const same = line?.querySelector(`[data-move="${direction}"]`);
    const other = line?.querySelector(`[data-move="${direction === 'up' ? 'down' : 'up'}"]`);
    restoreFocus(same && !same.disabled ? same : other && !other.disabled ? other : null);
}

async function moveRow(order, target, direction = null) {
    if (!target || orderingBlocked.value || reorderDisabled.value) {
        return;
    }

    ordering.value = true;
    notice.value = null;

    try {
        const positions = await moveOrder(props.ordersUrl, order, target);
        applyOrder(positions);
        const rank = displayedRank(visibleIds.value, order.id);
        announce(rank === null ? `OF ${order.number} déplacé.` : `OF ${order.number} déplacé en position ${rank}.`);
    } catch (error) {
        handleOrderError(error, order);
    } finally {
        ordering.value = false;

        if (direction) {
            focusMovedRow(order.id, direction);
        }
    }
}

function moveUp(order) {
    moveRow(order, moveUpTarget(visibleIds.value, order.id), 'up');
}

function moveDown(order) {
    moveRow(order, moveDownTarget(visibleIds.value, order.id), 'down');
}

/*
 * Glisser d'une ligne (C-21) par Pointer Events : le pointeur est capturé par
 * la poignée ; la ligne visée et la moitié survolée donnent l'ancre. Retour
 * visuel par classes (ligne glissée, trait de dépôt) ; Échap annule.
 * `drag` sert aussi à différer l'actualisation automatique (C-29, C.5).
 */
const drag = ref(null);
const dragging = computed(() => drag.value !== null);
const EDGE = 40;
const SCROLL_STEP = 16;

function rowElements() {
    return rowsList.value ? [...rowsList.value.querySelectorAll(':scope > [data-order-id]')] : [];
}

function pointerTarget(clientY) {
    const elements = rowElements();

    if (!elements.length) {
        return null;
    }

    for (const element of elements) {
        const rect = element.getBoundingClientRect();

        if (clientY < rect.bottom) {
            const placement = clientY < rect.top ? 'before' : placementFromPointer(rect.top, rect.height, clientY);

            return { id: Number(element.dataset.orderId), placement };
        }
    }

    return { id: Number(elements[elements.length - 1].dataset.orderId), placement: 'after' };
}

function autoScroll(clientY) {
    const element = scroller.value;

    if (!element) {
        return;
    }

    const rect = element.getBoundingClientRect();
    const header = element.querySelector('.planning-scale')?.offsetHeight ?? 0;

    if (clientY < rect.top + header + EDGE) {
        element.scrollTop -= SCROLL_STEP;
    } else if (clientY > rect.bottom - EDGE) {
        element.scrollTop += SCROLL_STEP;
    }
}

function startDrag(order, event, handle) {
    if (drag.value || orderingBlocked.value || reorderDisabled.value || !visibleIds.value.includes(order.id)) {
        return;
    }

    event.preventDefault();
    notice.value = null;

    try {
        handle?.setPointerCapture?.(event.pointerId);
    } catch {
        // Capture impossible (pointeur déjà relâché) : le glisser fonctionne sans.
    }

    drag.value = { order, pointerId: event.pointerId, over: null };
    window.addEventListener('pointermove', onDragMove);
    window.addEventListener('pointerup', onDragEnd);
    window.addEventListener('pointercancel', cancelDrag);
    document.addEventListener('keydown', onDragKeydown, true);
}

function stopDrag() {
    window.removeEventListener('pointermove', onDragMove);
    window.removeEventListener('pointerup', onDragEnd);
    window.removeEventListener('pointercancel', cancelDrag);
    document.removeEventListener('keydown', onDragKeydown, true);
    const current = drag.value;
    drag.value = null;

    return current;
}

function onDragMove(event) {
    const current = drag.value;

    if (!current || event.pointerId !== current.pointerId) {
        return;
    }

    event.preventDefault();
    autoScroll(event.clientY);
    const over = pointerTarget(event.clientY);
    const target = over ? dropTarget(visibleIds.value, current.order.id, over.id, over.placement) : null;
    current.over = target ? { id: target.anchorId, placement: target.placement } : null;
}

function onDragEnd(event) {
    if (!drag.value || event.pointerId !== drag.value.pointerId) {
        return;
    }

    const current = stopDrag();

    if (current.over) {
        moveRow(current.order, { anchorId: current.over.id, placement: current.over.placement });
    }
}

function cancelDrag() {
    if (stopDrag()) {
        announce('Déplacement annulé.');
    }
}

function onDragKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        cancelDrag();
    }
}

function dropPlacementFor(id) {
    return drag.value?.over?.id === id ? drag.value.over.placement : null;
}

/* Rétablir le tri par numéro (C-24, QC22) : confirmation, tous les OF. */
function openReset() {
    if (!orderingBlocked.value && !reorderDisabled.value) {
        openDialog('reset');
    }
}

async function confirmReset() {
    const current = dialog.value;

    if (!current || current.saving || ordering.value) {
        return;
    }

    current.saving = true;
    current.message = '';
    ordering.value = true;

    try {
        const positions = await resetOrder(props.orderResetUrl);
        applyOrder(positions);
        closeDialog();
        success('Tri par numéro rétabli.');
    } catch (error) {
        if (dialog.value !== current) {
            return;
        }

        current.saving = false;

        if (handleCommonError(error, null)) {
            closeDialog();
        } else {
            // Limite atteinte (C-33), réseau, serveur : rien d'enregistré.
            current.message = error.message;
        }
    } finally {
        ordering.value = false;
    }
}

/* ---------- Actualisation automatique (sous-lot C.5) ---------- */

// Report pendant une saisie (fenêtre ouverte, y compris la saisie conservée
// après un refus, LC9), un glisser, ou une autre requête en cours (C-29).
const refreshDeferred = computed(
    () => dialog.value !== null || dragging.value || loading.value || acting.value || ordering.value,
);

const scheduler = props.refreshUrl
    ? createRefreshScheduler({
          refresh: () => load(windowStart.value, { announce: false, passive: true }),
          shouldDefer: () => refreshDeferred.value,
      })
    : null;

watch(refreshDeferred, (deferred) => {
    if (!deferred) {
        scheduler?.resume();
    }
});

onBeforeUnmount(() => {
    stopDrag();
    scheduler?.stop();
});

onMounted(() => {
    load(null);
    scheduler?.start();
});
</script>

<template>
    <div ref="root" class="planning" :class="{ 'is-dragging-row': dragging }" tabindex="-1">
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>

        <PlanningToolbar
            v-if="data"
            :window-start="data.window.start"
            :window-end="data.window.end"
            :show-completed="showCompleted"
            :busy="loading"
            :can-reset-order="orderResetUrl !== ''"
            :reset-blocked="orderingBlocked"
            :reorder-disabled="reorderDisabled"
            :reorder-hint-id="reorderHintId"
            :last-refresh="lastRefresh"
            :refresh-failed="refreshFailed"
            @refresh="refreshNow"
            @previous="previousWeek"
            @next="nextWeek"
            @today="today"
            @update:show-completed="toggleCompleted"
            @create="openCreate"
            @reset-order="openReset"
        />

        <div
            v-if="notice"
            class="planning-message"
            :class="notice.type === 'error' ? 'planning-message--error' : 'planning-message--success'"
            :role="notice.type === 'error' ? 'alert' : null"
        >
            <span>{{ notice.text }}</span>
            <button
                v-if="notice.action === 'clear-search'"
                type="button"
                class="bouton bouton-secondaire"
                @click="clearSearch"
            >
                Effacer la recherche
            </button>
        </div>

        <div v-if="error" class="planning-message planning-message--error" role="alert">
            <span>{{ error }}</span>
            <button type="button" class="bouton bouton-secondaire" @click="retry">Réessayer</button>
        </div>

        <p v-if="loading && !data" class="planning-message">Chargement de la frise…</p>

        <PlanningSearch
            v-if="data"
            v-model="query"
            :reorder-disabled="reorderDisabled"
            :reorder-hint-id="reorderHintId"
        />

        <div
            v-if="data"
            ref="scroller"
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
                    <ul ref="rowsList" class="planning-rows" aria-label="Ordres de fabrication">
                        <OrderRow
                            v-for="(row, index) in rows"
                            :key="row.order.id"
                            :order="row.order"
                            :bars="row.bars"
                            :track-count="row.trackCount"
                            :types-by-id="typesById"
                            :window-start="data.window.start"
                            :busy="acting"
                            :can-move-up="index > 0"
                            :can-move-down="index < rows.length - 1"
                            :ordering-busy="orderingBlocked"
                            :reorder-disabled="reorderDisabled"
                            :reorder-hint-id="reorderHintId"
                            :dragging="drag?.order.id === row.order.id"
                            :drop-placement="dropPlacementFor(row.order.id)"
                            @move-up="moveUp"
                            @move-down="moveDown"
                            @drag-start="startDrag"
                            @edit="openEdit"
                            @complete="changeCompletion($event, true)"
                            @reopen="changeCompletion($event, false)"
                            @delete="openDelete"
                        />
                    </ul>
                </div>
                <div v-else-if="searchActive" class="planning-empty">
                    <p>Aucun OF ne correspond à la recherche.</p>
                    <p v-if="hiddenCompletedMatches > 0">
                        {{
                            hiddenCompletedMatches === 1
                                ? 'Un OF terminé correspond : cochez « Afficher les OF terminés » pour le voir.'
                                : `${hiddenCompletedMatches} OF terminés correspondent : cochez « Afficher les OF terminés » pour les voir.`
                        }}
                    </p>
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

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'reset'"
            title="Rétablir le tri par numéro ?"
            confirm-label="Rétablir le tri"
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="confirmReset"
            @close="closeDialog"
        >
            <p>Tous les OF, terminés compris, seront remis dans l'ordre de leur numéro.</p>
            <p>L'ordre manuel actuel sera perdu, pour tous les utilisateurs.</p>
        </ConfirmDialog>
    </div>
</template>
