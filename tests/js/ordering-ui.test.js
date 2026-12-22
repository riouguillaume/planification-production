// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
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

const ORDERS_URL = '/planning/manufacturing-orders';
const RESET_URL = '/planning/order/reset';
const ROW_HEIGHT = 50;

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

function apiError(kind, message, details = {}) {
    return Object.assign(new Error(message), { kind, errors: {}, code: null, manufacturingOrder: null }, details);
}

let app;
let root;

async function mount(props = {}) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window',
        ordersUrl: ORDERS_URL,
        loginUrl: '/login',
        orderResetUrl: RESET_URL,
        ...props,
    });
    app.mount(root);
    await flush();
}

const numbers = () => [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
const row = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (el) => el.querySelector('.planning-row__number').textContent === number,
    );
const moveButton = (number, direction) => row(number).querySelector(`[data-move="${direction}"]`);
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const announcement = () => root.querySelector('[aria-live="polite"]').textContent;

// Ordre complet renvoyé par le serveur, à partir d'une liste d'identifiants.
const positions = (ids) => ids.map((id, index) => ({ id, position: (index + 1) * 1024 }));

function deferred() {
    let resolve;
    const promise = new Promise((done) => {
        resolve = done;
    });

    return { promise, resolve };
}

/* Glisser : jsdom ne calcule pas de mise en page ; chaque ligne mesure 50 px. */
function pointer(type, target, { clientY = 0, pointerId = 1, button: mouseButton = 0 } = {}) {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientY, button: mouseButton });
    Object.defineProperty(event, 'pointerId', { value: pointerId });
    target.dispatchEvent(event);

    return event;
}

function layoutRows() {
    [...root.querySelectorAll('.planning-row')].forEach((element, index) => {
        element.getBoundingClientRect = () => ({
            top: index * ROW_HEIGHT,
            bottom: (index + 1) * ROW_HEIGHT,
            height: ROW_HEIGHT,
            left: 0,
            right: 1000,
            width: 1000,
        });
    });
}

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockResolvedValue(structuredClone(fixture));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    vi.restoreAllMocks();
    localStorage.clear();
});

describe('Monter et descendre (C-22, QC21)', () => {
    it('boutons libellés, désactivés aux extrémités des lignes affichées', async () => {
        await mount();
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(moveButton('OF-2', 'up').disabled).toBe(true);
        expect(moveButton('OF-2', 'down').disabled).toBe(false);
        expect(moveButton('OF-10', 'down').disabled).toBe(true);
        expect(moveButton('OF-10', 'up').disabled).toBe(false);
        expect(moveButton('of-3', 'up').getAttribute('aria-label')).toBe("Monter l'OF of-3");
        expect(moveButton('of-3', 'down').getAttribute('aria-label')).toBe("Descendre l'OF of-3");
        expect(moveButton('OF-2', 'down').tagName).toBe('BUTTON');
    });

    it('descendre : ancre = ligne affichée suivante, ordre renvoyé appliqué, annonce, focus conservé', async () => {
        await mount();
        api.moveOrder.mockResolvedValue(positions([11, 10, 12, 13]));
        const down = moveButton('OF-2', 'down');
        down.focus();
        down.click();
        await flush();

        expect(api.moveOrder).toHaveBeenCalledTimes(1);
        expect(api.moveOrder.mock.calls[0][0]).toBe(ORDERS_URL);
        expect(api.moveOrder.mock.calls[0][1].id).toBe(10);
        expect(api.moveOrder.mock.calls[0][2]).toEqual({ anchorId: 11, placement: 'after' });
        expect(numbers()).toEqual(['of-3', 'OF-2', 'OF-10']);
        expect(announcement()).toBe('OF OF-2 déplacé en position 2.');
        expect(document.activeElement).toBe(moveButton('OF-2', 'down'));
        // Pas de rechargement : l'ordre renvoyé suffit.
        expect(api.fetchWindow).toHaveBeenCalledTimes(1);
    });

    it('les OF terminés masqués sont ignorés ; en dernière position, le focus passe sur « monter »', async () => {
        await mount();
        // of-3 (11) descend après OF-10 (13), l'OF terminé masqué OF-4 (12) est ignoré.
        api.moveOrder.mockResolvedValue(positions([10, 12, 13, 11]));
        const down = moveButton('of-3', 'down');
        down.focus();
        down.click();
        await flush();

        expect(api.moveOrder.mock.calls[0][2]).toEqual({ anchorId: 13, placement: 'after' });
        expect(numbers()).toEqual(['OF-2', 'OF-10', 'of-3']);
        expect(moveButton('of-3', 'down').disabled).toBe(true);
        expect(document.activeElement).toBe(moveButton('of-3', 'up'));
        expect(announcement()).toBe('OF of-3 déplacé en position 3.');
    });

    it('monter : ancre = ligne affichée précédente, placement before', async () => {
        await mount();
        api.moveOrder.mockResolvedValue(positions([10, 13, 11, 12]));
        moveButton('OF-10', 'up').click();
        await flush();
        expect(api.moveOrder.mock.calls[0][2]).toEqual({ anchorId: 11, placement: 'before' });
        expect(numbers()).toEqual(['OF-2', 'OF-10', 'of-3']);
    });

    it('une seule requête à la fois : boutons aria-disabled pendant la requête, focus gardé', async () => {
        await mount();
        const pending = deferred();
        api.moveOrder.mockReturnValue(pending.promise);
        const down = moveButton('OF-2', 'down');
        down.focus();
        down.click();
        await flush();

        expect(moveButton('of-3', 'up').getAttribute('aria-disabled')).toBe('true');
        expect(document.activeElement).toBe(down);
        moveButton('of-3', 'up').click();
        down.click();
        await flush();
        expect(api.moveOrder).toHaveBeenCalledTimes(1);

        pending.resolve(positions([11, 10, 12, 13]));
        await flush();
        expect(moveButton('of-3', 'down').getAttribute('aria-disabled')).toBeNull();
    });

    it('409 order_changed : message et rechargement de la frise', async () => {
        await mount();
        api.moveOrder.mockRejectedValue(apiError('order_changed', 'La frise a changé : réessayez.'));
        moveButton('OF-2', 'down').click();
        await flush();

        expect(root.querySelector('[role="alert"]').textContent).toContain('La frise a changé : réessayez.');
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('404 missing : ligne retirée, message, rechargement', async () => {
        await mount();
        api.moveOrder.mockRejectedValue(apiError('missing', "Cet OF n'existe plus."));
        api.fetchWindow.mockReturnValueOnce(new Promise(() => {}));
        moveButton('OF-2', 'down').click();
        await flush();

        expect(numbers()).toEqual(['of-3', 'OF-10']);
        expect(root.querySelector('[role="alert"]').textContent).toContain("Cet OF n'existe plus.");
    });

    it('429 : message, ordre inchangé, rien de rechargé (C-33)', async () => {
        await mount();
        api.moveOrder.mockRejectedValue(apiError('throttled', 'Trop de déplacements.'));
        moveButton('OF-2', 'down').click();
        await flush();

        expect(root.querySelector('[role="alert"]').textContent).toContain('Trop de déplacements.');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(api.fetchWindow).toHaveBeenCalledTimes(1);
    });

    it('session expirée : redirection vers la connexion', async () => {
        await mount();
        const assign = vi.fn();
        const original = window.location;
        Object.defineProperty(window, 'location', { configurable: true, value: { ...original, assign } });
        api.moveOrder.mockRejectedValue(apiError('session', 'Votre session a expiré.'));
        moveButton('OF-2', 'down').click();
        await flush();
        expect(assign).toHaveBeenCalledWith('/login?session=expired');
        Object.defineProperty(window, 'location', { configurable: true, value: original });
    });

    it('un OF inconnu dans la réponse (créé ailleurs) déclenche un rechargement', async () => {
        await mount();
        api.moveOrder.mockResolvedValue(positions([11, 10, 12, 13, 99]));
        moveButton('OF-2', 'down').click();
        await flush();
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });
});

describe('Glisser une ligne (C-21)', () => {
    it('retour visuel, puis dépôt avant la ligne survolée (moitié haute)', async () => {
        await mount();
        layoutRows();
        api.moveOrder.mockResolvedValue(positions([13, 10, 11, 12]));
        const handle = row('OF-10').querySelector('.planning-row__handle');

        pointer('pointerdown', handle, { clientY: 125 });
        await nextTick();
        expect(root.querySelector('.planning').classList.contains('is-dragging-row')).toBe(true);
        expect(row('OF-10').classList.contains('is-dragging')).toBe(true);

        pointer('pointermove', handle, { clientY: 10 });
        await nextTick();
        expect(row('OF-2').classList.contains('is-drop-before')).toBe(true);

        pointer('pointerup', handle, { clientY: 10 });
        await flush();

        expect(api.moveOrder.mock.calls[0][1].id).toBe(13);
        expect(api.moveOrder.mock.calls[0][2]).toEqual({ anchorId: 10, placement: 'before' });
        expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);
        expect(announcement()).toBe('OF OF-10 déplacé en position 1.');
        expect(root.querySelector('.is-dragging, .is-drop-before, .is-drop-after')).toBeNull();
    });

    it('dépôt après la ligne survolée (moitié basse) et sous la dernière ligne', async () => {
        await mount();
        layoutRows();
        api.moveOrder.mockResolvedValue(positions([11, 12, 13, 10]));
        const handle = row('OF-2').querySelector('.planning-row__handle');

        pointer('pointerdown', handle, { clientY: 25 });
        pointer('pointermove', handle, { clientY: 80 });
        await nextTick();
        expect(row('of-3').classList.contains('is-drop-after')).toBe(true);

        pointer('pointermove', handle, { clientY: 400 });
        await nextTick();
        expect(row('OF-10').classList.contains('is-drop-after')).toBe(true);

        pointer('pointerup', handle, { clientY: 400 });
        await flush();
        expect(api.moveOrder.mock.calls[0][2]).toEqual({ anchorId: 13, placement: 'after' });
    });

    it('dépôt sans effet (sur elle-même ou contre sa place) : aucun trait, aucune requête', async () => {
        await mount();
        layoutRows();
        const handle = row('of-3').querySelector('.planning-row__handle');

        pointer('pointerdown', handle, { clientY: 75 });
        pointer('pointermove', handle, { clientY: 30 });
        await nextTick();
        expect(root.querySelector('.is-drop-before, .is-drop-after')).toBeNull();
        pointer('pointerup', handle, { clientY: 30 });
        await flush();
        expect(api.moveOrder).not.toHaveBeenCalled();
    });

    it('Échap annule le glisser', async () => {
        await mount();
        layoutRows();
        const handle = row('OF-10').querySelector('.planning-row__handle');

        pointer('pointerdown', handle, { clientY: 125 });
        pointer('pointermove', handle, { clientY: 10 });
        await nextTick();
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();

        expect(root.querySelector('.is-dragging, .is-drop-before')).toBeNull();
        expect(announcement()).toBe('Déplacement annulé.');
        pointer('pointerup', handle, { clientY: 10 });
        await flush();
        expect(api.moveOrder).not.toHaveBeenCalled();
    });

    it('bouton secondaire de la souris : pas de glisser', async () => {
        await mount();
        layoutRows();
        const handle = row('OF-10').querySelector('.planning-row__handle');
        pointer('pointerdown', handle, { clientY: 125, button: 2 });
        await nextTick();
        expect(row('OF-10').classList.contains('is-dragging')).toBe(false);
    });

    it('la poignée est réservée au pointeur (masquée des technologies d’assistance)', async () => {
        await mount();
        const handle = row('OF-2').querySelector('.planning-row__handle');
        expect(handle.getAttribute('aria-hidden')).toBe('true');
        expect(handle.getAttribute('tabindex')).toBeNull();
    });
});

describe('Rétablir le tri par numéro (C-24, QC22)', () => {
    it('demande une confirmation ; annuler ne change rien', async () => {
        await mount();
        button(root, 'Rétablir le tri par numéro').click();
        await flush();

        const modal = root.querySelector('dialog');
        expect(modal.querySelector('h2').textContent).toBe('Rétablir le tri par numéro ?');
        expect(modal.textContent).toContain('terminés compris');
        button(modal, 'Annuler').click();
        await flush();

        expect(root.querySelector('dialog')).toBeNull();
        expect(api.resetOrder).not.toHaveBeenCalled();
    });

    it('confirmer : POST sur data-order-reset-url, ordre renvoyé appliqué, message', async () => {
        await mount();
        api.resetOrder.mockResolvedValue(positions([13, 10, 11, 12]));
        button(root, 'Rétablir le tri par numéro').click();
        await flush();
        button(root.querySelector('dialog'), 'Rétablir le tri').click();
        await flush();

        expect(api.resetOrder).toHaveBeenCalledWith(RESET_URL);
        expect(root.querySelector('dialog')).toBeNull();
        expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain('Tri par numéro rétabli.');
    });

    it('429 : message dans la fenêtre, qui reste ouverte, ordre inchangé', async () => {
        await mount();
        api.resetOrder.mockRejectedValue(apiError('throttled', 'Trop de déplacements.'));
        button(root, 'Rétablir le tri par numéro').click();
        await flush();
        button(root.querySelector('dialog'), 'Rétablir le tri').click();
        await flush();

        expect(root.querySelector('dialog [role="alert"]').textContent).toContain('Trop de déplacements.');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
    });

    it('bouton absent sans data-order-reset-url', async () => {
        await mount({ orderResetUrl: '' });
        expect(button(root, 'Rétablir le tri par numéro')).toBeUndefined();
    });
});

describe('Tri personnel depuis l’en-tête « OF » (D-20)', () => {
    const header = () => root.querySelector('.planning-scale__corner button');
    const arrow = () => header().querySelector('.planning-sort__arrow').textContent;
    const sortBy = async () => {
        header().click();
        await flush();
    };

    // Ordre manuel : OF-10, OF-2, of-3 (OF-4 terminé).
    function manualOrder() {
        const data = structuredClone(fixture);
        const byId = new Map(data.manufacturing_orders.map((order) => [order.id, order]));
        data.manufacturing_orders = [13, 10, 11, 12].map((id, index) => ({ ...byId.get(id), position: (index + 1) * 1024 }));
        api.fetchWindow.mockResolvedValue(data);
    }

    it('bascule ▲ / ▼ sans rien enregistrer ; annonce ; hors de toute zone masquée aux lecteurs d’écran', async () => {
        await mount();
        expect(header().closest('[aria-hidden="true"]')).toBeNull();
        expect(arrow()).toBe('▲');

        await sortBy();
        expect(arrow()).toBe('▼');
        expect(numbers()).toEqual(['OF-10', 'of-3', 'OF-2']);
        expect(header().getAttribute('aria-label')).toContain('du plus récent au plus ancien');
        expect(announcement()).toBe('OF triés du plus récent au plus ancien.');

        await sortBy();
        expect(arrow()).toBe('▲');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        // Sens déjà enregistré : le réordonnancement reste possible.
        expect(moveButton('OF-2', 'down').getAttribute('aria-disabled')).toBeNull();
        expect(api.moveOrder).not.toHaveBeenCalled();
        expect(api.resetOrder).not.toHaveBeenCalled();
    });

    it('ordre manuel : flèches neutres, tri, réordonnancement désactivé et expliqué, puis retour par le menu', async () => {
        manualOrder();
        await mount();
        expect(arrow()).toBe('▲▼');

        await sortBy();
        expect(arrow()).toBe('▲');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        const down = moveButton('OF-2', 'down');
        expect(down.getAttribute('aria-disabled')).toBe('true');
        expect(down.title).toContain("Revenez à l'ordre manuel");
        expect(document.getElementById(down.getAttribute('aria-describedby')).textContent).toContain("Revenez à l'ordre manuel");
        down.click();
        await flush();
        expect(api.moveOrder).not.toHaveBeenCalled();

        button(root, "Revenir à l'ordre manuel").click();
        await flush();
        expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);
        expect(arrow()).toBe('▲▼');
        expect(moveButton('OF-2', 'down').getAttribute('aria-disabled')).toBeNull();
        expect(button(root, "Revenir à l'ordre manuel")).toBeUndefined();
    });

    it('« Rétablir le tri par numéro » reste possible pendant le tri et le retire', async () => {
        manualOrder();
        await mount({ userId: '7' });
        await sortBy();
        await sortBy();
        expect(arrow()).toBe('▼');
        api.resetOrder.mockResolvedValue(positions([10, 11, 12, 13]));
        button(root, 'Rétablir le tri par numéro').click();
        await flush();
        button(root.querySelector('dialog'), 'Rétablir le tri').click();
        await flush();
        expect(api.resetOrder).toHaveBeenCalledTimes(1);
        expect(arrow()).toBe('▲');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(localStorage).toHaveLength(0);
    });

    describe('tri mémorisé par utilisateur', () => {
        const reopen = async (props) => {
            app.unmount();
            root.remove();
            await mount(props);
        };

        it('réappliqué au chargement, pour cet utilisateur seulement ; oublié par « Revenir à l’ordre manuel »', async () => {
            manualOrder();
            await mount({ userId: '7' });
            expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);
            await sortBy();
            await sortBy();

            await reopen({ userId: '7' });
            expect(arrow()).toBe('▼');
            expect(numbers()).toEqual(['OF-10', 'of-3', 'OF-2']);

            await reopen({ userId: '8' });
            expect(arrow()).toBe('▲▼');
            expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);

            await reopen({ userId: '7' });
            button(root, "Revenir à l'ordre manuel").click();
            await flush();
            await reopen({ userId: '7' });
            expect(arrow()).toBe('▲▼');
            expect(numbers()).toEqual(['OF-10', 'OF-2', 'of-3']);
            expect(localStorage).toHaveLength(0);
        });

        it('gardé quand il coïncide avec l’ordre partagé, que quelqu’un modifie ensuite', async () => {
            await mount({ userId: '7' });
            await sortBy();
            await sortBy();
            expect(arrow()).toBe('▲');
            expect(moveButton('OF-2', 'down').getAttribute('aria-disabled')).toBeNull();
            expect(button(root, "Revenir à l'ordre manuel")).toBeDefined();

            manualOrder();
            await reopen({ userId: '7' });
            expect(arrow()).toBe('▲');
            expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
            expect(moveButton('OF-2', 'down').getAttribute('aria-disabled')).toBe('true');
        });

        it('déplacer une ligne quand il coïncide avec l’ordre partagé le retire', async () => {
            await mount({ userId: '7' });
            await sortBy();
            await sortBy();
            api.moveOrder.mockResolvedValue(positions([11, 10, 12, 13]));
            moveButton('OF-2', 'down').click();
            await flush();
            expect(numbers()).toEqual(['of-3', 'OF-2', 'OF-10']);
            expect(arrow()).toBe('▲▼');
            expect(localStorage).toHaveLength(0);
        });

        it.each([
            ['sans tri dans cet onglet', 0],
            ['avec un tri identique à l’ordre partagé dans cet onglet', 2],
        ])('déplacer une ligne n’efface pas un tri choisi dans un autre onglet, %s', async (_, clicks) => {
            await mount({ userId: '7' });
            for (let i = 0; i < clicks; i++) {
                await sortBy();
            }
            localStorage.setItem('planning.order-sort.7', 'desc');
            api.moveOrder.mockResolvedValue(positions([11, 10, 12, 13]));
            moveButton('OF-2', 'down').click();
            await flush();
            expect(numbers()).toEqual(['of-3', 'OF-2', 'OF-10']);
            expect(localStorage.getItem('planning.order-sort.7')).toBe('desc');
        });

        it.each([
            ['sans tri au départ', 1],
            ['avec un tri identique à l’ordre partagé au départ', 3],
        ])('un tri choisi pendant l’enregistrement d’un déplacement est conservé, %s', async (_, clicks) => {
            await mount({ userId: '7' });
            for (let i = 1; i < clicks; i++) {
                await sortBy();
            }

            const move = deferred();
            api.moveOrder.mockReturnValue(move.promise);
            moveButton('OF-2', 'down').click();
            await sortBy();
            expect(arrow()).toBe('▼');
            move.resolve(positions([11, 10, 12, 13]));
            await flush();
            expect(arrow()).toBe('▼');
            expect(numbers()).toEqual(['OF-10', 'of-3', 'OF-2']);
            expect(localStorage.getItem('planning.order-sort.7')).toBe('desc');
            expect(root.querySelector('[aria-live="polite"]').textContent).toContain('OF OF-2 déplacé.');
        });

        it('valeur inconnue ignorée ; stockage refusé : le tri fonctionne sans être mémorisé', async () => {
            manualOrder();
            localStorage.setItem('planning.order-sort.7', 'autre');
            await mount({ userId: '7' });
            expect(arrow()).toBe('▲▼');

            const refuse = () => {
                throw new Error('refusé');
            };
            // Rétablis par afterEach, même si une assertion échoue.
            ['getItem', 'setItem', 'removeItem'].forEach((name) =>
                vi.spyOn(Storage.prototype, name).mockImplementation(refuse),
            );
            await reopen({ userId: '7' });
            await sortBy();
            expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        });
    });
});

describe('Réordonnancement désactivé (préparation de C-47, recherche au C.4)', () => {
    it('OrderRow : boutons visibles mais aria-disabled, explication reliée, ni clic ni glisser', async () => {
        const { default: OrderRow } = await import('../../resources/js/planning/OrderRow.vue');
        const { h } = await import('vue');
        const events = [];
        root = document.createElement('div');
        document.body.appendChild(root);
        app = createApp({
            render: () =>
                h('ul', [
                    h(OrderRow, {
                        order: fixture.manufacturing_orders[1],
                        bars: [],
                        trackCount: 1,
                        typesById: new Map(),
                        windowStart: 0,
                        canMoveUp: true,
                        canMoveDown: true,
                        reorderDisabled: true,
                        reorderHintId: 'hint',
                        onMoveUp: () => events.push('up'),
                        onMoveDown: () => events.push('down'),
                        onDragStart: () => events.push('drag'),
                    }),
                ]),
        });
        app.mount(root);
        await nextTick();

        for (const direction of ['up', 'down']) {
            const control = root.querySelector(`[data-move="${direction}"]`);
            expect(control.disabled).toBe(false);
            expect(control.getAttribute('aria-disabled')).toBe('true');
            expect(control.getAttribute('aria-describedby')).toBe('hint');
            expect(control.getAttribute('title')).toBe('Effacez la recherche pour réordonner les lignes');
            control.click();
        }

        const handle = root.querySelector('.planning-row__handle');
        expect(handle.classList.contains('is-disabled')).toBe(true);
        pointer('pointerdown', handle, { clientY: 10 });
        expect(events).toEqual([]);
    });
});
