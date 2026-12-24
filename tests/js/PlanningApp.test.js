// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
    sessionExpiredUrl: (url) => `${url}?session=expired`,
}));

const { fetchWindow } = await import('../../resources/js/planning/api.js');
const { default: PlanningApp } = await import('../../resources/js/planning/PlanningApp.vue');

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
    });
    app.mount(root);
    await flush();
}

beforeEach(() => {
    fetchWindow.mockReset();
    fetchWindow.mockResolvedValue(structuredClone(fixture));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
});

describe('PlanningApp (sous-lot C.1)', () => {
    it('charge la fenêtre par défaut du serveur et affiche la période', async () => {
        await mount();
        expect(fetchWindow).toHaveBeenCalledWith('/planning/window', { view: 'month', start: null, completed: false });
        expect(root.querySelector('.planning-toolbar__period').textContent).toContain('du 4 janv. 2027 au 31 janv. 2027');
        expect(root.querySelectorAll('.planning-scale__half')).toHaveLength(56);
        expect(root.querySelectorAll('.planning-scale__day.is-weekend')).toHaveLength(8);
        expect(root.querySelectorAll('.planning-scale__half.is-today')).toHaveLength(2);
    });

    it("affiche les OF non terminés dans l'ordre reçu, ligne vide comprise", async () => {
        await mount();
        const numbers = [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
        expect(numbers).toEqual(['OF-2', 'of-3', 'OF-10']);
        const empty = root.querySelectorAll('.planning-row')[2];
        expect(empty.querySelector('.planning-bar')).toBeNull();
    });

    it('empile les barres et pose les positions par variables CSS', async () => {
        await mount();
        const row = root.querySelector('.planning-row');
        expect(row.style.getPropertyValue('--tracks')).toBe('3');
        const bars = row.querySelectorAll('.planning-bar');
        expect(bars).toHaveLength(4);
        const first = bars[0];
        expect(first.style.getPropertyValue('--couleur-type')).toBe('#0072B2');
        expect(first.style.getPropertyValue('--start')).toBe('0');
        expect(first.style.getPropertyValue('--span')).toBe('10');
        expect(first.getAttribute('title')).toBe('Usinage, OF OF-2, du lun. 4 janv. 2027 matin au ven. 8 janv. 2027 après-midi');
        expect([...row.querySelectorAll('.planning-bar')].some((bar) => bar.style.getPropertyValue('--couleur-type') === '#56B4E9')).toBe(true);
        expect(first.getAttribute('tabindex')).toBeNull();
    });

    it('signale les débordements avec les dates réelles', async () => {
        await mount();
        const bar = root.querySelectorAll('.planning-row')[1].querySelector('.planning-bar');
        expect(bar.classList.contains('continues-before')).toBe(true);
        expect(bar.classList.contains('continues-after')).toBe(true);
        expect(bar.style.getPropertyValue('--span')).toBe('56');
        expect(bar.getAttribute('title')).toContain('déborde de la période affichée des deux côtés');
        expect(bar.getAttribute('title')).toContain('du mar. 22 déc. 2026 matin au mar. 9 févr. 2027 après-midi');
    });

    it('navigue d’un mois par défaut, en demandant la demi-journée voisine de la période', async () => {
        await mount();
        const buttons = [...root.querySelectorAll('.planning-toolbar button')];
        buttons.find((b) => b.textContent.includes('Mois suivant')).click();
        await flush();
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'month', start: 19726 + 56, completed: false });
        buttons.find((b) => b.textContent.includes('Mois précédent')).click();
        await flush();
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'month', start: 19725, completed: false });
        buttons.find((b) => b.textContent.includes("Aujourd'hui")).click();
        await flush();
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'month', start: null, completed: false });
    });

    it('le filtre bascule : coché, les OF terminés seuls ; décoché, les OF en cours seuls', async () => {
        await mount();
        const checkbox = root.querySelector('input[type="checkbox"]');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'month', start: 19726, completed: true });
        const numbers = [...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent);
        expect(numbers).toEqual(['OF-4']);
        expect(root.querySelector('.planning-row').textContent).toContain('Terminé');
        // Aucune barre d'un OF en cours, même renvoyée par le serveur.
        expect(root.querySelectorAll('.planning-row .planning-bar')).toHaveLength(0);

        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        expect([...root.querySelectorAll('.planning-row__number')].map((el) => el.textContent)).toEqual(['OF-2', 'of-3', 'OF-10']);
    });

    it('filtre coché sans aucun OF terminé : message dédié', async () => {
        fetchWindow.mockImplementation(() => {
            const data = structuredClone(fixture);
            data.manufacturing_orders = data.manufacturing_orders.filter((order) => !order.completed);

            return Promise.resolve(data);
        });
        await mount();
        const checkbox = root.querySelector('input[type="checkbox"]');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change'));
        await flush();
        expect(root.querySelector('.planning-empty').textContent).toBe('Aucun OF terminé.');
    });

    it("affiche un message d'erreur et permet de réessayer", async () => {
        fetchWindow.mockRejectedValueOnce(Object.assign(new Error('Le serveur ne répond pas.'), { kind: 'network' }));
        await mount();
        const alert = root.querySelector('[role="alert"]');
        expect(alert.textContent).toContain('Le serveur ne répond pas.');
        alert.querySelector('button').click();
        await flush();
        expect(root.querySelector('[role="alert"]')).toBeNull();
        expect(root.querySelectorAll('.planning-row')).toHaveLength(3);
    });
});
