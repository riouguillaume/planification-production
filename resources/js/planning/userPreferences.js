/*
 * Préférences d'affichage de la frise gardées dans le navigateur, une clé par
 * préférence et par utilisateur : un poste partagé ne mélange pas les choix.
 * Rien n'est envoyé au serveur. Stockage indisponible (navigation privée,
 * stratégie du poste) : la préférence vaut jusqu'au rechargement.
 *
 * Préférences : `order-sort` (D-20), `order-column-width` (D-21),
 * `resources-height` (D-22), `view` (section 17). La valeur relue est contrôlée par l'appelant.
 */
const keyFor = (name, userId) => `planning.${name}.${userId}`;

/** @returns {string|null}  null si rien n'est mémorisé */
export function readPreference(name, userId) {
    if (!userId) {
        return null;
    }

    try {
        return window.localStorage.getItem(keyFor(name, userId));
    } catch {
        return null;
    }
}

/** @param {string|number|null} value  null efface la préférence */
export function writePreference(name, userId, value) {
    if (!userId) {
        return;
    }

    try {
        if (value === null) {
            window.localStorage.removeItem(keyFor(name, userId));
        } else {
            window.localStorage.setItem(keyFor(name, userId), String(value));
        }
    } catch {
        // Stockage refusé ou plein : valeur conservée jusqu'au rechargement.
    }
}
