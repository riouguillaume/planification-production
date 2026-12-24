// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
    createOrder: vi.fn(),
    updateOrder: vi.fn(),
    completeOrder: vi.fn(),
    reopenOrder: vi.fn(),
    deleteOrder: vi.fn(),
    moveOrder: vi.fn(),
    resetOrder: vi.fn(),
    sessionExpiredUrl: (url) => `${url}?session=expired`,
}));

const api = await import('../../resources/js/planning/api.js');
const { default: PlanningApp } = await import('../../resources/js/planning/PlanningApp.vue');

HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

const WINDOW_URL = '/planning/window';
const REFRESH_URL = '/planning/window/refresh';
const MINUTE = 60_000;

const flush = async () => {
    await vi.advanceTimersByTimeAsync(0);
    await nextTick();
};

const advance = async (ms) => {
    await vi.advanceTimersByTimeAsync(ms);
    await nextTick();
};

function apiError(kind, message) {
    return Object.assign(new Error(message), { kind, errors: {}, code: null, manufacturingOrder: null });
}

function deferred() {
    let resolve;
    const promise = new Promise((done) => {
        resolve = done;
    });

    return { promise, resolve };
}

let app;
let root;

async function mount(props = {}) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: WINDOW_URL,
        refreshUrl: REFRESH_URL,
        ordersUrl: '/planning/manufacturing-orders',
        loginUrl: '/login',
        orderResetUrl: '/planning/order/reset',
        ...props,
    });
    app.mount(root);
    await flush();
}

const numbers = () => [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim().includes(text));
const passiveCalls = () => api.fetchWindow.mock.calls.filter(([url]) => url === REFRESH_URL);
const userCalls = () => api.fetchWindow.mock.calls.filter(([url]) => url === WINDOW_URL);
const row = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (el) => el.querySelector('.planning-row__number').textContent === number,
    );
const refreshStatus = () => root.querySelector('.planning-toolbar__refresh-error');

// Réponse du serveur à une heure donnée, avec un OF ajouté par un autre utilisateur.
function serverState({ generatedAt = fixture.generated_at, extra = [], start = null } = {}) {
    const state = structuredClone(fixture);
    state.generated_at = generatedAt;

    if (start !== null) {
        state.window = { ...state.window, start, end: start + 56 };
    }

    state.manufacturing_orders.push(...extra);

    return state;
}

const otherOrder = { id: 30, number: 'OF-30', description: 'Créé ailleurs', completed: false, position: 9000, version: 1, operations_count: 0 };

beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
    // Le faux serveur renvoie la fenêtre demandée.
    api.fetchWindow.mockImplementation((url, { start = null } = {}) => Promise.resolve(serverState({ start })));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    localStorage.clear();
    vi.useRealTimers();
});

describe('Actualisation automatique (C-28, C-23)', () => {
    it('toutes les 60 s, par la route passive, avec la fenêtre et le filtre courants', async () => {
        await mount();
        expect(userCalls()).toHaveLength(1);
        expect(root.querySelector('.planning-toolbar__refresh-time').textContent).toBe('Actualisé à 09:15');

        api.fetchWindow.mockImplementation(() =>
            Promise.resolve(serverState({ generatedAt: '2027-01-07T09:16:00+01:00', extra: [otherOrder] })),
        );
        await advance(MINUTE - 1);
        expect(passiveCalls()).toHaveLength(0);
        await advance(1);

        expect(passiveCalls()).toHaveLength(1);
        expect(passiveCalls()[0][1]).toEqual({ view: 'month', start: 19726, completed: false });
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10', 'OF-30']);
        expect(root.querySelector('.planning-toolbar__refresh-time').textContent).toBe('Actualisé à 09:16');
        // Pas d'indicateur de chargement pendant une actualisation automatique.
        expect(root.querySelector('.planning-frame--busy')).toBeNull();

        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(2);
    });

    it('conserve fenêtre de temps, filtre et recherche (C-29, C-50)', async () => {
        await mount();
        [...root.querySelectorAll('button')].find((b) => b.textContent.includes('Mois suivant')).click();
        await flush();
        const checkbox = root.querySelector('.planning-toolbar__filter input');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        const input = root.querySelector('.planning-search input');
        input.value = 'inox';
        input.dispatchEvent(new Event('input'));
        await flush();

        api.fetchWindow.mockImplementation((url, { start }) =>
            Promise.resolve(serverState({ start, extra: [{ ...otherOrder, description: 'Flasque inox', completed: true }] })),
        );
        await advance(MINUTE);

        expect(passiveCalls().at(-1)[1]).toEqual({ view: 'month', start: 19726 + 56, completed: true });
        expect(input.value).toBe('inox');
        expect(checkbox.checked).toBe(true);
        expect(numbers()).toEqual(['OF-30']);
    });

    it('conserve le tri personnel, y compris quand l’ordre partagé change ensuite (D-20)', async () => {
        await mount({ userId: '7' });
        const header = root.querySelector('.planning-scale__corner button');
        header.click();
        header.click();
        await nextTick();
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);

        // Un autre utilisateur déplace OF-10 en tête et crée un OF.
        const state = serverState({ extra: [{ ...otherOrder, number: 'OF-1' }] });
        state.manufacturing_orders.sort((a, b) => (b.number === 'OF-10') - (a.number === 'OF-10'));
        api.fetchWindow.mockResolvedValue(state);
        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(1);
        expect(numbers()).toEqual(['OF-1', 'OF-2', 'of-3', 'OF-10']);
        expect(header.dataset.direction).toBe('asc');
    });

    it('conserve le défilement du cadre et le focus', async () => {
        await mount();
        const scroller = root.querySelector('.planning-scroll');
        scroller.scrollTop = 120;
        scroller.scrollLeft = 300;
        const down = row('of-3').querySelector('[data-move="down"]');
        down.focus();

        await advance(MINUTE);

        expect(passiveCalls()).toHaveLength(1);
        expect(scroller.scrollTop).toBe(120);
        expect(scroller.scrollLeft).toBe(300);
        expect(document.activeElement).toBe(row('of-3').querySelector('[data-move="down"]'));
    });
});

describe('Report pendant une fenêtre ou un glisser (C-29, LC9)', () => {
    it('fenêtre ouverte : différée, puis appliquée à la fermeture, saisie intacte jusque-là', async () => {
        await mount();
        button(root, 'Nouvel OF').click();
        await flush();
        const field = root.querySelector('dialog input');
        field.value = 'OF-99';
        field.dispatchEvent(new Event('input'));

        await advance(3 * MINUTE);
        expect(passiveCalls()).toHaveLength(0);
        expect(root.querySelector('dialog input').value).toBe('OF-99');

        button(root.querySelector('dialog'), 'Annuler').click();
        await flush();
        expect(passiveCalls()).toHaveLength(1);

        // Puis cycle normal.
        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(2);
    });

    it('glisser en cours : différée, puis appliquée au relâchement (ici Échap)', async () => {
        await mount();
        const handle = row('OF-10').querySelector('.planning-row__handle');
        const down = new MouseEvent('pointerdown', { bubbles: true, cancelable: true, button: 0, clientY: 10 });
        Object.defineProperty(down, 'pointerId', { value: 1 });
        handle.dispatchEvent(down);
        await nextTick();
        expect(row('OF-10').classList.contains('is-dragging')).toBe(true);

        await advance(2 * MINUTE);
        expect(passiveCalls()).toHaveLength(0);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();
        expect(passiveCalls()).toHaveLength(1);
    });

    it('une actualisation partie avant un déplacement ne remet pas l’ancien ordre', async () => {
        await mount();
        const slow = deferred();
        api.fetchWindow.mockReturnValueOnce(slow.promise);
        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(1);

        api.moveOrder.mockResolvedValue([
            { id: 11, position: 1024 },
            { id: 10, position: 2048 },
            { id: 12, position: 3072 },
            { id: 13, position: 4096 },
        ]);
        row('OF-2').querySelector('[data-move="down"]').click();
        await flush();
        expect(numbers()).toEqual(['of-3', 'OF-2', 'OF-10']);

        slow.resolve(serverState());
        await flush();
        expect(numbers()).toEqual(['of-3', 'OF-2', 'OF-10']);
    });
});

describe('« Actualiser maintenant » (C-28)', () => {
    it('action de l’utilisateur : route habituelle, annonce, échéance repoussée', async () => {
        await mount();
        await advance(30_000);
        api.fetchWindow.mockImplementation(() =>
            Promise.resolve(serverState({ generatedAt: '2027-01-07T09:45:30+01:00' })),
        );
        button(root, 'Actualiser maintenant').click();
        await flush();

        expect(userCalls()).toHaveLength(2);
        expect(userCalls()[1][1]).toEqual({ view: 'month', start: 19726, completed: false });
        expect(root.querySelector('.planning-toolbar__refresh-time').textContent).toBe('Actualisé à 09:45');
        expect(root.querySelector('[aria-live="polite"]').textContent).toBe('Frise actualisée à 09:45.');

        await advance(30_000);
        expect(passiveCalls()).toHaveLength(0);
        await advance(30_000);
        expect(passiveCalls()).toHaveLength(1);
    });
});

describe('Échec et session (C-38, C-30)', () => {
    it('réseau ou serveur indisponible : message discret, affichage conservé, nouvelle tentative au cycle suivant', async () => {
        await mount();
        api.fetchWindow.mockRejectedValueOnce(apiError('network', 'Le serveur ne répond pas.'));
        await advance(MINUTE);

        expect(refreshStatus().getAttribute('role')).toBe('status');
        expect(refreshStatus().textContent).toContain('Actualisation automatique impossible');
        expect(root.querySelector('[role="alert"]')).toBeNull();
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);

        api.fetchWindow.mockRejectedValueOnce(apiError('server', 'Le serveur a rencontré une erreur.'));
        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(2);
        expect(refreshStatus().textContent).toContain('Actualisation automatique impossible');

        await advance(MINUTE);
        expect(passiveCalls()).toHaveLength(3);
        expect(refreshStatus().textContent.trim()).toBe('');
    });

    it('session expirée (401/419) : redirection vers la connexion avec session=expired', async () => {
        await mount();
        const assign = vi.fn();
        const original = window.location;
        Object.defineProperty(window, 'location', { configurable: true, value: { ...original, assign } });
        api.fetchWindow.mockRejectedValueOnce(apiError('session', 'Votre session a expiré.'));

        await advance(MINUTE);

        expect(assign).toHaveBeenCalledWith('/login?session=expired');
        Object.defineProperty(window, 'location', { configurable: true, value: original });
    });

    it('sans data-refresh-url : pas d’actualisation automatique', async () => {
        await mount({ refreshUrl: '' });
        await advance(5 * MINUTE);
        expect(api.fetchWindow).toHaveBeenCalledTimes(1);
        expect(button(root, 'Actualiser maintenant')).toBeDefined();
    });
});
