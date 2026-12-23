// @vitest-environment jsdom
/*
 * Édition des opérations sur la frise (lot D) : palette (D-1), création par
 * dépôt (D-2), étirement (D-4), déplacement (D-5), clic et clavier (D-6),
 * fenêtre « Opération » (D-7), suppression (D-8), « Ajouter une
 * opération… » (D-9), refus (D-10), actualisation différée (D-14, LD11),
 * retours visuels et mise à jour optimiste (LD13).
 *
 * jsdom ne calcule pas de mise en page : chaque piste mesure 560 px à partir
 * de x = 200 (10 px par demi-journée) et 50 px de haut ; elementFromPoint
 * est simulé à partir de ces mesures. Les gestes réels sont vérifiés par
 * Playwright (tests/e2e/operations.spec.js).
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
const { default: PlanningApp } = await import('../../resources/js/planning/PlanningApp.vue');

HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

const OPERATIONS_URL = '/planning/operations';
const START = fixture.window.start;
const TRACK_LEFT = 200;
const TRACK_WIDTH = 560;
const ROW_HEIGHT = 50;
const MINUTE = 60_000;

const flush = async () => {
    if (vi.isFakeTimers()) {
        await vi.advanceTimersByTimeAsync(0);
    } else {
        await new Promise((resolve) => setTimeout(resolve, 0));
    }

    await nextTick();
};

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((done, fail) => {
        resolve = done;
        reject = fail;
    });

    return { promise, resolve, reject };
}

function apiError(kind, message, details = {}) {
    return Object.assign(
        new Error(message),
        { kind, errors: {}, code: null, manufacturingOrder: null, operation: null },
        details,
    );
}

// Fenêtre de test : la fixture, avec une version par opération (lot D).
function windowData() {
    const data = structuredClone(fixture);
    data.operations = data.operations.map((operation) => ({ ...operation, version: 1 }));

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
    layout();
}

/* ---------- Mise en page simulée ---------- */

function layout() {
    [...root.querySelectorAll('.planning-row__track')].forEach((track, index) => {
        track.getBoundingClientRect = () => ({
            left: TRACK_LEFT,
            right: TRACK_LEFT + TRACK_WIDTH,
            width: TRACK_WIDTH,
            top: index * ROW_HEIGHT,
            bottom: (index + 1) * ROW_HEIGHT,
            height: ROW_HEIGHT,
            x: TRACK_LEFT,
            y: index * ROW_HEIGHT,
        });
    });
}

beforeEach(() => {
    document.elementFromPoint = (x, y) => {
        const tracks = [...(root?.querySelectorAll('.planning-row__track') ?? [])];
        const index = Math.floor(y / ROW_HEIGHT);

        if (y < 0 || index >= tracks.length || x < TRACK_LEFT || x >= TRACK_LEFT + TRACK_WIDTH) {
            return document.body;
        }

        return tracks[index];
    };
});

/** Abscisse du milieu d'une demi-journée (index relatif à la fenêtre). */
const columnX = (column) => TRACK_LEFT + column * 10 + 5;
const rowY = (index) => index * ROW_HEIGHT + 25;

function pointer(type, target, { x = 0, y = 0, pointerId = 1, button = 0 } = {}) {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX: x, clientY: y, button });
    Object.defineProperty(event, 'pointerId', { value: pointerId });
    target.dispatchEvent(event);

    return event;
}

function key(target, name) {
    target.dispatchEvent(new KeyboardEvent('keydown', { key: name, bubbles: true, cancelable: true }));
}

/* ---------- Sélecteurs ---------- */

const rowOf = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (element) => element.querySelector('.planning-row__number').textContent === number,
    );
const bar = (id) => root.querySelector(`.planning-bar[data-operation-id="${id}"]`);
const chip = (name) =>
    [...root.querySelectorAll('.planning-palette__item')].find((element) => element.textContent.trim() === name);
const dialog = () => root.querySelector('dialog');
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const announcement = () => root.querySelector('[aria-live="polite"]').textContent;
const toast = () => root.querySelector('.planning-toast')?.textContent ?? '';
const tip = () => root.querySelector('.planning-gesture-tip');
const position = (element) => ({
    start: Number(element.style.getPropertyValue('--start')),
    span: Number(element.style.getPropertyValue('--span')),
});

function type(input, value) {
    input.value = value;
    input.dispatchEvent(new Event('input'));
    input.dispatchEvent(new Event('change'));
}

async function submit() {
    dialog().querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();
}

/** Geste complet sur un élément : appui, déplacement, relâchement. */
async function gesture(target, from, to) {
    pointer('pointerdown', target, from);
    pointer('pointermove', window, to);
    await nextTick();
    pointer('pointerup', window, to);
    await flush();
}

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockImplementation(() => Promise.resolve(windowData()));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    delete document.elementFromPoint;
});

describe('Palette (D-1, LD1)', () => {
    it('une pastille par type actif, nom et couleur, triée par nom ; pas de type archivé', async () => {
        await mount();
        const items = [...root.querySelectorAll('.planning-palette__item')];
        expect(items.map((item) => item.textContent.trim())).toEqual(['Soudure', 'Usinage']);
        expect(items[0].classList.contains('couleur-operation-sky-blue')).toBe(true);
        expect(items[1].classList.contains('couleur-operation-blue')).toBe(true);
        expect(items[1].getAttribute('title')).toContain('Glisser sur la ligne d');
        // Alternative clavier rappelée aux lecteurs d'écran (LD7).
        const hint = root.querySelector(`#${CSS.escape(root.querySelector('.planning-palette').getAttribute('aria-describedby'))}`);
        expect(hint.textContent).toContain('Ajouter une opération');
    });
});

describe('Création par glisser-déposer (D-2, LD2, LD13)', () => {
    it('crée une opération d’une demi-journée à la demi-journée du dépôt, visible sans rechargement', async () => {
        await mount();
        const saving = deferred();
        api.createOperation.mockReturnValue(saving.promise);

        pointer('pointerdown', chip('Usinage'), { x: 50, y: -20 });
        pointer('pointermove', window, { x: columnX(12), y: rowY(2) });
        await nextTick();

        // Retour visuel : demi-journée visée sur la ligne OF-10, info-bulle avec la date.
        const target = rowOf('OF-10').querySelector('.planning-drop-target');
        expect(position(target)).toEqual({ start: 12, span: 1 });
        expect(target.classList.contains('couleur-operation-blue')).toBe(true);
        expect(tip().textContent).toContain('Usinage · dim. 10 janv. 2027 matin');
        expect(root.querySelector('.planning').classList.contains('is-gesturing-create')).toBe(true);

        // Vue et navigation sans effet pendant un geste (section 17).
        const requests = api.fetchWindow.mock.calls.length;
        for (const label of ['Semaine', 'Mois suivant', "Aujourd'hui"]) {
            [...root.querySelectorAll('.planning-toolbar button')].find((b) => b.textContent.trim() === label).click();
        }
        expect(api.fetchWindow).toHaveBeenCalledTimes(requests);

        pointer('pointerup', window, { x: columnX(12), y: rowY(2) });
        await flush();

        expect(api.createOperation).toHaveBeenCalledWith(OPERATIONS_URL, {
            manufacturingOrderId: 13,
            operationTypeId: 1,
            start: START + 12,
        });
        // Pendant l'enregistrement : barre à sa place, non manipulable.
        const pending = rowOf('OF-10').querySelector('.planning-bar');
        expect(pending.classList.contains('is-busy')).toBe(true);
        expect(position(pending)).toEqual({ start: 12, span: 1 });
        expect(tip()).toBeNull();

        saving.resolve({ id: 500, manufacturing_order_id: 13, operation_type_id: 1, start: START + 12, end: START + 13, version: 1 });
        await flush();

        expect(bar(500).classList.contains('is-busy')).toBe(false);
        expect(bar(500).getAttribute('role')).toBe('button');
        expect(announcement()).toBe("Opération Usinage créée sur l'OF OF-10, dim. 10 janv. 2027 matin.");
        // Aucun rechargement de la fenêtre.
        expect(api.fetchWindow).toHaveBeenCalledTimes(1);
    });

    it('Échap pendant le geste annule sans rien créer', async () => {
        await mount();
        pointer('pointerdown', chip('Soudure'), { x: 50, y: -20 });
        pointer('pointermove', window, { x: columnX(5), y: rowY(2) });
        await nextTick();
        key(document, 'Escape');
        await nextTick();
        expect(root.querySelector('.planning-drop-target')).toBeNull();
        expect(tip()).toBeNull();
        pointer('pointerup', window, { x: columnX(5), y: rowY(2) });
        await flush();
        expect(api.createOperation).not.toHaveBeenCalled();
        expect(announcement()).toBe('Création annulée.');
    });

    it('un dépôt hors d’une piste ne crée rien', async () => {
        await mount();
        await gesture(chip('Soudure'), { x: 50, y: -20 }, { x: 100, y: rowY(1) });
        expect(api.createOperation).not.toHaveBeenCalled();
        expect(announcement()).toContain('Création annulée');
    });

    it('refus du serveur (type archivé entre-temps) : la barre disparaît, message (D-3)', async () => {
        await mount();
        api.createOperation.mockRejectedValue(
            apiError('validation', 'La saisie est invalide.', {
                errors: { operation_type_id: "Ce type d'opération est archivé." },
            }),
        );
        await gesture(chip('Usinage'), { x: 50, y: -20 }, { x: columnX(3), y: rowY(2) });
        expect(rowOf('OF-10').querySelector('.planning-bar')).toBeNull();
        expect(toast()).toContain("Ce type d'opération est archivé.");
    });

    it('OF supprimé entre-temps : « Cet OF n’existe plus. », ligne retirée, rechargement (C-27)', async () => {
        await mount();
        api.fetchWindow.mockImplementation(() => new Promise(() => {}));
        api.createOperation.mockRejectedValue(apiError('missing', "Cet OF n'existe plus."));
        await gesture(chip('Usinage'), { x: 50, y: -20 }, { x: columnX(3), y: rowY(2) });
        expect(rowOf('OF-10')).toBeUndefined();
        expect(toast()).toContain("Cet OF n'existe plus.");
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });
});

describe('Étirement (D-4, LD3)', () => {
    it('le bord droit allonge par demi-journée ; mise à jour optimiste puis version à jour', async () => {
        await mount();
        const saving = deferred();
        api.updateOperation.mockReturnValue(saving.promise);
        const handle = bar(101).querySelector('.planning-bar__handle--end');

        pointer('pointerdown', handle, { x: columnX(8), y: rowY(0) });
        pointer('pointermove', window, { x: columnX(8) + 31, y: rowY(0) });
        await nextTick();
        expect(bar(101).classList.contains('is-previewing')).toBe(true);
        expect(position(bar(101))).toEqual({ start: 4, span: 7 });
        expect(tip().textContent).toBe('Soudure · du mer. 6 janv. 2027 matin au sam. 9 janv. 2027 matin');

        pointer('pointerup', window, { x: columnX(8) + 31, y: rowY(0) });
        await flush();
        expect(api.updateOperation).toHaveBeenCalledWith(
            OPERATIONS_URL,
            expect.objectContaining({ id: 101, version: 1, start: START + 4, end: START + 8 }),
            { start: START + 4, end: START + 11 },
        );
        // LD13 : la barre reste à sa nouvelle place pendant l'enregistrement.
        expect(position(bar(101))).toEqual({ start: 4, span: 7 });
        expect(bar(101).classList.contains('is-busy')).toBe(true);

        saving.resolve({ ...windowData().operations[1], end: START + 11, version: 2 });
        await flush();
        expect(bar(101).classList.contains('is-busy')).toBe(false);
        expect(announcement()).toContain("Opération Soudure de l'OF OF-2 : du mer. 6 janv. 2027 matin");

        // Le geste suivant part de la nouvelle version.
        api.updateOperation.mockResolvedValue({ ...windowData().operations[1], end: START + 12, version: 3 });
        await gesture(bar(101).querySelector('.planning-bar__handle--end'), { x: 300, y: 10 }, { x: 310, y: 10 });
        expect(api.updateOperation).toHaveBeenLastCalledWith(
            OPERATIONS_URL,
            expect.objectContaining({ id: 101, version: 2 }),
            { start: START + 4, end: START + 12 },
        );
    });

    it('le bord gauche ne descend pas sous une demi-journée ni avant la période affichée', async () => {
        await mount();
        api.updateOperation.mockImplementation((url, operation, period) => Promise.resolve({ ...operation, ...period, version: 2 }));
        const handle = bar(101).querySelector('.planning-bar__handle--start');
        await gesture(handle, { x: columnX(4), y: 10 }, { x: columnX(4) + 200, y: 10 });
        expect(api.updateOperation).toHaveBeenLastCalledWith(OPERATIONS_URL, expect.anything(), {
            start: START + 7,
            end: START + 8,
        });

        await gesture(bar(101).querySelector('.planning-bar__handle--start'), { x: columnX(7), y: 10 }, { x: 0, y: 10 });
        expect(api.updateOperation).toHaveBeenLastCalledWith(OPERATIONS_URL, expect.anything(), {
            start: START,
            end: START + 8,
        });
    });

    it('pas de poignée sur un bord hors de la période affichée (C-10)', async () => {
        await mount();
        expect(bar(110).querySelector('.planning-bar__handle')).toBeNull();
        expect(bar(100).querySelector('.planning-bar__handle--start')).not.toBeNull();
        expect(bar(100).querySelector('.planning-bar__handle--end')).not.toBeNull();
    });

    it('refus (saisie invalide) : la barre revient à sa place d’origine (LD13)', async () => {
        await mount();
        api.updateOperation.mockRejectedValue(
            apiError('validation', 'La saisie est invalide.', { errors: { end: 'La durée dépasse un an.' } }),
        );
        await gesture(bar(101).querySelector('.planning-bar__handle--end'), { x: columnX(8), y: 10 }, { x: columnX(10), y: 10 });
        expect(position(bar(101))).toEqual({ start: 4, span: 4 });
        expect(toast()).toContain('La durée dépasse un an.');
        expect(api.fetchWindow).toHaveBeenCalledTimes(1);
    });
});

describe('Déplacement (D-5, LD4)', () => {
    it('décale d’un nombre entier de demi-journées en conservant la durée, sur la même ligne', async () => {
        await mount();
        api.updateOperation.mockImplementation((url, operation, period) => Promise.resolve({ ...operation, ...period, version: 2 }));
        // Pointeur relâché sur une autre ligne : l'opération reste sur son OF.
        await gesture(bar(101), { x: columnX(6), y: rowY(0) }, { x: columnX(6) + 22, y: rowY(2) });
        expect(api.updateOperation).toHaveBeenCalledWith(
            OPERATIONS_URL,
            expect.objectContaining({ id: 101, manufacturing_order_id: 10 }),
            { start: START + 6, end: START + 10 },
        );
        expect(position(bar(101))).toEqual({ start: 6, span: 4 });
        expect(rowOf('OF-2').contains(bar(101))).toBe(true);
        expect(dialog()).toBeNull();
    });

    it('une barre qui déborde se déplace aussi (sa partie masquée suit)', async () => {
        await mount();
        api.updateOperation.mockImplementation((url, operation, period) => Promise.resolve({ ...operation, ...period, version: 2 }));
        await gesture(bar(110), { x: 400, y: rowY(1) }, { x: 430, y: rowY(1) });
        expect(api.updateOperation).toHaveBeenCalledWith(OPERATIONS_URL, expect.objectContaining({ id: 110 }), {
            start: 19703,
            end: 19803,
        });
    });
});

describe('Clic, clavier et fenêtre « Opération » (D-6, D-7, LD5)', () => {
    it('un clic (moins de 4 px) ouvre la fenêtre ; un glisser ne l’ouvre pas', async () => {
        await mount();
        await gesture(bar(101), { x: 250, y: 10 }, { x: 253, y: 12 });
        expect(dialog().querySelector('h2').textContent).toBe('Opération');
        expect(api.updateOperation).not.toHaveBeenCalled();
        expect(dialog().textContent).toContain('Soudure');
        expect(dialog().textContent).toContain('OF-2 — Bride DN150 inox');
        expect(dialog().textContent).toContain('du mer. 6 janv. 2027 matin au jeu. 7 janv. 2027 après-midi');
        button(dialog(), 'Annuler').click();
        await flush();
        expect(dialog()).toBeNull();
        expect(document.activeElement).toBe(bar(101));
    });

    it('Entrée sur la barre ouvre la fenêtre, Suppr la confirmation', async () => {
        await mount();
        expect(bar(101).getAttribute('tabindex')).toBe('0');
        expect(bar(101).getAttribute('aria-keyshortcuts')).toBe('Enter Delete');
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
        expect(dialog().querySelector('h2').textContent).toBe('Opération');
        button(dialog(), 'Annuler').click();
        await flush();
        key(bar(101), 'Delete');
        await flush();
        expect(dialog().querySelector('h2').textContent).toBe("Supprimer l'opération ?");
    });

    it('modifie le début et la fin par date et créneau', async () => {
        await mount();
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
        const [startDate, endDate] = dialog().querySelectorAll('input[type="date"]');
        const [startSlot, endSlot] = dialog().querySelectorAll('select');
        expect([startDate.value, startSlot.value, endDate.value, endSlot.value]).toEqual(['2027-01-06', '0', '2027-01-07', '1']);
        expect(document.activeElement).toBe(startDate);

        api.updateOperation.mockResolvedValue({ ...windowData().operations[1], start: START + 5, end: START + 10, version: 2 });
        type(startSlot, '1');
        type(endDate, '2027-01-08');
        await submit();

        expect(api.updateOperation).toHaveBeenCalledWith(OPERATIONS_URL, expect.objectContaining({ id: 101, version: 1 }), {
            start: START + 5,
            end: START + 10,
            people: [],
            machines: [],
            comment: '',
        });
        expect(dialog()).toBeNull();
        expect(position(bar(101))).toEqual({ start: 5, span: 5 });
        expect(toast()).toContain("Opération Soudure de l'OF OF-2 modifiée");
    });

    it('une fin antérieure au début est refusée avec un message sous le champ', async () => {
        await mount();
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
        api.updateOperation.mockRejectedValue(
            apiError('validation', 'La saisie est invalide.', { errors: { end: 'La fin doit être postérieure au début.' } }),
        );
        const endDate = dialog().querySelectorAll('input[type="date"]')[1];
        type(endDate, '2027-01-05');
        await submit();
        expect(api.updateOperation.mock.calls[0][2]).toEqual({ start: START + 4, end: START + 4, people: [], machines: [], comment: '' });
        expect(dialog().querySelector('.erreur-champ').textContent).toContain('La fin doit être postérieure au début.');
        expect(endDate.getAttribute('aria-invalid')).toBe('true');
        expect(endDate.getAttribute('aria-describedby')).toBe(dialog().querySelector('.erreur-champ').id);
    });
});

describe('Commentaire (LG1, LG2)', () => {
    const TEXT = 'Nécessite 4 personnes\n<b>pont roulant</b>';
    const textarea = () => dialog().querySelector('textarea');
    const mark = (id) => bar(id).querySelector('[data-comment-mark]');

    function withComment(comment = TEXT) {
        const data = windowData();
        data.operations[1].comment = comment;

        return data;
    }

    async function open() {
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
    }

    it('repère, texte complet au survol et mention accessible, seulement avec un commentaire', async () => {
        api.fetchWindow.mockResolvedValue(withComment());
        await mount();
        expect(mark(101)).not.toBeNull();
        expect(bar(101).title).toContain(`\nCommentaire : ${TEXT}`);
        expect(bar(101).querySelector('.sr-only').textContent).toContain(', avec un commentaire');
        expect(bar(101).querySelector('b')).toBeNull();
        expect(mark(100)).toBeNull();
        expect(bar(100).title).not.toContain('Commentaire');
        expect(bar(100).querySelector('.sr-only').textContent).not.toContain('commentaire');
    });

    it('champ multiligne facultatif, prérempli ; l’enregistrement met le repère à jour', async () => {
        await mount();
        await open();
        expect(textarea().value).toBe('');
        expect(textarea().required).toBe(false);
        expect(textarea().maxLength).toBe(500);
        type(textarea(), TEXT);
        await nextTick();
        expect(dialog().querySelector('.planning-dialog__comment .aide').textContent).toContain(`${TEXT.length} saisis`);

        api.updateOperation.mockResolvedValueOnce({ ...withComment().operations[1], version: 2 });
        await submit();
        expect(api.updateOperation.mock.calls[0][2].comment).toBe(TEXT);
        expect(dialog()).toBeNull();
        expect(mark(101)).not.toBeNull();

        await open();
        expect(textarea().value).toBe(TEXT);
        type(textarea(), '');
        api.updateOperation.mockResolvedValueOnce({ ...withComment(null).operations[1], version: 3 });
        await submit();
        expect(api.updateOperation.mock.lastCall[2].comment).toBe('');
        expect(mark(101)).toBeNull();
    });

    it('refus du serveur (422) affiché sous le champ, saisie conservée', async () => {
        await mount();
        await open();
        type(textarea(), 'Trop long');
        const message = 'Le texte de commentaire ne peut contenir plus de 500 caractères.';
        api.updateOperation.mockRejectedValue(apiError('validation', 'La saisie est invalide.', { errors: { comment: message } }));
        await submit();
        const error = dialog().querySelector('.planning-dialog__comment .erreur-champ');
        expect(error.textContent).toContain(message);
        expect(textarea().getAttribute('aria-describedby')).toContain(error.id);
        expect(textarea().getAttribute('aria-invalid')).toBe('true');
        expect(textarea().value).toBe('Trop long');
        expect(dialog().querySelector('.planning-dialog__alert')).toBeNull();
    });

    it('modification simultanée : saisie conservée à côté du commentaire enregistré', async () => {
        await mount();
        await open();
        type(textarea(), 'Ma saisie');
        api.updateOperation.mockRejectedValueOnce(
            apiError('conflict', 'Modifiée.', { code: 'stale', operation: { ...withComment().operations[1], version: 5 } }),
        );
        await submit();
        expect(textarea().value).toBe('Ma saisie');
        expect(dialog().querySelector('[data-conflict="comment"]').textContent).toBe(TEXT);
    });

    it('déplacer la barre n’envoie pas le commentaire', async () => {
        api.fetchWindow.mockResolvedValue(withComment());
        await mount();
        api.updateOperation.mockResolvedValue({ ...withComment().operations[1], start: START + 6, end: START + 10, version: 2 });
        await gesture(bar(101), { x: 250, y: 10 }, { x: 270, y: 10 });
        expect(api.updateOperation).toHaveBeenCalledTimes(1);
        expect(api.updateOperation.mock.calls[0][2]).not.toHaveProperty('comment');
        expect(mark(101)).not.toBeNull();
    });
});

describe('Suppression (D-8, LD6)', () => {
    it('confirmation rappelant type, OF, période et caractère définitif ; annuler ne supprime rien', async () => {
        await mount();
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
        button(dialog(), 'Supprimer…').click();
        await flush();

        expect(dialog().querySelector('h2').textContent).toBe("Supprimer l'opération ?");
        expect(dialog().textContent).toContain(
            "L'opération Soudure de l'OF OF-2, du mer. 6 janv. 2027 matin au jeu. 7 janv. 2027 après-midi, sera supprimée.",
        );
        expect(dialog().textContent).toContain('Cette suppression est définitive.');
        expect(document.activeElement).toBe(button(dialog(), 'Annuler'));
        button(dialog(), 'Annuler').click();
        await flush();
        expect(api.deleteOperation).not.toHaveBeenCalled();
        expect(bar(101)).not.toBeNull();
        expect(document.activeElement).toBe(bar(101));
    });

    it('confirmer supprime l’opération seule', async () => {
        await mount();
        api.deleteOperation.mockResolvedValue(true);
        bar(101).focus();
        key(bar(101), 'Delete');
        await flush();
        button(dialog(), 'Supprimer').click();
        await flush();
        expect(api.deleteOperation).toHaveBeenCalledWith(OPERATIONS_URL, expect.objectContaining({ id: 101, version: 1 }));
        expect(bar(101)).toBeNull();
        expect(bar(100)).not.toBeNull();
        expect(toast()).toContain("Opération Soudure de l'OF OF-2 supprimée.");
        expect(document.activeElement).toBe(root.querySelector('.planning'));
    });
});

describe('Ajouter une opération… (D-9, LD7)', () => {
    async function openAdd(number) {
        const line = rowOf(number);
        line.querySelector('.planning-row__menu-button').click();
        await flush();
        button(line, 'Ajouter une opération…').click();
        await flush();
    }

    it('crée au clavier une opération d’une demi-journée du type et à la date choisis', async () => {
        await mount();
        await openAdd('OF-10');
        expect(dialog().querySelector('h2').textContent).toBe("Ajouter une opération à l'OF OF-10");
        const [typeSelect, slotSelect] = dialog().querySelectorAll('select');
        expect([...typeSelect.options].map((option) => option.textContent)).toEqual(['Soudure', 'Usinage']);
        // Date proposée : aujourd'hui (fenêtre du serveur), matin.
        expect(dialog().querySelector('input[type="date"]').value).toBe('2027-01-07');
        expect(document.activeElement).toBe(typeSelect);

        api.createOperation.mockResolvedValue({ id: 600, manufacturing_order_id: 13, operation_type_id: 1, start: START + 7, end: START + 8, version: 1 });
        type(typeSelect, '1');
        type(slotSelect, '1');
        await submit();

        expect(api.createOperation).toHaveBeenCalledWith(OPERATIONS_URL, {
            manufacturingOrderId: 13,
            operationTypeId: 1,
            start: START + 7,
        });
        expect(dialog()).toBeNull();
        expect(bar(600)).not.toBeNull();
        expect(toast()).toContain("Opération Usinage ajoutée à l'OF OF-10, jeu. 7 janv. 2027 après-midi.");
    });

    it('affiche le refus du serveur sous le champ concerné', async () => {
        await mount();
        await openAdd('OF-10');
        api.createOperation.mockRejectedValue(
            apiError('validation', 'La saisie est invalide.', { errors: { operation_type_id: "Ce type d'opération est archivé." } }),
        );
        await submit();
        expect(dialog().querySelector('.erreur-champ').textContent).toContain("Ce type d'opération est archivé.");
        expect(dialog().querySelector('select').getAttribute('aria-invalid')).toBe('true');
    });
});

describe('Modifications simultanées (D-10, LD8)', () => {
    const STALE = 'Cette opération a été modifiée par un autre utilisateur.';

    it('déplacement refusé (409) : message, barre à jour, rechargement de la frise', async () => {
        await mount();
        const reloaded = deferred();
        api.fetchWindow.mockReturnValueOnce(reloaded.promise);
        const current = { ...windowData().operations[1], start: START + 20, end: START + 22, version: 3 };
        api.updateOperation.mockRejectedValue(apiError('conflict', STALE, { code: 'stale', operation: current }));
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });

        expect(toast()).toContain(STALE);
        expect(position(bar(101))).toEqual({ start: 20, span: 2 });
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('fenêtre « Opération » : saisie conservée à côté des nouvelles valeurs, nouvel enregistrement possible', async () => {
        await mount();
        bar(101).focus();
        key(bar(101), 'Enter');
        await flush();
        const current = { ...windowData().operations[1], start: START + 20, end: START + 22, version: 5 };
        api.updateOperation.mockRejectedValueOnce(apiError('conflict', STALE, { code: 'stale', operation: current }));
        const endDate = dialog().querySelectorAll('input[type="date"]')[1];
        type(endDate, '2027-01-08');
        await submit();

        expect(dialog().querySelector('[role="alert"]').textContent).toContain(STALE);
        expect(dialog().textContent).toContain('Valeurs enregistrées entre-temps');
        expect(dialog().querySelector('.planning-dialog__current').textContent).toContain(
            'du jeu. 14 janv. 2027 matin au jeu. 14 janv. 2027 après-midi',
        );
        expect(dialog().querySelectorAll('input[type="date"]')[1].value).toBe('2027-01-08');

        api.updateOperation.mockResolvedValueOnce({ ...current, start: START + 4, end: START + 10, version: 6 });
        await submit();
        expect(api.updateOperation).toHaveBeenLastCalledWith(OPERATIONS_URL, expect.objectContaining({ version: 5 }), {
            start: START + 4,
            end: START + 10,
            people: [],
            machines: [],
            comment: '',
        });
        expect(dialog()).toBeNull();
    });

    it('déplacement refusé (404) : « Cette opération n’existe plus. », barre retirée', async () => {
        await mount();
        api.fetchWindow.mockImplementation(() => new Promise(() => {}));
        api.updateOperation.mockRejectedValue(apiError('missing', "Cette opération n'existe plus."));
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
        expect(bar(101)).toBeNull();
        expect(toast()).toContain("Cette opération n'existe plus.");
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('suppression refusée (modifiée entre-temps) : rien n’est supprimé, message, rechargement', async () => {
        await mount();
        api.fetchWindow.mockImplementation(() => new Promise(() => {}));
        api.deleteOperation.mockRejectedValue(apiError('conflict', STALE, { code: 'stale', operation: null }));
        bar(101).focus();
        key(bar(101), 'Delete');
        await flush();
        button(dialog(), 'Supprimer').click();
        await flush();
        expect(dialog()).toBeNull();
        expect(bar(101)).not.toBeNull();
        expect(toast()).toContain(STALE);
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('session expirée : retour à la page de connexion', async () => {
        const assign = vi.fn();
        const original = window.location;
        Object.defineProperty(window, 'location', { value: { ...original, assign }, configurable: true });

        try {
            await mount();
            api.updateOperation.mockRejectedValue(apiError('session', 'Votre session a expiré.'));
            await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
            expect(assign).toHaveBeenCalledWith('/login?session=expired');
        } finally {
            Object.defineProperty(window, 'location', { value: original, configurable: true });
        }
    });
});

describe('Refus, annulation et enregistrement en cours (M7, LD13)', () => {
    it('déplacement refusé (409) sans opération renvoyée : la barre revient à sa place d’origine', async () => {
        await mount();
        api.fetchWindow.mockImplementation(() => new Promise(() => {}));
        api.updateOperation.mockRejectedValue(
            apiError('conflict', 'Cette opération a été modifiée par un autre utilisateur.', { code: 'stale' }),
        );
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
        expect(position(bar(101))).toEqual({ start: 4, span: 4 });
        expect(bar(101).classList.contains('is-busy')).toBe(false);
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
    });

    it('pointercancel annule le geste sans rien enregistrer', async () => {
        await mount();
        pointer('pointerdown', bar(101), { x: 250, y: 10 });
        pointer('pointermove', window, { x: 290, y: 10 });
        await nextTick();
        expect(position(bar(101))).toEqual({ start: 8, span: 4 });
        pointer('pointercancel', window, { x: 290, y: 10 });
        await flush();
        expect(position(bar(101))).toEqual({ start: 4, span: 4 });
        expect(bar(101).classList.contains('is-previewing')).toBe(false);
        expect(tip()).toBeNull();
        pointer('pointerup', window, { x: 290, y: 10 });
        await flush();
        expect(api.updateOperation).not.toHaveBeenCalled();
        expect(dialog()).toBeNull();
        expect(announcement()).toBe('Modification annulée.');
    });

    it('une barre en cours d’enregistrement refuse un nouveau geste', async () => {
        await mount();
        const saving = deferred();
        api.updateOperation.mockReturnValue(saving.promise);
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
        expect(bar(101).getAttribute('aria-disabled')).toBe('true');
        expect(bar(101).querySelector('.planning-bar__handle')).toBeNull();

        await gesture(bar(101), { x: 290, y: 10 }, { x: 330, y: 10 });
        key(bar(101), 'Enter');
        key(bar(101), 'Delete');
        await flush();
        expect(api.updateOperation).toHaveBeenCalledTimes(1);
        expect(dialog()).toBeNull();

        saving.resolve({ ...windowData().operations[1], start: START + 8, end: START + 12, version: 2 });
        await flush();
        expect(bar(101).getAttribute('aria-disabled')).toBeNull();
    });
});

describe('Chargement de la fenêtre et gestes (I1)', () => {
    const refreshButton = () =>
        [...root.querySelectorAll('.planning-toolbar button')].find((b) => b.textContent.includes('Actualiser maintenant'));

    it('aucun geste ne commence pendant un chargement', async () => {
        await mount();
        const loaded = deferred();
        api.fetchWindow.mockReturnValueOnce(loaded.promise);
        refreshButton().click();
        await flush();

        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
        await gesture(chip('Usinage'), { x: 50, y: -20 }, { x: columnX(3), y: rowY(2) });
        expect(api.updateOperation).not.toHaveBeenCalled();
        expect(api.createOperation).not.toHaveBeenCalled();

        loaded.resolve(windowData());
        await flush();
        layout();
        api.updateOperation.mockResolvedValue({ ...windowData().operations[1], start: START + 8, end: START + 12, version: 2 });
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });
        expect(api.updateOperation).toHaveBeenCalledTimes(1);
    });

    it('une réponse partie avant un geste enregistré est relue au lieu d’être appliquée', async () => {
        await mount();
        const saving = deferred();
        api.updateOperation.mockReturnValue(saving.promise);
        await gesture(bar(101), { x: 250, y: 10 }, { x: 290, y: 10 });

        // Chargement demandé pendant l'enregistrement : sa réponse sera périmée.
        const stale = deferred();
        api.fetchWindow.mockReturnValueOnce(stale.promise);
        refreshButton().click();
        await flush();

        const saved = { ...windowData().operations[1], start: START + 8, end: START + 12, version: 2 };
        saving.resolve(saved);
        await flush();
        expect(position(bar(101))).toEqual({ start: 8, span: 4 });

        // Le serveur a maintenant l'opération à jour.
        api.fetchWindow.mockImplementation(() => {
            const fresh = windowData();
            fresh.operations = fresh.operations.map((operation) => (operation.id === 101 ? saved : operation));

            return Promise.resolve(fresh);
        });
        stale.resolve(windowData());
        await flush();
        await flush();

        expect(api.fetchWindow).toHaveBeenCalledTimes(3);
        expect(position(bar(101))).toEqual({ start: 8, span: 4 });

        // Le geste suivant part de la version 2 : pas de faux refus.
        layout();
        api.updateOperation.mockResolvedValue({ ...saved, end: START + 13, version: 3 });
        await gesture(bar(101).querySelector('.planning-bar__handle--end'), { x: 320, y: 10 }, { x: 330, y: 10 });
        expect(api.updateOperation).toHaveBeenLastCalledWith(OPERATIONS_URL, expect.objectContaining({ version: 2 }), {
            start: START + 8,
            end: START + 13,
        });
    });

    it('une création enregistrée pendant un rechargement n’est pas perdue', async () => {
        await mount();
        const saving = deferred();
        api.createOperation.mockReturnValue(saving.promise);
        await gesture(chip('Usinage'), { x: 50, y: -20 }, { x: columnX(3), y: rowY(2) });

        // Rechargement demandé puis appliqué avant la réponse : la barre provisoire disparaît.
        refreshButton().click();
        await flush();
        expect(rowOf('OF-10').querySelector('.planning-bar')).toBeNull();

        saving.resolve({ id: 700, manufacturing_order_id: 13, operation_type_id: 1, start: START + 3, end: START + 4, version: 1 });
        await flush();
        expect(bar(700)).not.toBeNull();
        expect(root.querySelectorAll('.planning-bar[data-operation-id="700"]')).toHaveLength(1);
    });
});

describe('Actualisation différée pendant un geste (D-14, LD11)', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    const passiveCalls = () => api.fetchWindow.mock.calls.filter(([url]) => url === '/planning/window/refresh');

    it('aucune actualisation pendant le geste ni pendant son enregistrement ; reprise ensuite', async () => {
        await mount({ refreshUrl: '/planning/window/refresh' });
        const saving = deferred();
        api.updateOperation.mockReturnValue(saving.promise);

        pointer('pointerdown', bar(101), { x: 250, y: 10 });
        pointer('pointermove', window, { x: 290, y: 10 });
        await vi.advanceTimersByTimeAsync(MINUTE);
        expect(passiveCalls()).toHaveLength(0);

        pointer('pointerup', window, { x: 290, y: 10 });
        await vi.advanceTimersByTimeAsync(MINUTE);
        expect(passiveCalls()).toHaveLength(0);

        saving.resolve({ ...windowData().operations[1], start: START + 8, end: START + 12, version: 2 });
        await vi.advanceTimersByTimeAsync(0);
        await nextTick();
        expect(passiveCalls()).toHaveLength(1);
    });

    it('aucune actualisation pendant le glisser d’une pastille', async () => {
        await mount({ refreshUrl: '/planning/window/refresh' });
        pointer('pointerdown', chip('Usinage'), { x: 50, y: -20 });
        pointer('pointermove', window, { x: columnX(3), y: rowY(2) });
        await vi.advanceTimersByTimeAsync(MINUTE);
        expect(passiveCalls()).toHaveLength(0);
        key(document, 'Escape');
        await vi.advanceTimersByTimeAsync(0);
        await nextTick();
        expect(passiveCalls()).toHaveLength(1);
    });
});

describe('Lecture seule sans data-operations-url', () => {
    it('ni palette, ni barre focalisable, ni « Ajouter une opération… »', async () => {
        await mount({ operationsUrl: '' });
        expect(root.querySelector('.planning-palette')).toBeNull();
        expect(bar(101).getAttribute('role')).toBeNull();
        expect(bar(101).querySelector('.planning-bar__handle')).toBeNull();
        await gesture(bar(101), { x: 250, y: 10 }, { x: 251, y: 10 });
        expect(dialog()).toBeNull();
        expect(button(rowOf('OF-2'), 'Ajouter une opération…')).toBeUndefined();
    });
});
