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
    sessionExpiredUrl: (url) => `${url}?session=expired`,
}));

const api = await import('../../resources/js/planning/api.js');
const { default: PlanningApp } = await import('../../resources/js/planning/PlanningApp.vue');

// jsdom n'implémente ni showModal ni close : simulation minimale (attribut open).
HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

const ORDERS_URL = '/planning/manufacturing-orders';

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

function apiError(kind, message, details = {}) {
    return Object.assign(new Error(message), { kind, errors: {}, code: null, manufacturingOrder: null }, details);
}

let app;
let root;

async function mount() {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, { windowUrl: '/planning/window', ordersUrl: ORDERS_URL, loginUrl: '/login' });
    app.mount(root);
    await flush();
}

const numbers = () => [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
const dialog = () => root.querySelector('dialog');
const button = (scope, text) => [...scope.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const row = (number) =>
    [...root.querySelectorAll('.planning-row')].find(
        (el) => el.querySelector('.planning-row__number').textContent === number,
    );

function type(input, value) {
    input.value = value;
    input.dispatchEvent(new Event('input'));
}

async function openMenu(number) {
    const toggle = row(number).querySelector('.planning-row__menu-button');
    toggle.focus();
    toggle.click();
    await flush();

    return row(number);
}

async function chooseAction(number, label) {
    const line = await openMenu(number);
    button(line, label).click();
    await flush();
}

async function submit() {
    dialog().querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
    await flush();
}

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockResolvedValue(structuredClone(fixture));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
});

describe('Création d’un OF (C-13, C-14)', () => {
    it('ouvre la fenêtre, crée l’OF en fin de liste, ferme et annonce', async () => {
        await mount();
        const opener = button(root, 'Nouvel OF');
        opener.focus();
        opener.click();
        await flush();

        const modal = dialog();
        expect(modal.getAttribute('aria-modal')).toBe('true');
        expect(modal.querySelector('h2').textContent).toBe('Nouvel OF');
        expect(modal.getAttribute('aria-labelledby')).toBe(modal.querySelector('h2').id);
        const [numberInput, descriptionInput] = modal.querySelectorAll('input');
        expect(document.activeElement).toBe(numberInput);

        api.createOrder.mockResolvedValue({
            id: 50, number: 'OF-50', description: 'Neuf', completed: false, position: 9999, version: 1, operations_count: 0,
        });
        type(numberInput, 'OF-50');
        type(descriptionInput, 'Neuf');
        await submit();

        expect(api.createOrder).toHaveBeenCalledWith(ORDERS_URL, {
            number: 'OF-50', description: 'Neuf', customer: '', delivery_date: '',
        });
        expect(dialog()).toBeNull();
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10', 'OF-50']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain('OF OF-50 créé.');
        expect(root.querySelector('[aria-live="polite"]').textContent).toBe('OF OF-50 créé.');
        expect(document.activeElement).toBe(opener);
        // Rechargement de la fenêtre pour les opérations, sans changer de période.
        expect(api.fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'month', start: 19726, completed: false });
    });

    it('422 : erreurs sous les champs reliées par aria-describedby, fenêtre ouverte', async () => {
        await mount();
        button(root, 'Nouvel OF').click();
        await flush();
        api.createOrder.mockRejectedValue(
            apiError('validation', 'Ce numéro est déjà utilisé.', {
                errors: { number: 'Ce numéro est déjà utilisé par un autre OF.' },
            }),
        );
        type(dialog().querySelector('input'), 'of-2');
        await submit();

        const input = dialog().querySelector('input');
        expect(input.getAttribute('aria-invalid')).toBe('true');
        const errorId = input.getAttribute('aria-describedby').split(' ').find((id) => id.endsWith('erreur'));
        expect(document.getElementById(errorId).textContent).toContain('Ce numéro est déjà utilisé par un autre OF.');
        expect(input.value).toBe('of-2');
        expect(dialog().querySelector('[role="alert"]')).toBeNull();
    });

    it('429 : message du serveur dans la fenêtre, rien d’ajouté', async () => {
        await mount();
        button(root, 'Nouvel OF').click();
        await flush();
        api.createOrder.mockRejectedValue(apiError('throttled', 'Trop de demandes, patientez une minute.'));
        type(dialog().querySelector('input'), 'OF-60');
        await submit();

        expect(dialog().querySelector('[role="alert"]').textContent).toContain('Trop de demandes, patientez une minute.');
        expect(numbers()).toEqual(['OF-2', 'of-3', 'OF-10']);
        expect(dialog().querySelector('input').value).toBe('OF-60');
    });

    it('Échap et Annuler ferment sans rien créer', async () => {
        await mount();
        button(root, 'Nouvel OF').click();
        await flush();
        dialog().dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
        await flush();
        expect(dialog()).toBeNull();

        button(root, 'Nouvel OF').click();
        await flush();
        button(dialog(), 'Annuler').click();
        await flush();
        expect(dialog()).toBeNull();
        expect(api.createOrder).not.toHaveBeenCalled();
    });

    it('Tab reste piégé dans la fenêtre', async () => {
        await mount();
        button(root, 'Nouvel OF').click();
        await flush();
        const last = button(dialog(), 'Créer');
        last.focus();
        dialog().dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true }));
        expect(document.activeElement).toBe(dialog().querySelector('input'));
        dialog().dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true }));
        expect(document.activeElement).toBe(last);
    });
});

describe('Modification d’un OF (C-16, C-26)', () => {
    it('enregistre avec la version et met la ligne à jour', async () => {
        await mount();
        await chooseAction('OF-2', 'Modifier…');
        const [numberInput] = dialog().querySelectorAll('input');
        expect(numberInput.value).toBe('OF-2');
        api.updateOrder.mockResolvedValue({ ...fixture.manufacturing_orders[0], description: 'Bride modifiée', version: 2 });
        type(dialog().querySelectorAll('input')[1], 'Bride modifiée');
        await submit();

        expect(api.updateOrder).toHaveBeenCalledWith(ORDERS_URL, fixture.manufacturing_orders[0], {
            number: 'OF-2',
            description: 'Bride modifiée',
            customer: '',
            delivery_date: '',
        });
        expect(dialog()).toBeNull();
        expect(row('OF-2').textContent).toContain('Bride modifiée');
        expect(document.activeElement).toBe(row('OF-2').querySelector('.planning-row__menu-button'));
    });

    it('409 stale : saisie conservée à côté des nouvelles valeurs, reprise avec la nouvelle version', async () => {
        await mount();
        await chooseAction('OF-2', 'Modifier…');
        const current = { ...fixture.manufacturing_orders[0], number: 'OF-2B', description: 'Par un autre', version: 5 };
        api.updateOrder.mockRejectedValueOnce(
            apiError('conflict', 'Cet OF a été modifié entre-temps.', { code: 'stale', manufacturingOrder: current }),
        );
        type(dialog().querySelector('input'), 'OF-2-ma-saisie');
        await submit();

        const modal = dialog();
        expect(modal).not.toBeNull();
        expect(modal.querySelector('[role="alert"]').textContent).toContain('Cet OF a été modifié entre-temps.');
        expect(modal.querySelector('input').value).toBe('OF-2-ma-saisie');
        const panel = modal.querySelector('.planning-dialog__current');
        expect(panel.textContent).toContain('OF-2B');
        expect(panel.textContent).toContain('Par un autre');
        expect(row('OF-2B')).toBeDefined();

        api.updateOrder.mockResolvedValueOnce({ ...current, number: 'OF-2-ma-saisie', version: 6 });
        await submit();
        expect(api.updateOrder).toHaveBeenLastCalledWith(ORDERS_URL, current, {
            number: 'OF-2-ma-saisie',
            description: 'Bride DN150 inox',
            customer: '',
            delivery_date: '',
        });
        expect(dialog()).toBeNull();
    });

    it('404 missing : fenêtre fermée, message, ligne retirée, frise rechargée', async () => {
        await mount();
        await chooseAction('of-3', 'Modifier…');
        api.fetchWindow.mockClear();
        api.updateOrder.mockRejectedValue(apiError('missing', "Cet OF n'existe plus.", { code: 'missing' }));
        await submit();

        expect(dialog()).toBeNull();
        expect(root.querySelector('[role="alert"]').textContent).toContain("Cet OF n'existe plus.");
        expect(api.fetchWindow).toHaveBeenCalled();
    });

    it('session expirée : redirection vers la connexion', async () => {
        const assign = vi.fn();
        vi.stubGlobal('location', { ...window.location, assign, href: window.location.href });
        await mount();
        await chooseAction('of-3', 'Modifier…');
        api.updateOrder.mockRejectedValue(apiError('session', 'Votre session a expiré.'));
        await submit();
        expect(assign).toHaveBeenCalledWith('/login?session=expired');
        vi.unstubAllGlobals();
    });
});

describe('Libellé cliquable et état dans la fenêtre', () => {
    const label = (number) => row(number).querySelector('.planning-row__text');
    const completedBox = () => dialog().querySelector('input[type="checkbox"]');

    function check(value) {
        completedBox().checked = value;
        completedBox().dispatchEvent(new Event('change'));
    }

    it('le libellé est un bouton qui ouvre la fenêtre de l’OF et reprend le focus à la fermeture', async () => {
        await mount();
        const target = label('OF-2');
        // Bouton natif : focus, Entrée et Espace gérés par le navigateur (vérifiés dans Playwright).
        expect(target.tagName).toBe('BUTTON');
        expect(target.getAttribute('aria-label')).toContain("Modifier l'OF OF-2");
        for (const outside of ['handle', 'move', 'actions']) {
            expect(target.contains(row('OF-2').querySelector(`.planning-row__${outside}`))).toBe(false);
        }
        target.focus();
        target.click();
        await flush();

        expect(dialog().querySelector('h2').textContent).toBe("Modifier l'OF OF-2");
        expect(dialog().querySelector('input').value).toBe('OF-2');
        expect(completedBox().checked).toBe(false);
        button(dialog(), 'Annuler').click();
        await flush();
        expect(document.activeElement).toBe(label('OF-2'));
    });

    it('fonctionne pendant une recherche', async () => {
        await mount();
        type(root.querySelector('.planning-search input'), 'of-10');
        await flush();
        expect(numbers()).toEqual(['OF-10']);
        label('OF-10').click();
        await flush();
        expect(dialog().querySelector('h2').textContent).toBe("Modifier l'OF OF-10");
    });

    it('case « OF terminé » : champs enregistrés, puis état, avec la nouvelle version', async () => {
        await mount();
        label('OF-2').click();
        await flush();
        const saved = { ...fixture.manufacturing_orders[0], description: 'Bride B', version: 2 };
        api.updateOrder.mockResolvedValue(saved);
        api.completeOrder.mockResolvedValue({ ...saved, completed: true, version: 3 });
        type(dialog().querySelectorAll('input')[1], 'Bride B');
        check(true);
        await submit();

        expect(api.completeOrder).toHaveBeenCalledWith(ORDERS_URL, saved);
        expect(api.reopenOrder).not.toHaveBeenCalled();
        expect(dialog()).toBeNull();
        expect(numbers()).toEqual(['of-3', 'OF-10']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain('OF OF-2 modifié et marqué terminé.');
    });

    it('état inchangé : aucune requête d’état ; absent à la création', async () => {
        await mount();
        label('OF-2').click();
        await flush();
        api.updateOrder.mockResolvedValue({ ...fixture.manufacturing_orders[0], version: 2 });
        await submit();
        expect(dialog()).toBeNull();
        expect(api.completeOrder).not.toHaveBeenCalled();
        expect(api.reopenOrder).not.toHaveBeenCalled();

        button(root, 'Nouvel OF').click();
        await flush();
        expect(completedBox()).toBeNull();
    });

    it('échec du changement d’état : fenêtre ouverte, nouvel essai avec la version enregistrée', async () => {
        await mount();
        label('OF-2').click();
        await flush();
        const saved = { ...fixture.manufacturing_orders[0], version: 2 };
        api.updateOrder.mockResolvedValue(saved);
        api.completeOrder.mockRejectedValueOnce(apiError('throttled', 'Trop de demandes.'));
        check(true);
        await submit();
        expect(dialog().querySelector('[role="alert"]').textContent).toContain('Trop de demandes.');
        expect(completedBox().checked).toBe(true);

        api.completeOrder.mockResolvedValue({ ...saved, completed: true, version: 3 });
        await submit();
        expect(api.updateOrder.mock.calls[1][1]).toEqual(saved);
        expect(dialog()).toBeNull();
    });
});

describe('Terminer, rouvrir, supprimer (C-17, C-18, LC8)', () => {
    it('marque terminé sans confirmation : la ligne disparaît sans le filtre', async () => {
        await mount();
        api.completeOrder.mockResolvedValue({ ...fixture.manufacturing_orders[1], completed: true, version: 2 });
        await chooseAction('of-3', 'Marquer terminé');

        expect(api.completeOrder).toHaveBeenCalledWith(ORDERS_URL, fixture.manufacturing_orders[1]);
        expect(dialog()).toBeNull();
        expect(numbers()).toEqual(['OF-2', 'OF-10']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain('OF of-3 marqué terminé.');
        // La ligne a disparu : le focus revient au conteneur de la frise.
        expect(document.activeElement).toBe(root.querySelector('.planning'));
    });

    it('OF terminé affiché avec le filtre : Rouvrir à la place de Marquer terminé', async () => {
        await mount();
        const checkbox = root.querySelector('input[type="checkbox"]');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();

        const line = await openMenu('OF-4');
        expect(button(line, 'Marquer terminé')).toBeUndefined();
        expect(button(line, 'Modifier…')).toBeDefined();
        expect(button(line, 'Supprimer…')).toBeDefined();
        api.reopenOrder.mockResolvedValue({ ...fixture.manufacturing_orders[2], completed: false, version: 3 });
        button(line, 'Rouvrir').click();
        await flush();
        expect(api.reopenOrder).toHaveBeenCalledWith(ORDERS_URL, fixture.manufacturing_orders[2]);
        // En cours de nouveau : hors de la vue des OF terminés.
        expect(row('OF-4')).toBeFalsy();
    });

    it('409 stale sans saisie : message, OF rechargé, rien de relancé', async () => {
        await mount();
        const current = { ...fixture.manufacturing_orders[0], description: 'Changée', version: 7 };
        api.completeOrder.mockRejectedValue(
            apiError('conflict', 'Cet OF a été modifié entre-temps.', { code: 'stale', manufacturingOrder: current }),
        );
        await chooseAction('OF-2', 'Marquer terminé');

        expect(api.completeOrder).toHaveBeenCalledTimes(1);
        expect(root.querySelector('[role="alert"]').textContent).toContain('Cet OF a été modifié entre-temps.');
        expect(row('OF-2').textContent).toContain('Changée');
    });

    it('suppression : confirmation avec numéro, nombre d’opérations et caractère définitif', async () => {
        await mount();
        await chooseAction('OF-2', 'Supprimer…');
        const modal = dialog();
        expect(modal.querySelector('h2').textContent).toBe("Supprimer l'OF OF-2 ?");
        expect(modal.textContent).toContain('avec ses 4 opérations');
        expect(modal.textContent).toContain('définitive');
        expect(document.activeElement).toBe(button(modal, 'Annuler'));

        button(modal, 'Annuler').click();
        await flush();
        expect(api.deleteOrder).not.toHaveBeenCalled();
        expect(numbers()).toContain('OF-2');

        await chooseAction('OF-2', 'Supprimer…');
        api.deleteOrder.mockResolvedValue(4);
        button(dialog(), 'Supprimer').click();
        await flush();
        expect(api.deleteOrder).toHaveBeenCalledWith(ORDERS_URL, fixture.manufacturing_orders[0]);
        expect(dialog()).toBeNull();
        expect(numbers()).toEqual(['of-3', 'OF-10']);
        expect(root.querySelector('.planning-toast--success').textContent).toContain(
            'OF OF-2 supprimé avec 4 opérations.',
        );
    });

    it('suppression refusée par la limite (429) : message dans la fenêtre, OF conservé', async () => {
        await mount();
        await chooseAction('OF-10', 'Supprimer…');
        expect(dialog().textContent).toContain("Il n'a aucune opération.");
        api.deleteOrder.mockRejectedValue(apiError('throttled', 'Trop de demandes.'));
        button(dialog(), 'Supprimer').click();
        await flush();
        expect(dialog().querySelector('[role="alert"]').textContent).toContain('Trop de demandes.');
        expect(numbers()).toContain('OF-10');
    });

    it('le menu se ferme par Échap et rend le focus à son bouton', async () => {
        await mount();
        const line = await openMenu('OF-2');
        const toggle = line.querySelector('.planning-row__menu-button');
        expect(toggle.getAttribute('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(button(line, 'Modifier…'));
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        expect(document.activeElement).toBe(button(line, 'Marquer terminé'));
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        await flush();
        expect(toggle.getAttribute('aria-expanded')).toBe('false');
        expect(document.activeElement).toBe(toggle);
    });
});

describe('Client et délai (003, lot 1)', () => {
    const withDetails = { ...fixture.manufacturing_orders[0], customer: 'Client A', delivery_date: '2027-01-15' };

    async function mountWithDetails() {
        const data = structuredClone(fixture);
        data.manufacturing_orders[0] = withDetails;
        api.fetchWindow.mockResolvedValue(data);
        await mount();
    }

    it('délai court à côté du numéro ; client et délai complet dans l’info-bulle ; rien si absents', async () => {
        await mountWithDetails();
        const time = row('OF-2').querySelector('time');
        expect(time.getAttribute('datetime')).toBe('2027-01-15');
        expect(time.textContent).toContain('15/01/27');
        const title = row('OF-2').querySelector('.planning-row__text').title;
        expect(title).toContain('Client : Client A');
        expect(title).toContain('Délai : 15/01/2027');
        // Client sous le numéro et la description (LI4) ; pas de ligne vide sans client.
        const parts = [...row('OF-2').querySelector('.planning-row__text').children].map((element) => element.className);
        expect(parts.at(-1)).toBe('planning-row__customer');
        expect(row('OF-2').querySelector('.planning-row__customer').textContent).toBe('Client A');
        expect(row('of-3').querySelector('.planning-row__customer')).toBeNull();
        expect(row('of-3').querySelector('time')).toBeNull();
        expect(row('of-3').querySelector('.planning-row__text').title).not.toContain('Client');
    });

    it('champs préremplis, modifiés puis effacés', async () => {
        await mountWithDetails();
        await chooseAction('OF-2', 'Modifier…');
        const [, , customer, date] = dialog().querySelectorAll('input');
        expect(customer.value).toBe('Client A');
        expect(date.value).toBe('2027-01-15');
        api.updateOrder.mockResolvedValue({ ...withDetails, customer: null, delivery_date: null, version: 2 });
        type(customer, '');
        type(date, '');
        await submit();

        expect(api.updateOrder.mock.calls[0][2]).toMatchObject({ customer: '', delivery_date: '' });
        expect(row('OF-2').querySelector('time')).toBeNull();
    });

    it('date incomplète : rien n’est envoyé, erreur sous le champ', async () => {
        await mountWithDetails();
        await chooseAction('OF-2', 'Modifier…');
        const date = dialog().querySelectorAll('input')[3];
        Object.defineProperty(date, 'validity', { configurable: true, value: { badInput: true } });
        await submit();

        expect(api.updateOrder).not.toHaveBeenCalled();
        expect(dialog().textContent).toContain('Date incomplète ou impossible.');
        expect(date.getAttribute('aria-invalid')).toBe('true');
        expect(document.activeElement).toBe(date);

        type(date, '2027-03-01');
        await flush();
        expect(dialog().textContent).not.toContain('Date incomplète');
    });

    it('422 sur le délai : erreur sous le champ, sans message général', async () => {
        await mountWithDetails();
        await chooseAction('OF-2', 'Modifier…');
        api.updateOrder.mockRejectedValue(
            apiError('validation', 'Refus', { errors: { delivery_date: 'Le délai doit être compris entre 2000 et 2100.' } }),
        );
        await submit();
        expect(dialog().textContent).toContain('Le délai doit être compris entre 2000 et 2100.');
        expect(dialog().querySelector('[role="alert"]')).toBeNull();
    });

    it('409 : client et délai enregistrés entre-temps affichés, saisie conservée', async () => {
        await mountWithDetails();
        await chooseAction('OF-2', 'Modifier…');
        api.updateOrder.mockRejectedValue(
            apiError('conflict', 'Modifié entre-temps.', {
                code: 'stale',
                manufacturingOrder: { ...withDetails, customer: 'Client B', delivery_date: '2027-02-01', version: 5 },
            }),
        );
        type(dialog().querySelectorAll('input')[2], 'Ma saisie');
        await submit();
        const panel = dialog().querySelector('.planning-dialog__current');
        expect(panel.textContent).toContain('Client B');
        expect(panel.textContent).toContain('01/02/2027');
        expect(dialog().querySelectorAll('input')[2].value).toBe('Ma saisie');
    });
});
