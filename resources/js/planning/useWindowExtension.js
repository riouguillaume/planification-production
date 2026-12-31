/*
 * Extension temporaire de la période affichée pendant un geste (D-23) :
 * une opération tenue contre un bord fait charger la période voisine, qui
 * s'accole à la période affichée. Le serveur n'est pas concerné : c'est la
 * lecture habituelle, pour la période qui contient la demi-journée voisine.
 *
 * À la fin du geste, la frise ne montre de nouveau qu'une seule période
 * exacte (LH1, LH2) : celle où l'opération a été lâchée, ou celle de départ
 * après une annulation ou un refus du serveur.
 */
import { computed, nextTick, shallowRef } from 'vue';
import { EDGE_ZONE } from './edgeScroll.js';
import { fetchWindow } from './api.js';

/** Périodes ajoutées au plus pendant un geste, des deux côtés confondus. */
export const MAX_ADDED_PERIODS = 2;

const overlaps = (operation, { start, end }) => operation.start < end && operation.end > start;

/** `current`, puis les éléments de `added` dont l'identifiant n'y figure pas. */
export function mergeById(current = [], added = []) {
    const known = new Set(current.map((item) => item.id));

    return [...current, ...added.filter((item) => !known.has(item.id))];
}

/**
 * Accole la période `added` aux données affichées. Celles-ci l'emportent :
 * l'opération en cours de geste garde la version connue, que le serveur
 * vérifiera. La liste et l'ordre des OF ne changent pas ; une ligne peut
 * seulement grandir si la période ajoutée y empile des opérations. null si les périodes ne se touchent pas.
 */
export function mergeWindows(current, added) {
    const { start, end } = added.window;

    if (start !== current.window.end && end !== current.window.start) {
        return null;
    }

    return {
        ...current,
        window: { ...current.window, start: Math.min(start, current.window.start), end: Math.max(end, current.window.end) },
        operations: mergeById(current.operations, added.operations),
        operation_types: mergeById(current.operation_types, added.operation_types),
        people: mergeById(current.people, added.people),
        machines: mergeById(current.machines, added.machines),
        hr_entries: mergeById(current.hr_entries, added.hr_entries),
        hr_categories: mergeById(current.hr_categories, added.hr_categories),
    };
}

/**
 * @param {object} options
 * @param {{ windowUrl: string }} options.props
 * @param {import('vue').Ref} options.data              fenêtre affichée
 * @param {import('vue').Ref<string>} options.view
 * @param {import('vue').Ref<boolean>} options.showCompleted
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller
 * @param {(left: number) => void} options.scrollTo  place toutes les zones de la frise (useSyncedScroll.js)
 * @param {() => void} options.markMutated
 * @param {(period: {start:number,end:number}) => void} options.onPeriodChange  autre période affichée après un geste
 */
export function useWindowExtension({ props, data, view, showCompleted, scroller, scrollTo, markMutated, onPeriodChange }) {
    // { base, periods, columnWidth } tant que la période est étendue.
    const extended = shallowRef(null);
    // Change à chaque fin de geste : une réponse tardive est ignorée.
    let gestureNumber = 0;

    /** Largeur figée d'une demi-journée (px), sinon null : les colonnes ne bougent pas sous le pointeur. */
    const columnWidth = computed(() => extended.value?.columnWidth ?? null);
    /** Période à relire par une actualisation : jamais la période étendue. */
    const basePeriod = computed(() => extended.value?.base ?? null);

    /**
     * Ajoute la période voisine. Renvoie null si rien n'est ajouté (limite
     * atteinte, geste terminé), sinon le décalage en px du contenu affiché
     * (positif pour une période ajoutée à gauche, 0 à droite). Lève
     * l'erreur de lecture.
     */
    async function extend(direction, width) {
        const number = gestureNumber;
        const { start, end } = data.value.window;
        const base = { start, end };
        const state = extended.value ?? {
            base,
            periods: [base],
            columnWidth: width,
        };

        if (state.periods.length > MAX_ADDED_PERIODS) {
            return null;
        }

        let response;

        try {
            response = await fetchWindow(props.windowUrl, {
                view: view.value,
                start: direction > 0 ? end : start - 1,
                completed: showCompleted.value,
            });
        } catch (error) {
            if (number !== gestureNumber) {
                return null;
            }

            throw error;
        }

        const merged = number === gestureNumber ? mergeWindows(data.value, response) : null;

        if (!merged) {
            return null;
        }

        const added = { start: response.window.start, end: response.window.end };
        const left = scroller.value?.scrollLeft ?? 0;
        // Une actualisation partie avant l'extension est périmée.
        markMutated();
        extended.value = { ...state, periods: [...state.periods, added] };
        data.value = merged;
        await nextTick();

        const shift = direction < 0 ? (added.end - added.start) * state.columnWidth : 0;

        if (shift) {
            scrollTo(left + shift);
        }

        return shift;
    }

    /**
     * N'affiche que `period`, avec les opérations et les entrées RH qui la
     * recoupent : gardées, les autres l'emporteraient, périmées, sur une relecture.
     */
    function showOnly(period, { operations, hr_entries: entries } = data.value) {
        data.value.operations = operations.filter((item) => overlaps(item, period));
        data.value.hr_entries = (entries ?? []).filter((item) => overlaps(item, period));
        data.value.window = { ...data.value.window, ...period };
    }

    /** Fin du geste sans modification : période de départ et défilement `left` (absent : inchangé). */
    async function restore(left = null) {
        const state = extended.value;
        gestureNumber++;

        if (state && data.value) {
            extended.value = null;
            showOnly(state.base);
            await nextTick();
        }

        if (left !== null && scroller.value && scroller.value.scrollLeft !== left) {
            scrollTo(left);
        }
    }

    /**
     * Fin du geste avec modification : seule reste la période qui contient
     * la demi-journée `target`, gardée autant que possible à `offset` px du
     * début visible de la frise. Renvoie de quoi revenir en arrière (undo)
     * si le serveur refuse ; `left` : défilement au début du geste.
     */
    function settle(target, offset, left) {
        const state = extended.value;
        gestureNumber++;

        if (!state) {
            const { start, end } = data.value.window;
            const shown = { start, end };

            return { base: shown, shown, hidden: {}, left };
        }

        const period = state.periods.find(({ start, end }) => target >= start && target < end) ?? state.base;
        // Une création en attente reviendrait en double de l'opération enregistrée.
        const outside = (items = []) => items.filter((item) => !item.pending && !overlaps(item, period));
        const hidden = { operations: outside(data.value.operations), hr_entries: outside(data.value.hr_entries) };
        extended.value = null;
        showOnly(period);

        if (period !== state.base) {
            onPeriodChange(period);
        }

        nextTick(() => keepInView(target - period.start, period.end - period.start, offset));

        return { base: state.base, shown: period, hidden, left };
    }

    function keepInView(column, columns, offset) {
        const element = scroller.value;
        const track = element?.querySelector('.planning-scale__grid');

        if (!track) {
            return;
        }

        const width = track.getBoundingClientRect().width;
        const visible = element.clientWidth - (element.scrollWidth - width);
        const place = Math.max(EDGE_ZONE, Math.min(visible - EDGE_ZONE, offset));
        scrollTo(((column + 0.5) * width) / columns - place);
    }

    /**
     * Refus du serveur après settle(), une fois l'opération remise à sa
     * période d'origine : retour à la période de départ, sauf si
     * l'utilisateur a navigué depuis.
     */
    async function undo(settled) {
        if (data.value?.window.start !== settled.shown.start || data.value.window.end !== settled.shown.end) {
            return;
        }

        if (settled.shown !== settled.base) {
            showOnly(settled.base, {
                operations: mergeById(data.value.operations, settled.hidden.operations),
                hr_entries: mergeById(data.value.hr_entries, settled.hidden.hr_entries),
            });
            onPeriodChange(settled.base);
            await nextTick();
        }

        scrollTo(settled.left);
    }

    return { columnWidth, basePeriod, extend, restore, settle, undo };
}
