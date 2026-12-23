/*
 * Tailles réglables de la frise : largeur de la colonne des OF (D-21) et
 * hauteur du tableau des ressources (D-22). Fonctions pures, en pixels ;
 * `rem` est la taille de texte de la page, pour que les bornes suivent un
 * texte agrandi dans le navigateur.
 */
const MIN_WIDTH_REM = 13;
const MAX_WIDTH_REM = 40;
// Onglets du tableau et une ligne de ressource.
const MIN_HEIGHT_REM = 5;

/** Au plus la moitié du cadre, sans descendre sous la largeur par défaut. */
export function widthLimits(rem, defaultWidth, frameWidth) {
    return {
        min: Math.round(MIN_WIDTH_REM * rem),
        max: Math.round(Math.max(defaultWidth, Math.min(MAX_WIDTH_REM * rem, frameWidth / 2))),
    };
}

/**
 * Hauteur du tableau des ressources, dans la hauteur `available` à partager
 * avec la zone des OF. Au plus : la zone des OF garde `ordersMin`. Au moins :
 * les onglets et une ligne, et ce que la zone des OF, limitée à `ordersMax`
 * (10 lignes), ne peut pas occuper. Fenêtre trop basse : le minimum l'emporte.
 */
export function heightLimits(rem, { available, ordersMin, ordersMax }) {
    const min = Math.round(Math.max(MIN_HEIGHT_REM * rem, available - ordersMax));

    return { min, max: Math.max(min, Math.round(available - ordersMin)) };
}

export function clampSize(size, { min, max }) {
    return Math.min(max, Math.max(min, Math.round(size)));
}

/** Taille mémorisée, ou null si la valeur est absente ou illisible. */
export function parseSize(value) {
    const size = Number(value);

    return Number.isFinite(size) && size > 0 ? size : null;
}
