// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest';

const client = vi.hoisted(() => ({
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
}));

vi.mock('axios', () => ({ default: { create: () => client } }));

const api = await import('../../resources/js/planning/api.js');

const BASE = 'http://localhost/planning/manufacturing-orders';
const order = { id: 12, number: 'OF-12', description: null, completed: false, version: 3, operations_count: 5 };

function reject(status, data = {}) {
    return Object.assign(new Error('HTTP'), { response: { status, data } });
}

async function caught(promise) {
    try {
        await promise;
    } catch (error) {
        return error;
    }

    throw new Error('La promesse aurait dû échouer.');
}

beforeEach(() => {
    for (const method of Object.values(client)) {
        method.mockReset();
    }
});

describe('api.js — URL et corps des actions (§ 3.3)', () => {
    it('crée un OF par POST sur data-orders-url', async () => {
        client.post.mockResolvedValue({ data: { manufacturing_order: { ...order, id: 99 } } });
        const created = await api.createOrder(BASE, { number: 'OF-99', description: '', customer: 'Client A', delivery_date: '2027-01-15' });
        expect(client.post).toHaveBeenCalledWith(BASE, { number: 'OF-99', description: '', customer: 'Client A', delivery_date: '2027-01-15' });
        expect(created.id).toBe(99);
    });

    it('modifie un OF par PUT avec sa version', async () => {
        client.put.mockResolvedValue({ data: { manufacturing_order: order } });
        await api.updateOrder(BASE, order, { number: 'OF-13', description: 'x', customer: '', delivery_date: '' });
        expect(client.put).toHaveBeenCalledWith(`${BASE}/12`, { number: 'OF-13', description: 'x', customer: '', delivery_date: '', version: 3 });
    });

    it('termine, rouvre et supprime avec la version', async () => {
        client.post.mockResolvedValue({ data: { manufacturing_order: order } });
        client.delete.mockResolvedValueOnce({ data: { manufacturing_order: order } });
        client.delete.mockResolvedValueOnce({ data: { deleted_operations: 5 } });

        await api.completeOrder(BASE, order);
        expect(client.post).toHaveBeenCalledWith(`${BASE}/12/completion`, { version: 3 });

        await api.reopenOrder(BASE, order);
        expect(client.delete).toHaveBeenCalledWith(`${BASE}/12/completion`, { data: { version: 3 } });

        expect(await api.deleteOrder(BASE, order)).toBe(5);
        expect(client.delete).toHaveBeenLastCalledWith(`${BASE}/12`, { data: { version: 3 } });
    });
});

describe('api.js — traduction des erreurs', () => {
    it('422 : validation avec la première erreur de chaque champ', async () => {
        client.post.mockRejectedValue(
            reject(422, {
                message: 'Le numéro est obligatoire.',
                errors: { number: ['Le numéro est obligatoire.', 'autre'], description: ['Trop long.'] },
            }),
        );
        const error = await caught(api.createOrder(BASE, { number: '', description: '' }));
        expect(error).toBeInstanceOf(api.ApiError);
        expect(error.kind).toBe('validation');
        expect(error.errors).toEqual({ number: 'Le numéro est obligatoire.', description: 'Trop long.' });
    });

    it("409 stale : conflit avec l'OF à jour", async () => {
        const current = { ...order, number: 'OF-13', version: 4 };
        client.put.mockRejectedValue(
            reject(409, { message: 'Modifié entre-temps.', code: 'stale', manufacturing_order: current }),
        );
        const error = await caught(api.updateOrder(BASE, order, { number: 'A', description: '' }));
        expect(error.kind).toBe('conflict');
        expect(error.code).toBe('stale');
        expect(error.message).toBe('Modifié entre-temps.');
        expect(error.manufacturingOrder).toEqual(current);
    });

    it('404 missing : OF supprimé entre-temps', async () => {
        client.post.mockRejectedValue(reject(404, { message: "Cet OF n'existe plus.", code: 'missing' }));
        const error = await caught(api.completeOrder(BASE, order));
        expect(error.kind).toBe('missing');
        expect(error.message).toBe("Cet OF n'existe plus.");
    });

    it('404 sans code : erreur générique', async () => {
        client.post.mockRejectedValue(reject(404, { message: 'Introuvable.' }));
        expect((await caught(api.completeOrder(BASE, order))).kind).toBe('client');
    });

    it('429 : limite atteinte, message du serveur', async () => {
        client.post.mockRejectedValue(reject(429, { message: 'Trop de tentatives.' }));
        const error = await caught(api.createOrder(BASE, { number: 'X', description: '' }));
        expect(error.kind).toBe('throttled');
        expect(error.message).toBe('Trop de tentatives.');
    });

    it('401 et 419 : session, 500 : serveur, sans réponse : réseau', async () => {
        client.delete.mockRejectedValueOnce(reject(419));
        expect((await caught(api.deleteOrder(BASE, order))).kind).toBe('session');
        client.delete.mockRejectedValueOnce(reject(401));
        expect((await caught(api.deleteOrder(BASE, order))).kind).toBe('session');
        client.delete.mockRejectedValueOnce(reject(500, { message: 'Trace interne' }));
        const server = await caught(api.deleteOrder(BASE, order));
        expect(server.kind).toBe('server');
        expect(server.message).not.toContain('Trace interne');
        client.get.mockRejectedValueOnce(new Error('Network Error'));
        expect((await caught(api.fetchWindow('/planning/window'))).kind).toBe('network');
    });
});

describe('api.js — ordre des lignes (sous-lot C.3)', () => {
    const positions = [
        { id: 13, position: 1024 },
        { id: 12, position: 2048 },
    ];

    it('déplace par PUT {id}/position avec ancre et placement', async () => {
        client.put.mockResolvedValue({ data: { manufacturing_orders: positions } });
        const result = await api.moveOrder(BASE, order, { anchorId: 13, placement: 'after' });
        expect(client.put).toHaveBeenCalledWith(`${BASE}/12/position`, { anchor_id: 13, placement: 'after' });
        expect(result).toEqual(positions);
    });

    it('rétablit le tri par POST sur data-order-reset-url', async () => {
        client.post.mockResolvedValue({ data: { manufacturing_orders: positions } });
        const result = await api.resetOrder('/planning/order/reset');
        expect(client.post).toHaveBeenCalledWith('/planning/order/reset', {});
        expect(result).toEqual(positions);
    });

    it('409 order_changed : erreur distincte du conflit de version', async () => {
        client.put.mockRejectedValue(reject(409, { message: 'La frise a changé : réessayez.', code: 'order_changed' }));
        const error = await caught(api.moveOrder(BASE, order, { anchorId: 99, placement: 'before' }));
        expect(error.kind).toBe('order_changed');
        expect(error.message).toBe('La frise a changé : réessayez.');
    });

    it('429 sur un déplacement : limite atteinte', async () => {
        client.put.mockRejectedValue(reject(429, { message: 'Trop de déplacements.' }));
        expect((await caught(api.moveOrder(BASE, order, { anchorId: 13, placement: 'before' }))).kind).toBe(
            'throttled',
        );
    });
});

describe('api.js — actions sur les opérations (lot D, § 3)', () => {
    const OPERATIONS = 'http://localhost/planning/operations';
    const operation = { id: 7, manufacturing_order_id: 12, operation_type_id: 2, start: 10, end: 12, version: 4 };

    it('crée une opération par POST sur data-operations-url', async () => {
        client.post.mockResolvedValue({ data: { operation: { ...operation, version: 1 } } });
        const created = await api.createOperation(OPERATIONS, { manufacturingOrderId: 12, operationTypeId: 2, start: 10 });
        expect(client.post).toHaveBeenCalledWith(OPERATIONS, { manufacturing_order_id: 12, operation_type_id: 2, start: 10 });
        expect(created.version).toBe(1);
    });

    it('modifie la période par PUT avec la version (LD8)', async () => {
        client.put.mockResolvedValue({ data: { operation: { ...operation, end: 14, version: 5 } } });
        const saved = await api.updateOperation(OPERATIONS, operation, { start: 10, end: 14 });
        expect(client.put).toHaveBeenCalledWith(`${OPERATIONS}/7`, { start: 10, end: 14, version: 4 });
        expect(saved.version).toBe(5);
    });

    it('envoie les affectations seulement si elles sont fournies (lot E, LE1)', async () => {
        client.put.mockResolvedValue({ data: { operation: { ...operation, people: [3], machines: [], version: 5 } } });
        await api.updateOperation(OPERATIONS, operation, { start: 10, end: 14, people: [3, 7], machines: [] });
        expect(client.put).toHaveBeenLastCalledWith(`${OPERATIONS}/7`, {
            start: 10,
            end: 14,
            version: 4,
            people: [3, 7],
            machines: [],
        });

        await api.updateOperation(OPERATIONS, operation, { start: 10, end: 14 });
        expect(client.put).toHaveBeenLastCalledWith(`${OPERATIONS}/7`, { start: 10, end: 14, version: 4 });
    });

    it('envoie le commentaire seulement s’il est fourni, même vide (LG1)', async () => {
        client.put.mockResolvedValue({ data: { operation: { ...operation, version: 5 } } });
        await api.updateOperation(OPERATIONS, operation, { start: 10, end: 14, comment: '4 personnes' });
        expect(client.put).toHaveBeenLastCalledWith(`${OPERATIONS}/7`, { start: 10, end: 14, version: 4, comment: '4 personnes' });

        await api.updateOperation(OPERATIONS, operation, { start: 10, end: 14, comment: '' });
        expect(client.put).toHaveBeenLastCalledWith(`${OPERATIONS}/7`, { start: 10, end: 14, version: 4, comment: '' });
    });

    it('supprime par DELETE avec la version', async () => {
        client.delete.mockResolvedValue({ data: { deleted: true } });
        expect(await api.deleteOperation(OPERATIONS, operation)).toBe(true);
        expect(client.delete).toHaveBeenCalledWith(`${OPERATIONS}/7`, { data: { version: 4 } });
    });

    it('traduit le refus pour modification concurrente avec l’opération à jour (409 stale)', async () => {
        const current = { ...operation, start: 20, end: 22, version: 6 };
        client.put.mockRejectedValue(
            reject(409, { message: 'Cette opération a été modifiée par un autre utilisateur.', code: 'stale', operation: current }),
        );
        const error = await caught(api.updateOperation(OPERATIONS, operation, { start: 10, end: 14 }));
        expect(error.kind).toBe('conflict');
        expect(error.code).toBe('stale');
        expect(error.operation).toEqual(current);
        expect(error.message).toBe('Cette opération a été modifiée par un autre utilisateur.');
    });

    it('traduit une opération disparue (404 missing) et une saisie refusée (422)', async () => {
        client.delete.mockRejectedValue(reject(404, { message: "Cette opération n'existe plus.", code: 'missing' }));
        const missing = await caught(api.deleteOperation(OPERATIONS, operation));
        expect(missing.kind).toBe('missing');
        expect(missing.message).toBe("Cette opération n'existe plus.");

        client.put.mockRejectedValue(reject(422, { message: 'x', errors: { end: ['La fin doit être après le début.'] } }));
        const invalid = await caught(api.updateOperation(OPERATIONS, operation, { start: 10, end: 9 }));
        expect(invalid.kind).toBe('validation');
        expect(invalid.errors).toEqual({ end: 'La fin doit être après le début.' });
    });
});

describe('api.js — entrées RH (section 21)', () => {
    const ENTRIES = '/planning/hr-entries';
    const entry = { id: 9, person_id: 3, hr_category_id: 1, start: 10, end: 12, version: 4 };

    it('crée, modifie sans la personne et supprime, avec la version', async () => {
        client.post.mockResolvedValue({ data: { hr_entry: entry } });
        expect(await api.createHrEntry(ENTRIES, { personId: 3, categoryId: 1, start: 10, end: 12 })).toEqual(entry);
        expect(client.post).toHaveBeenLastCalledWith(ENTRIES, { person_id: 3, hr_category_id: 1, start: 10, end: 12 });

        client.put.mockResolvedValue({ data: { hr_entry: entry } });
        await api.updateHrEntry(ENTRIES, entry, { personId: 3, categoryId: 2, start: 10, end: 14 });
        expect(client.put).toHaveBeenLastCalledWith(`${ENTRIES}/9`, { hr_category_id: 2, start: 10, end: 14, version: 4 });

        client.delete.mockResolvedValue({ data: { deleted: true } });
        await api.deleteHrEntry(ENTRIES, entry);
        expect(client.delete).toHaveBeenLastCalledWith(`${ENTRIES}/9`, { data: { version: 4 } });
    });

    it('409 stale : entrée à jour', async () => {
        client.put.mockRejectedValue(reject(409, { message: 'Modifiée.', code: 'stale', hr_entry: { ...entry, version: 5 } }));
        const error = await caught(api.updateHrEntry(ENTRIES, entry, { categoryId: 1, start: 10, end: 12 }));
        expect([error.kind, error.hrEntry.version]).toEqual(['conflict', 5]);
    });
});
