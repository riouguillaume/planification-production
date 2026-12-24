// @vitest-environment jsdom
/*
 * Partie haute de l'écran de planification (LD14, D-16 ; sous-lot D.0) :
 * barre d'outils sur une ligne, boutons à icône libellés, menu « ⋮ »,
 * période courte, recherche compacte, bande de la palette, notifications.
 * La mise en page elle-même (hauteur, absence de défilement de page) n'est
 * pas mesurable sous jsdom : voir DESIGN_SYSTEM.md (mesure en navigateur).
 */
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
const { SEARCH_HELP } = await import('../../resources/js/planning/search.js');

HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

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

let app;
let root;

async function mount(props = {}) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window',
        refreshUrl: '/planning/window/refresh',
        ordersUrl: '/planning/manufacturing-orders',
        loginUrl: '/login',
        orderResetUrl: '/planning/order/reset',
        ...props,
    });
    app.mount(root);
    await flush();
}

const toolbar = () => root.querySelector('.planning-toolbar');
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const row = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (el) => el.querySelector('.planning-row__number').textContent === number,
    );
const announcement = () => root.querySelector('[aria-live="polite"]').textContent;

async function search(value) {
    const input = root.querySelector('.planning-search input');
    input.value = value;
    input.dispatchEvent(new Event('input'));
    await flush();
}

beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
    api.fetchWindow.mockImplementation(() => Promise.resolve(structuredClone(fixture)));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    vi.useRealTimers();
});

describe('Barre d’outils (LD14, D-16)', () => {
    it('titre, bouton principal compact, navigation, période, recherche, puis filtre, actualisation et menu', async () => {
        await mount();
        const bar = toolbar();
        const title = bar.querySelector('h1');
        expect(title.textContent).toBe('Planification');

        const create = button(bar, 'Nouvel OF');
        expect(create.classList.contains('bouton-principal')).toBe(true);
        expect(create.classList.contains('bouton-compact')).toBe(true);

        // Ordre de gauche à droite.
        const order = [
            title,
            create,
            bar.querySelector('.planning-toolbar__nav'),
            bar.querySelector('.planning-toolbar__period'),
            bar.querySelector('.planning-search'),
            bar.querySelector('.planning-toolbar__filter'),
            bar.querySelector('.planning-toolbar__refresh'),
            bar.querySelector('.planning-toolbar__menu'),
        ];
        order.slice(1).forEach((element, index) => {
            expect(order[index].compareDocumentPosition(element)).toBe(Node.DOCUMENT_POSITION_FOLLOWING);
        });
    });

    it('chaque bouton à icône a un libellé accessible et une info-bulle identique', async () => {
        await mount();
        const icons = [...toolbar().querySelectorAll('.bouton-icone')];
        expect(icons.map((b) => b.textContent.trim())).toEqual([
            'Mois précédent',
            'Mois suivant',
            'Actualiser maintenant',
            'Autres actions',
        ]);
        icons.forEach((icon) => {
            expect(icon.querySelector('.sr-only').textContent).toBe(icon.getAttribute('title'));
            expect(icon.querySelector('svg').getAttribute('aria-hidden')).toBe('true');
        });
    });

    it('période en texte court, en toutes lettres pour les lecteurs d’écran et en info-bulle (C-7)', async () => {
        await mount();
        const period = toolbar().querySelector('.planning-toolbar__period');
        expect(period.querySelector('[aria-hidden="true"]').textContent).toBe('4 janv. – 31 janv. 2027');
        expect(period.querySelector('.sr-only').textContent).toBe('Période du 4 janv. 2027 au 31 janv. 2027');
        expect(period.getAttribute('title')).toBe('Période du 4 janv. 2027 au 31 janv. 2027');
    });

    it('filtre « OF terminés » : libellé court visible, nom accessible complet', async () => {
        await mount();
        const filter = toolbar().querySelector('.planning-toolbar__filter');
        expect(filter.textContent.replace(/\s+/g, ' ').trim()).toBe("N'afficher que les OF terminés");
        expect(filter.querySelector('.sr-only').textContent).toBe("N'afficher que les ");
    });

    it('recherche : loupe, indication dans le champ, aide en info-bulle et reliée au champ', async () => {
        await mount();
        const input = root.querySelector('.planning-search input');
        expect(input.getAttribute('placeholder')).toBe('Rechercher un OF…');
        expect(input.getAttribute('title')).toBe(SEARCH_HELP);
        expect(document.getElementById(input.getAttribute('aria-describedby')).textContent).toBe(SEARCH_HELP);
        expect(root.querySelector(`label[for="${input.id}"]`).classList.contains('sr-only')).toBe(true);
        expect(root.querySelector('.planning-search__icon').getAttribute('aria-hidden')).toBe('true');

        await search('inox');
        const clear = root.querySelector('.planning-search__clear');
        expect(clear.textContent.trim()).toBe('Effacer la recherche');
        expect(clear.getAttribute('title')).toBe('Effacer la recherche');
    });

    it('échec d’actualisation : mention courte visible, message complet lu et en info-bulle (C-38)', async () => {
        await mount();
        api.fetchWindow.mockRejectedValueOnce(apiError('network', 'Le serveur ne répond pas.'));
        await advance(60_000);
        const status = root.querySelector('.planning-toolbar__refresh-error');
        expect(status.getAttribute('role')).toBe('status');
        expect(status.querySelector('[aria-hidden="true"]').textContent).toBe('Échec');
        expect(status.querySelector('.sr-only').textContent).toContain('Actualisation automatique impossible');
        expect(status.getAttribute('title')).toContain('Actualisation automatique impossible');
    });
});

describe('Menu « ⋮ » (D-16, C-24, C-47)', () => {
    const toggle = () => button(toolbar(), 'Autres actions');
    const reset = () => button(toolbar(), 'Rétablir le tri par numéro');

    it('s’ouvre sur « Rétablir le tri par numéro », se ferme par Échap, focus rendu au bouton', async () => {
        await mount();
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        const menu = document.getElementById(toggle().getAttribute('aria-controls'));
        expect(menu.style.display).toBe('none');

        toggle().click();
        await flush();
        expect(toggle().getAttribute('aria-expanded')).toBe('true');
        expect(menu.style.display).toBe('');
        expect(document.activeElement).toBe(reset());

        reset().dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        expect(document.activeElement).toBe(toggle());
    });

    it('clic à l’extérieur : fermeture', async () => {
        await mount();
        toggle().click();
        await flush();
        document.body.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }));
        await flush();
        expect(toggle().getAttribute('aria-expanded')).toBe('false');
    });

    it('le choix ferme le menu et ouvre la confirmation ; Annuler rend le focus au bouton « ⋮ »', async () => {
        await mount();
        toggle().click();
        await flush();
        reset().click();
        await flush();

        expect(toggle().getAttribute('aria-expanded')).toBe('false');
        const modal = root.querySelector('dialog');
        expect(modal.querySelector('h2').textContent).toBe('Rétablir le tri par numéro ?');
        button(modal, 'Annuler').click();
        await flush();
        expect(document.activeElement).toBe(toggle());
    });

    it('pendant une recherche : entrée visible, aria-disabled, explication dans la bande sous la barre', async () => {
        await mount();
        await search('of');
        const hint = root.querySelector('.planning-strip .planning-strip__hint');
        expect(hint.textContent).toContain('Effacez la recherche pour réordonner les lignes');
        expect(reset().getAttribute('aria-disabled')).toBe('true');
        expect(reset().getAttribute('aria-describedby')).toBe(hint.id);
        reset().click();
        await flush();
        expect(root.querySelector('dialog')).toBeNull();
    });

    it('absent sans data-order-reset-url', async () => {
        await mount({ orderResetUrl: '' });
        expect(button(toolbar(), 'Autres actions')).toBeUndefined();
    });
});

describe('Bande de la palette (LD14)', () => {
    it('réservée entre la barre d’outils et la frise, palette des types actifs (D-1)', async () => {
        await mount({ operationsUrl: '/planning/operations' });
        const strip = root.querySelector('.planning-strip');
        expect(toolbar().compareDocumentPosition(strip)).toBe(Node.DOCUMENT_POSITION_FOLLOWING);
        expect(strip.compareDocumentPosition(root.querySelector('.planning-scroll'))).toBe(
            Node.DOCUMENT_POSITION_FOLLOWING,
        );
        const palette = strip.querySelector('ul.planning-palette');
        expect(palette.getAttribute('aria-label')).toBe("Types d'opération");
        expect([...palette.children].map((item) => item.textContent.trim())).toEqual(['Soudure', 'Usinage']);
        expect(strip.querySelector('.planning-strip__hint')).toBeNull();
    });

    it('sans data-operations-url : pas de palette, frise en lecture seule', async () => {
        await mount();
        expect(root.querySelector('.planning-palette')).toBeNull();
        expect(root.querySelector('.planning-bar').getAttribute('tabindex')).toBeNull();
    });
});

describe('Notifications (LD14, D-16)', () => {
    it('confirmation : en haut à droite, annoncée, effacée seule après 5 s', async () => {
        await mount();
        api.reopenOrder.mockResolvedValue({ ...fixture.manufacturing_orders[2], completed: false, version: 3 });
        const checkbox = root.querySelector('.planning-toolbar__filter input');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();

        const line = row('OF-4');
        line.querySelector('.planning-row__menu-button').click();
        await flush();
        button(line, 'Rouvrir').click();
        await flush();

        const toast = root.querySelector('.planning-toasts .planning-toast--success');
        expect(toast.querySelector('.planning-toast__text').textContent).toBe('OF OF-4 rouvert.');
        expect(toast.getAttribute('role')).toBeNull();
        expect(announcement()).toBe('OF OF-4 rouvert.');

        await advance(4_900);
        expect(root.querySelector('.planning-toast--success')).not.toBeNull();
        await advance(100);
        expect(root.querySelector('.planning-toast--success')).toBeNull();
    });

    it('le délai est suspendu tant que le pointeur survole la notification', async () => {
        await mount();
        api.reopenOrder.mockResolvedValue({ ...fixture.manufacturing_orders[2], completed: false, version: 3 });
        const checkbox = root.querySelector('.planning-toolbar__filter input');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        row('OF-4').querySelector('.planning-row__menu-button').click();
        await flush();
        button(row('OF-4'), 'Rouvrir').click();
        await flush();

        const toast = root.querySelector('.planning-toast--success');
        toast.dispatchEvent(new MouseEvent('mouseenter'));
        await advance(10_000);
        expect(root.querySelector('.planning-toast--success')).not.toBeNull();
        toast.dispatchEvent(new MouseEvent('mouseleave'));
        await advance(5_000);
        expect(root.querySelector('.planning-toast--success')).toBeNull();
    });

    it('erreur : role="alert", reste affichée jusqu’à « Fermer »', async () => {
        await mount();
        api.completeOrder.mockRejectedValue(apiError('throttled', 'Trop de demandes.'));
        row('OF-2').querySelector('.planning-row__menu-button').click();
        await flush();
        button(row('OF-2'), 'Marquer terminé').click();
        await flush();

        const toast = root.querySelector('.planning-toasts .planning-toast--error');
        expect(toast.getAttribute('role')).toBe('alert');
        expect(toast.querySelector('.planning-toast__text').textContent).toBe('Trop de demandes.');

        await advance(60_000);
        expect(root.querySelector('.planning-toast--error')).not.toBeNull();

        const close = button(toast, 'Fermer');
        expect(close.getAttribute('title')).toBe('Fermer');
        close.click();
        await flush();
        expect(root.querySelector('.planning-toast--error')).toBeNull();
    });

    it('erreur de chargement : notification avec « Réessayer », sans effacement automatique', async () => {
        api.fetchWindow.mockRejectedValueOnce(apiError('network', 'Le serveur ne répond pas.'));
        await mount();
        expect(root.querySelector('h1').textContent).toBe('Planification');
        expect(root.querySelector('.planning-loading').textContent).toBe("La frise n'a pas pu être chargée.");
        await advance(30_000);
        const toast = root.querySelector('.planning-toast--error');
        expect(toast.textContent).toContain('Le serveur ne répond pas.');

        button(toast, 'Réessayer').click();
        await flush();
        expect(root.querySelector('.planning-toast--error')).toBeNull();
        expect(root.querySelectorAll('.planning-row')).toHaveLength(3);
    });
});
