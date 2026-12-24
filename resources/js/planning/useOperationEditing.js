/*
 * Édition des opérations sur la frise (lot D, LD1 à LD13 ; conception des
 * lots D et E, § 3 et § 4.3). Assemblage de :
 *
 * - useOperationData.js : données locales communes (opérations, OF, types,
 *   enregistrements en cours, palette) ;
 * - useOperationGestures.js : création par dépôt, étirement, déplacement,
 *   clic, retours visuels ;
 * - useOperationDialogs.js : fenêtres « Opération », suppression,
 *   « Ajouter une opération… » (le lot E y ajoutera les affectations).
 *
 * `gesturing` et `saving` diffèrent l'actualisation automatique (LD11,
 * C-29). Les règles (durées, types archivés, versions) restent vérifiées
 * par le serveur : le client ne fait que réagir à ses réponses.
 */
import { useOperationData } from './useOperationData.js';
import { useOperationDialogs } from './useOperationDialogs.js';
import { useOperationGestures } from './useOperationGestures.js';

/**
 * @param {object} options
 * @param {{ operationsUrl: string, loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data                fenêtre affichée
 * @param {import('vue').Ref<HTMLElement|null>} options.root
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  cadre de la frise
 * @param {import('vue').Ref<boolean>} options.loading
 * @param {() => void} options.reload
 * @param {() => void} options.markMutated
 * @param {ReturnType<import('./useWindowExtension.js').useWindowExtension>} options.extension
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 */
export function useOperationEditing({
    props,
    data,
    root,
    scroller,
    loading,
    reload,
    markMutated,
    extension,
    notifications,
    orderActions,
}) {
    const operations = useOperationData({ props, data, markMutated });
    const dialogs = useOperationDialogs({ props, reload, notifications, orderActions, operations });
    const gestures = useOperationGestures({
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
        openOperation: dialogs.openOperation,
    });

    return {
        editable: operations.editable,
        paletteTypes: operations.paletteTypes,
        saving: operations.saving,
        savingIds: operations.savingIds,
        ...gestures,
        ...dialogs,
    };
}
