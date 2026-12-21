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

export async function deleteOrder(page, order) {
    return send(page, 'DELETE', `/planning/manufacturing-orders/${order.id}`, { version: order.version });
}

export async function createOperation(page, orderId, typeId, start) {
    return (await send(page, 'POST', '/planning/operations', { manufacturing_order_id: orderId, operation_type_id: typeId, start })).operation;
}

export async function updateOperation(page, operation, start, end) {
    return (await send(page, 'PUT', `/planning/operations/${operation.id}`, { start, end, version: operation.version })).operation;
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
