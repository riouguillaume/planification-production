/*
 * Entrées RH (spécification 002, section 21) : fenêtres de création, de
 * modification ('hr-entry') et de suppression ('hr-entry-delete'), et mise à
 * jour de la fenêtre affichée. Elles partagent `dialog` avec les OF et les
 * opérations (useOrderActions.js). Les gestes sont dans useHrEntryGestures.js.
 *
 * Les règles restent vérifiées par le serveur.
 */
import { computed } from 'vue';
import { createHrEntry, deleteHrEntry, sessionExpiredUrl, updateHrEntry } from './api.js';
import { paletteItems } from './gestures.js';
import { personLabel } from './resources.js';
import { periodLabel } from './time.js';
import { useHrEntryGestures } from './useHrEntryGestures.js';
import { useLocalItems } from './useLocalItems.js';

const FIELDS = ['person_id', 'hr_category_id', 'start', 'end'];

/**
 * @param {object} options
 * @param {{ hrEntriesUrl: string, loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data   fenêtre affichée
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  zone du tableau des ressources
 * @param {ReturnType<import('./useTimelineGestures.js').useTimelineGestures>} options.timeline
 * @param {() => void} options.markMutated
 * @param {() => void} options.reload
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useOrderActions.js').useOrderActions>} options.orderActions
 */
export function useHrEntries({ props, data, scroller, timeline, markMutated, reload, notifications, orderActions }) {
    const { success, failure } = notifications;
    const { dialog, openDialog, closeDialog } = orderActions;

    // Sans data-hr-entries-url, les entrées sont affichées sans être modifiables.
    const hrEditable = computed(() => Boolean(props.hrEntriesUrl));

    // Boutons de la ligne des onglets (LK3) : catégories actives, triées par nom.
    const hrPalette = computed(() => paletteItems(data.value?.hr_categories));
    const items = useLocalItems(data, 'hr_entries', markMutated);
    const removeLocal = items.remove;
    /** Remplace l'entrée, ou l'ajoute. */
    const saveLocal = (entry) => items.upsert(entry.id, entry);

    const categoryName = (entry) =>
        (data.value?.hr_categories ?? []).find((item) => item.id === entry.hr_category_id)?.name ?? 'Catégorie inconnue';

    function describe(entry) {
        const person = (data.value?.people ?? []).find((item) => item.id === entry.person_id);

        return `${categoryName(entry)} de ${person ? personLabel(person) : 'personne inconnue'}`;
    }

    /** Création (LK3) : `defaults` = { personId (ou null), start, end }. */
    function openHrCreate(defaults) {
        if (!hrEditable.value) {
            return;
        }

        openDialog('hr-entry');
        Object.assign(dialog.value, { entry: null, defaults });
    }

    function openHrEntry(entry, element = null) {
        if (!hrEditable.value) {
            return;
        }

        openDialog('hr-entry');
        dialog.value.entry = entry;
        dialog.value.returnTo = element ?? dialog.value.returnTo;
    }

    // « Supprimer… » : la confirmation remplace la fenêtre.
    function requestHrDelete() {
        const current = dialog.value;

        if (current?.kind !== 'hr-entry' || current.saving) {
            return;
        }

        openDialog('hr-entry-delete');
        dialog.value.entry = current.entry;
        dialog.value.returnTo = current.returnTo;
    }

    /** Début d'un envoi ; null si la fenêtre a changé ou si un envoi est en cours. */
    function begin(kind) {
        const current = dialog.value;

        if (current?.kind !== kind || current.saving) {
            return null;
        }

        Object.assign(current, { saving: true, errors: {}, message: '' });

        return current;
    }

    function closeWithFailure(message) {
        closeDialog();
        failure(message);
        reload();
    }

    /** Enregistrement de la fenêtre : { personId, categoryId, start, end }. */
    async function submitHrEntry(values) {
        const current = begin('hr-entry');

        if (!current) {
            return;
        }

        const original = current.entry;

        try {
            const saved = original
                ? await updateHrEntry(props.hrEntriesUrl, original, values)
                : await createHrEntry(props.hrEntriesUrl, values);
            saveLocal(saved);
            closeDialog();
            success(`${describe(saved)} : ${original ? 'entrée modifiée' : 'entrée ajoutée'}, ${periodLabel(saved.start, saved.end)}.`);
        } catch (error) {
            if (dialog.value !== current) {
                return;
            }

            current.saving = false;

            if (error.kind === 'session') {
                window.location.assign(sessionExpiredUrl(props.loginUrl));
            } else if (error.kind === 'missing') {
                removeLocal(original.id);
                closeWithFailure(error.message);
            } else if (error.kind === 'conflict' && error.hrEntry) {
                // Saisie conservée, valeurs enregistrées à côté, version à jour.
                Object.assign(current, { entry: error.hrEntry, conflict: error.hrEntry, message: error.message });
                saveLocal(error.hrEntry);
                reload();
            } else if (error.kind === 'validation') {
                current.errors = error.errors;
                current.message = FIELDS.some((field) => error.errors[field]) ? '' : error.message;

                // Personne, catégorie ou entrée d'un autre utilisateur : listes à jour.
                if (error.errors.person_id || error.errors.hr_category_id || error.errors.start) {
                    reload();
                }
            } else {
                current.message = error.message;
            }
        }
    }

    async function confirmHrDelete() {
        const current = begin('hr-entry-delete');

        if (!current) {
            return;
        }

        const { entry } = current;

        try {
            await deleteHrEntry(props.hrEntriesUrl, entry);
            const label = describe(entry);
            removeLocal(entry.id);
            closeDialog();
            success(`${label} : entrée supprimée.`);
        } catch (error) {
            if (dialog.value !== current) {
                return;
            }

            current.saving = false;

            if (error.kind === 'session') {
                window.location.assign(sessionExpiredUrl(props.loginUrl));
            } else if (error.kind === 'missing') {
                removeLocal(entry.id);
                closeWithFailure(error.message);
            } else if (error.kind === 'conflict' && error.hrEntry) {
                saveLocal(error.hrEntry);
                closeWithFailure(error.message);
            } else {
                current.message = error.message;
            }
        }
    }

    const hrDeleteSummary = computed(() => {
        const current = dialog.value;

        return current?.kind === 'hr-entry-delete'
            ? `L'entrée ${describe(current.entry)}, ${periodLabel(current.entry.start, current.entry.end)}, sera supprimée.`
            : '';
    });

    const gestures = useHrEntryGestures({
        props,
        data,
        scroller,
        timeline,
        editable: hrEditable,
        items,
        categoryName,
        describe,
        openEntry: openHrEntry,
    });

    return {
        hrEditable,
        hrPalette,
        hrSaving: items.saving,
        hrSavingIds: items.savingIds,
        hrGestures: gestures,
        openHrCreate,
        openHrEntry,
        requestHrDelete,
        submitHrEntry,
        confirmHrDelete,
        hrDeleteSummary,
    };
}
