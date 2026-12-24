/*
 * Geste sur une barre tenu contre un bord de la frise (D-23) : relie le
 * défilement automatique (edgeScroll.js) et l'ajout des périodes voisines
 * (useWindowExtension.js) au geste en cours (useOperationGestures.js).
 *
 * Le geste reçoit `visible` ({ left, right }) : la partie visible de la
 * timeline, en abscisses du navigateur. À gauche, elle commence après la
 * colonne fixe des OF.
 */
import { createEdgeScroll } from './edgeScroll.js';

/**
 * @param {object} options
 * @param {import('vue').Ref} options.data
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller
 * @param {ReturnType<import('./useWindowExtension.js').useWindowExtension>} options.extension
 * @param {(gesture: object) => boolean} options.isCurrent       geste toujours en cours
 * @param {(gesture: object) => void} options.updatePreview
 * @param {(error: object, direction: -1|1) => void} options.onError  période voisine illisible
 */
export function useEdgeFollowing({ data, scroller, extension, isCurrent, updatePreview, onError }) {
    let edgeScroll = null;

    async function extendPeriod(gesture, direction) {
        try {
            const shift = await extension.extend(direction, gesture.columnWidth);

            if (shift === null || !isCurrent(gesture)) {
                return false;
            }

            gesture.startScroll += shift;
            updatePreview(gesture);

            return true;
        } catch (error) {
            onError(error, direction);

            return false;
        }
    }

    function start(gesture) {
        const element = scroller.value;
        const left = element?.querySelector('.planning-scale__corner')?.getBoundingClientRect().right;
        const right = element?.getBoundingClientRect().right;

        if (!(right > left)) {
            return;
        }

        gesture.visible = { left, right };
        edgeScroll = createEdgeScroll({
            element,
            left,
            right,
            startX: gesture.startX,
            onScroll: () => updatePreview(gesture),
            onLimit: (direction) => extendPeriod(gesture, direction),
        });
    }

    function stop() {
        edgeScroll?.stop();
        edgeScroll = null;
    }

    /** Abscisse du pointeur ramenée dans la partie visible : la barre tenue ne quitte pas l'écran. */
    function visibleX({ x, visible }) {
        return visible ? Math.min(visible.right - 1, Math.max(visible.left, x)) : x;
    }

    /** Distance entre le début visible de la timeline et le pointeur. */
    const offset = (gesture) => visibleX(gesture) - (gesture.visible?.left ?? 0);

    /** Demi-journée à garder à l'écran au relâchement : bord étiré, ou partie tenue d'une barre déplacée. */
    function heldHalfDay(gesture, period) {
        if (gesture.kind === 'resize-start') {
            return period.start;
        }

        if (gesture.kind === 'resize-end') {
            return period.end - 1;
        }

        const { start, end } = data.value.window;
        const column = Math.floor((offset(gesture) + (scroller.value?.scrollLeft ?? 0)) / gesture.columnWidth);
        const held = Math.min(period.end - 1, Math.max(period.start, start + column));

        return Math.min(end - 1, Math.max(start, held));
    }

    return { start, stop, move: (x) => edgeScroll?.move(x), visibleX, offset, heldHalfDay };
}
