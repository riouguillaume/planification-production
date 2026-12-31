// @vitest-environment jsdom
/*
 * Entrées RH (spécification 002, section 21) : barres du tableau des
 * ressources (HR-7), fenêtre de saisie et suppression (HR-3, HR-4, HR-6),
 * bulles des catégories et gestes (HR-12 à HR-15). La
 * mise en page réelle est vérifiée par Playwright (tests/e2e/hr-entries.spec.js).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import { isoDateOf } from '../../resources/js/planning/time.js';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
    createOperation: vi.fn(),
    updateOperation: vi.fn(),
    deleteOperation: vi.fn(),
    createHrEntry: vi.fn(),
    updateHrEntry: vi.fn(),
    deleteHrEntry: vi.fn(),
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

const URL = '/planning/hr-entries';
const START = fixture.window.start;
const COLUMNS = fixture.window.end - START;
const STALE = 'Cette entrée RH a été modifiée par un autre utilisateur.';

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

const apiError = (kind, message, details = {}) =>
    Object.assign(new Error(message), { kind, errors: {}, code: null, hrEntry: null }, details);

// L'entrée 100 porte le même numéro que l'opération 100, sur la même personne.
const ENTRY = { id: 100, person_id: 3, hr_category_id: 1, start: START + 2, end: START + 6, version: 1 };

function windowData() {
    const data = structuredClone(fixture);
    data.operations = data.operations.map((item) => ({
        ...item, version: 1, machines: [], people: item.id === 100 ? [3] : [],
    }));
    data.people = [
        { id: 3, last_name: 'Durand', first_name: 'Léa', active: true },
        { id: 7, last_name: 'Martin', first_name: 'Paul', active: true },
        { id: 9, last_name: 'Petit', first_name: 'Ana', active: false },
    ];
    data.machines = [{ id: 2, name: 'Presse 1', description: null }];
    data.hr_categories = [
        { id: 1, name: 'Absence', color: '#FFFFFF', archived: false },
        { id: 2, name: 'Formation', color: '#000000', archived: false },
        { id: 3, name: 'Ancienne', color: '#0072B2', archived: true },
    ];
    data.hr_entries = [ENTRY, { ...ENTRY, id: 5, person_id: 9, hr_category_id: 3 }];

    return data;
}

let app;
let root;

async function mount(props = {}) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window', ordersUrl: '/o', operationsUrl: '/planning/operations', hrEntriesUrl: URL, loginUrl: '/login', ...props,
    });
    app.mount(root);
    await flush();
}

const row = (label) =>
    [...root.querySelectorAll('.planning-resource-row')].find(
        (element) => element.querySelector('.planning-resource-row__name').textContent === label,
    );
const entryBar = (id) => root.querySelector(`[data-hr-entry-id="${id}"]`);
const addButton = () => root.querySelector('.planning-resources__add');
const dialog = () => root.querySelector('dialog');
const field = (label) => {
    const element = [...dialog().querySelectorAll('label')].find((item) => item.textContent.trim() === label);

    return element ? document.getElementById(element.getAttribute('for')) : null;
};
const button = (text) => [...dialog().querySelectorAll('button')].find((item) => item.textContent.trim() === text);
const optionLabels = (select) => [...select.options].filter((item) => !item.disabled).map((item) => item.textContent.trim());

async function set(label, value) {
    field(label).value = value;
    field(label).dispatchEvent(new Event(field(label).tagName === 'SELECT' ? 'change' : 'input'));
    await nextTick();
}

async function submit() {
    dialog().querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();
}

async function clickCell(label, column) {
    const track = row(label).querySelector('.planning-resource-row__track');
    track.getBoundingClientRect = () => ({ left: 100, width: COLUMNS * 20 });
    track.dispatchEvent(new MouseEvent('click', { bubbles: true, clientX: 100 + column * 20 + 5 }));
    await nextTick();
}

beforeEach(() => {
    vi.resetAllMocks();
    api.fetchWindow.mockImplementation(async () => windowData());
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    delete document.elementFromPoint;
});

describe('barres (HR-7)', () => {
    it("empile l'entrée avec les opérations, sans repère de double affectation", async () => {
        await mount();

        const line = row('Durand Léa');
        expect(line.querySelector('[data-resource-operation-id="100"]')).not.toBeNull();
        const bar = entryBar(100);
        expect(bar.tagName).toBe('BUTTON');
        expect(bar.textContent.trim()).toBe('Absence');
        expect(bar.style.getPropertyValue('--couleur-type')).toBe('#FFFFFF');
        expect(bar.style.getPropertyValue('--couleur-type-texte')).toBe('#000000');
        expect([bar.style.getPropertyValue('--start'), bar.style.getPropertyValue('--span')]).toEqual(['2', '4']);
        expect(line.style.getPropertyValue('--tracks')).toBe('2');
        expect(root.querySelectorAll('[data-double-assignment]')).toHaveLength(0);
    });

    it('ne figure pas dans la fenêtre des conflits de la personne', async () => {
        // 100 [0, 10[ et 101 [4, 8[ ; entrée RH [2, 6[, qui recoupe les deux.
        const data = windowData();
        data.operations.find(({ id }) => id === 101).people = [3];
        api.fetchWindow.mockResolvedValue(data);
        await mount();

        row('Durand Léa').querySelector('[data-double-assignment]').click();
        await flush();
        expect(dialog().querySelectorAll('.planning-conflicts__item')).toHaveLength(1);
        expect(dialog().textContent).not.toContain('Absence');
    });

    it('reste visible quand seuls les OF terminés le sont, et montre une personne inactive qui a une entrée', async () => {
        await mount();
        const filter = [...root.querySelectorAll('input[type="checkbox"]')].find((item) =>
            item.closest('label')?.textContent.includes('OF terminés'),
        );
        filter.checked = true;
        filter.dispatchEvent(new Event('change'));
        await flush();

        expect(row('Durand Léa').querySelector('[data-resource-operation-id]')).toBeNull();
        expect(entryBar(100)).not.toBeNull();
        expect(row('Petit Ana').textContent).toContain('inactive');
        expect(entryBar(5).textContent.trim()).toBe('Ancienne');
    });

    it('reste visible quand la recherche ne trouve aucun OF (LK5)', async () => {
        await mount();
        const search = root.querySelector('input[type="search"]');
        search.value = 'aucun-of-ne-porte-ce-nom';
        search.dispatchEvent(new Event('input'));
        await flush();

        expect(root.textContent).toContain('Aucun OF ne correspond à la recherche');
        expect(entryBar(100)).not.toBeNull();
    });

    it("n'apparaît que dans l'onglet des personnes ; sans adresse, rien n'est modifiable", async () => {
        await mount();
        root.querySelector('[data-resource-tab="machines"]').click();
        await nextTick();
        expect(entryBar(100)).toBeNull();
        expect(addButton()).toBeNull();
        await clickCell('Presse 1', 3);
        expect(dialog()).toBeNull();
        app.unmount();
        root.remove();

        await mount({ hrEntriesUrl: '' });
        expect(addButton()).toBeNull();
        entryBar(100).click();
        await clickCell('Martin Paul', 3);
        expect(dialog()).toBeNull();
    });
});

describe('création (HR-3, HR-4)', () => {
    it('le bouton propose les personnes et catégories actives, sur une journée', async () => {
        await mount();
        addButton().click();
        await nextTick();

        expect(dialog().querySelector('h2').textContent).toBe('Ajouter une entrée RH');
        expect(optionLabels(field('Personne'))).toEqual(['Durand Léa', 'Martin Paul']);
        expect(optionLabels(field('Catégorie'))).toEqual(['Absence', 'Formation']);
        const today = isoDateOf(fixture.window.today);
        expect([field('Date de début').value, field('Créneau de début').value]).toEqual([today, '0']);
        expect([field('Date de fin').value, field('Créneau de fin').value]).toEqual([today, '1']);
        expect(dialog().querySelector('textarea')).toBeNull();
        expect(button('Supprimer…')).toBeUndefined();
    });

    it('le clic sur une case vide préremplit la personne et la demi-journée, puis enregistre', async () => {
        const saved = { id: 8, person_id: 7, hr_category_id: 2, start: START + 3, end: START + 4, version: 1 };
        api.createHrEntry.mockResolvedValue(saved);
        await mount();
        await clickCell('Martin Paul', 3);

        expect(field('Personne').value).toBe('7');
        expect([field('Date de début').value, field('Créneau de début').value]).toEqual([isoDateOf(START + 3), '1']);
        await set('Catégorie', '2');
        await submit();

        expect(api.createHrEntry).toHaveBeenCalledWith(URL, { personId: 7, categoryId: 2, start: START + 3, end: START + 4 });
        expect(dialog()).toBeNull();
        expect(row('Martin Paul').contains(entryBar(8))).toBe(true);
        expect(root.textContent).toContain('Formation de Martin Paul : entrée ajoutée');
    });

    it("ni une personne inactive ni une barre d'opération n'ouvrent la création", async () => {
        await mount();
        await clickCell('Petit Ana', 20);
        row('Durand Léa').querySelector('[data-resource-operation-id="100"]').click();
        await nextTick();
        expect(dialog()).toBeNull();
    });

    it('un refus du serveur garde la saisie, avec le message sous le champ', async () => {
        const message = 'Cette personne a déjà une entrée RH : les entrées RH ne peuvent pas se chevaucher.';
        api.createHrEntry.mockRejectedValue(apiError('validation', message, { errors: { start: message } }));
        await mount();
        await clickCell('Durand Léa', 3);
        await set('Catégorie', '1');
        await submit();

        const input = field('Date de début');
        expect(input.getAttribute('aria-invalid')).toBe('true');
        expect(document.getElementById(input.getAttribute('aria-describedby')).textContent).toContain(message);
        expect(field('Catégorie').value).toBe('1');
        expect(button('Ajouter').disabled).toBe(false);
    });

    it('sans catégorie active, la fenêtre renvoie au paramétrage', async () => {
        api.fetchWindow.mockResolvedValue({ ...windowData(), hr_categories: [], hr_entries: [] });
        await mount();
        addButton().click();
        await nextTick();

        expect(dialog().textContent).toContain('Aucune catégorie RH active');
        expect(button('Ajouter').disabled).toBe(true);
    });
});

describe('bulles des catégories et gestes (HR-12 à HR-15)', () => {
    const OVERLAP = 'Cette personne a déjà une entrée RH : les entrées RH ne peuvent pas se chevaucher.';
    const chips = () => [...root.querySelectorAll('[data-hr-category-id]')];
    const chip = (name) => chips().find((item) => item.textContent.trim() === name);
    const toasts = () => root.querySelector('.planning-toasts').textContent;
    const x = (column) => 100 + column * 20 + 5;
    const shown = (bar) => ['--start', '--span'].map((name) => bar.style.getPropertyValue(name));

    /** Piste d'une personne, mesurée (20 px par demi-journée) et placée sous le pointeur. */
    function trackOf(label) {
        const track = row(label).querySelector('.planning-resource-row__track');
        track.getBoundingClientRect = () => ({ left: 100, right: 100 + COLUMNS * 20, top: 0, bottom: 40, width: COLUMNS * 20, height: 40 });
        document.elementFromPoint = () => track;

        return track;
    }

    function pointer(type, target, clientX, clientY = 10) {
        const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX, clientY, button: 0 });
        Object.defineProperties(event, { pointerId: { value: 1 }, pointerType: { value: 'mouse' } });
        target.dispatchEvent(event);
    }

    async function drag(element, from, to) {
        pointer('pointerdown', element, from);
        pointer('pointermove', window, to);
        await nextTick();
        pointer('pointerup', window, to);
        await nextTick();
    }

    it("affiche les catégories actives, triées, dans l'onglet des personnes seulement", async () => {
        const data = windowData();
        data.hr_categories.reverse();
        api.fetchWindow.mockResolvedValue(data);
        await mount();

        expect(chips().map((item) => item.textContent.trim())).toEqual(['Absence', 'Formation']);
        expect(chip('Formation').style.getPropertyValue('--couleur-type')).toBe('#000000');
        const palette = chip('Absence').closest('ul');
        expect(palette.closest('.planning-resources__lead').contains(addButton())).toBe(true);
        expect(palette.classList.contains('planning-resources__palette')).toBe(true);
        expect(document.getElementById(palette.getAttribute('aria-describedby')).textContent).toContain('+ Entrée RH');

        root.querySelector('[data-resource-tab="machines"]').click();
        await nextTick();
        expect(chips()).toHaveLength(0);
        app.unmount();
        root.remove();

        await mount({ hrEntriesUrl: '' });
        expect(chips()).toHaveLength(0);
    });

    it('déposer une bulle crée une entrée d’une demi-journée, visible pendant l’enregistrement', async () => {
        let answer;
        api.createHrEntry.mockReturnValue(new Promise((resolve) => (answer = resolve)));
        await mount();
        trackOf('Martin Paul');
        pointer('pointerdown', chip('Formation'), 5);
        pointer('pointermove', window, x(3));
        await nextTick();
        expect(row('Martin Paul').querySelector('.planning-drop-target').style.getPropertyValue('--start')).toBe('3');
        expect(root.querySelector('.planning-gesture-tip').textContent).toContain('Formation');
        pointer('pointerup', window, x(3));
        await nextTick();

        expect(api.createHrEntry).toHaveBeenCalledWith(URL, { personId: 7, categoryId: 2, start: START + 3, end: START + 4 });
        expect(api.createOperation).not.toHaveBeenCalled();
        const pending = row('Martin Paul').querySelector('.planning-hr-bar');
        expect(pending.classList.contains('is-busy')).toBe(true);
        expect(shown(pending)).toEqual(['3', '1']);

        answer({ id: 8, person_id: 7, hr_category_id: 2, start: START + 3, end: START + 4, version: 1 });
        await flush();
        expect(row('Martin Paul').querySelectorAll('.planning-hr-bar')).toHaveLength(1);
        expect(entryBar(8).classList.contains('is-busy')).toBe(false);
        expect(dialog()).toBeNull();
    });

    it('un dépôt hors d’une personne active ou Échap ne crée rien', async () => {
        await mount();
        trackOf('Petit Ana');
        await drag(chip('Absence'), 5, x(20));
        // Les pastilles des opérations ne se déposent pas sur une personne, ni l'inverse.
        trackOf('Martin Paul');
        await drag(root.querySelector('[data-type-id]'), 5, x(20));
        const orderTrack = root.querySelector('.planning-row__track');
        orderTrack.getBoundingClientRect = () => ({ left: 100, width: COLUMNS * 20 });
        document.elementFromPoint = () => orderTrack;
        await drag(chip('Absence'), 5, x(20));

        trackOf('Martin Paul');
        pointer('pointerdown', chip('Absence'), 5);
        pointer('pointermove', window, x(20));
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        pointer('pointerup', window, x(20));
        await flush();

        expect(api.createHrEntry).not.toHaveBeenCalled();
        expect(api.createOperation).not.toHaveBeenCalled();
    });

    it('un chevauchement refusé retire la barre provisoire, avec le message du serveur', async () => {
        api.createHrEntry.mockRejectedValue(apiError('validation', 'Refus', { errors: { start: OVERLAP } }));
        await mount();
        trackOf('Durand Léa');
        await drag(chip('Absence'), 5, x(3));
        await flush();

        expect(row('Durand Léa').querySelectorAll('.planning-hr-bar')).toHaveLength(1);
        expect(toasts()).toContain(OVERLAP);
    });

    it('déplacer puis étirer une entrée enregistre sa période, sans ouvrir de fenêtre', async () => {
        api.updateHrEntry.mockImplementation(async (url, entry, { start, end }) => ({ ...entry, start, end, version: entry.version + 1 }));
        await mount();
        const track = trackOf('Durand Léa');
        await drag(entryBar(100), x(3), x(6));
        // Le navigateur peut envoyer le clic qui suit à la barre ou à la piste.
        entryBar(100).dispatchEvent(new MouseEvent('click', { bubbles: true, detail: 1 }));
        track.dispatchEvent(new MouseEvent('click', { bubbles: true, detail: 1, clientX: x(20) }));
        await flush();

        expect(api.updateHrEntry).toHaveBeenLastCalledWith(
            URL, expect.objectContaining({ id: 100, version: 1 }), { categoryId: 1, start: START + 5, end: START + 9 },
        );
        expect(shown(entryBar(100))).toEqual(['5', '4']);

        await drag(entryBar(100).querySelector('.planning-bar__handle--end'), x(8), x(10));
        await flush();
        expect(api.updateHrEntry).toHaveBeenLastCalledWith(
            URL, expect.objectContaining({ version: 2 }), { categoryId: 1, start: START + 5, end: START + 11 },
        );
        expect(api.updateOperation).not.toHaveBeenCalled();
        expect(dialog()).toBeNull();
    });

    it("l'opération de même numéro ne bouge pas avec l'entrée", async () => {
        await mount();
        trackOf('Durand Léa');
        const operation = root.querySelector('[data-resource-operation-id="100"]');
        const before = shown(operation);
        pointer('pointerdown', entryBar(100), x(3));
        pointer('pointermove', window, x(8));
        await nextTick();

        expect(shown(entryBar(100))).toEqual(['7', '4']);
        expect(shown(operation)).toEqual(before);
        expect(operation.classList.contains('is-previewing')).toBe(false);
        pointer('pointercancel', window, x(8));
    });

    it('un déplacement refusé ramène la barre à sa place', async () => {
        api.updateHrEntry.mockRejectedValue(apiError('validation', 'Refus', { errors: { start: OVERLAP } }));
        await mount();
        trackOf('Durand Léa');
        await drag(entryBar(100), x(3), x(6));
        await flush();

        expect(shown(entryBar(100))).toEqual(['2', '4']);
        expect(toasts()).toContain(OVERLAP);
    });

    it('déplacement d’une entrée modifiée ou supprimée entre-temps : message, puis état enregistré', async () => {
        const current = { ...ENTRY, start: START + 10, end: START + 12, version: 4 };
        api.updateHrEntry.mockRejectedValueOnce(apiError('conflict', STALE, { hrEntry: current }));
        await mount();
        api.fetchWindow.mockImplementation(async () => ({ ...windowData(), hr_entries: [current] }));
        trackOf('Durand Léa');
        await drag(entryBar(100), x(3), x(6));
        await flush();
        expect(shown(entryBar(100))).toEqual(['10', '2']);
        expect(toasts()).toContain(STALE);

        const message = "Cette entrée RH n'existe plus.";
        api.updateHrEntry.mockRejectedValueOnce(apiError('missing', message));
        api.fetchWindow.mockImplementation(async () => ({ ...windowData(), hr_entries: [] }));
        trackOf('Durand Léa');
        await drag(entryBar(100), x(10), x(13));
        await flush();
        expect(api.updateHrEntry.mock.calls[1][1].version).toBe(4);
        expect(entryBar(100)).toBeNull();
        expect(toasts()).toContain(message);
    });

    it('un appui sans déplacement ouvre la modification', async () => {
        await mount();
        trackOf('Durand Léa');
        await drag(entryBar(100), x(3), x(3) + 2);

        expect(dialog().querySelector('h2').textContent).toBe('Entrée RH');
        expect(api.updateHrEntry).not.toHaveBeenCalled();
    });
});

describe('modification et suppression (HR-3, HR-6)', () => {
    async function open(id = 100) {
        await mount();
        entryBar(id).click();
        await nextTick();
    }

    it('modifie la catégorie et la période, pas la personne', async () => {
        api.updateHrEntry.mockResolvedValue({ ...ENTRY, hr_category_id: 2, end: START + 8, version: 2 });
        await open();

        expect(field('Personne')).toBeNull();
        expect(dialog().textContent).toContain('Durand Léa');
        await set('Catégorie', '2');
        await set('Date de fin', isoDateOf(START + 7));
        await submit();

        expect(api.updateHrEntry).toHaveBeenCalledWith(
            URL, expect.objectContaining({ id: 100, version: 1 }), { personId: 3, categoryId: 2, start: START + 2, end: START + 8 },
        );
        expect(entryBar(100).textContent.trim()).toBe('Formation');
        expect(document.activeElement).toBe(entryBar(100));
    });

    it('propose la catégorie archivée de l’entrée, et elle seule parmi les archivées', async () => {
        await open(5);
        expect(optionLabels(field('Catégorie'))).toEqual(['Absence', 'Formation', 'Ancienne (archivée)']);
    });

    it('modification concurrente : saisie conservée, valeurs enregistrées affichées, nouvelle version envoyée', async () => {
        const current = { ...ENTRY, hr_category_id: 2, end: START + 10, version: 4 };
        api.updateHrEntry.mockRejectedValueOnce(apiError('conflict', STALE, { hrEntry: current }));
        await open();
        await set('Date de fin', isoDateOf(START + 6));
        await submit();

        expect(dialog().querySelector('[role="alert"]').textContent).toBe(STALE);
        expect(field('Date de fin').value).toBe(isoDateOf(START + 6));
        expect(dialog().querySelector('.planning-dialog__current').textContent).toContain('Formation');

        api.updateHrEntry.mockResolvedValue({ ...current, version: 5 });
        await submit();
        expect(api.updateHrEntry.mock.calls[1][1].version).toBe(4);
        expect(dialog()).toBeNull();
    });

    it('fiche fusionnée entre-temps : la nouvelle personne est nommée', async () => {
        const merged = { ...ENTRY, person_id: 7, version: 2 };
        api.updateHrEntry.mockRejectedValueOnce(apiError('conflict', STALE, { hrEntry: merged }));
        await open();
        api.fetchWindow.mockImplementation(async () => {
            const data = windowData();
            data.people = data.people.filter((person) => person.id !== 3);
            data.hr_entries = [merged];

            return data;
        });
        await submit();

        expect(dialog().querySelector('.planning-dialog__summary').textContent).toContain('Martin Paul');
    });

    it('supprime après confirmation', async () => {
        api.deleteHrEntry.mockResolvedValue({ deleted: true });
        await open();
        button('Supprimer…').click();
        await nextTick();

        expect(dialog().textContent).toContain('Absence de Durand Léa');
        expect(api.deleteHrEntry).not.toHaveBeenCalled();
        button('Supprimer').click();
        await flush();

        expect(api.deleteHrEntry).toHaveBeenCalledWith(URL, expect.objectContaining({ id: 100, version: 1 }));
        expect(entryBar(100)).toBeNull();
        expect(row('Durand Léa').querySelector('[data-resource-operation-id="100"]')).not.toBeNull();
    });

    it("une entrée supprimée entre-temps disparaît, avec un message", async () => {
        const message = "Cette entrée RH n'existe plus.";
        await open();
        api.fetchWindow.mockImplementation(async () => ({ ...windowData(), hr_entries: [] }));
        api.updateHrEntry.mockRejectedValue(apiError('missing', message));
        await submit();

        expect(dialog()).toBeNull();
        expect(entryBar(100)).toBeNull();
        expect(root.querySelector('.planning-toasts').textContent).toContain(message);
    });

    it('une suppression refusée parce que périmée ne supprime rien', async () => {
        const current = { ...ENTRY, end: START + 12, version: 2 };
        api.deleteHrEntry.mockRejectedValue(apiError('conflict', STALE, { hrEntry: current }));
        await open();
        button('Supprimer…').click();
        await nextTick();
        button('Supprimer').click();
        await flush();

        expect(dialog()).toBeNull();
        expect(entryBar(100)).not.toBeNull();
        expect(root.querySelector('.planning-toasts').textContent).toContain(STALE);
    });
});
