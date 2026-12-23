/*
 * Vue de la frise (spécification 002, section 17) : jour, semaine ou mois.
 * Le découpage des périodes est fait par le serveur : pour naviguer, le
 * client demande la période contenant une demi-journée voisine de celle
 * affichée. La vue est mémorisée dans ce navigateur, par utilisateur
 * (userPreferences.js), comme le tri et la largeur de la colonne des OF.
 */
import { ref } from 'vue';
import { readPreference, writePreference } from './userPreferences.js';

const PREFERENCE = 'view';

export const DEFAULT_VIEW = 'month';

export const VIEWS = [
    { id: 'day', label: 'Jour', previous: 'Jour précédent', next: 'Jour suivant' },
    { id: 'week', label: 'Semaine', previous: 'Semaine précédente', next: 'Semaine suivante' },
    { id: 'month', label: 'Mois', previous: 'Mois précédent', next: 'Mois suivant' },
];

/**
 * Demi-journée gardée d'une vue à l'autre ; null suit le jour courant, qui
 * l'emporte dès qu'il est affiché (LH4). Sinon, la demi-journée regardée si
 * la période la contient, à défaut le début de la période.
 */
export function nextFocus(focus, { start, end, today }) {
    const shown = (index) => index !== null && index >= start && index < end;

    if (shown(today)) {
        return null;
    }

    return shown(focus) ? focus : start;
}

/** @param {string} userId  vide : vue non mémorisée */
export function usePlanningView(userId = '') {
    const remembered = readPreference(PREFERENCE, userId);
    const view = ref(VIEWS.some(({ id }) => id === remembered) ? remembered : DEFAULT_VIEW);

    function setView(value) {
        if (value !== view.value) {
            view.value = value;
            writePreference(PREFERENCE, userId, value);
        }
    }

    return { view, setView };
}
