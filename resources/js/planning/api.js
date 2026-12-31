/*
 * Appels au serveur de la frise (conception du lot C, § 3.2 et § 3.3).
 * Même origine ; axios renvoie le cookie XSRF-TOKEN dans X-XSRF-TOKEN.
 * Les erreurs sont traduites en ApiError typée : le composant choisit la
 * réaction (message, redirection vers la connexion, saisie conservée).
 */
import axios from 'axios';

const client = axios.create({
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    timeout: 30_000,
});

export class ApiError extends Error {
    /**
     * @param {'session'|'network'|'server'|'client'|'validation'|'conflict'|'order_changed'|'import_changed'|'missing'|'throttled'} kind
     * @param {string} message
     * @param {number|null} status
     * @param {object} details  errors (422), code, manufacturingOrder, operation ou hrEntry (409, 404)
     */
    constructor(
        kind,
        message,
        status = null,
        { errors = {}, code = null, manufacturingOrder = null, operation = null, hrEntry = null, preview = null } = {},
    ) {
        super(message);
        this.kind = kind;
        this.status = status;
        this.errors = errors;
        this.code = code;
        this.manufacturingOrder = manufacturingOrder;
        // Opération à jour renvoyée avec un refus pour modification concurrente (LD8).
        this.operation = operation;
        // De même pour une entrée RH (section 21).
        this.hrEntry = hrEntry;
        // Nouvel aperçu, quand un import confirmé n'est plus à jour (003, R14).
        this.preview = preview;
    }
}

/** Première erreur de chaque champ (format Laravel { champ: [messages] }). */
function firstErrors(errors) {
    const result = {};

    if (errors && typeof errors === 'object') {
        for (const [field, messages] of Object.entries(errors)) {
            const first = Array.isArray(messages) ? messages[0] : messages;

            if (typeof first === 'string') {
                result[field] = first;
            }
        }
    }

    return result;
}

export function toApiError(error) {
    const status = error?.response?.status ?? null;

    if (status === 401 || status === 419) {
        return new ApiError('session', 'Votre session a expiré.', status);
    }

    if (status === null) {
        return new ApiError('network', 'Le serveur ne répond pas. Vérifiez la connexion réseau puis réessayez.');
    }

    const body = error.response.data ?? {};
    const serverMessage = typeof body.message === 'string' ? body.message : '';
    const code = typeof body.code === 'string' ? body.code : null;

    if (status >= 500) {
        return new ApiError('server', 'Le serveur a rencontré une erreur. Réessayez dans un instant.', status);
    }

    if (status === 413) {
        // Envoi supérieur à la limite de PHP : refusé avant l'application.
        return new ApiError('client', 'Le fichier est trop volumineux.', status);
    }

    if (status === 422) {
        return new ApiError('validation', serverMessage || 'La saisie est invalide.', status, {
            errors: firstErrors(body.errors),
        });
    }

    if (status === 409 && code === 'order_changed') {
        // Ancre d'un déplacement disparue entre-temps (§ 2.3) : rechargement.
        return new ApiError('order_changed', serverMessage || 'La frise a changé : réessayez.', status, { code });
    }

    if (status === 409 && code === 'import_changed') {
        return new ApiError('import_changed', serverMessage, status, { code, preview: body.preview });
    }

    if (status === 409) {
        return new ApiError(
            'conflict',
            serverMessage || 'Cet OF a été modifié entre-temps par un autre utilisateur.',
            status,
            { code, manufacturingOrder: body.manufacturing_order ?? null, operation: body.operation ?? null, hrEntry: body.hr_entry ?? null },
        );
    }

    if (status === 404 && code === 'missing') {
        return new ApiError('missing', serverMessage || "Cet OF n'existe plus.", status, { code });
    }

    if (status === 429) {
        return new ApiError(
            'throttled',
            serverMessage || 'Trop de demandes en peu de temps. Patientez un instant puis réessayez.',
            status,
        );
    }

    return new ApiError('client', serverMessage || 'La demande a été refusée.', status, { code });
}

async function send(request) {
    try {
        const response = await request();

        return response.data;
    } catch (error) {
        throw toApiError(error);
    }
}

/**
 * Lecture de la fenêtre : GET {url}?view=&start=&completed=.
 * Le serveur renvoie la période de la vue (day, week, month) qui contient la
 * demi-journée `start` ; start absent : le jour courant (heure de Paris).
 */
export function fetchWindow(url, { view, start = null, completed = false } = {}) {
    const params = { view, completed: completed ? 1 : 0 };

    if (start !== null) {
        params.start = start;
    }

    return send(() => client.get(url, { params }));
}

/*
 * URL des actions sur les OF (§ 3.3), construites à partir de data-orders-url
 * (route planning.orders.store). Seul endroit à ajuster si le serveur change.
 */
export const orderUrl = (ordersUrl, id) => `${ordersUrl}/${encodeURIComponent(id)}`;
export const completionUrl = (ordersUrl, id) => `${orderUrl(ordersUrl, id)}/completion`;

/**
 * Aperçu d'un import Altior (spécification 003, I6) : rien n'est enregistré.
 * Renvoie { fingerprint, created, updated, unchanged, ignored: [{ line, number, reason }] }.
 */
export function previewImport(url, file) {
    const form = new FormData();
    form.append('file', file);

    return send(() => client.post(url, form));
}

/**
 * Import confirmé (003, R14, R15) : même fichier et empreinte de l'aperçu.
 * Renvoie les nombres { created, updated, unchanged, ignored }.
 */
export function importOrders(url, file, fingerprint) {
    const form = new FormData();
    form.append('file', file);
    form.append('fingerprint', fingerprint);

    return send(() => client.post(url, form));
}

/** Création : 201 { manufacturing_order } (placé en fin de liste par le serveur). */
export async function createOrder(ordersUrl, { number, description, customer, delivery_date }) {
    const data = await send(() => client.post(ordersUrl, { number, description, customer, delivery_date }));

    return data.manufacturing_order;
}

/** Modification du numéro, de la description, du client et du délai. */
export async function updateOrder(ordersUrl, order, { number, description, customer, delivery_date }) {
    const data = await send(() =>
        client.put(orderUrl(ordersUrl, order.id), {
            number,
            description,
            customer,
            delivery_date,
            version: order.version,
        }),
    );

    return data.manufacturing_order;
}

/** Passage à terminé, sans confirmation (QC18). */
export async function completeOrder(ordersUrl, order) {
    const data = await send(() => client.post(completionUrl(ordersUrl, order.id), { version: order.version }));

    return data.manufacturing_order;
}

/** Réouverture d'un OF terminé. */
export async function reopenOrder(ordersUrl, order) {
    const data = await send(() =>
        client.delete(completionUrl(ordersUrl, order.id), { data: { version: order.version } }),
    );

    return data.manufacturing_order;
}

/** Suppression de l'OF et de ses opérations : renvoie le nombre d'opérations supprimées. */
export async function deleteOrder(ordersUrl, order) {
    const data = await send(() => client.delete(orderUrl(ordersUrl, order.id), { data: { version: order.version } }));

    return data.deleted_operations ?? 0;
}

export const positionUrl = (ordersUrl, id) => `${orderUrl(ordersUrl, id)}/position`;

/**
 * Déplacement d'une ligne avant ou après une ligne ancre (§ 2.3, C-21, C-22).
 * Renvoie l'ordre complet à jour : [{ id, position }, …].
 */
export async function moveOrder(ordersUrl, order, { anchorId, placement }) {
    const data = await send(() => client.put(positionUrl(ordersUrl, order.id), { anchor_id: anchorId, placement }));

    return data.manufacturing_orders ?? [];
}

/**
 * Rétablissement du tri par numéro pour tous les OF (C-24) : POST sur
 * data-order-reset-url. Renvoie l'ordre complet à jour.
 */
export async function resetOrder(resetUrl) {
    const data = await send(() => client.post(resetUrl, {}));

    return data.manufacturing_orders ?? [];
}

/*
 * Actions sur les opérations (lot D ; conception des lots D et E, § 3),
 * construites à partir de data-operations-url (route
 * planning.operations.store). Opération : { id, manufacturing_order_id,
 * operation_type_id, start, end, version, people, machines }.
 */
export const operationUrl = (operationsUrl, id) => `${operationsUrl}/${encodeURIComponent(id)}`;

/** Création d'une opération d'une demi-journée (LD2, LD7) : 201 { operation }, fin = début + 1. */
export async function createOperation(operationsUrl, { manufacturingOrderId, operationTypeId, start }) {
    const data = await send(() =>
        client.post(operationsUrl, {
            manufacturing_order_id: manufacturingOrderId,
            operation_type_id: operationTypeId,
            start,
        }),
    );

    return data.operation;
}

/**
 * Nouvelle période d'une opération (LD3 à LD5), avec sa version (LD8).
 * Lot E (LE1) : `people` et `machines`, listes d'identifiants, envoyées
 * seulement si elles sont fournies (absentes : affectations inchangées ;
 * liste vide : toutes retirées). De même pour `comment` (LG1) : absent,
 * inchangé ; vide, retiré.
 */
export async function updateOperation(operationsUrl, operation, { start, end, people, machines, comment }) {
    const body = { start, end, version: operation.version };

    if (Array.isArray(people)) {
        body.people = people;
    }

    if (Array.isArray(machines)) {
        body.machines = machines;
    }

    if (typeof comment === 'string') {
        body.comment = comment;
    }

    const data = await send(() => client.put(operationUrl(operationsUrl, operation.id), body));

    return data.operation;
}

/** Suppression d'une opération (LD6), avec sa version (LD8). */
export async function deleteOperation(operationsUrl, operation) {
    await send(() => client.delete(operationUrl(operationsUrl, operation.id), { data: { version: operation.version } }));

    return true;
}

/** Adresse de la page de connexion avec le motif « session expirée ». */
export function sessionExpiredUrl(loginUrl) {
    const url = new URL(loginUrl, window.location.href);
    url.searchParams.set('session', 'expired');

    return url.toString();
}

/*
 * Entrées RH (section 21), construites à partir de data-hr-entries-url (route
 * planning.hr-entries.store). Entrée : { id, person_id, hr_category_id, start,
 * end, version }.
 */
export const hrEntryUrl = (hrEntriesUrl, id) => `${hrEntriesUrl}/${encodeURIComponent(id)}`;

export async function createHrEntry(hrEntriesUrl, { personId, categoryId, start, end }) {
    const data = await send(() =>
        client.post(hrEntriesUrl, { person_id: personId, hr_category_id: categoryId, start, end }),
    );

    return data.hr_entry;
}

/** La personne d'une entrée ne change pas (LK3). */
export async function updateHrEntry(hrEntriesUrl, entry, { categoryId, start, end }) {
    const data = await send(() =>
        client.put(hrEntryUrl(hrEntriesUrl, entry.id), { hr_category_id: categoryId, start, end, version: entry.version }),
    );

    return data.hr_entry;
}

export function deleteHrEntry(hrEntriesUrl, entry) {
    return send(() => client.delete(hrEntryUrl(hrEntriesUrl, entry.id), { data: { version: entry.version } }));
}
