/*
 * Couleur d'un type d'opération, « #RRGGBB » (ADR 0016) : fond, et texte noir
 * ou blanc selon le contraste. Même calcul que App\Support\HexColor (mêmes
 * valeurs de référence dans les deux tests). Module pur, sans DOM.
 */

/** Type inconnu ou couleur illisible : le gris de la palette. */
export const FALLBACK_COLOR = '#6B7280';

export const DARK_TEXT = '#000000';
export const LIGHT_TEXT = '#FFFFFF';

/** « a1b2c3 » ou « #a1b2c3 » → « #A1B2C3 » ; null si ce n'est pas une couleur. */
export function normalizeHex(value) {
    const match = /^#?([0-9a-f]{6})$/i.exec(String(value ?? '').trim());

    return match ? `#${match[1].toUpperCase()}` : null;
}

/** Luminance relative WCAG 2, de 0 (noir) à 1 (blanc). */
export function luminance(hex) {
    const [red, green, blue] = [1, 3, 5].map((start) => {
        const channel = parseInt(hex.slice(start, start + 2), 16) / 255;

        return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

/** Noir ou blanc, le plus contrasté : toujours au moins 4,58 pour 1. */
export function textColorOn(hex) {
    const light = luminance(hex) + 0.05;

    return light / 0.05 > 1.05 / light ? DARK_TEXT : LIGHT_TEXT;
}

const styles = new Map();

/**
 * Variables CSS de la classe `couleur-type` (app.css), à poser en :style
 * objet (CSSOM, CSP, ADR 0008). Mémorisées : une frise a des centaines de
 * barres pour quelques couleurs.
 */
export function colorStyle(color) {
    const hex = normalizeHex(color) ?? FALLBACK_COLOR;

    if (!styles.has(hex)) {
        styles.set(hex, Object.freeze({ '--couleur-type': hex, '--couleur-type-texte': textColorOn(hex) }));
    }

    return styles.get(hex);
}
