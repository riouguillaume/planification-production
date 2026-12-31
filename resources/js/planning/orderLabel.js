/*
 * Libellé « numéro d'OF · client · intitulé » (LE3), sans répéter un client
 * déjà cité dans l'intitulé. Fonctions pures.
 *
 * Même règle dans l'export PDF : app/Support/OrderLabel.php (mêmes cas de
 * référence dans les deux tests).
 */

/** Minuscules, sans accent, espaces réduits à un seul. */
function comparable(text) {
    return String(text ?? '')
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/[\s\p{Z}]+/gu, ' ')
        .trim();
}

/** Segments à afficher après le numéro : client, puis intitulé. */
export function orderDetails(customer, description) {
    const repeated = comparable(description).includes(comparable(customer));

    return [repeated ? null : customer, description].filter((text) => comparable(text) !== '');
}

/** Suite du libellé après le numéro, séparateur compris : « · client · intitulé ». */
export function orderLabelDetails(order) {
    return order ? orderDetails(order.customer, order.description).map((text) => ` · ${text}`).join('') : '';
}

export function orderLabel(order) {
    return order ? `${order.number}${orderLabelDetails(order)}` : '';
}
