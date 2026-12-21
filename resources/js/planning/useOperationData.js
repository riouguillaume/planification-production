/*
 * Données locales des opérations, communes aux gestes
 * (useOperationGestures.js) et aux fenêtres (useOperationDialogs.js) :
 * lecture et mise à jour de la fenêtre affichée, opérations en cours
 * d'enregistrement, libellés et réactions communes.
 *
 * Toute modification locale passe par markMutated() : une réponse de
 * fenêtre partie avant elle est périmée et n'est pas appliquée (PlanningApp,
 * load()).
 */
import { computed, ref } from 'vue';
import { sessionExpiredUrl } from './api.js';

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
    const paletteTypes = computed(() =>
        (data.value?.operation_types ?? [])
            .filter((type) => !type.archived)
            .sort((a, b) => a.name.localeCompare(b.name, 'fr', { sensitivity: 'base' })),
    );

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

    /*
     * Remplace l'opération `id`, ou l'ajoute si elle a disparu entre-temps
     * (fenêtre rechargée pendant l'enregistrement d'une création).
     */
    function upsertOperation(id, operation) {
        if (!data.value) {
            return;
        }

        // Sans doublon si la fenêtre rechargée contient déjà l'opération enregistrée.
        const rest = data.value.operations.filter((item) => item.id === id || item.id !== operation.id);
        const found = rest.some((item) => item.id === id);
        setOperations(found ? rest.map((item) => (item.id === id ? operation : item)) : [...rest, operation]);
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
            order.id === orderId
                ? { ...order, operations_count: Math.max(0, (order.operations_count ?? 0) + change) }
                : order,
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
        replaceOperation,
        upsertOperation,
        addOperation,
        removeOperation,
        adjustCount,
        savingIds,
        saving,
        setSaving,
        describe,
        firstError,
        redirectToLogin,
    };
}
