/*
 * Gestes sur les opérations (lot D : LD2 à LD5) : adaptateur du moteur commun
 * (useTimelineGestures.js). Une pastille de type se dépose sur la ligne d'un
 * OF ; une barre reste sur la ligne de son OF.
 */
import { createOperation, updateOperation } from './api.js';
import { periodLabel } from './time.js';

/**
 * @param {object} options
 * @param {{ operationsUrl: string }} options.props
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  zone des OF
 * @param {ReturnType<import('./useTimelineGestures.js').useTimelineGestures>} options.timeline
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 * @param {ReturnType<import('./useOperationData.js').useOperationData>} options.operations
 * @param {(operation: object, order: object, element: HTMLElement) => void} options.openOperation  clic (LD5)
 */
export function useOperationGestures({ props, scroller, timeline, orderActions, operations, openOperation }) {
    const { editable, items, typeName, findOrder, adjustCount, describe } = operations;

    return timeline.attach({
        editable,
        items,
        scroller,
        trackSelector: '.planning-row__track',
        headerSelector: '.planning-scale',
        rowIdOf: (track) => Number(track.closest('[data-order-id]')?.dataset.orderId) || null,
        firstTemporaryId: -1,
        dropHint: "déposer sur la ligne d'un OF",
        notDropped: "la pastille n'a pas été déposée sur la ligne d'un OF.",
        nameOf: (operation) => typeName(operation.operation_type_id),
        open: openOperation,
        update: (operation, period) => updateOperation(props.operationsUrl, operation, period),
        updated: (operation, order) => `Opération ${describe(operation, order)} : ${periodLabel(operation.start, operation.end)}.`,
        currentOf: (error) => error.operation,
        isOutdated: () => false,
        findRow: findOrder,
        draft: (type, order) => ({ manufacturing_order_id: order.id, operation_type_id: type.id }),
        create: (type, order, { start }) =>
            createOperation(props.operationsUrl, { manufacturingOrderId: order.id, operationTypeId: type.id, start }),
        created(operation, type, order) {
            adjustCount(order.id, 1);

            return `Opération ${type.name} créée sur l'OF ${order.number}, ${periodLabel(operation.start, operation.end)}.`;
        },
        // OF supprimé entre-temps (C-27) : réaction commune aux OF.
        createRefused: (error, order) => orderActions.handleCommonError(error, order),
    });
}
