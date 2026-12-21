/*
 * Ordre manuel des lignes d'OF (sous-lot C.3 ; conception § 2.3 ; C-21 à
 * C-25, QC21). Fonctions pures, sans Vue ni DOM, testées par Vitest (C-35).
 *
 * Le client ne calcule jamais de position : il désigne au serveur une ancre
 * (une ligne affichée voisine) et un placement (« before » ou « after »).
 * Les ancres sont prises parmi les lignes AFFICHÉES : les OF masqués (terminés,
 * plus tard hors recherche) sont ainsi ignorés sans que le serveur connaisse
 * le filtre. Le serveur renvoie l'ordre complet à jour, appliqué tel quel.
 */

/** Explication accessible quand le réordonnancement est désactivé (C-47, QC40). */
export const REORDER_DISABLED_HINT = 'Effacez la recherche pour réordonner les lignes';

/**
 * « Monter » : un cran vers le haut parmi les lignes affichées.
 * @param {number[]} visibleIds  identifiants des lignes affichées, dans l'ordre
 * @returns {{anchorId: number, placement: 'before'}|null}  null en première ligne
 */
export function moveUpTarget(visibleIds, id) {
    const index = visibleIds.indexOf(id);

    if (index <= 0) {
        return null;
    }

    return { anchorId: visibleIds[index - 1], placement: 'before' };
}

/**
 * « Descendre » : un cran vers le bas parmi les lignes affichées.
 * @returns {{anchorId: number, placement: 'after'}|null}  null en dernière ligne
 */
export function moveDownTarget(visibleIds, id) {
    const index = visibleIds.indexOf(id);

    if (index === -1 || index === visibleIds.length - 1) {
        return null;
    }

    return { anchorId: visibleIds[index + 1], placement: 'after' };
}

/**
 * Placement d'un dépôt selon la moitié de la ligne survolée.
 * @param {number} top     bord haut de la ligne (px, repère de l'écran)
 * @param {number} height  hauteur de la ligne (px)
 * @param {number} y       ordonnée du pointeur (px, même repère)
 */
export function placementFromPointer(top, height, y) {
    return y < top + height / 2 ? 'before' : 'after';
}

/**
 * Dépôt de la ligne draggedId avant ou après la ligne targetId.
 * Renvoie null si le dépôt ne change rien (sur elle-même, ou juste à côté
 * de sa place actuelle) : aucune requête n'est alors envoyée.
 * @returns {{anchorId: number, placement: 'before'|'after'}|null}
 */
export function dropTarget(visibleIds, draggedId, targetId, placement) {
    const from = visibleIds.indexOf(draggedId);
    const to = visibleIds.indexOf(targetId);

    if (from === -1 || to === -1 || from === to) {
        return null;
    }

    if (placement === 'before' && to === from + 1) {
        return null;
    }

    if (placement === 'after' && to === from - 1) {
        return null;
    }

    return { anchorId: targetId, placement };
}

/**
 * Applique l'ordre complet renvoyé par le serveur ([{id, position}, …]) à la
 * liste locale des OF. Les OF absents de la réponse (supprimés entre-temps)
 * sont retirés ; les identifiants inconnus localement (créés par un autre
 * utilisateur) sont comptés dans `unknown` : l'appelant recharge alors la
 * fenêtre pour les afficher. Tri par position puis id, comme le serveur.
 * @returns {{orders: object[], unknown: number}}
 */
export function applyPositions(orders, positions) {
    const byId = new Map(positions.map((item) => [item.id, item.position]));
    const known = new Set(orders.map((order) => order.id));
    const unknown = positions.filter((item) => !known.has(item.id)).length;

    const result = orders
        .filter((order) => byId.has(order.id))
        .map((order) => (order.position === byId.get(order.id) ? order : { ...order, position: byId.get(order.id) }))
        .sort((a, b) => a.position - b.position || a.id - b.id);

    return { orders: result, unknown };
}

/** Rang (à partir de 1) d'une ligne parmi les lignes affichées, ou null. */
export function displayedRank(visibleIds, id) {
    const index = visibleIds.indexOf(id);

    return index === -1 ? null : index + 1;
}
