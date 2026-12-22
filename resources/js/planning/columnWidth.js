/*
 * Largeur de la colonne des OF (D-21) : bornes et valeur relue. Fonctions
 * pures, en pixels ; `rem` est la taille de texte de la page, pour que les
 * bornes suivent un texte agrandi dans le navigateur.
 */
const MIN_REM = 13;
const MAX_REM = 40;

/** Au plus la moitié du cadre, sans descendre sous la largeur par défaut. */
export function widthLimits(rem, defaultWidth, frameWidth) {
    return {
        min: Math.round(MIN_REM * rem),
        max: Math.round(Math.max(defaultWidth, Math.min(MAX_REM * rem, frameWidth / 2))),
    };
}

export function clampWidth(width, { min, max }) {
    return Math.min(max, Math.max(min, Math.round(width)));
}

/** Largeur mémorisée, ou null si la valeur est absente ou illisible. */
export function parseWidth(value) {
    const width = Number(value);

    return Number.isFinite(width) && width > 0 ? width : null;
}
