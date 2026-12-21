/*
 * Appels au serveur de la frise (conception du lot C, § 3.2 et § 3.3).
 * Même origine ; axios renvoie le cookie XSRF-TOKEN dans X-XSRF-TOKEN.
 * Les erreurs sont traduites en ApiError typée : le composant choisit la
 * réaction (message, redirection vers la connexion).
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
     * @param {'session'|'network'|'server'|'client'} kind
     */
    constructor(kind, message, status = null) {
        super(message);
        this.kind = kind;
        this.status = status;
    }
}

function toApiError(error) {
    const status = error?.response?.status ?? null;

    if (status === 401 || status === 419) {
        return new ApiError('session', 'Votre session a expiré.', status);
    }

    if (status === null) {
        return new ApiError('network', 'Le serveur ne répond pas. Vérifiez la connexion réseau puis réessayez.');
    }

    const serverMessage = typeof error.response.data?.message === 'string' ? error.response.data.message : '';

    if (status >= 500) {
        return new ApiError('server', 'Le serveur a rencontré une erreur. Réessayez dans un instant.', status);
    }

    return new ApiError('client', serverMessage || 'La demande a été refusée.', status);
}

/**
 * Lecture de la fenêtre : GET {url}?start=&completed=.
 * start absent : le serveur choisit la semaine courante (heure de Paris).
 */
export async function fetchWindow(url, { start = null, completed = false } = {}) {
    const params = { completed: completed ? 1 : 0 };

    if (start !== null) {
        params.start = start;
    }

    try {
        const response = await client.get(url, { params });

        return response.data;
    } catch (error) {
        throw toApiError(error);
    }
}

/** Adresse de la page de connexion avec le motif « session expirée ». */
export function sessionExpiredUrl(loginUrl) {
    const url = new URL(loginUrl, window.location.href);
    url.searchParams.set('session', 'expired');

    return url.toString();
}
