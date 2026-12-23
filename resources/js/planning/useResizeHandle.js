/*
 * Geste commun aux poignées de taille de la frise (D-21, D-22) : pointeur
 * (souris, stylet, doigt) et clavier (deux flèches ; Début et Fin pour les
 * bornes). Échap ou un geste interrompu rétablit la taille précédente ; le
 * choix est enregistré au relâchement ou à chaque touche.
 */
import { ref } from 'vue';
import { clampSize } from './frameSizes.js';

/**
 * @param {object} options
 * @param {import('vue').Ref<number|null>} options.chosen  taille choisie, null : automatique
 * @param {import('vue').Ref<number>} options.size  taille affichée
 * @param {import('vue').Ref<{min: number, max: number}>} options.limits
 * @param {import('vue').Ref<number>} options.step  pas du clavier
 * @param {'clientX'|'clientY'} options.coordinate
 * @param {1|-1} options.sign  1 si la taille croît avec la coordonnée
 * @param {string} options.less  touche qui réduit
 * @param {string} options.more  touche qui agrandit
 * @param {() => void} options.save
 */
export function useResizeHandle({ chosen, size, limits, step, coordinate, sign, less, more, save }) {
    const drag = ref(null);

    function onPointerDown(event) {
        if (event.button !== 0 || drag.value) {
            return;
        }

        event.preventDefault();
        event.currentTarget.focus({ preventScroll: true });
        event.currentTarget.setPointerCapture?.(event.pointerId);
        drag.value = { pointerId: event.pointerId, from: event[coordinate], size: size.value, previous: chosen.value };
    }

    function onPointerMove(event) {
        if (drag.value?.pointerId === event.pointerId) {
            chosen.value = clampSize(drag.value.size + sign * (event[coordinate] - drag.value.from), limits.value);
        }
    }

    function onPointerUp(event) {
        if (drag.value?.pointerId === event.pointerId) {
            drag.value = null;
            save();
        }
    }

    function cancelDrag() {
        if (drag.value) {
            chosen.value = drag.value.previous;
            drag.value = null;
        }
    }

    function onKeydown(event) {
        if (event.key === 'Escape') {
            cancelDrag();

            return;
        }

        const next = {
            [less]: size.value - step.value,
            [more]: size.value + step.value,
            Home: limits.value.min,
            End: limits.value.max,
        }[event.key];

        if (next === undefined || drag.value || event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }

        event.preventDefault();
        chosen.value = clampSize(next, limits.value);
        save();
    }

    return { drag, onPointerDown, onPointerMove, onPointerUp, cancelDrag, onKeydown };
}
