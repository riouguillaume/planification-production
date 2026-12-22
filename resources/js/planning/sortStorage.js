/*
 * Mémorisation du tri personnel des OF (D-20) dans le navigateur, une clé par
 * utilisateur : un poste partagé ne mélange pas les choix. Seul le sens est
 * enregistré. Stockage indisponible (navigation privée, stratégie du poste) :
 * le tri fonctionne, sans être mémorisé.
 */
const DIRECTIONS = ['asc', 'desc'];

const keyFor = (userId) => `planning.order-sort.${userId}`;

/** @returns {'asc'|'desc'|null}  null si rien n'est mémorisé ou si la valeur est inconnue */
export function readSort(userId) {
    if (!userId) {
        return null;
    }

    try {
        const value = window.localStorage.getItem(keyFor(userId));

        return DIRECTIONS.includes(value) ? value : null;
    } catch {
        return null;
    }
}

/** @param {'asc'|'desc'|null} direction  null efface le tri mémorisé */
export function writeSort(userId, direction) {
    if (!userId) {
        return;
    }

    try {
        if (direction === null) {
            window.localStorage.removeItem(keyFor(userId));
        } else {
            window.localStorage.setItem(keyFor(userId), direction);
        }
    } catch {
        // Stockage refusé ou plein : tri conservé jusqu'au rechargement.
    }
}
