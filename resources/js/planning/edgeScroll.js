/*
 * Défilement horizontal automatique près des bords (D-23), pendant le
 * déplacement ou l'étirement d'une opération. Sans Vue : l'appelant fournit
 * la zone qui défile et ses bords visibles, et redessine la barre à chaque
 * avancée (onScroll), même si le pointeur ne bouge pas.
 *
 * Le défilement commence après un court maintien (START_DELAY). Une barre
 * saisie déjà près d'un bord ne part pas seule : il faut aller vers ce bord,
 * ou avoir d'abord quitté les deux zones sensibles.
 */
import { CLICK_THRESHOLD } from './gestures.js';

/** Largeur de la zone sensible, en px. */
export const EDGE_ZONE = 40;
/** Vitesses à l'entrée de la zone et au bord, en px par seconde. */
export const MIN_SPEED = 60;
export const MAX_SPEED = 1200;
/** Maintien avant de défiler, puis maintien en butée avant onLimit, en ms. */
export const START_DELAY = 200;
export const LIMIT_DELAY = 500;
// Image très en retard : le défilement ne rattrape pas le temps perdu.
const MAX_FRAME = 50;

/**
 * Vitesse signée (négative vers la gauche) pour un pointeur à l'abscisse x
 * d'une zone visible [left, right] ; 0 hors des zones sensibles. Au-delà du
 * bord : vitesse maximale.
 */
export function edgeSpeed(x, left, right) {
    // Zone visible très étroite : les deux zones ne se touchent pas.
    const zone = Math.min(EDGE_ZONE, (right - left) / 3);

    if (!(zone > 0)) {
        return 0;
    }

    const speed = (depth) => MIN_SPEED + (MAX_SPEED - MIN_SPEED) * Math.min(1, depth / zone);

    if (x < left + zone) {
        return -speed(left + zone - x);
    }

    return x > right - zone ? speed(x - (right - zone)) : 0;
}

/**
 * @param {object} options
 * @param {HTMLElement} options.element  zone qui défile
 * @param {number} options.left          bords visibles, en abscisses de la fenêtre du navigateur
 * @param {number} options.right
 * @param {number} options.startX        abscisse du début du geste
 * @param {() => void} options.onScroll  après chaque avancée
 * @param {(direction: -1|1) => Promise<boolean>} options.onLimit
 *     butée maintenue ; true si la zone s'est agrandie, false : ne plus
 *     demander avant que le pointeur ait quitté la zone sensible
 * @returns {{ move: (x: number) => void, stop: () => void }}
 */
export function createEdgeScroll({ element, left, right, startX, onScroll, onLimit }) {
    let x = startX;
    let armed = false;
    let stopped = false;
    let frame = null;
    let direction = 0;
    let enteredAt = null;
    let limitAt = null;
    let previous = null;
    // Position exacte : le navigateur arrondit scrollLeft, ce qui figerait les petites vitesses.
    let position = 0;
    let written = null;
    let waiting = false;
    let refused = false;

    function leaveZone() {
        direction = 0;
        refused = false;
    }

    function step(now) {
        frame = null;
        const speed = edgeSpeed(x, left, right);

        if (stopped || speed === 0) {
            leaveZone();

            return;
        }

        frame = requestAnimationFrame(step);

        if (Math.sign(speed) !== direction) {
            leaveZone();
            direction = Math.sign(speed);
            enteredAt = now;
            limitAt = null;
            written = null;
        }

        const elapsed = Math.min(MAX_FRAME, now - (previous ?? now));
        previous = now;

        if (now - enteredAt < START_DELAY) {
            return;
        }

        // Position changée par ailleurs (molette, période ajoutée à gauche).
        if (written === null || Math.abs(element.scrollLeft - written) >= 1) {
            position = element.scrollLeft;
        }

        const before = element.scrollLeft;
        const limit = Math.max(0, element.scrollWidth - element.clientWidth);
        position = Math.min(limit, Math.max(0, position + (speed * elapsed) / 1000));
        element.scrollLeft = position;
        written = element.scrollLeft;

        if (written !== before) {
            onScroll();
        }

        if (direction > 0 ? written < limit - 1 : written > 0) {
            limitAt = null;
        } else {
            limitAt ??= now;

            if (now - limitAt >= LIMIT_DELAY && !waiting && !refused) {
                askMore(direction);
            }
        }
    }

    async function askMore(asked) {
        const entry = enteredAt;
        waiting = true;
        const grown = await onLimit(asked);
        waiting = false;
        limitAt = null;

        // Sorti puis revenu dans la zone pendant l'attente : nouvelle demande permise.
        if (!grown && direction === asked && enteredAt === entry) {
            refused = true;
        }
    }

    return {
        move(nextX) {
            x = nextX;
            const side = Math.sign(edgeSpeed(x, left, right));
            armed ||= side === 0 || (x - startX) * side > CLICK_THRESHOLD;

            if (armed && side !== 0 && frame === null && !stopped) {
                previous = null;
                frame = requestAnimationFrame(step);
            }
        },
        stop() {
            stopped = true;

            if (frame !== null) {
                cancelAnimationFrame(frame);
                frame = null;
            }
        },
    };
}
