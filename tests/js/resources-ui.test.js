// @vitest-environment jsdom
/*
 * Lot E : fenêtre « Opération » avec affectations (E-1 à E-3, LE1, LE2),
 * tableau des ressources (E-4, E-5, E-10, LE3) et repère de double
 * affectation (E-6, LE4). La mise en page réelle (alignement des colonnes,
 * défilement commun) est vérifiée par Playwright (tests/e2e/resources.spec.js).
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
    createOperation: vi.fn(),
    updateOperation: vi.fn(),
    deleteOperation: vi.fn(),
    sessionExpiredUrl: (url) => `${url}?session=expired`,
}));

const api = await import('../../resources/js/planning/api.js');
const { periodLabel } = await import('../../resources/js/planning/time.js');
const { default: PlanningApp } = await import('../../resources/js/planning/PlanningApp.vue');

HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

const OPERATIONS_URL = '/planning/operations';
const START = fixture.window.start;
const STALE = 'Cette opération a été modifiée par un autre utilisateur.';

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

function apiError(kind, message, details = {}) {
    return Object.assign(
        new Error(message),
        { kind, errors: {}, code: null, manufacturingOrder: null, operation: null },
        details,
    );
}

/*
 * Fenêtre de test :
 * - Durand Léa (3) : 100 [0, 10[ et 101 [4, 8[ se chevauchent → double affectation ;
 * - Petit Ana (9) : 100 [0, 10[ et 103 [10, 14[ contiguës → pas de repère ;
 * - Martin Paul (7) : 103 [10, 14[, et 120 [10, 12[ sur l'OF terminé OF-4
 *   (renvoyée ici même sans le filtre, pour vérifier que le client l'ignore) ;
 * - Presse 1 (2) : 100 ; Tour CN (4) : 110, qui déborde des deux côtés.
 */
const ASSIGNMENTS = {
    100: { people: [3, 9], machines: [2] },
    101: { people: [3], machines: [] },
    102: { people: [], machines: [] },
    103: { people: [7, 9], machines: [] },
    110: { people: [], machines: [4] },
};

function windowData() {
    const data = structuredClone(fixture);
    data.manufacturing_orders[0].customer = 'Chantier Nord';
    data.operations = data.operations.map((operation) => ({ ...operation, version: 1, ...ASSIGNMENTS[operation.id] }));
    data.operations.push({
        id: 120,
        manufacturing_order_id: 12,
        operation_type_id: 1,
        start: START + 10,
        end: START + 12,
        version: 1,
        people: [7],
        machines: [],
    });
    data.people = [
        { id: 3, last_name: 'Durand', first_name: 'Léa' },
        { id: 7, last_name: 'Martin', first_name: 'Paul' },
        { id: 9, last_name: 'Petit', first_name: 'Ana' },
    ];
    data.machines = [
        { id: 2, name: 'Presse 1', description: 'Hydraulique 200 t' },
        { id: 4, name: 'Tour CN', description: null },
    ];

    return data;
}

let app;
let root;

async function mount(props = {}) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window',
        ordersUrl: '/planning/manufacturing-orders',
        operationsUrl: OPERATIONS_URL,
        loginUrl: '/login',
        ...props,
    });
    app.mount(root);
    await flush();
}

/* ---------- Sélecteurs ---------- */

const table = () => root.querySelector('[data-resource-table]');
const section = (key) => table().querySelector(`[data-resource-section="${key}"]`);
const tab = (key) => table().querySelector(`[data-resource-tab="${key}"]`);
/** Affiche un onglet du tableau (« people » par défaut, ou « machines »). */
async function showTab(key) {
    tab(key).click();
    await nextTick();
}
const resourceRow = (label) =>
    [...table().querySelectorAll('.planning-resource-row')].find(
        (element) => element.querySelector('.planning-resource-row__name').textContent === label,
    );
const resourceBars = (label) =>
    [...resourceRow(label).querySelectorAll('.planning-resource-bar')].map((element) =>
        Number(element.dataset.resourceOperationId),
    );
const resourceBar = (label, id) => resourceRow(label).querySelector(`[data-resource-operation-id="${id}"]`);
const bar = (id) => root.querySelector(`.planning-bar[data-operation-id="${id}"]`);
const dialog = () => root.querySelector('dialog');
const fieldset = (legend) =>
    [...dialog().querySelectorAll('fieldset')].find((element) =>
        element.querySelector('legend').textContent.trim().startsWith(legend),
    );
const combobox = (legend) => fieldset(legend).querySelector('[role="combobox"]');
const options = (legend) => [...fieldset(legend).querySelectorAll('[role="option"]')];
const shownLabels = (legend) =>
    options(legend).map((element) => element.querySelector('.planning-assign__label').textContent);
const tags = (legend) => [...fieldset(legend).querySelectorAll('.planning-assign__tag')];
const tagLabels = (legend) =>
    tags(legend).map((element) => element.querySelector('.planning-assign__tag-label').textContent);
const status = (legend) => fieldset(legend).querySelector('[role="status"]').textContent;
const position = (element) => ({
    start: Number(element.style.getPropertyValue('--start')),
    span: Number(element.style.getPropertyValue('--span')),
    track: Number(element.style.getPropertyValue('--track')),
});

function type(input, value) {
    input.value = value;
    input.dispatchEvent(new Event('input'));
    input.dispatchEvent(new Event('change'));
}

function check(input, value) {
    input.checked = value;
    input.dispatchEvent(new Event('change'));
}

/** Ouvre la liste déroulante et clique sur une ressource. */
async function add(legend, label) {
    combobox(legend).focus();
    await flush();
    options(legend)
        .find((element) => element.querySelector('.planning-assign__label').textContent === label)
        .click();
    await flush();
}

/** Retire une ressource par la croix de son étiquette. */
async function remove(legend, label) {
    fieldset(legend).querySelector(`button[aria-label="Retirer ${label}"]`).click();
    await flush();
}

/** Comme une vraie saisie : le champ a le focus. */
async function filterBy(legend, value) {
    combobox(legend).focus();
    combobox(legend).value = value;
    combobox(legend).dispatchEvent(new Event('input'));
    await flush();
}

function key(target, name) {
    target.dispatchEvent(new KeyboardEvent('keydown', { key: name, bubbles: true, cancelable: true }));
}

function pointer(type, target, x, y = 10, pointerType = 'mouse') {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX: x, clientY: y, button: 0 });
    Object.defineProperty(event, 'pointerId', { value: 1 });
    Object.defineProperty(event, 'pointerType', { value: pointerType });
    target.dispatchEvent(event);
}

async function openDialog(id) {
    bar(id).focus();
    key(bar(id), 'Enter');
    await flush();
}

async function submit() {
    dialog().querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();
}

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockImplementation(() => Promise.resolve(windowData()));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
});

describe('personnes sur les barres de la frise (LI1 à LI3)', () => {
    const bar = (id) => root.querySelector(`[data-operation-id="${id}"]`);
    const mark = (id) => bar(id).querySelector('[data-people-mark]')?.textContent;

    it('initiales, « +N » au-delà d’une personne, rien sans personne', async () => {
        await mount();
        expect(mark(101)).toBe('LD');
        expect(mark(100)).toBe('LD +1');
        expect(mark(102)).toBeUndefined();
    });

    it('noms complets au survol, nombre pour les lecteurs d’écran, repères conservés', async () => {
        const data = windowData();
        data.operations.find(({ id }) => id === 100).comment = 'Pont roulant';
        api.fetchWindow.mockResolvedValue(data);
        await mount();
        expect(bar(100).title).toMatch(/\nPersonnes : Durand Léa, Petit Ana\nCommentaire : Pont roulant$/);
        expect(bar(101).title).toMatch(/\nPersonne : Durand Léa$/);
        expect(bar(102).title).not.toContain('Personne');
        expect(bar(100).querySelector('.sr-only').textContent).toMatch(/, 2 personnes affectées, avec un commentaire$/);
        expect(bar(100).querySelector('[data-comment-mark]')).not.toBeNull();
    });
});

describe('personne inactive (ADR 0014, RH-5, RH-6)', () => {
    // Petit Ana (9), affectée aux opérations 100 et 103 ; Martin Paul (7), à 103.
    async function mountWithInactive(id) {
        const data = windowData();
        data.people.find((person) => person.id === id).active = false;
        api.fetchWindow.mockResolvedValue(data);
        await mount();
    }

    it('tableau : ligne conservée avec la mention « inactive »', async () => {
        await mountWithInactive(9);
        await showTab('people');
        expect(resourceRow('Petit Ana').querySelector('.planning-resource-row__detail').textContent).toBe('inactive');
        expect(resourceRow('Durand Léa').querySelector('.planning-resource-row__detail')).toBeNull();
    });

    it('fenêtre : étiquette conservée et retirable, sans être proposée', async () => {
        await mountWithInactive(9);
        await openDialog(100);
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Petit Ana (inactive)']);
        await remove('Personnes', 'Petit Ana (inactive)');
        combobox('Personnes').focus();
        await flush();
        expect(shownLabels('Personnes')).toEqual(['Martin Paul']);
    });

    it('fenêtre : non proposée pour une opération où elle ne figure pas', async () => {
        await mountWithInactive(9);
        await openDialog(101);
        combobox('Personnes').focus();
        await flush();
        expect(shownLabels('Personnes')).toEqual(['Martin Paul']);
    });
});

describe('Tableau des ressources (E-4, LE3)', () => {
    it('sous les lignes d’OF, dans le même cadre : onglets « Ressources humaines » (par défaut) et « Machines »', async () => {
        await mount();
        expect(root.querySelector('.planning-frame').contains(table())).toBe(true);
        // Hors de la zone des OF, qui défile seule verticalement.
        expect(root.querySelector('.planning-scroll').contains(table())).toBe(false);
        expect(
            root.querySelector('.planning-rows').compareDocumentPosition(table()) & Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();

        const names = () =>
            [...table().querySelectorAll('.planning-resource-row__name')].map((element) => element.textContent);
        expect([...table().querySelectorAll('[role="tab"]')].map((element) => element.textContent.trim())).toEqual([
            'Ressources humaines',
            'Machines',
        ]);
        expect(section('machines')).toBeNull();
        expect(names()).toEqual(['Durand Léa', 'Martin Paul', 'Petit Ana']);

        await showTab('machines');
        expect(section('people')).toBeNull();
        expect(names()).toEqual(['Presse 1', 'Tour CN']);
        expect(resourceRow('Presse 1').querySelector('.planning-resource-row__detail').textContent).toBe(
            'Hydraulique 200 t',
        );
        // Même fond de colonnes que la frise (alignement).
        expect(table().querySelectorAll('.planning-background > div')).toHaveLength(56);
    });

    it('onglets : rôles ARIA, une seule tabulation, flèches, Origine et Fin', async () => {
        await mount();
        const selected = () => [...table().querySelectorAll('[role="tab"]')].map((element) => element.getAttribute('aria-selected'));
        const panel = () => table().querySelector('[role="tabpanel"]');
        expect(selected()).toEqual(['true', 'false']);
        expect(tab('people').tabIndex).toBe(0);
        expect(tab('machines').tabIndex).toBe(-1);
        expect(tab('people').getAttribute('aria-controls')).toBe(panel().id);
        expect(panel().getAttribute('aria-labelledby')).toBe(tab('people').id);

        tab('people').focus();
        key(tab('people'), 'ArrowRight');
        await flush();
        expect(selected()).toEqual(['false', 'true']);
        expect(document.activeElement).toBe(tab('machines'));
        expect(panel().getAttribute('aria-labelledby')).toBe(tab('machines').id);

        key(tab('machines'), 'ArrowRight');
        await flush();
        expect(document.activeElement).toBe(tab('people'));
        key(tab('people'), 'End');
        await flush();
        expect(document.activeElement).toBe(tab('machines'));
        key(tab('machines'), 'Home');
        await flush();
        expect(selected()).toEqual(['true', 'false']);

        // Alt + flèche reste au navigateur (page précédente).
        const back = new KeyboardEvent('keydown', { key: 'ArrowLeft', altKey: true, bubbles: true, cancelable: true });
        tab('people').dispatchEvent(back);
        await flush();
        expect(back.defaultPrevented).toBe(false);
        expect(selected()).toEqual(['true', 'false']);
    });

    it('l’onglet choisi est conservé après une actualisation des données', async () => {
        await mount();
        await showTab('machines');
        check(root.querySelector('.planning-toolbar__filter input'), true);
        await flush();
        expect(section('machines')).not.toBeNull();
    });

    it('barres « numéro d’OF · client · intitulé », couleur du type, mêmes positions que sur la frise', async () => {
        await mount();
        await showTab('people');
        expect(resourceBars('Durand Léa')).toEqual([100, 101]);
        const resource = resourceBar('Durand Léa', 100);
        expect(resource.querySelector('.planning-bar__name').textContent).toBe('OF-2 · Chantier Nord · Bride DN150 inox');
        expect(resource.style.getPropertyValue('--couleur-type')).toBe('#0072B2');
        expect(position(resource)).toMatchObject({ start: 0, span: 10 });
        expect(position(bar(100))).toMatchObject({ start: 0, span: 10 });
        expect(resource.getAttribute('title')).toContain('OF-2 · Chantier Nord · Bride DN150 inox, Usinage, du lun. 4 janv. 2027 matin');

        // Empilement : 101 chevauche 100 sur la ligne de Durand Léa.
        expect(position(resourceBar('Durand Léa', 101))).toMatchObject({ start: 4, span: 4, track: 1 });

        // Débordement des deux côtés (C-10).
        await showTab('machines');
        const tour = resourceBar('Tour CN', 110);
        // Ni client ni intitulé : le numéro seul, sans séparateur.
        expect(tour.querySelector('.planning-bar__name').textContent).toBe('of-3');
        expect(tour.classList.contains('continues-before')).toBe(true);
        expect(tour.classList.contains('continues-after')).toBe(true);
        expect(tour.textContent).toContain('déborde de la période affichée des deux côtés');
    });

    it('client déjà cité dans l’intitulé : non répété, dans les deux onglets et l’info-bulle', async () => {
        api.fetchWindow.mockImplementation(() => {
            const data = windowData();
            Object.assign(data.manufacturing_orders[0], { customer: 'Médiaco  Lift', description: 'MEDIACO LIFT - Support THL' });

            return Promise.resolve(data);
        });
        await mount();

        for (const [key, label] of [['people', 'Durand Léa'], ['machines', 'Presse 1']]) {
            await showTab(key);
            const resource = resourceBar(label, 100);
            expect(resource.querySelector('.planning-bar__name').textContent).toBe('OF-2 · MEDIACO LIFT - Support THL');
            expect(resource.getAttribute('title')).toMatch(/^OF-2 · MEDIACO LIFT - Support THL, Usinage, /);
        }
    });

    it('une ressource sans opération a sa ligne, vide', async () => {
        api.fetchWindow.mockImplementation(() => {
            const data = windowData();
            data.operations = data.operations.filter((operation) => operation.id !== 110);

            return Promise.resolve(data);
        });
        await mount();
        await showTab('machines');
        expect(resourceRow('Tour CN').querySelectorAll('.planning-resource-bar')).toHaveLength(0);
    });

    it('consultation seule (E-5) : aucun élément focalisable, aucun geste, aucune fenêtre', async () => {
        await mount();
        await showTab('people');
        // Seul le badge « Double affectation » (E-6 bis) est actionnable.
        const actionable = [...section('people').querySelectorAll('button, input, select, a[href], [tabindex]')];
        expect(actionable.map((item) => item.className)).toEqual(['planning-overlap-badge']);

        const resource = resourceBar('Durand Léa', 101);
        pointer('pointerdown', resource, 50);
        pointer('pointermove', window, 120);
        pointer('pointerup', window, 120);
        await flush();
        key(resource, 'Enter');
        await flush();

        expect(dialog()).toBeNull();
        expect(api.updateOperation).not.toHaveBeenCalled();
        expect(root.querySelector('.planning').classList.contains('is-gesturing')).toBe(false);
    });

    it('suit le filtre des OF terminés et ignore la recherche (E-10)', async () => {
        await mount();
        await showTab('people');
        // OF-4 terminé masqué : son opération n'apparaît pas, même renvoyée.
        expect(resourceBars('Martin Paul')).toEqual([103]);

        const filter = root.querySelector('.planning-toolbar__filter input');
        check(filter, true);
        await flush();
        expect(resourceBars('Martin Paul')).toEqual([120]);
        expect(resourceBars('Durand Léa')).toEqual([]);
        expect(resourceBar('Martin Paul', 120).querySelector('.planning-bar__name').textContent).toBe('OF-4 · Perçage du bâti');

        // Recherche : les lignes d'OF sont filtrées, pas le tableau.
        check(filter, false);
        await flush();
        type(root.querySelector('.planning-search input'), 'of-3');
        await flush();
        expect(root.querySelectorAll('.planning-row')).toHaveLength(1);
        expect(resourceBars('Durand Léa')).toEqual([100, 101]);
        expect(resourceBars('Martin Paul')).toEqual([103]);
    });

    it('masqué tant qu’aucune personne ni machine n’est paramétrée', async () => {
        api.fetchWindow.mockImplementation(() => Promise.resolve({ ...windowData(), people: [], machines: [] }));
        await mount();
        expect(table()).toBeNull();
    });

    it('pendant un geste sur la frise, la barre du tableau suit la période prévue', async () => {
        await mount();
        await showTab('people');
        [...root.querySelectorAll('.planning-row__track')].forEach((track) => {
            track.getBoundingClientRect = () => ({ left: 200, right: 760, width: 560, top: 0, bottom: 50, height: 50, x: 200, y: 0 });
        });

        pointer('pointerdown', bar(101), 250);
        pointer('pointermove', window, 290);
        await nextTick();
        expect(position(resourceBar('Durand Léa', 101))).toMatchObject({ start: 8, span: 4 });
        expect(resourceBar('Durand Léa', 101).classList.contains('is-previewing')).toBe(true);

        key(document, 'Escape');
        await flush();
        expect(position(resourceBar('Durand Léa', 101))).toMatchObject({ start: 4, span: 4 });
    });
});

describe('Double affectation (E-6, LE4)', () => {
    // [début, longueur] de chaque soulignement, depuis le début affiché de la barre.
    const underlines = (label, id) =>
        [...resourceBar(label, id).querySelectorAll('[data-overlap]')].map(({ style }) => [
            style.getPropertyValue('--from'),
            style.getPropertyValue('--length'),
        ]);

    it('souligne la seule période commune, limitée à la période affichée', async () => {
        const data = windowData();
        Object.assign(data.operations.find(({ id }) => id === 100), { start: START - 4, end: START + 6 });
        Object.assign(data.operations.find(({ id }) => id === 101), { start: START - 2, end: START + 3 });
        api.fetchWindow.mockResolvedValue(data);
        await mount();
        await showTab('people');
        expect(underlines('Durand Léa', 100)).toEqual([['0', '3']]);
        expect(underlines('Durand Léa', 101)).toEqual([['0', '3']]);
        expect(root.querySelectorAll('.planning-bar [data-overlap]')).toHaveLength(0);
    });

    it('aucun soulignement sans conflit, ni pour une machine en conflit', async () => {
        const data = windowData();
        data.operations.find(({ id }) => id === 101).machines = [2];
        api.fetchWindow.mockResolvedValue(data);
        await mount();
        await showTab('people');
        expect(resourceRow('Petit Ana').querySelector('[data-overlap]')).toBeNull();
        await showTab('machines');
        expect(resourceRow('Presse 1').querySelector('.planning-conflict')).not.toBeNull();
        expect(resourceRow('Presse 1').querySelector('[data-overlap]')).toBeNull();
    });

    const badge = (label) => resourceRow(label).querySelector('.planning-overlap-badge');

    async function openConflicts(label) {
        await showTab('people');
        badge(label).click();
        await flush();
    }

    // jsdom ne met rien en page : cadre de la fenêtre fixé à [100, 500[ x [100, 400[.
    function press(target, from, to = from, detail = 1) {
        dialog().getBoundingClientRect = () => ({ left: 100, right: 500, top: 100, bottom: 400 });
        target.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true, clientX: from[0], clientY: from[1] }));
        target.dispatchEvent(new MouseEvent('click', { bubbles: true, clientX: to[0], clientY: to[1], detail }));
    }

    it('personne : badge bouton sous le nom, plus de « ! » ni de mention dans les info-bulles (E-6)', async () => {
        await mount();
        await showTab('people');
        const button = badge('Durand Léa');
        expect(button.tagName).toBe('BUTTON');
        expect(button.getAttribute('aria-haspopup')).toBe('dialog');
        expect(button.hasAttribute('title')).toBe(false);
        expect(button.textContent).toBe('Double affectation : Durand Léa, voir le détail');
        expect(button.querySelector('svg')).not.toBeNull();
        expect(section('people').querySelector('.planning-conflict')).toBeNull();

        for (const id of [100, 101]) {
            const resource = resourceBar('Durand Léa', id);
            expect(resource.getAttribute('title')).not.toContain('double affectation');
            expect(resource.querySelector('.sr-only').textContent).toContain('double affectation : Durand Léa');
        }
    });

    it('le badge ouvre la liste des conflits : OF, périodes, chevauchement et durée (E-6 bis)', async () => {
        await mount();
        await openConflicts('Durand Léa');
        expect(dialog().querySelector('h2').textContent).toBe('Double affectation : Durand Léa');
        expect(dialog().textContent).toContain('1 chevauchement sur la période affichée.');

        const items = [...dialog().querySelectorAll('.planning-conflicts__item')];
        expect(items).toHaveLength(1);
        // 100 [0, 10[ et 101 [4, 8[ : commun de 4 à 8, soit deux jours.
        const overlap = items[0].querySelector('.planning-conflicts__overlap').textContent;
        expect(overlap).toContain('Chevauchement : 2 jours');
        expect(overlap).toContain(periodLabel(START + 4, START + 8));

        const orders = [...items[0].querySelectorAll('.planning-conflicts__orders > li')].map((item) => item.textContent);
        expect(orders).toHaveLength(2);
        expect(orders[0]).toContain(resourceBar('Durand Léa', 100).querySelector('.planning-bar__name').textContent);
        expect(orders[0]).toContain(periodLabel(START, START + 10));
        expect(orders[1]).toContain(resourceBar('Durand Léa', 101).querySelector('.planning-bar__name').textContent);
        expect(orders[1]).toContain(periodLabel(START + 4, START + 8));
    });

    it('la fenêtre se ferme par « Fermer », Échap ou un appui à l’extérieur, et rend le focus au badge', async () => {
        await mount();
        const ways = [
            () => [...dialog().querySelectorAll('button')].find((item) => item.textContent === 'Fermer').click(),
            () => key(dialog(), 'Escape'),
            () => press(dialog(), [20, 20]),
        ];

        for (const close of ways) {
            await openConflicts('Durand Léa');
            expect(dialog()).not.toBeNull();
            close();
            await flush();
            expect(dialog()).toBeNull();
            expect(document.activeElement).toBe(badge('Durand Léa'));
        }
    });

    it('trois opérations : une carte par chevauchement ; une actualisation sans conflit le dit', async () => {
        const data = windowData();
        data.operations.find(({ id }) => id === 103).people = [3];
        data.operations.find(({ id }) => id === 103).start = START + 9;
        api.fetchWindow.mockResolvedValue(data);
        await mount();

        // Actualisation déjà partie quand la fenêtre s'ouvre.
        let answer;
        api.fetchWindow.mockReturnValue(new Promise((resolve) => { answer = resolve; }));
        [...root.querySelectorAll('button')].find((item) => /actualiser/i.test(item.getAttribute('aria-label') ?? item.title)).click();
        await openConflicts('Durand Léa');
        expect(dialog().querySelectorAll('.planning-conflicts__item')).toHaveLength(2);
        expect(dialog().textContent).toContain('2 chevauchements sur la période affichée.');

        const resolved = windowData();
        resolved.operations.find(({ id }) => id === 101).people = [];
        answer(resolved);
        await flush();
        expect(badge('Durand Léa')).toBeNull();
        expect(dialog().textContent).toContain('Plus aucune double affectation sur la période affichée.');
        expect(dialog().querySelector('.planning-conflicts__item')).toBeNull();

        key(dialog(), 'Escape');
        await flush();
        expect(dialog()).toBeNull();
        expect(root.contains(document.activeElement)).toBe(true);
    });

    it('focus initial sur le résumé ; Maj+Tab reste dans la fenêtre ; un double-clic ne la referme pas', async () => {
        await mount();
        await openConflicts('Durand Léa');
        expect(document.activeElement.className).toBe('planning-conflicts__summary');
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true }));
        expect(document.activeElement.textContent).toBe('Fermer');

        press(dialog(), [20, 20], [20, 20], 2);
        await flush();
        expect(dialog()).not.toBeNull();
    });

    it('un appui dans la fenêtre, même relâché dehors, ne la ferme pas', async () => {
        await mount();
        await openConflicts('Durand Léa');
        press(dialog().querySelector('.planning-conflicts__item'), [200, 200]);
        // Marge intérieure : la cible est la fenêtre elle-même.
        press(dialog(), [110, 110]);
        press(dialog(), [200, 200], [20, 20]);
        await flush();
        expect(dialog()).not.toBeNull();
    });

    it('un appui à l’extérieur ne ferme pas une fenêtre de saisie', async () => {
        await mount();
        pointer('pointerdown', bar(101), 250);
        pointer('pointerup', window, 250);
        await flush();
        expect(dialog()).not.toBeNull();
        press(dialog(), [20, 20]);
        await flush();
        expect(dialog()).not.toBeNull();
    });

    it('deux opérations contiguës ne déclenchent pas le repère', async () => {
        await mount();
        await showTab('people');
        expect(resourceBars('Petit Ana')).toEqual([100, 103]);
        expect(resourceRow('Petit Ana').querySelector('[data-double-assignment]')).toBeNull();
        await showTab('machines');
        expect(resourceRow('Presse 1').querySelector('[data-double-assignment]')).toBeNull();
    });

    it('la frise des OF ne signale aucune double affectation, de personne ni de machine', async () => {
        const data = windowData();
        data.operations.find(({ id }) => id === 101).machines = [2];
        api.fetchWindow.mockResolvedValue(data);
        await mount();

        for (const id of [100, 101]) {
            expect(bar(id).querySelector('[data-double-assignment], .planning-conflict')).toBeNull();
            expect(bar(id).getAttribute('title')).not.toContain('double affectation');
            expect(bar(id).querySelector('.sr-only').textContent).not.toContain('double affectation');
        }

        // Détectées et signalées dans le tableau.
        await showTab('machines');
        expect(resourceRow('Presse 1').querySelector('.planning-conflict')).not.toBeNull();
        await showTab('people');
        expect(badge('Durand Léa')).not.toBeNull();
    });

    it('calcul sur les seules opérations affichées : pas de repère entre un OF terminé et un OF en cours', async () => {
        await mount();
        await showTab('people');
        expect(resourceRow('Martin Paul').querySelector('[data-double-assignment]')).toBeNull();
        check(root.querySelector('.planning-toolbar__filter input'), true);
        await flush();
        expect(resourceBars('Martin Paul')).toEqual([120]);
        expect(resourceRow('Martin Paul').querySelector('[data-double-assignment]')).toBeNull();
    });
});

describe('Fenêtre « Opération » : affectations (E-1, LE1)', () => {
    it('seules les ressources affectées sont affichées, en étiquettes retirables', async () => {
        await mount();
        await openDialog(100);
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Petit Ana']);
        expect(tagLabels('Machines')).toEqual(['Presse 1']);
        expect(fieldset('Personnes').querySelector('legend').textContent).toContain('2 sélectionnées');
        expect(dialog().querySelector('[role="listbox"]')).toBeNull();
        expect(combobox('Personnes').getAttribute('aria-expanded')).toBe('false');
    });

    it('le focus ouvre la liste des ressources non affectées, la perte du focus la ferme', async () => {
        await mount();
        await openDialog(101);
        combobox('Personnes').focus();
        await flush();
        expect(shownLabels('Personnes')).toEqual(['Martin Paul', 'Petit Ana']);
        const list = fieldset('Personnes').querySelector('[role="listbox"]');
        expect(combobox('Personnes').getAttribute('aria-expanded')).toBe('true');
        expect(combobox('Personnes').getAttribute('aria-controls')).toBe(list.id);
        expect(status('Personnes')).toBe('2 propositions');

        combobox('Machines').focus();
        await flush();
        expect(fieldset('Personnes').querySelector('[role="listbox"]')).toBeNull();
        expect(shownLabels('Machines')).toEqual(['Presse 1', 'Tour CN']);
        expect(options('Machines')[0].querySelector('.planning-assign__detail').textContent).toBe('Hydraulique 200 t');
    });

    it('ajouter, retirer et filtrer, puis un seul « Enregistrer » envoie période et affectations', async () => {
        await mount();
        await openDialog(101);

        // Filtre sans accent ni majuscule ; les étiquettes restent affichées.
        await filterBy('Personnes', 'MAR');
        expect(shownLabels('Personnes')).toEqual(['Martin Paul']);
        expect(tagLabels('Personnes')).toEqual(['Durand Léa']);
        options('Personnes')[0].click();
        await flush();
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Martin Paul']);
        // Sélection multiple : filtre vidé, liste encore ouverte.
        expect(combobox('Personnes').value).toBe('');
        expect(shownLabels('Personnes')).toEqual(['Petit Ana']);

        await filterBy('Personnes', 'zzz');
        expect(fieldset('Personnes').textContent).toContain('Aucune personne ne correspond au filtre.');
        expect(status('Personnes')).toBe('Aucune personne ne correspond au filtre.');
        expect(combobox('Personnes').getAttribute('aria-expanded')).toBe('false');

        await filterBy('Machines', 'hydraulique');
        expect(shownLabels('Machines')).toEqual(['Presse 1']);
        options('Machines')[0].click();
        await flush();
        await remove('Personnes', 'Durand Léa');

        const saved = { ...windowData().operations[1], people: [7], machines: [2], version: 2 };
        api.updateOperation.mockResolvedValue(saved);
        await submit();

        expect(api.updateOperation).toHaveBeenCalledTimes(1);
        expect(api.updateOperation).toHaveBeenCalledWith(OPERATIONS_URL, expect.objectContaining({ id: 101, version: 1 }), {
            start: START + 4,
            end: START + 8,
            people: [7],
            machines: [2],
            comment: '',
        });
        expect(dialog()).toBeNull();

        // Le tableau et les repères suivent l'enregistrement.
        await showTab('machines');
        expect(resourceBars('Presse 1')).toEqual([100, 101]);
        await showTab('people');
        expect(resourceBars('Durand Léa')).toEqual([100]);
        expect(resourceBars('Martin Paul')).toEqual([101, 103]);
        expect(resourceRow('Durand Léa').querySelector('[data-double-assignment]')).toBeNull();
        await showTab('machines');
        // Machine : repère « ! » inchangé, pas de badge.
        expect(resourceRow('Presse 1').querySelectorAll('.planning-conflict')).toHaveLength(3);
        expect(section('machines').querySelector('.planning-overlap-badge')).toBeNull();
    });

    it('au clavier : flèches, Entrée, Échap ferme la liste puis la fenêtre', async () => {
        await mount();
        await openDialog(101);
        const field = combobox('Personnes');
        const active = () =>
            document.getElementById(field.getAttribute('aria-activedescendant'))?.querySelector('.planning-assign__label')
                .textContent;
        field.focus();
        await flush();
        expect(field.getAttribute('aria-activedescendant')).toBeNull();

        // Aucune option active : Entrée n'ajoute rien et n'enregistre pas.
        const enter = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
        field.dispatchEvent(enter);
        expect(enter.defaultPrevented).toBe(true);
        expect(tagLabels('Personnes')).toEqual(['Durand Léa']);

        key(field, 'ArrowUp');
        await flush();
        expect(active()).toBe('Petit Ana');
        key(field, 'ArrowDown');
        await flush();
        expect(active()).toBe('Martin Paul');
        expect(fieldset('Personnes').querySelectorAll('[aria-selected="true"]')).toHaveLength(1);
        key(field, 'Enter');
        await flush();
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Martin Paul']);
        expect(status('Personnes')).toBe('Martin Paul : ajout. 2 sélectionnées.');
        expect(document.activeElement).toBe(field);

        // Pendant la saisie, la première proposition est active.
        await filterBy('Personnes', 'petit');
        expect(active()).toBe('Petit Ana');

        key(field, 'Escape');
        await flush();
        expect(fieldset('Personnes').querySelector('[role="listbox"]')).toBeNull();
        expect(dialog()).not.toBeNull();
        key(field, 'ArrowDown');
        await flush();
        expect(active()).toBe('Petit Ana');
        key(field, 'Escape');
        await flush();
        key(field, 'Escape');
        await flush();
        expect(dialog()).toBeNull();
        expect(api.updateOperation).not.toHaveBeenCalled();
    });

    it('retirer une étiquette place le focus sur la voisine, puis sur le champ sans ouvrir la liste', async () => {
        await mount();
        await openDialog(100);
        await remove('Personnes', 'Durand Léa');
        expect(document.activeElement.getAttribute('aria-label')).toBe('Retirer Petit Ana');
        expect(status('Personnes')).toBe('Durand Léa : retrait. 1 sélectionnée.');
        await remove('Personnes', 'Petit Ana');
        expect(document.activeElement).toBe(combobox('Personnes'));
        expect(dialog().querySelector('[role="listbox"]')).toBeNull();
        expect(status('Personnes')).toBe('Petit Ana : retrait. aucune sélectionnée.');
    });

    it('clavier virtuel à composition : filtre immédiat, champ vidé après un ajout', async () => {
        await mount();
        await openDialog(101);
        const field = combobox('Personnes');
        field.focus();
        field.dispatchEvent(new Event('compositionstart'));
        field.value = 'mar';
        field.dispatchEvent(new Event('input'));
        await flush();
        expect(shownLabels('Personnes')).toEqual(['Martin Paul']);
        options('Personnes')[0].click();
        await flush();
        expect(field.value).toBe('');
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Martin Paul']);
    });

    it('repère de double affectation sur l’étiquette, selon la période saisie (LE4)', async () => {
        await mount();
        await openDialog(100);
        const marked = () =>
            tags('Personnes')
                .filter((tag) => tag.querySelector('[data-double-assignment]'))
                .map((tag) => tag.querySelector('.planning-assign__tag-label').textContent);
        // 100 [0, 10[ : Durand occupée par 101 ; Petit contiguë avec 103 [10, 14[.
        expect(marked()).toEqual(['Durand Léa']);
        expect(tags('Personnes')[0].textContent).toContain('double affectation : Durand Léa');

        // Fin repoussée : Petit chevauche 103, et Martin, ajouté, aussi.
        type(dialog().querySelectorAll('input[type="date"]')[1], '2027-01-10');
        await add('Personnes', 'Martin Paul');
        expect(marked()).toEqual(['Durand Léa', 'Martin Paul', 'Petit Ana']);
        // Aucun blocage.
        expect(dialog().querySelector('button[type="submit"]').disabled).toBe(false);
    });

    it('au doigt, le clic qui suit le toucher d’une barre n’a pas d’effet dans la fenêtre ouverte', async () => {
        await mount();
        pointer('pointerdown', bar(101), 250, 10, 'touch');
        pointer('pointerup', window, 250, 10, 'touch');
        await flush();
        const removeButton = fieldset('Personnes').querySelector('[data-remove]');

        // Clic « fantôme » envoyé par le navigateur à l'endroit touché : ignoré.
        removeButton.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, clientX: 251, clientY: 11 }));
        await flush();
        expect(tagLabels('Personnes')).toEqual(['Durand Léa']);

        // Un vrai clic ailleurs fonctionne.
        removeButton.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, clientX: 600, clientY: 300 }));
        await flush();
        expect(tagLabels('Personnes')).toEqual([]);
    });

    it('tout retirer envoie des listes vides', async () => {
        await mount();
        await openDialog(100);
        await remove('Personnes', 'Durand Léa');
        await remove('Personnes', 'Petit Ana');
        await remove('Machines', 'Presse 1');
        api.updateOperation.mockResolvedValue({ ...windowData().operations[0], people: [], machines: [], version: 2 });
        await submit();
        expect(api.updateOperation.mock.calls[0][2]).toMatchObject({ people: [], machines: [] });
    });

    it('refus du serveur (422) affiché sous le champ concerné, saisie conservée (E-2)', async () => {
        await mount();
        await openDialog(101);
        await add('Personnes', 'Martin Paul');
        api.updateOperation.mockRejectedValue(
            apiError('validation', 'La saisie est invalide.', {
                errors: { people: "Une personne sélectionnée n'existe plus." },
            }),
        );
        await submit();

        const error = fieldset('Personnes').querySelector('.erreur-champ');
        expect(error.textContent).toContain("Une personne sélectionnée n'existe plus.");
        expect(combobox('Personnes').getAttribute('aria-describedby')).toBe(error.id);
        expect(combobox('Personnes').getAttribute('aria-invalid')).toBe('true');
        expect(dialog().querySelector('.planning-dialog__alert')).toBeNull();
        expect(fieldset('Machines').querySelector('.erreur-champ')).toBeNull();
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Martin Paul']);
    });

    it('ressource supprimée entre-temps : listes rechargées, étiquette explicite et retirable (E-2)', async () => {
        await mount();
        await openDialog(101);
        const updated = windowData();
        updated.people = updated.people.filter((person) => person.id !== 3);
        api.fetchWindow.mockResolvedValue(updated);
        api.updateOperation.mockRejectedValueOnce(
            apiError('validation', 'La saisie est invalide.', {
                errors: { people: "Une personne sélectionnée n'existe plus." },
            }),
        );
        await submit();
        await flush();

        expect(tagLabels('Personnes')).toEqual(['Personne n° 3 (indisponible)']);
        await add('Personnes', 'Martin Paul');
        expect(tagLabels('Personnes')).toEqual(['Martin Paul', 'Personne n° 3 (indisponible)']);
        await remove('Personnes', 'Personne n° 3 (indisponible)');
        api.updateOperation.mockResolvedValue({ ...updated.operations.find((o) => o.id === 101), people: [7], version: 2 });
        await submit();
        expect(api.updateOperation.mock.lastCall[2].people).toEqual([7]);
        expect(dialog()).toBeNull();
    });
});

describe('Modifications simultanées (E-3, LE2)', () => {
    it('refus : saisie (période et affectations) conservée à côté des valeurs actuelles, noms lisibles', async () => {
        await mount();
        await openDialog(101);
        await add('Personnes', 'Martin Paul');
        await add('Machines', 'Tour CN');
        const endDate = dialog().querySelectorAll('input[type="date"]')[1];
        type(endDate, '2027-01-08');

        const current = { ...windowData().operations[1], people: [9, 3], machines: [], version: 5 };
        api.updateOperation.mockRejectedValueOnce(apiError('conflict', STALE, { code: 'stale', operation: current }));
        await submit();

        expect(dialog().querySelector('[role="alert"]').textContent).toContain(STALE);
        expect(dialog().querySelector('[data-conflict="people"]').textContent).toBe('Petit Ana, Durand Léa');
        expect(dialog().querySelector('[data-conflict="machines"]').textContent).toBe('Aucune');
        expect(tagLabels('Personnes')).toEqual(['Durand Léa', 'Martin Paul']);
        expect(tagLabels('Machines')).toEqual(['Tour CN']);
        expect(dialog().querySelectorAll('input[type="date"]')[1].value).toBe('2027-01-08');

        // Nouvel envoi avec la version à jour et la saisie conservée.
        api.updateOperation.mockResolvedValueOnce({ ...current, people: [3, 7], machines: [4], version: 6 });
        await submit();
        expect(api.updateOperation).toHaveBeenLastCalledWith(OPERATIONS_URL, expect.objectContaining({ version: 5 }), {
            start: START + 4,
            end: START + 10,
            people: [3, 7],
            machines: [4],
            comment: '',
        });
        expect(dialog()).toBeNull();
    });
});
