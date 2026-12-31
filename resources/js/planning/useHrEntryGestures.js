/*
 * Gestes sur les entrées RH (section 21, LK3) : adaptateur du moteur commun
 * (useTimelineGestures.js), donc mêmes gestes que les opérations. Une pastille
 * de catégorie se dépose sur la ligne d'une personne active ; une barre reste
 * sur la ligne de sa personne.
 */
import { createHrEntry, updateHrEntry } from './api.js';
import { isInactive } from './resources.js';
import { periodLabel } from './time.js';

/**
 * @param {object} options
 * @param {{ hrEntriesUrl: string }} options.props
 * @param {import('vue').Ref} options.data
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  zone du tableau des ressources
 * @param {ReturnType<import('./useTimelineGestures.js').useTimelineGestures>} options.timeline
 * @param {import('vue').Ref<boolean>} options.editable
 * @param {ReturnType<import('./useLocalItems.js').useLocalItems>} options.items
 * @param {(entry: object) => string} options.categoryName
 * @param {(entry: object) => string} options.describe
 * @param {(entry: object, element: HTMLElement) => void} options.openEntry  clic
 */
export function useHrEntryGestures({ props, data, scroller, timeline, editable, items, categoryName, describe, openEntry }) {
    return timeline.attach({
        editable,
        items,
        scroller,
        trackSelector: '.planning-resource-row__track',
        headerSelector: '.planning-resources__heading',
        // data-hr-person-id : lignes qui acceptent une entrée (ResourceRow).
        rowIdOf: (track) => Number(track.closest('[data-hr-person-id]')?.dataset.hrPersonId) || null,
        // Positif : le tableau des ressources donne aux entrées l'opposé de leur
        // identifiant (groupHrEntries), qui ne doit pas rejoindre celui d'une opération.
        firstTemporaryId: Number.MAX_SAFE_INTEGER,
        dropHint: "déposer sur la ligne d'une personne",
        notDropped: "la pastille n'a pas été déposée sur la ligne d'une personne active.",
        nameOf: categoryName,
        open: (entry, person, element) => openEntry(entry, element),
        update: (entry, { start, end }) =>
            updateHrEntry(props.hrEntriesUrl, entry, { categoryId: entry.hr_category_id, start, end }),
        updated: (entry) => `${describe(entry)} : ${periodLabel(entry.start, entry.end)}.`,
        currentOf: (error) => error.hrEntry,
        // Personne, catégorie ou entrée d'un autre utilisateur : listes à relire.
        isOutdated: ({ errors = {} }) => Boolean(errors.person_id || errors.hr_category_id || errors.start),
        findRow: (id) => (data.value?.people ?? []).find((person) => person.id === id && !isInactive(person)) ?? null,
        draft: (category, person) => ({ person_id: person.id, hr_category_id: category.id }),
        create: (category, person, { start, end }) =>
            createHrEntry(props.hrEntriesUrl, { personId: person.id, categoryId: category.id, start, end }),
        created: (entry) => `${describe(entry)} : entrée ajoutée, ${periodLabel(entry.start, entry.end)}.`,
        createRefused: () => false,
    });
}
