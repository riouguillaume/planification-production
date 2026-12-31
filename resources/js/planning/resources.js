/*
 * Tableau des ressources et double affectation (lot E ; spécification 002,
 * LE3, LE4 ; conception des lots D et E, § 4.2).
 *
 * - Regroupement des opérations par personne et par machine (listes
 *   d'identifiants `people` et `machines` de chaque opération).
 * - Une ligne par ressource, y compris sans opération (LE3), empilée comme
 *   une ligne d'OF (stacking.js : mêmes règles, même ordre).
 * - Double affectation (LE4) : deux opérations d'une même ressource qui
 *   partagent au moins une demi-journée. Fins exclusives : deux opérations
 *   contiguës (l'une finit quand l'autre commence) ne se chevauchent pas.
 *   Calcul sur les périodes réelles des opérations chargées (période
 *   affichée et filtre des OF terminés), pas sur leurs bornes tronquées.
 *
 * Module pur, sans Vue ni DOM (testé par Vitest).
 */
import { stackRow } from './stacking.js';

/** Libellé d'une personne : « Nom Prénom » (LE1). */
export function personLabel(person) {
    return `${person.last_name} ${person.first_name}`.trim();
}

/** Initiales d'une personne, prénom puis nom, comme dans le menu du compte (LI1). */
export function personInitials(person) {
    return [person.first_name, person.last_name]
        .map((part) => [...(part ?? '').trim()][0] ?? '')
        .join('')
        .toLocaleUpperCase('fr');
}

/**
 * Personnes affectées à une opération, dans l'ordre des listes du serveur
 * (`peopleById` conserve cet ordre). Un identifiant inconnu est ignoré.
 * @param {number[]|undefined} ids
 * @param {Map<number, object>} peopleById
 */
export function assignedPeople(ids, peopleById) {
    if (!ids?.length) {
        return [];
    }

    const wanted = new Set(ids);

    return ids.length === 1
        ? [peopleById.get(ids[0])].filter(Boolean)
        : [...peopleById.values()].filter((person) => wanted.has(person.id));
}

/** Personne inactive : son compte est désactivé ou super administrateur (ADR 0014). */
export function isInactive(person) {
    return person.active === false;
}

/** Libellé d'une machine : son nom (le descriptif est un complément). */
export function machineLabel(machine) {
    return machine.name;
}

/**
 * Regroupe les opérations par ressource : Map(identifiant → opérations).
 * @param {Array<object>} operations
 * @param {'people'|'machines'} key
 */
export function groupByResource(operations, key) {
    const groups = new Map();

    for (const operation of operations) {
        for (const id of operation[key] ?? []) {
            const list = groups.get(id);

            if (list) {
                list.push(operation);
            } else {
                groups.set(id, [operation]);
            }
        }
    }

    return groups;
}

/**
 * Entrées RH par personne (section 21, LK5), sous la forme attendue par
 * stackRow() : Map(identifiant de la personne → éléments). Identifiant négatif :
 * une entrée et une opération peuvent porter le même numéro.
 */
export function groupHrEntries(entries) {
    const groups = new Map();

    for (const entry of entries) {
        const item = { id: -entry.id, start: entry.start, end: entry.end, hrEntry: entry };
        const list = groups.get(entry.person_id);

        if (list) {
            list.push(item);
        } else {
            groups.set(entry.person_id, [item]);
        }
    }

    return groups;
}

/**
 * Identifiants des opérations qui en chevauchent au moins une autre de la
 * liste (balayage par début croissant).
 * @param {Array<{id:number,start:number,end:number}>} operations
 * @returns {Set<number>}
 */
export function overlappingIds(operations) {
    const result = new Set();

    if (operations.length < 2) {
        return result;
    }

    const sorted = [...operations].sort((a, b) => a.start - b.start || a.end - b.end || a.id - b.id);
    // Opérations encore en cours au début de l'opération examinée.
    let active = [];

    for (const operation of sorted) {
        active = active.filter((other) => other.end > operation.start);

        if (active.length) {
            result.add(operation.id);

            for (const other of active) {
                result.add(other.id);
            }
        }

        active.push(operation);
    }

    return result;
}

/**
 * Paires d'opérations qui se chevauchent, avec leur période commune (fenêtre
 * « Double affectation », LE4) : même règle que overlappingIds(), fins
 * exclusives. Triées par début, puis fin du chevauchement.
 * @param {Array<{id:number,start:number,end:number}>} operations
 * @returns {Array<{ operations: [object, object], start: number, end: number }>}
 */
export function overlapPairs(operations) {
    const sorted = [...operations].sort((a, b) => a.start - b.start || a.end - b.end || a.id - b.id);
    const pairs = [];

    sorted.forEach((first, index) => {
        for (const second of sorted.slice(index + 1)) {
            // Triées par début : aucune des suivantes ne chevauche.
            if (second.start >= first.end) {
                break;
            }

            pairs.push({ operations: [first, second], start: second.start, end: Math.min(first.end, second.end) });
        }
    });

    return pairs.sort((a, b) => a.start - b.start || a.end - b.end);
}

/**
 * Périodes en double affectation de chaque opération, réunies quand elles se
 * touchent (soulignement des barres, LE4).
 * @param {Array<{id:number,start:number,end:number}>} operations
 * @returns {Map<number, Array<{ start: number, end: number }>>}
 */
export function overlapPeriods(operations) {
    const result = new Map();

    // Paires triées par début : seule la dernière période peut être prolongée.
    for (const { operations: pair, start, end } of overlapPairs(operations)) {
        for (const { id } of pair) {
            const periods = result.get(id) ?? [];
            const last = periods.at(-1);

            if (last && start <= last.end) {
                last.end = Math.max(last.end, end);
            } else {
                periods.push({ start, end });
            }

            result.set(id, periods);
        }
    }

    return result;
}

/**
 * Lignes d'une section du tableau : une par ressource, dans l'ordre reçu
 * du serveur (nom puis prénom, ou nom de machine).
 *
 * @param {Array<object>} resources  personnes ou machines
 * @param {Map<number, Array<object>>} groups  résultat de groupByResource()
 * @param {(resource: object) => string} label
 * @param {Map<number, Array<object>>} hrGroups  résultat de groupHrEntries() ; empilées avec les
 *   opérations, sans effet sur la double affectation (LK5)
 * @returns {Array<{ resource, label, bars, trackCount, conflictIds: Set<number>, overlaps: Map }>}
 */
export function resourceRows(resources, groups, label, windowStart, windowEnd, hrGroups = new Map()) {
    return resources.map((resource) => {
        const operations = groups.get(resource.id) ?? [];

        return {
            resource,
            label: label(resource),
            ...stackRow([...operations, ...(hrGroups.get(resource.id) ?? [])], windowStart, windowEnd),
            conflictIds: overlappingIds(operations),
            overlaps: overlapPeriods(operations),
        };
    });
}

/**
 * Lignes des personnes à afficher : une personne inactive (ADR 0014) n'y
 * figure que si elle a une opération ou une entrée RH sur la période.
 */
export function visiblePeopleRows(rows) {
    return rows.filter((row) => !isInactive(row.resource) || row.bars.length > 0);
}

/**
 * Ressources qu'une autre opération chargée occupe pendant la période
 * donnée (fenêtre « Opération », LE4) : même règle que overlappingIds(),
 * appliquée à la période en cours de saisie. Période invalide : aucune.
 *
 * @param {Array<object>} operations
 * @param {'people'|'machines'} key
 * @param {{ id: number, start: number|null, end: number|null }} edited
 * @returns {Set<number>}
 */
export function busyResourceIds(operations, key, { id, start, end }) {
    const result = new Set();

    if (start === null || end === null || end <= start) {
        return result;
    }

    for (const operation of operations) {
        if (operation.id !== id && operation.start < end && operation.end > start) {
            for (const resourceId of operation[key] ?? []) {
                result.add(resourceId);
            }
        }
    }

    return result;
}

/** Débordement d'une barre hors de la période affichée, en toutes lettres (C-10). */
export function overflowLabel({ continuesBefore, continuesAfter }) {
    if (continuesBefore && continuesAfter) {
        return ' (déborde de la période affichée des deux côtés)';
    }

    if (continuesBefore) {
        return ' (commence avant la période affichée)';
    }

    return continuesAfter ? ' (se poursuit après la période affichée)' : '';
}

/** Texte accessible du repère (LE4) : « double affectation : Nom Prénom ». */
export function doubleAssignmentLabel(label) {
    return `double affectation : ${label}`;
}
