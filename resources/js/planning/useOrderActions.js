/*
 * Actions sur les OF (sous-lot C.2 ; conception du lot C, § 3.3) : fenêtres
 * de création, de modification et de suppression, marquer terminé et
 * rouvrir. Extrait de PlanningApp (conception des lots D et E, § 4.3),
 * comportement inchangé.
 *
 * Après succès, la liste est mise à jour sur place puis la fenêtre de temps
 * est rechargée (opérations, ordre réel). Les règles et autorisations
 * restent vérifiées par le serveur : le client ne fait que réagir à ses
 * réponses (tableau des erreurs, § 3.3).
 *
 * `dialog` (fenêtre ouverte) est partagé avec l'ordre des lignes (fenêtre
 * « Rétablir le tri ») et, au lot D, avec l'édition des opérations.
 */
import { computed, nextTick, ref } from 'vue';
import { completeOrder, createOrder, deleteOrder, reopenOrder, sessionExpiredUrl, updateOrder } from './api.js';

/** Champs de la fenêtre de l'OF : leurs erreurs s'affichent sous la saisie. */
const ORDER_FIELDS = ['number', 'description', 'customer', 'delivery_date'];

/**
 * @param {object} options
 * @param {{ ordersUrl: string, loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data       fenêtre affichée
 * @param {import('vue').Ref} options.root       conteneur focalisable de la frise
 * @param {() => void} options.reload             relecture de la fenêtre courante
 * @param {() => void} options.markMutated        modification locale de la liste (C-29)
 * @param {(order: object) => boolean} options.hiddenBySearch  OF masqué par la recherche (C-51)
 * @param {(count: number) => string} options.createdHint  complément si un OF créé est masqué par le filtre
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 */
export function useOrderActions({ props, data, root, reload, markMutated, hiddenBySearch, createdHint, notifications }) {
    const { success, failure, clearNotice } = notifications;

    // Fenêtre ouverte : { kind: 'create' | 'edit' | 'delete' | 'reset' | 'import', order,
    // returnTo, saving, errors, message, conflict }.
    const dialog = ref(null);
    // Action sans fenêtre en cours (marquer terminé, rouvrir).
    const acting = ref(false);

    // Message de succès complété si l'OF est masqué par la recherche (C-51).
    function orderSaved(order, text) {
        if (hiddenBySearch(order)) {
            success(`${text} Il est masqué par la recherche en cours.`, 'clear-search');
        } else {
            success(text);
        }
    }

    function replaceOrder(order) {
        markMutated();

        if (data.value) {
            data.value.manufacturing_orders = data.value.manufacturing_orders.map((item) =>
                item.id === order.id ? order : item,
            );
        }
    }

    function removeOrder(id) {
        markMutated();

        if (data.value) {
            data.value.manufacturing_orders = data.value.manufacturing_orders.filter((item) => item.id !== id);
        }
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
        clearNotice();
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

    /*
     * Champs, puis état s'il a changé : deux routes, donc deux écritures. Si la
     * seconde échoue, la première reste acquise : la fenêtre repart de l'OF
     * enregistré, et un nouvel essai ne refait que ce qui manque.
     */
    async function saveOrder(current, values, completed) {
        const saved = await updateOrder(props.ordersUrl, current.order, values);

        if (completed === saved.completed) {
            return { order: saved, text: `OF ${saved.number} modifié.` };
        }

        current.order = saved;
        replaceOrder(saved);
        const order = await (completed ? completeOrder : reopenOrder)(props.ordersUrl, saved);

        return { order, text: `OF ${order.number} modifié et ${completed ? 'marqué terminé' : 'rouvert'}.` };
    }

    async function submitOrder(values, completed = false) {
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
                    markMutated();
                    data.value.manufacturing_orders = [...data.value.manufacturing_orders, order];
                }

                closeDialog();
                const hint = createdHint(1);

                if (hint) {
                    success(`OF ${order.number} créé.${hint}`);
                } else {
                    orderSaved(order, `OF ${order.number} créé.`);
                }
            } else {
                const { order, text } = await saveOrder(current, values, completed);
                replaceOrder(order);
                closeDialog();
                orderSaved(order, text);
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
                current.message = ORDER_FIELDS.some((field) => error.errors[field]) ? '' : error.message;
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
        clearNotice();

        try {
            const updated = complete
                ? await completeOrder(props.ordersUrl, order)
                : await reopenOrder(props.ordersUrl, order);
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

    return {
        dialog,
        acting,
        openDialog,
        closeDialog,
        restoreFocus,
        handleCommonError,
        openCreate,
        openEdit,
        openDelete,
        submitOrder,
        confirmDelete,
        changeCompletion,
        deleteSummary,
    };
}
