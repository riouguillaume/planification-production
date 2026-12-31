/*
 * Appels JSON authentifiés pour préparer les données d'un test (session du
 * compte de test, jeton CSRF lu dans le cookie XSRF-TOKEN, comme axios).
 */
export async function csrfHeaders(page) {
    const cookies = await page.context().cookies();
    const token = cookies.find((cookie) => cookie.name === 'XSRF-TOKEN');

    return {
        Accept: 'application/json',
        'X-XSRF-TOKEN': token ? decodeURIComponent(token.value) : '',
    };
}

async function send(page, method, url, data) {
    const response = await page.request.fetch(url, { method, data, headers: await csrfHeaders(page) });

    if (!response.ok()) {
        throw new Error(`${method} ${url} : ${response.status()} ${await response.text()}`);
    }

    return response.json();
}

export const uniqueNumber = (prefix = 'E2E') => `${prefix}-${Date.now().toString(36)}-${Math.floor(Math.random() * 1e4)}`;

export async function readWindow(page) {
    return send(page, 'GET', '/planning/window');
}

export async function createOrder(page, number = uniqueNumber(), description = '') {
    return (await send(page, 'POST', '/planning/manufacturing-orders', { number, description })).manufacturing_order;
}

export async function updateOrder(page, order, changes) {
    const { number, description, version } = order;

    return (
        await send(page, 'PUT', `/planning/manufacturing-orders/${order.id}`, { number, description, version, ...changes })
    ).manufacturing_order;
}

/** Passage à terminé ; renvoie l'OF à jour. */
export async function completeOrder(page, order) {
    return (await send(page, 'POST', `/planning/manufacturing-orders/${order.id}/completion`, { version: order.version })).manufacturing_order;
}

export async function deleteOrder(page, order) {
    return send(page, 'DELETE', `/planning/manufacturing-orders/${order.id}`, { version: order.version });
}

export async function createOperation(page, orderId, typeId, start) {
    return (await send(page, 'POST', '/planning/operations', { manufacturing_order_id: orderId, operation_type_id: typeId, start })).operation;
}

/** Période et, au lot E, affectations facultatives : { people: [ids], machines: [ids] }. */
export async function updateOperation(page, operation, start, end, assignments = {}) {
    return (
        await send(page, 'PUT', `/planning/operations/${operation.id}`, {
            start,
            end,
            version: operation.version,
            ...assignments,
        })
    ).operation;
}

export async function deleteOperation(page, operation) {
    return send(page, 'DELETE', `/planning/operations/${operation.id}`, { version: operation.version });
}

/** Opérations d'un OF dans la fenêtre par défaut, triées par début. */
export async function operationsOf(page, orderId) {
    const win = await readWindow(page);

    return win.operations
        .filter((operation) => operation.manufacturing_order_id === orderId)
        .sort((a, b) => a.start - b.start);
}

/*
 * Personnes et machines (lot E) : créées et supprimées par les formulaires
 * du paramétrage (routes settings.*, réponses par redirection). Le refus
 * d'une saisie renvoie aussi une page : la création est donc vérifiée en
 * relisant la fenêtre de la frise, qui liste toutes les ressources.
 * Écritures limitées à 60 par minute (limiteur « settings-writes ») :
 * chaque test n'en crée que quelques-unes.
 */
async function submitForm(page, method, url, form = undefined) {
    const headers = { ...(await csrfHeaders(page)), Accept: 'text/html' };
    // Réponse attendue : redirection vers la liste, non suivie (une
    // redirection suivie garderait la méthode DELETE).
    const response = await page.request.fetch(url, { method, form, headers, maxRedirects: 0 });

    if (response.status() !== 302 && !response.ok()) {
        throw new Error(`${method} ${url} : ${response.status()}`);
    }
}

// Un refus (ressource encore affectée) répond lui aussi par une redirection.
async function assertDeleted(page, key, resource) {
    if ((await readWindow(page))[key].some((item) => item.id === resource.id)) {
        throw new Error(`Suppression refusée : ${key} n° ${resource.id}.`);
    }
}

export async function createPerson(page, lastName, firstName) {
    await submitForm(page, 'POST', '/settings/people', { last_name: lastName, first_name: firstName });
    const person = (await readWindow(page)).people.find(
        (item) => item.last_name === lastName && item.first_name === firstName,
    );

    if (!person) {
        throw new Error(`Personne ${lastName} ${firstName} non créée.`);
    }

    return person;
}

export async function deletePerson(page, person) {
    await submitForm(page, 'DELETE', `/settings/people/${person.id}`);
    await assertDeleted(page, 'people', person);
}

export async function createMachine(page, name, description = '') {
    await submitForm(page, 'POST', '/settings/machines', { name, description });
    const machine = (await readWindow(page)).machines.find((item) => item.name === name);

    if (!machine) {
        throw new Error(`Machine ${name} non créée.`);
    }

    return machine;
}

export async function deleteMachine(page, machine) {
    await submitForm(page, 'DELETE', `/settings/machines/${machine.id}`);
    await assertDeleted(page, 'machines', machine);
}

/** Catégorie RH (section 21), par le formulaire du paramétrage. */
export async function createHrCategory(page, name, color = '#009E73') {
    await submitForm(page, 'POST', '/settings/hr-categories', { name, color });
    const category = (await readWindow(page)).hr_categories.find((item) => item.name === name);

    if (!category) {
        throw new Error(`Catégorie RH ${name} non créée.`);
    }

    return category;
}

/** À appeler une fois ses entrées supprimées : sinon, elle est archivée. */
export async function deleteHrCategory(page, category) {
    await submitForm(page, 'DELETE', `/settings/hr-categories/${category.id}`);
    await assertDeleted(page, 'hr_categories', category);
}

export async function deleteHrEntriesOf(page, person) {
    for (const entry of (await readWindow(page)).hr_entries.filter((item) => item.person_id === person.id)) {
        await send(page, 'DELETE', `/planning/hr-entries/${entry.id}`, { version: entry.version });
    }
}
