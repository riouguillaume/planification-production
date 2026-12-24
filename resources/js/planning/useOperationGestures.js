/*
 * Gestes sur la frise (lot D : LD2 à LD5, LD11 à LD13), par Pointer Events
 * (souris, stylet et doigt, LD12) :
 *
 * - création (LD2) : une pastille de la palette est glissée puis déposée
 *   sur la piste d'une ligne d'OF ; l'opération d'une demi-journée commence
 *   à la demi-journée sous le pointeur. Dépôt hors d'une piste ou Échap :
 *   rien n'est créé ;
 * - étirement (LD3) par les poignées de bord, déplacement (LD4) par le corps
 *   de la barre, par pas d'une demi-journée (calculs dans gestures.js) ;
 * - déplacement et étirement tenus contre un bord de la frise : elle défile
 *   puis s'étend à la période voisine (useEdgeFollowing.js, D-23) ;
 * - clic (moins de 4 px de déplacement) : fenêtre « Opération » (LD5,
 *   ouverte par useOperationDialogs).
 *
 * Retour visuel (LD13) : pendant le geste, la barre est dessinée à sa
 * future période (previewFor) et une info-bulle suit le pointeur. Après
 * relâchement, mise à jour optimiste : la barre reste à sa nouvelle place
 * pendant l'enregistrement, puis revient à sa place d'origine si le serveur
 * refuse (LD8 : message, puis rechargement pour une modification
 * concurrente ou une opération disparue).
 *
 * Rendu : le geste lui-même (`gesture`) ne change qu'au début et à la fin ;
 * la période prévue (`preview`) et la cible d'un dépôt (`target`) ne sont
 * réaffectées que lorsqu'elles changent de demi-journée ; la position du
 * pointeur (`pointerPosition`) n'est lue que par l'info-bulle (GestureTip).
 * Un mouvement de souris ne redessine donc pas toute la frise.
 *
 * Aucun geste ne commence pendant un chargement de la fenêtre (`loading`) :
 * sa réponse pourrait remplacer l'état du geste.
 */
import { computed, onBeforeUnmount, shallowRef } from 'vue';
import { createOperation, updateOperation } from './api.js';
import { columnAt, createPeriod, halfDayDelta, isClick, nextPeriod, samePeriod } from './gestures.js';
import { halfDayLabel, periodLabel } from './time.js';
import { useEdgeFollowing } from './useEdgeFollowing.js';

/*
 * Défilement automatique du cadre pendant une création, quand le pointeur
 * reste près du bord haut (sous l'échelle) ou bas : après un temps de
 * maintien, pour que traverser l'échelle en venant de la palette ne fasse
 * pas défiler la frise sous le pointeur.
 */
const EDGE = 40;
const SCROLL_STEP = 12;
const EDGE_DELAY = 300;

/*
 * Clic qui suit un toucher bref ayant ouvert la fenêtre « Opération » : le
 * navigateur l'envoie à l'endroit touché, donc dans la fenêtre tout juste
 * ouverte (étiquette ou liste du lot E, par exemple). Il est ignoré s'il arrive
 * dans ce délai et à cet endroit ; tout autre clic passe.
 */
const GHOST_CLICK_DELAY = 600;
const GHOST_CLICK_DISTANCE = 12;

function swallowGhostClick(x, y) {
    const swallow = (event) => {
        if (Math.abs(event.clientX - x) > GHOST_CLICK_DISTANCE || Math.abs(event.clientY - y) > GHOST_CLICK_DISTANCE) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        stop();
    };
    const stop = () => {
        clearTimeout(timer);
        window.removeEventListener('click', swallow, true);
    };
    const timer = setTimeout(stop, GHOST_CLICK_DELAY);
    window.addEventListener('click', swallow, true);
}

/**
 * @param {object} options
 * @param {{ operationsUrl: string }} options.props
 * @param {import('vue').Ref} options.data
 * @param {import('vue').Ref<HTMLElement|null>} options.root
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  cadre de la frise
 * @param {import('vue').Ref<boolean>} options.loading           chargement de la fenêtre en cours
 * @param {() => void} options.reload
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 * @param {ReturnType<import('./useOperationData.js').useOperationData>} options.operations
 * @param {ReturnType<import('./useWindowExtension.js').useWindowExtension>} options.extension
 * @param {(operation: object, order: object, element: HTMLElement) => void} options.openOperation  clic (LD5)
 */
export function useOperationGestures({
    props,
    data,
    root,
    scroller,
    loading,
    reload,
    notifications,
    orderActions,
    operations,
    extension,
    openOperation,
}) {
    const { announce, failure, clearNotice } = notifications;
    const { handleCommonError } = orderActions;
    const {
        editable,
        typeName,
        findOrder,
        replaceOperation,
        upsertOperation,
        addOperation,
        removeOperation,
        adjustCount,
        savingIds,
        setSaving,
        describe,
        firstError,
        redirectToLogin,
    } = operations;

    // Identifiants négatifs des opérations créées en attente de réponse.
    let temporaryId = 0;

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

    /* ---------- État du geste ---------- */

    // Objet simple (non réactif en profondeur) : { kind, pointerId, x, y, moved, … }.
    const gesture = shallowRef(null);
    const gesturing = computed(() => gesture.value !== null);
    // Période prévue d'une barre (étirement, déplacement).
    const preview = shallowRef(null);
    // Ligne et demi-journée visées par une pastille : { orderId, start }.
    const target = shallowRef(null);
    // Position du pointeur, lue seulement par l'info-bulle.
    const pointerPosition = shallowRef({ x: 0, y: 0 });

    function setPreview(period) {
        if (period === null ? preview.value !== null : !preview.value || !samePeriod(preview.value, period)) {
            preview.value = period;
        }
    }

    function setTarget(next) {
        const current = target.value;

        if (next === null ? current !== null : current?.orderId !== next.orderId || current?.start !== next.start) {
            target.value = next;
        }
    }

    const columns = () => (data.value ? data.value.window.end - data.value.window.start : 0);

    function capture(element, event) {
        try {
            element?.setPointerCapture?.(event.pointerId);
        } catch {
            // Capture impossible (pointeur déjà relâché) : le geste fonctionne sans.
        }
    }

    function canStart(event) {
        return editable.value && !gesture.value && data.value && !loading.value && event.button === 0;
    }

    function begin(state, event) {
        gesture.value = { ...state, pointerId: event.pointerId, x: event.clientX, y: event.clientY };
        pointerPosition.value = { x: event.clientX, y: event.clientY };
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        document.addEventListener('keydown', onKeydown, true);
    }

    function stopGesture() {
        stopAutoScroll();
        edges.stop();
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        document.removeEventListener('keydown', onKeydown, true);
        const current = gesture.value;
        gesture.value = null;
        setPreview(null);
        setTarget(null);

        return current;
    }

    /** Début d'un glisser de pastille (LD2). */
    function startCreate(type, event) {
        if (!canStart(event)) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(event.currentTarget, event);
        begin({ kind: 'create', type }, event);
    }

    /**
     * Début d'un geste sur une barre : 'move' (corps), 'resize-start' ou
     * 'resize-end' (poignées). `element` : la barre.
     */
    function startBarGesture(kind, operation, order, event, element) {
        if (!canStart(event) || operation.pending || savingIds.value.has(operation.id)) {
            return;
        }

        const track = element?.closest?.('.planning-row__track');

        if (!track) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(element, event);
        begin(
            {
                kind,
                operation: { ...operation },
                order,
                element,
                startX: event.clientX,
                startY: event.clientY,
                startScroll: scroller.value?.scrollLeft ?? 0,
                // Rétabli si le geste est annulé ou refusé (startScroll suit les périodes ajoutées).
                originScroll: scroller.value?.scrollLeft ?? 0,
                columnWidth: track.getBoundingClientRect().width / columns(),
                moved: false,
            },
            event,
        );
        edges.start(gesture.value);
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

    /* ---------- Défilement automatique (création) ---------- */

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
                setTarget(dropTargetAt(current.x, current.y));
            }

            edge.frame = requestAnimationFrame(step);
        };

        edge.frame = requestAnimationFrame(step);
    }

    /* ---------- Défilement aux bords (déplacement, étirement : D-23) ---------- */

    const edges = useEdgeFollowing({
        data,
        scroller,
        extension,
        isCurrent: (current) => gesture.value === current,
        updatePreview,
        onError(error, direction) {
            if (error.kind === 'session') {
                redirectToLogin();
            } else {
                failure(`La période ${direction > 0 ? 'suivante' : 'précédente'} n'a pas pu être chargée.`);
            }
        },
    });

    /* ---------- Événements du pointeur ---------- */

    function updatePreview(current) {
        const scrolled = (scroller.value?.scrollLeft ?? 0) - current.startScroll;
        const dx = edges.visibleX(current) - current.startX + scrolled;
        const dy = current.y - current.startY;

        if (!current.moved && isClick(dx, dy)) {
            return;
        }

        current.moved = true;
        const delta = halfDayDelta(dx, current.columnWidth, 1);
        setPreview(nextPeriod(current.kind, current.operation, delta, data.value.window));
    }

    function onMove(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        event.preventDefault();
        current.x = event.clientX;
        current.y = event.clientY;
        pointerPosition.value = { x: event.clientX, y: event.clientY };

        if (current.kind === 'create') {
            autoScroll(event.clientY);
            setTarget(dropTargetAt(event.clientX, event.clientY));
        } else {
            updatePreview(current);

            if (current.moved) {
                edges.move(event.clientX);
            }
        }
    }

    function onUp(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        if (current.kind === 'create') {
            const dropped = dropTargetAt(event.clientX, event.clientY);
            stopGesture();
            dropCreate(current.type, dropped);

            return;
        }

        current.x = event.clientX;
        current.y = event.clientY;
        updatePreview(current);
        const period = preview.value;
        const held = period ? edges.heldHalfDay(current, period) : null;
        stopGesture();
        const original = { ...current.operation };

        if (!current.moved) {
            // Clic (LD5) : le focus va sur la barre, qui le retrouvera à la fermeture.
            if (event.pointerType !== 'mouse') {
                swallowGhostClick(event.clientX, event.clientY);
            }

            current.element?.focus?.();
            openOperation(original, current.order, current.element);
        } else if (period && !samePeriod(period, original)) {
            commitPeriod(original, current.order, { ...period }, () =>
                extension.settle(held, edges.offset(current), current.originScroll),
            );
        } else {
            extension.restore(current.originScroll);
        }
    }

    function cancelGesture() {
        const current = stopGesture();
        extension.restore(current?.originScroll);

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

    /* ---------- Retours visuels (LD13) ---------- */

    /** Période affichée d'une barre pendant un geste, sinon null. */
    function previewFor(id) {
        const current = gesture.value;

        return current && current.kind !== 'create' && current.operation.id === id ? preview.value : null;
    }

    /** Demi-journée visée sur une ligne pendant le glisser d'une pastille. */
    function dropTargetFor(orderId) {
        const current = gesture.value;

        return current?.kind === 'create' && target.value?.orderId === orderId
            ? { start: target.value.start, type: current.type }
            : null;
    }

    /** Texte et couleur de l'info-bulle (sans la position du pointeur), ou null. */
    const tip = computed(() => {
        const current = gesture.value;

        if (!current) {
            return null;
        }

        if (current.kind === 'create') {
            return {
                color: current.type.color,
                text: target.value
                    ? `${current.type.name} · ${halfDayLabel(target.value.start)}`
                    : `${current.type.name} : déposer sur la ligne d'un OF`,
            };
        }

        if (!preview.value) {
            return null;
        }

        return {
            color: null,
            text: `${typeName(current.operation.operation_type_id)} · ${periodLabel(preview.value.start, preview.value.end)}`,
        };
    });

    /* ---------- Enregistrement ---------- */

    /** `settle` : retour à une seule période affichée (D-23), une fois la barre à sa nouvelle place. */
    async function commitPeriod(original, order, period, settle) {
        replaceOperation(original.id, { ...original, ...period });
        const settled = settle();
        setSaving(original.id, true);

        try {
            const saved = await updateOperation(props.operationsUrl, original, period);
            replaceOperation(original.id, saved);
            announce(`Opération ${describe(saved, order)} : ${periodLabel(saved.start, saved.end)}.`);
        } catch (error) {
            // LD13 : retour à la place d'origine.
            replaceOperation(original.id, original);

            // Pas pendant un autre geste, calculé sur la période et le défilement affichés.
            if (!gesture.value) {
                extension.undo(settled);
            }

            gestureRefused(error, original);
        } finally {
            setSaving(original.id, false);
        }
    }

    async function dropCreate(type, dropped) {
        const order = dropped ? findOrder(dropped.orderId) : null;

        if (!order) {
            announce("Création annulée : la pastille n'a pas été déposée sur la ligne d'un OF.");

            return;
        }

        const id = --temporaryId;
        addOperation({
            id,
            manufacturing_order_id: order.id,
            operation_type_id: type.id,
            ...createPeriod(dropped.start),
            version: 0,
            pending: true,
        });
        setSaving(id, true);

        try {
            const operation = await createOperation(props.operationsUrl, {
                manufacturingOrderId: order.id,
                operationTypeId: type.id,
                start: dropped.start,
            });
            // La barre provisoire a pu disparaître (fenêtre rechargée entre-temps) : ajoutée de nouveau.
            upsertOperation(id, operation);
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

    onBeforeUnmount(() => {
        stopGesture();
        extension.restore();
    });

    return {
        gesture,
        gesturing,
        pointerPosition,
        tip,
        startCreate,
        startBarGesture,
        previewFor,
        dropTargetFor,
        cancelGesture,
    };
}
