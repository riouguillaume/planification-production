/*
 * Gestes sur la frise (lot D : LD2 à LD5 ; conception des lots D et E,
 * § 4.2). Module pur, sans Vue ni DOM : les mesures (abscisses, largeurs)
 * sont fournies par l'appelant, qui les lit sur la piste de la ligne.
 *
 * Convention des demi-journées : time.js (période [début, fin[, fin
 * exclusive). Les bornes calculées ici ne sont qu'un confort de saisie :
 * le serveur reste seul juge (fin > début, durée maximale, LD3 et D-4).
 */

/** Déplacement du pointeur (en px) au-delà duquel un appui devient un glisser (LD5, choix par défaut). */
export const CLICK_THRESHOLD = 4;

/** Durée minimale d'une opération : une demi-journée (LD3). */
export const MIN_SPAN = 1;

/** Durée maximale : « un an » (G7) traduit en 730 demi-journées (LD3, choix par défaut). */
export const MAX_SPAN = 730;

/**
 * Appui resté sous le seuil de clic : déplacement d'au plus 4 px dans
 * chaque direction.
 */
export function isClick(dx, dy) {
    return Math.abs(dx) <= CLICK_THRESHOLD && Math.abs(dy) <= CLICK_THRESHOLD;
}

/**
 * Colonne (0 … columns − 1) sous l'abscisse x d'une piste qui commence à
 * `left` et mesure `width` pixels ; null hors de la piste.
 */
export function columnAt(x, left, width, columns) {
    if (!(width > 0) || !(columns > 0) || x < left || x >= left + width) {
        return null;
    }

    return Math.min(columns - 1, Math.floor(((x - left) * columns) / width));
}

/**
 * Décalage en demi-journées correspondant à un déplacement horizontal de
 * dx pixels, arrondi à la demi-journée la plus proche.
 */
export function halfDayDelta(dx, width, columns) {
    if (!(width > 0) || !(columns > 0)) {
        return 0;
    }

    // `+ 0` : jamais de -0 (comparaisons et affichage).
    return Math.round((dx * columns) / width) + 0;
}

/** Période d'une opération créée par dépôt : une demi-journée (LD2, E8). */
export function createPeriod(index) {
    return { start: index, end: index + MIN_SPAN };
}

/** Pastilles d'une palette (LD1, LK3) : éléments actifs seulement, triés par nom. */
export function paletteItems(items = []) {
    return items
        .filter((item) => !item.archived)
        .sort((a, b) => a.name.localeCompare(b.name, 'fr', { sensitivity: 'base' }));
}

/**
 * Partie dessinée d'une barre : celle du geste en cours (`preview`), tronquée
 * à la période affichée [windowStart, windowEnd[, sinon celle de l'empilement.
 */
export function shownPeriod(bar, preview, windowStart, windowEnd) {
    if (!preview || windowEnd === null) {
        return bar;
    }

    return {
        start: Math.max(preview.start, windowStart),
        end: Math.min(preview.end, windowEnd),
        continuesBefore: preview.start < windowStart,
        continuesAfter: preview.end > windowEnd,
    };
}

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

/**
 * Nouvelle période d'une opération après un geste.
 *
 * - `move` (LD4) : décalage de `delta` demi-journées, durée conservée. La
 *   barre peut déborder de la période affichée (la partie masquée suit),
 *   mais y garde au moins une demi-journée (D-23) ;
 * - `resize-start` / `resize-end` (LD3) : le bord tiré se déplace de
 *   `delta`, durée comprise entre MIN_SPAN et MAX_SPAN, bord tiré gardé
 *   dans la période affichée [windowStart, windowEnd[.
 *
 * @param {'move'|'resize-start'|'resize-end'} kind
 * @param {{start:number,end:number}} operation  période d'origine
 * @param {number} delta                         demi-journées
 * @param {{start:number,end:number}} window      période affichée
 * @returns {{start:number,end:number}}
 */
export function nextPeriod(kind, operation, delta, window) {
    const { start, end } = operation;

    if (kind === 'move') {
        const shift = clamp(delta, window.start + MIN_SPAN - end, window.end - MIN_SPAN - start);

        return { start: start + shift, end: end + shift };
    }

    if (kind === 'resize-start') {
        const min = Math.max(window.start, end - MAX_SPAN);
        const max = end - MIN_SPAN;

        // Bornes incompatibles (opération déjà hors limites) : rien ne bouge.
        return min > max ? { start, end } : { start: clamp(start + delta, min, max), end };
    }

    if (kind === 'resize-end') {
        const min = start + MIN_SPAN;
        const max = Math.min(window.end, start + MAX_SPAN);

        return min > max ? { start, end } : { start, end: clamp(end + delta, min, max) };
    }

    throw new Error(`Geste inconnu : ${kind}`);
}

/** Bord sensible (px) et pas de défilement (px par image) d'un cadre assez haut. */
const EDGE = 40;
const SCROLL_STEP = 12;

/**
 * Défilement vertical pendant le glisser d'une pastille, entre `top` (sous
 * l'en-tête fixe) et `bottom` : pas signé en px par image, 0 hors des bords.
 *
 * Dans un cadre bas (tableau des ressources), le bord se limite à un quart de
 * la hauteur et le pas ralentit : sinon toute ligne visible serait dans un bord
 * et la liste défilerait sous le pointeur au moment du dépôt.
 */
export function verticalScrollStep(y, top, bottom) {
    const zone = Math.min(EDGE, (bottom - top) / 4);

    if (!(zone > 0)) {
        return 0;
    }

    const step = Math.max(1, Math.round(SCROLL_STEP * (zone / EDGE) ** 2));

    if (y > top && y < top + zone) {
        return -step;
    }

    return y < bottom && y > bottom - zone ? step : 0;
}

/** Même période ? */
export function samePeriod(a, b) {
    return a.start === b.start && a.end === b.end;
}
