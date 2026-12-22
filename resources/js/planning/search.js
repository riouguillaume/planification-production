/*
 * Recherche dans les lignes d'OF (sous-lot C.4 ; LC7, QC35 à QC43, C-44).
 * Fonctions pures, sans Vue ni DOM, testées par Vitest.
 *
 * Normalisation propre à la recherche (QC37 modifiée) : minuscules, accents
 * retirés (décomposition NFD puis suppression des marques diacritiques),
 * ponctuation et espaces retirés : « OF12 » trouve « OF-12 » et « OF 12 ».
 * Elle est distincte de la comparaison d'unicité des numéros (G6), qui reste
 * côté serveur.
 *
 * Correspondance (QC35, QC36, QC43 révisées par 003-Q5) : la saisie est
 * découpée en mots sur les espaces, avant normalisation ; chaque mot doit
 * être CONTENU dans le numéro, la description ou le client, dans n'importe
 * quel ordre. Aucune autre donnée n'est examinée (délai compris).
 *
 * Volume (C-43, 0,2 s par caractère avec 80 OF) : les clés normalisées de
 * chaque OF sont calculées une fois et mémorisées par objet (WeakMap). Un OF
 * modifié est un nouvel objet : sa clé est recalculée.
 */

/** Aide de la recherche, en info-bulle du champ (LD14). */
export const SEARCH_HELP = 'Numéro, description ou client, sans tenir compte des majuscules, accents ni tirets.';

const DIACRITICS = /\p{M}/gu;
const NOT_SEARCHABLE = /[^\p{L}\p{N}]/gu;

/** Texte réduit à ses lettres et chiffres, en minuscules et sans accent. */
export function normalizeSearchText(text) {
    if (text === null || text === undefined) {
        return '';
    }

    return String(text)
        .normalize('NFD')
        .replace(DIACRITICS, '')
        .toLowerCase()
        .replace(NOT_SEARCHABLE, '');
}

/**
 * Mots recherchés, normalisés. Une saisie vide, faite seulement d'espaces
 * (ou seulement de ponctuation) ne donne aucun mot : aucune recherche.
 * @returns {string[]}
 */
export function searchTerms(query) {
    if (typeof query !== 'string') {
        return [];
    }

    return query
        .split(/\s+/u)
        .map(normalizeSearchText)
        .filter((term) => term !== '');
}

const keys = new WeakMap();

/** Clés normalisées d'un OF (numéro, description, client), mémorisées par objet. */
export function searchKey(order) {
    let key = keys.get(order);

    if (!key) {
        key = {
            number: normalizeSearchText(order.number),
            description: normalizeSearchText(order.description),
            customer: normalizeSearchText(order.customer),
        };
        keys.set(order, key);
    }

    return key;
}

/**
 * Vrai si chaque mot est contenu dans le numéro, la description ou le client.
 * Sans mot (aucune recherche), tout OF correspond.
 * @param {object} order
 * @param {string[]} terms  résultat de searchTerms()
 */
export function matchesSearch(order, terms) {
    if (!terms.length) {
        return true;
    }

    const key = searchKey(order);

    return terms.every(
        (term) => key.number.includes(term) || key.description.includes(term) || key.customer.includes(term),
    );
}
