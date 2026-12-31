/*
 * Édition des opérations sur la frise (lot D, LD1 à LD13 ; conception des
 * lots D et E, § 3 et § 4.3). Assemblage de :
 *
 * - useOperationData.js : données locales communes (opérations, OF, types,
 *   enregistrements en cours, palette) ;
 * - useOperationGestures.js : création par dépôt, étirement, déplacement,
 *   clic, retours visuels (moteur commun : useTimelineGestures.js) ;
 * - useOperationDialogs.js : fenêtres « Opération », suppression,
 *   « Ajouter une opération… » (le lot E y ajoutera les affectations).
 *
 * `saving`, comme un geste en cours, diffère l'actualisation automatique (LD11,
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
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  cadre de la frise
 * @param {() => void} options.reload
 * @param {() => void} options.markMutated
 * @param {ReturnType<import('./useTimelineGestures.js').useTimelineGestures>} options.timeline
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 */
export function useOperationEditing({
    props,
    data,
    scroller,
    reload,
    markMutated,
    timeline,
    notifications,
    orderActions,
}) {
    const operations = useOperationData({ props, data, markMutated });
    const dialogs = useOperationDialogs({ props, reload, notifications, orderActions, operations });
    const gestures = useOperationGestures({
        props,
        scroller,
        timeline,
        orderActions,
        operations,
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
