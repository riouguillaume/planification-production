/*
 * Données locales des opérations, communes aux gestes
 * (useOperationGestures.js) et aux fenêtres (useOperationDialogs.js) :
 * lecture et mise à jour de la fenêtre affichée (useLocalItems.js), opérations
 * en cours d'enregistrement, libellés et réactions communes.
 */
import { computed } from 'vue';
import { sessionExpiredUrl } from './api.js';
import { paletteItems } from './gestures.js';
import { useLocalItems } from './useLocalItems.js';

/**
 * @param {object} options
 * @param {{ operationsUrl: string, loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data   fenêtre affichée
 * @param {() => void} options.markMutated
 */
export function useOperationData({ props, data, markMutated }) {
    // Sans data-operations-url, la frise reste en lecture seule.
    const editable = computed(() => Boolean(props.operationsUrl));

    // Palette (LD1) : types actifs seulement, triés par nom.
    const paletteTypes = computed(() => paletteItems(data.value?.operation_types));

    const typeName = (id) => (data.value?.operation_types ?? []).find((type) => type.id === id)?.name ?? 'Type inconnu';
    const findOperation = (id) => (data.value?.operations ?? []).find((operation) => operation.id === id) ?? null;
    const findOrder = (id) => (data.value?.manufacturing_orders ?? []).find((order) => order.id === id) ?? null;

    const items = useLocalItems(data, 'operations', markMutated);

    // Nombre d'opérations de l'OF, rappelé par la confirmation de suppression de l'OF.
    function adjustCount(orderId, change) {
        if (!data.value) {
            return;
        }

        data.value.manufacturing_orders = data.value.manufacturing_orders.map((order) =>
            order.id === orderId
                ? { ...order, operations_count: Math.max(0, (order.operations_count ?? 0) + change) }
                : order,
        );
    }

    function describe(operation, order) {
        return `${typeName(operation.operation_type_id)} de l'OF ${order?.number ?? ''}`;
    }

    function firstError(error) {
        return Object.values(error.errors ?? {})[0] ?? error.message;
    }

    function redirectToLogin() {
        window.location.assign(sessionExpiredUrl(props.loginUrl));
    }

    return {
        editable,
        paletteTypes,
        typeName,
        findOperation,
        findOrder,
        items,
        replaceOperation: items.replace,
        upsertOperation: items.upsert,
        addOperation: items.add,
        removeOperation: items.remove,
        adjustCount,
        savingIds: items.savingIds,
        saving: items.saving,
        setSaving: items.setSaving,
        describe,
        firstError,
        redirectToLogin,
    };
}
