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

const HINT = 'Effacez la recherche pour réordonner les lignes';

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

let app;
let root;

async function mount() {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window',
        ordersUrl: '/planning/manufacturing-orders',
        loginUrl: '/login',
        orderResetUrl: '/planning/order/reset',
    });
    app.mount(root);
    await flush();
}

const numbers = () => [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const searchInput = () => root.querySelector('.planning-search input');
const announcement = () => root.querySelector('[aria-live="polite"]').textContent;
const row = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (el) => el.querySelector('.planning-row__number').textContent === number,
    );

async function search(value) {
    const input = searchInput();
    input.value = value;
    input.dispatchEvent(new Event('input'));
    await flush();
}

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockImplementation(() => Promise.resolve(structuredClone(fixture)));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
});

describe('Barre de recherche (C-44)', () => {
    it('champ libellé, au-dessus de la frise, sans recherche à l’ouverture (C-50)', async () => {
        await mount();
        const input = searchInput();
        expect(input.type).toBe('search');
        expect(root.querySelector(`label[for="${input.id}"]`).textContent).toBe('Rechercher un OF');
        expect(input.value).toBe('');
        expect(root.querySelector('[role="search"]')).not.toBeNull();
        const search = root.querySelector('.planning-search');
        expect(search.compareDocumentPosition(root.querySelector('.planning-scroll'))).toBe(
            Node.DOCUMENT_POSITION_FOLLOWING,
        );
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
    });

    it('filtre au fil de la saisie, sans casse, accents, ponctuation ni espaces', async () => {
        await mount();
        await search('o');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        await search('OF1');
        expect(numbers()).toEqual(['OF-10']);
        await search('of 3');
        expect(numbers()).toEqual(['of-3']);
        await search('INOX bride');
        expect(numbers()).toEqual(['OF-2']);
        await search('operation');
        expect(numbers()).toEqual(['OF-10']);
    });

    it('saisie faite seulement d’espaces : aucune recherche', async () => {
        await mount();
        await search('   ');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(root.querySelector('.planning-strip__hint')).toBeNull();
    });

    it('ordre des lignes inchangé (C-46)', async () => {
        await mount();
        await search('of');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        await search('');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
    });
});

describe('Combinaison avec le filtre des OF terminés (C-45) et aucun résultat (C-49)', () => {
    it('OF terminé correspondant : masqué sans le filtre, message qui le signale ; affiché avec le filtre', async () => {
        await mount();
        await search('perçage');

        expect(numbers()).toEqual([]);
        const empty = root.querySelector('.planning-empty');
        expect(empty.textContent).toContain('Aucun OF ne correspond à la recherche');
        expect(empty.textContent).toContain('Un OF terminé correspond : cochez « OF terminés » pour le voir.');
        expect(announcement()).toContain('Aucun OF ne correspond à la recherche.');

        const checkbox = root.querySelector('.planning-toolbar__filter input');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();

        expect(numbers()).toEqual(['OF-4']);
        expect(searchInput().value).toBe('perçage');

        // Et inversement : un OF en cours est signalé quand seuls les terminés sont affichés.
        await search('inox');
        expect(numbers()).toEqual([]);
        expect(root.querySelector('.planning-empty').textContent).toContain(
            'Un OF en cours correspond : décochez « OF terminés » pour le voir.',
        );
    });

    it('aucune correspondance du tout : message seul', async () => {
        await mount();
        await search('zzz');
        const empty = root.querySelector('.planning-empty');
        expect(empty.textContent).toContain('Aucun OF ne correspond à la recherche');
        expect(empty.textContent).not.toContain('terminé');
    });

    it('nombre de lignes annoncé aux lecteurs d’écran', async () => {
        await mount();
        await search('of');
        expect(announcement()).toBe('3 OF affichés pour la recherche.');
        await search('of1');
        expect(announcement()).toBe('1 OF affiché pour la recherche.');
        await search('');
        expect(announcement()).toBe('Recherche effacée : 3 OF affichés.');
    });
});

describe('Réordonnancement désactivé pendant une recherche (C-47) et effacement (C-48)', () => {
    it('monter, descendre, glisser et rétablir le tri : visibles, désactivés, expliqués, sans requête', async () => {
        await mount();
        await search('of');

        const hint = root.querySelector('.planning-strip__hint');
        expect(hint.textContent).toContain(HINT);

        const down = row('OF-2').querySelector('[data-move="down"]');
        expect(down.getAttribute('aria-disabled')).toBe('true');
        expect(down.getAttribute('aria-describedby')).toBe(hint.id);
        down.click();

        const up = row('OF-10').querySelector('[data-move="up"]');
        expect(up.getAttribute('aria-disabled')).toBe('true');
        up.click();

        const handle = row('of-3').querySelector('.planning-row__handle');
        expect(handle.classList.contains('is-disabled')).toBe(true);
        const event = new MouseEvent('pointerdown', { bubbles: true, cancelable: true, button: 0 });
        Object.defineProperty(event, 'pointerId', { value: 1 });
        handle.dispatchEvent(event);
        await nextTick();
        expect(row('of-3').classList.contains('is-dragging')).toBe(false);

        const reset = button(root, 'Rétablir le tri par numéro');
        expect(reset.getAttribute('aria-disabled')).toBe('true');
        expect(reset.getAttribute('aria-describedby')).toBe(hint.id);
        reset.click();
        await flush();

        expect(root.querySelector('dialog')).toBeNull();
        expect(api.moveOrder).not.toHaveBeenCalled();
        expect(api.resetOrder).not.toHaveBeenCalled();
    });

    it('le bouton d’effacement rend toutes les lignes, le focus au champ et le réordonnancement', async () => {
        await mount();
        await search('inox');
        expect(numbers()).toEqual(['OF-2']);

        button(root, 'Effacer la recherche').click();
        await flush();

        expect(searchInput().value).toBe('');
        expect(document.activeElement).toBe(searchInput());
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(button(root, 'Effacer la recherche')).toBeUndefined();
        expect(root.querySelector('.planning-strip__hint')).toBeNull();
        expect(row('OF-2').querySelector('[data-move="down"]').getAttribute('aria-disabled')).toBeNull();
        expect(button(root, 'Rétablir le tri par numéro').getAttribute('aria-disabled')).toBeNull();
    });

    it('Échap dans le champ efface la recherche', async () => {
        await mount();
        await search('inox');
        searchInput().dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();
        expect(searchInput().value).toBe('');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
    });
});

describe('Conservation de la recherche (C-50)', () => {
    it('conservée lors de la navigation dans le temps ; un OF modifié ailleurs apparaît selon la recherche', async () => {
        await mount();
        await search('inox');

        const changed = structuredClone(fixture);
        changed.manufacturing_orders[3].description = 'Flasque inox';
        api.fetchWindow.mockResolvedValueOnce(changed);
        [...root.querySelectorAll('button')].find((b) => b.textContent.includes('Mois suivant')).click();
        await flush();

        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
        expect(searchInput().value).toBe('inox');
        expect(numbers()).toEqual(['OF-2', 'OF-10']);
    });
});

describe('OF créé ou modifié masqué par la recherche (C-51, QC41)', () => {
    async function createOf(number) {
        button(root, 'Nouvel OF').click();
        await flush();
        const dialog = root.querySelector('dialog');
        const input = dialog.querySelector('input');
        input.value = number;
        input.dispatchEvent(new Event('input'));
        dialog.querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
        await flush();
    }

    it('recherche conservée, message qui le signale et propose de l’effacer', async () => {
        await mount();
        await search('inox');
        const created = { id: 20, number: 'OF-20', description: null, completed: false, position: 5120, version: 1, operations_count: 0 };
        api.createOrder.mockResolvedValue(created);
        api.fetchWindow.mockImplementation(() => {
            const next = structuredClone(fixture);
            next.manufacturing_orders.push(created);

            return Promise.resolve(next);
        });

        await createOf('OF-20');

        expect(searchInput().value).toBe('inox');
        expect(numbers()).toEqual(['OF-2']);
        const message = root.querySelector('.planning-toast--success');
        expect(message.textContent).toContain('OF OF-20 créé. Il est masqué par la recherche en cours.');

        button(message, 'Effacer la recherche').click();
        await flush();

        expect(searchInput().value).toBe('');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10', 'OF-20']);
        expect(root.querySelector('.planning-toast--success')).toBeNull();
    });

    it('OF créé pendant l’affichage des seuls OF terminés : le message dit pourquoi il est masqué', async () => {
        await mount();
        const checkbox = root.querySelector('.planning-toolbar__filter input');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        api.createOrder.mockResolvedValue({ id: 20, number: 'OF-20', description: null, completed: false, position: 5120, version: 1, operations_count: 0 });
        await createOf('OF-20');

        expect(numbers()).toEqual(['OF-4']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain(
            'OF OF-20 créé. Il est masqué : décochez « OF terminés » pour le voir.',
        );
    });

    it('OF créé qui correspond : message habituel, ligne affichée', async () => {
        await mount();
        await search('of');
        const created = { id: 20, number: 'OF-20', description: null, completed: false, position: 5120, version: 1, operations_count: 0 };
        api.createOrder.mockResolvedValue(created);
        api.fetchWindow.mockReturnValue(new Promise(() => {}));

        await createOf('OF-20');

        const message = root.querySelector('.planning-toast--success');
        expect(message.querySelector('.planning-toast__text').textContent).toBe('OF OF-20 créé.');
        expect(button(message, 'Effacer la recherche')).toBeUndefined();
        expect(numbers()).toContain('OF-20');
    });
});
