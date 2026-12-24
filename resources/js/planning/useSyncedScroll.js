/*
 * Défilement horizontal commun à plusieurs zones de même largeur (lignes
 * d'OF, tableau des ressources, barre horizontale) : condition 2 de l'ADR
 * 0009, chaque zone gardant son propre défilement vertical.
 *
 * Une position recopiée déclenche à son tour un événement « scroll », reçu
 * plus tard : il est reconnu et ignoré, sinon il ramènerait en arrière la
 * zone que l'utilisateur continue de faire défiler.
 */
import { watch } from 'vue';

/** @param {import('vue').Ref<HTMLElement|null>[]} zones */
export function useSyncedScroll(zones) {
    const copied = new WeakMap();

    function copy(element, left) {
        if (Math.abs(element.scrollLeft - left) >= 1) {
            element.scrollLeft = left;
            // Relue : le navigateur l'arrondit ou la borne.
            copied.set(element, element.scrollLeft);
        }
    }

    function syncFrom(source) {
        if (copied.get(source) === source.scrollLeft) {
            return;
        }

        copied.delete(source);

        for (const { value: element } of zones) {
            if (element && element !== source) {
                copy(element, source.scrollLeft);
            }
        }
    }

    // Zone apparue après un défilement (première ressource paramétrée).
    watch(zones, (elements, previous) => {
        const reference = elements.find((element, index) => element && element === previous[index]);

        if (reference) {
            elements.forEach((element, index) => {
                if (element && element !== previous[index]) {
                    copy(element, reference.scrollLeft);
                }
            });
        }
    }, { flush: 'post' });

    /*
     * Place toutes les zones ensemble. Nécessaire quand la largeur du contenu
     * change : le navigateur borne alors chaque zone, dont l'événement
     * « scroll » écraserait la position d'une zone déplacée seule.
     */
    function scrollTo(left) {
        for (const { value: element } of zones) {
            if (element) {
                element.scrollLeft = left;
                copied.set(element, element.scrollLeft);
            }
        }
    }

    return { scrollTo, syncFrom: (event) => syncFrom(event.currentTarget) };
}
