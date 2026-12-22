/*
 * Ordre manuel des lignes (sous-lot C.3 ; conception du lot C, § 2.3).
 * Extrait de PlanningApp (conception des lots D et E, § 4.3), comportement
 * inchangé.
 *
 * Le client envoie une ancre (ligne affichée voisine) ; la liste n'est
 * réordonnée qu'après la réponse, avec l'ordre complet renvoyé par le
 * serveur. Une seule requête d'ordre à la fois ; actions d'ordre ignorées
 * pendant un chargement, pour qu'une réponse de fenêtre plus ancienne
 * n'écrase pas l'ordre à jour.
 *
 * Pendant une recherche active, le réordonnancement est désactivé (C-47,
 * QC39, QC40) : boutons aria-disabled, glisser impossible, aucune requête.
 * De même pendant un tri personnel (D-20) : l'ancre serait prise dans un
 * ordre qui n'est pas celui enregistré. « Rétablir le tri par numéro » reste
 * alors possible et retire le tri personnel. Un tri choisi qui coïncide avec
 * l'ordre enregistré ne bloque rien, mais un déplacement réussi le retire :
 * sinon la ligne reviendrait aussitôt à sa place. Un tri choisi pendant
 * l'enregistrement, ou dans un autre onglet, est conservé.
 *
 * Glisser d'une ligne (C-21) par Pointer Events : le pointeur est capturé
 * par la poignée ; la ligne visée et la moitié survolée donnent l'ancre.
 * Retour visuel par classes (ligne glissée, trait de dépôt) ; Échap annule.
 * `dragging` sert aussi à différer l'actualisation automatique (C-29).
 */
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue';
import { moveOrder, resetOrder } from './api.js';
import {
    REORDER_DISABLED_HINT,
    REORDER_SORTED_HINT,
    applyPositions,
    displayedRank,
    dropTarget,
    moveDownTarget,
    moveUpTarget,
    placementFromPointer,
} from './ordering.js';

// Zone de défilement automatique près des bords du cadre, pas de défilement.
const EDGE = 40;
const SCROLL_STEP = 16;

/**
 * @param {object} options
 * @param {{ ordersUrl: string, orderResetUrl: string }} options.props
 * @param {import('vue').Ref} options.data
 * @param {import('vue').ComputedRef<Array>} options.rows       lignes affichées
 * @param {import('vue').ComputedRef<boolean>} options.searchActive
 * @param {import('vue').ComputedRef<boolean>} options.sortActive  tri personnel (useOrderSort.js)
 * @param {import('vue').ComputedRef<'asc'|'desc'|null>} options.chosenSort  sens choisi dans cet onglet
 * @param {() => void} options.clearSort    retour à l'ordre commun
 * @param {() => void} options.releaseSort  retrait du tri après un déplacement
 * @param {import('vue').Ref<boolean>} options.loading
 * @param {import('vue').Ref<HTMLElement|null>} options.rowsList  liste des lignes
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  cadre de la frise
 * @param {() => void} options.reload
 * @param {() => void} options.markMutated
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 */
export function useRowOrdering({
    props,
    data,
    rows,
    searchActive,
    sortActive,
    chosenSort,
    clearSort,
    releaseSort,
    loading,
    rowsList,
    scroller,
    reload,
    markMutated,
    notifications,
    orderActions,
}) {
    const { announce, success, failure, clearNotice } = notifications;
    const { dialog, acting, openDialog, closeDialog, restoreFocus, handleCommonError } = orderActions;

    const reorderDisabled = computed(() => searchActive.value || sortActive.value);
    const reorderHint = computed(() => (searchActive.value ? REORDER_DISABLED_HINT : REORDER_SORTED_HINT));
    const reorderHintId = useId();

    const visibleIds = computed(() => rows.value.map((row) => row.order.id));
    // Requête de déplacement ou de rétablissement en cours.
    const ordering = ref(false);
    const orderingBlocked = computed(() => ordering.value || loading.value || acting.value);

    function applyOrder(positions) {
        if (!data.value) {
            return;
        }

        const { orders, unknown } = applyPositions(data.value.manufacturing_orders, positions);
        markMutated();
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

        const sortBefore = chosenSort.value;
        ordering.value = true;
        clearNotice();

        try {
            const positions = await moveOrder(props.ordersUrl, order, target);

            if (sortBefore !== null && chosenSort.value === sortBefore) {
                releaseSort();
            }

            applyOrder(positions);
            // Tri choisi entre-temps : le rang affiché n'est pas celui de l'ordre commun.
            const rank = sortActive.value ? null : displayedRank(visibleIds.value, order.id);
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

    /* ---------- Glisser d'une ligne (C-21) ---------- */

    const drag = ref(null);
    const dragging = computed(() => drag.value !== null);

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
        clearNotice();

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

    /* ---------- Rétablir le tri par numéro (C-24, QC22) ---------- */

    function openReset() {
        if (!orderingBlocked.value && !searchActive.value) {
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
            clearSort();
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

    onBeforeUnmount(stopDrag);

    return {
        reorderDisabled,
        reorderHintId,
        reorderHint,
        ordering,
        orderingBlocked,
        drag,
        dragging,
        moveUp,
        moveDown,
        startDrag,
        dropPlacementFor,
        openReset,
        confirmReset,
    };
}
