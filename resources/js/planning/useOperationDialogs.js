/*
 * Fenêtres d'opération (lot D : LD5 à LD8 ; lot E : LE1, LE2). Elles
 * partagent `dialog` avec les OF (useOrderActions) :
 *
 * - « Opération » (kind 'operation', LD5, LE1) : période par date et
 *   créneau, personnes et machines affectées, commentaire (LG1) ; refus pour
 *   modification concurrente : saisie entière conservée à côté des
 *   nouvelles valeurs, version à jour (LD8, LE2, comme C-26) ;
 * - confirmation de suppression ('operation-delete', LD6) ;
 * - « Ajouter une opération… » ('operation-add', LD7).
 *
 * Les règles restent vérifiées par le serveur : ces fonctions ne font que
 * réagir à ses réponses.
 */
import { createOperation, deleteOperation, updateOperation } from './api.js';
import { periodLabel } from './time.js';

/**
 * @param {object} options
 * @param {{ operationsUrl: string }} options.props
 * @param {() => void} options.reload
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 * @param {ReturnType<import('./useOperationData.js').useOperationData>} options.operations
 */
export function useOperationDialogs({ props, reload, notifications, orderActions, operations }) {
    const { success, failure } = notifications;
    const { dialog, openDialog, closeDialog, handleCommonError } = orderActions;
    const {
        editable,
        typeName,
        findOperation,
        replaceOperation,
        addOperation,
        removeOperation,
        adjustCount,
        savingIds,
        describe,
        firstError,
        redirectToLogin,
    } = operations;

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

    /** Enregistrement de la fenêtre « Opération » : { start, end, people, machines, comment }. */
    async function submitOperation(values) {
        const current = dialog.value;

        if (current?.kind !== 'operation' || current.saving) {
            return;
        }

        current.saving = true;
        current.errors = {};
        current.message = '';
        const original = current.operation;

        try {
            const saved = await updateOperation(props.operationsUrl, original, values);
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
                // Erreur rattachée à un champ ou à une liste : affichée dessous seulement.
                const placed = ['start', 'end', 'people', 'machines', 'comment'].some((field) => error.errors[field]);
                current.message = placed ? '' : error.message;

                // Ressource supprimée entre-temps : listes à jour, la fenêtre
                // montre alors laquelle retirer (AssignmentList).
                if (error.errors.people || error.errors.machines) {
                    reload();
                }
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

    return {
        openOperation,
        openOperationDelete,
        requestDeleteFromDialog,
        openAddOperation,
        submitOperation,
        confirmOperationDelete,
        submitAddOperation,
    };
}
