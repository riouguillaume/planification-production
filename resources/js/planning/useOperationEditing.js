/*
 * Édition des opérations sur la frise (lot D, LD1 à LD13 ; conception des
 * lots D et E, § 3 et § 4.3).
 *
 * Gestes (Pointer Events : souris, stylet et doigt, LD12) :
 *
 * - création (LD2) : une pastille de la palette est glissée puis déposée
 *   sur la piste d'une ligne d'OF ; l'opération d'une demi-journée commence
 *   à la demi-journée sous le pointeur. Dépôt hors d'une piste ou Échap :
 *   rien n'est créé ;
 * - étirement (LD3) par les poignées de bord, déplacement (LD4) par le corps
 *   de la barre, par pas d'une demi-journée (calculs dans gestures.js) ;
 * - clic (moins de 4 px de déplacement) : fenêtre « Opération » (LD5).
 *
 * Retour visuel (LD13) : pendant le geste, la barre est dessinée à sa
 * future période (previewFor) et une info-bulle suit le pointeur (tip).
 * Après relâchement, mise à jour optimiste : la barre reste à sa nouvelle
 * place pendant l'enregistrement, puis revient à sa place d'origine si le
 * serveur refuse (LD8 : message, puis rechargement pour une modification
 * concurrente ou une opération disparue).
 *
 * Fenêtres (partagées avec les OF par orderActions.dialog) : « Opération »
 * (kind 'operation', LD5), confirmation de suppression ('operation-delete',
 * LD6), « Ajouter une opération… » ('operation-add', LD7).
 *
 * `gesturing` et `saving` diffèrent l'actualisation automatique (LD11,
 * C-29). Les règles (durées, types archivés, versions) restent vérifiées
 * par le serveur : le client ne fait que réagir à ses réponses.
 */
import { computed, onBeforeUnmount, ref } from 'vue';
import { createOperation, deleteOperation, sessionExpiredUrl, updateOperation } from './api.js';
import { columnAt, createPeriod, halfDayDelta, isClick, nextPeriod, samePeriod } from './gestures.js';
import { halfDayLabel, periodLabel } from './time.js';

/*
 * Défilement automatique du cadre pendant une création, quand le pointeur
 * reste près du bord haut (sous l'échelle) ou bas : après un temps de
 * maintien, pour que traverser l'échelle en venant de la palette ne fasse
 * pas défiler la frise sous le pointeur.
 */
const EDGE = 40;
const SCROLL_STEP = 12;
const EDGE_DELAY = 300;

/**
 * @param {object} options
 * @param {{ operationsUrl: string, loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data                fenêtre affichée
 * @param {import('vue').Ref<HTMLElement|null>} options.root
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  cadre de la frise
 * @param {() => void} options.reload
 * @param {() => void} options.markMutated
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 */
export function useOperationEditing({ props, data, root, scroller, reload, markMutated, notifications, orderActions }) {
    const { announce, success, failure, clearNotice } = notifications;
    const { dialog, openDialog, closeDialog, handleCommonError } = orderActions;

    // Sans data-operations-url, la frise reste en lecture seule.
    const editable = computed(() => Boolean(props.operationsUrl));

    // Palette (LD1) : types actifs seulement, triés par nom.
    const paletteTypes = computed(() =>
        (data.value?.operation_types ?? [])
            .filter((type) => !type.archived)
            .sort((a, b) => a.name.localeCompare(b.name, 'fr', { sensitivity: 'base' })),
    );

    /* ---------- Données locales ---------- */

    const typeName = (id) => (data.value?.operation_types ?? []).find((type) => type.id === id)?.name ?? 'Type inconnu';
    const findOperation = (id) => (data.value?.operations ?? []).find((operation) => operation.id === id) ?? null;
    const findOrder = (id) => (data.value?.manufacturing_orders ?? []).find((order) => order.id === id) ?? null;

    function setOperations(operations) {
        markMutated();
        data.value.operations = operations;
    }

    function replaceOperation(id, operation) {
        if (data.value) {
            setOperations(data.value.operations.map((item) => (item.id === id ? operation : item)));
        }
    }

    function addOperation(operation) {
        if (data.value) {
            setOperations([...data.value.operations, operation]);
        }
    }

    function removeOperation(id) {
        if (data.value) {
            setOperations(data.value.operations.filter((item) => item.id !== id));
        }
    }

    // Nombre d'opérations de l'OF, rappelé par la confirmation de suppression de l'OF.
    function adjustCount(orderId, change) {
        if (!data.value) {
            return;
        }

        data.value.manufacturing_orders = data.value.manufacturing_orders.map((order) =>
            order.id === orderId ? { ...order, operations_count: Math.max(0, (order.operations_count ?? 0) + change) } : order,
        );
    }

    // Opérations en cours d'enregistrement (aucun geste sur elles entre-temps).
    const savingIds = ref(new Set());
    const saving = computed(() => savingIds.value.size > 0);

    function setSaving(id, value) {
        const next = new Set(savingIds.value);

        if (value) {
            next.add(id);
        } else {
            next.delete(id);
        }

        savingIds.value = next;
    }

    // Identifiants négatifs des opérations créées en attente de réponse.
    let temporaryId = 0;

    function describe(operation, order) {
        return `${typeName(operation.operation_type_id)} de l'OF ${order?.number ?? ''}`;
    }

    function firstError(error) {
        return Object.values(error.errors ?? {})[0] ?? error.message;
    }

    function redirectToLogin() {
        window.location.assign(sessionExpiredUrl(props.loginUrl));
    }

    /*
     * Refus d'un geste (pas de fenêtre ouverte) : la barre est déjà revenue
     * à sa place ; message, puis rechargement si la frise n'est plus à jour.
     */
    function gestureRefused(error, operation) {
        if (error.kind === 'session') {
            redirectToLogin();
        } else if (error.kind === 'missing') {
            removeOperation(operation.id);
            failure(error.message);
            reload();
        } else if (error.kind === 'conflict') {
            if (error.operation) {
                replaceOperation(operation.id, error.operation);
            }

            failure(error.message);
            reload();
        } else {
            // Validation (durée, bornes), limite atteinte, réseau, serveur.
            failure(firstError(error));
        }
    }

    /* ---------- Gestes ---------- */

    // { kind, pointerId, x, y, … } ; voir startCreate et startBarGesture.
    const gesture = ref(null);
    const gesturing = computed(() => gesture.value !== null);

    const columns = () => (data.value ? data.value.window.end - data.value.window.start : 0);

    function capture(element, event) {
        try {
            element?.setPointerCapture?.(event.pointerId);
        } catch {
            // Capture impossible (pointeur déjà relâché) : le geste fonctionne sans.
        }
    }

    function listen() {
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        document.addEventListener('keydown', onKeydown, true);
    }

    function stopGesture() {
        stopAutoScroll();
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        document.removeEventListener('keydown', onKeydown, true);
        const current = gesture.value;
        gesture.value = null;

        return current;
    }

    /** Début d'un glisser de pastille (LD2). */
    function startCreate(type, event) {
        if (!editable.value || gesture.value || !data.value || event.button !== 0) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(event.currentTarget, event);
        gesture.value = {
            kind: 'create',
            type,
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            target: null,
        };
        listen();
    }

    /**
     * Début d'un geste sur une barre : 'move' (corps), 'resize-start' ou
     * 'resize-end' (poignées). `element` : la barre.
     */
    function startBarGesture(kind, operation, order, event, element) {
        if (
            !editable.value ||
            gesture.value ||
            !data.value ||
            event.button !== 0 ||
            operation.pending ||
            savingIds.value.has(operation.id)
        ) {
            return;
        }

        const track = element?.closest?.('.planning-row__track');

        if (!track) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(element, event);
        gesture.value = {
            kind,
            operation: { ...operation },
            order,
            element,
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            startScroll: scroller.value?.scrollLeft ?? 0,
            width: track.getBoundingClientRect().width,
            moved: false,
            preview: null,
            x: event.clientX,
            y: event.clientY,
        };
        listen();
    }

    /** Ligne d'OF et demi-journée sous le pointeur, ou null (LD2). */
    function dropTargetAt(x, y) {
        const element = typeof document.elementFromPoint === 'function' ? document.elementFromPoint(x, y) : null;
        const track = element?.closest?.('.planning-row__track');

        if (!track || !root.value?.contains(track)) {
            return null;
        }

        const orderId = Number(track.closest('[data-order-id]')?.dataset.orderId);
        const rect = track.getBoundingClientRect();
        const column = columnAt(x, rect.left, rect.width, columns());

        if (!orderId || column === null) {
            return null;
        }

        return { orderId, start: data.value.window.start + column };
    }

    // { direction: -1 | 1, since, frame } pendant le maintien près d'un bord.
    let edge = null;

    function edgeDirection(clientY) {
        const element = scroller.value;

        if (!element) {
            return 0;
        }

        const rect = element.getBoundingClientRect();
        const header = element.querySelector('.planning-scale')?.offsetHeight ?? 0;

        if (clientY > rect.top + header && clientY < rect.top + header + EDGE) {
            return -1;
        }

        if (clientY < rect.bottom && clientY > rect.bottom - EDGE) {
            return 1;
        }

        return 0;
    }

    function stopAutoScroll() {
        if (edge?.frame && typeof cancelAnimationFrame === 'function') {
            cancelAnimationFrame(edge.frame);
        }

        edge = null;
    }

    function autoScroll(clientY) {
        const direction = edgeDirection(clientY);

        if (direction === 0 || typeof requestAnimationFrame !== 'function') {
            stopAutoScroll();

            return;
        }

        if (edge?.direction === direction) {
            return;
        }

        stopAutoScroll();
        edge = { direction, since: performance.now(), frame: null };

        const step = (now) => {
            const current = gesture.value;

            if (!edge || current?.kind !== 'create') {
                return;
            }

            if (now - edge.since >= EDGE_DELAY && scroller.value) {
                scroller.value.scrollTop += edge.direction * SCROLL_STEP;
                current.target = dropTargetAt(current.x, current.y);
            }

            edge.frame = requestAnimationFrame(step);
        };

        edge.frame = requestAnimationFrame(step);
    }

    function updatePreview(current, event) {
        const scrolled = (scroller.value?.scrollLeft ?? 0) - current.startScroll;
        const dx = event.clientX - current.startX + scrolled;
        const dy = event.clientY - current.startY;

        if (!current.moved && isClick(dx, dy)) {
            return;
        }

        current.moved = true;
        const delta = halfDayDelta(dx, current.width, columns());
        current.preview = nextPeriod(current.kind, current.operation, delta, data.value.window);
    }

    function onMove(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        event.preventDefault();
        current.x = event.clientX;
        current.y = event.clientY;

        if (current.kind === 'create') {
            autoScroll(event.clientY);
            current.target = dropTargetAt(event.clientX, event.clientY);
        } else {
            updatePreview(current, event);
        }
    }

    function onUp(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        if (current.kind === 'create') {
            const target = dropTargetAt(event.clientX, event.clientY);
            stopGesture();
            dropCreate(current.type, target);

            return;
        }

        updatePreview(current, event);
        stopGesture();
        const original = { ...current.operation };

        if (!current.moved) {
            // Clic (LD5) : le focus va sur la barre, qui le retrouvera à la fermeture.
            current.element?.focus?.();
            openOperation(original, current.order, current.element);
        } else if (current.preview && !samePeriod(current.preview, original)) {
            commitPeriod(original, current.order, { ...current.preview });
        }
    }

    function cancelGesture() {
        const current = stopGesture();

        if (current && (current.kind === 'create' || current.moved)) {
            announce(current.kind === 'create' ? 'Création annulée.' : 'Modification annulée.');
        }
    }

    function onCancel(event) {
        if (gesture.value && event.pointerId === gesture.value.pointerId) {
            cancelGesture();
        }
    }

    function onKeydown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            cancelGesture();
        }
    }

    /** Période affichée d'une barre pendant un geste (LD13), sinon null. */
    function previewFor(id) {
        const current = gesture.value;

        return current && current.kind !== 'create' && current.moved && current.operation.id === id
            ? current.preview
            : null;
    }

    /** Demi-journée visée sur une ligne pendant le glisser d'une pastille. */
    function dropTargetFor(orderId) {
        const current = gesture.value;

        return current?.kind === 'create' && current.target?.orderId === orderId
            ? { start: current.target.start, type: current.type }
            : null;
    }

    /** Info-bulle qui suit le pointeur (LD13) : { x, y, text, color } ou null. */
    const tip = computed(() => {
        const current = gesture.value;

        if (!current) {
            return null;
        }

        if (current.kind === 'create') {
            return {
                x: current.x,
                y: current.y,
                color: current.type.color,
                text: current.target
                    ? `${current.type.name} · ${halfDayLabel(current.target.start)}`
                    : `${current.type.name} : déposer sur la ligne d'un OF`,
            };
        }

        if (!current.moved || !current.preview) {
            return null;
        }

        return {
            x: current.x,
            y: current.y,
            color: null,
            text: `${typeName(current.operation.operation_type_id)} · ${periodLabel(current.preview.start, current.preview.end)}`,
        };
    });

    /* ---------- Enregistrement des gestes ---------- */

    async function commitPeriod(original, order, period) {
        replaceOperation(original.id, { ...original, ...period });
        setSaving(original.id, true);

        try {
            const saved = await updateOperation(props.operationsUrl, original, period);
            replaceOperation(original.id, saved);
            announce(`Opération ${describe(saved, order)} : ${periodLabel(saved.start, saved.end)}.`);
        } catch (error) {
            // LD13 : retour à la place d'origine.
            replaceOperation(original.id, original);
            gestureRefused(error, original);
        } finally {
            setSaving(original.id, false);
        }
    }

    async function dropCreate(type, target) {
        const order = target ? findOrder(target.orderId) : null;

        if (!order) {
            announce("Création annulée : la pastille n'a pas été déposée sur la ligne d'un OF.");

            return;
        }

        const id = --temporaryId;
        addOperation({
            id,
            manufacturing_order_id: order.id,
            operation_type_id: type.id,
            ...createPeriod(target.start),
            version: 0,
            pending: true,
        });
        setSaving(id, true);

        try {
            const operation = await createOperation(props.operationsUrl, {
                manufacturingOrderId: order.id,
                operationTypeId: type.id,
                start: target.start,
            });
            replaceOperation(id, operation);
            adjustCount(order.id, 1);
            announce(`Opération ${type.name} créée sur l'OF ${order.number}, ${periodLabel(operation.start, operation.end)}.`);
        } catch (error) {
            removeOperation(id);

            // OF supprimé entre-temps (C-27) ou session expirée : réaction commune aux OF.
            if (!handleCommonError(error, order)) {
                failure(firstError(error));
            }
        } finally {
            setSaving(id, false);
        }
    }

    /* ---------- Fenêtres (LD5 à LD7) ---------- */

    function openOperation(operation, order, element = null) {
        const current = findOperation(operation.id) ?? operation;

        if (!editable.value || current.pending) {
            return;
        }

        openDialog('operation', order);
        dialog.value.operation = current;

        if (element) {
            dialog.value.returnTo = element;
        }
    }

    function openOperationDelete(operation, order, element = null) {
        const current = findOperation(operation.id) ?? operation;

        if (!editable.value || current.pending || savingIds.value.has(current.id)) {
            return;
        }

        openDialog('operation-delete', order);
        dialog.value.operation = current;

        if (element) {
            dialog.value.returnTo = element;
        }
    }

    // « Supprimer… » de la fenêtre « Opération » : la confirmation la remplace.
    function requestDeleteFromDialog() {
        const current = dialog.value;

        if (current?.kind !== 'operation' || current.saving) {
            return;
        }

        openDialog('operation-delete', current.order);
        dialog.value.operation = current.operation;
        dialog.value.returnTo = current.returnTo;
    }

    function openAddOperation(order) {
        if (editable.value) {
            openDialog('operation-add', order);
        }
    }

    /** Enregistrement de la fenêtre « Opération » : { start, end }. */
    async function submitOperation(period) {
        const current = dialog.value;

        if (current?.kind !== 'operation' || current.saving) {
            return;
        }

        current.saving = true;
        current.errors = {};
        current.message = '';
        const original = current.operation;

        try {
            const saved = await updateOperation(props.operationsUrl, original, period);
            replaceOperation(original.id, saved);
            closeDialog();
            success(`Opération ${describe(saved, current.order)} modifiée : ${periodLabel(saved.start, saved.end)}.`);
        } catch (error) {
            if (dialog.value !== current) {
                return;
            }

            current.saving = false;

            if (error.kind === 'validation') {
                current.errors = error.errors;
                current.message = error.errors.start || error.errors.end ? '' : error.message;
            } else if (error.kind === 'conflict') {
                // LD8 (comme C-26) : saisie conservée, nouvelles valeurs à côté, version à jour.
                if (error.operation) {
                    current.operation = error.operation;
                    current.conflict = error.operation;
                    replaceOperation(original.id, error.operation);
                }

                current.message = error.message;
                reload();
            } else if (error.kind === 'session') {
                redirectToLogin();
            } else if (error.kind === 'missing') {
                removeOperation(original.id);
                closeDialog();
                failure(error.message);
                reload();
            } else {
                // Limite atteinte, réseau, serveur : la saisie reste.
                current.message = error.message;
            }
        }
    }

    /** Confirmation de la suppression (LD6). */
    async function confirmOperationDelete() {
        const current = dialog.value;

        if (current?.kind !== 'operation-delete' || current.saving) {
            return;
        }

        current.saving = true;
        current.message = '';
        const operation = current.operation;

        try {
            await deleteOperation(props.operationsUrl, operation);
            removeOperation(operation.id);
            adjustCount(operation.manufacturing_order_id, -1);
            closeDialog();
            success(`Opération ${describe(operation, current.order)} supprimée.`);
        } catch (error) {
            if (dialog.value !== current) {
                return;
            }

            current.saving = false;

            if (error.kind === 'session') {
                redirectToLogin();
            } else if (error.kind === 'missing' || error.kind === 'conflict') {
                // LD8 : rien n'est supprimé ; la frise est rechargée.
                if (error.kind === 'missing') {
                    removeOperation(operation.id);
                } else if (error.operation) {
                    replaceOperation(operation.id, error.operation);
                }

                closeDialog();
                failure(error.message);
                reload();
            } else {
                current.message = error.message;
            }
        }
    }

    /** Création depuis « Ajouter une opération… » (LD7) : { operationTypeId, start }. */
    async function submitAddOperation({ operationTypeId, start }) {
        const current = dialog.value;

        if (current?.kind !== 'operation-add' || current.saving) {
            return;
        }

        current.saving = true;
        current.errors = {};
        current.message = '';
        const order = current.order;

        try {
            const operation = await createOperation(props.operationsUrl, {
                manufacturingOrderId: order.id,
                operationTypeId,
                start,
            });
            addOperation(operation);
            adjustCount(order.id, 1);
            closeDialog();
            success(
                `Opération ${typeName(operation.operation_type_id)} ajoutée à l'OF ${order.number}, ${periodLabel(operation.start, operation.end)}.`,
            );
        } catch (error) {
            if (dialog.value !== current) {
                return;
            }

            current.saving = false;

            if (error.kind === 'validation') {
                current.errors = error.errors;
                current.message = error.errors.operation_type_id || error.errors.start ? '' : firstError(error);
            } else if (handleCommonError(error, order)) {
                closeDialog();
            } else {
                current.message = error.message;
            }
        }
    }

    onBeforeUnmount(stopGesture);

    return {
        editable,
        paletteTypes,
        gesture,
        gesturing,
        saving,
        savingIds,
        tip,
        startCreate,
        startBarGesture,
        previewFor,
        dropTargetFor,
        openOperation,
        openOperationDelete,
        requestDeleteFromDialog,
        openAddOperation,
        submitOperation,
        confirmOperationDelete,
        submitAddOperation,
    };
}
