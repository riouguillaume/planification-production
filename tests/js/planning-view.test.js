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
const { nextFocus } = await import('../../resources/js/planning/usePlanningView.js');
const { dateOf, indexOf, mondayOf } = await import('../../resources/js/planning/time.js');

const KEY = 'planning.view.7';
// Lundi 4 janvier 2027, jour courant de la fixture.
const TODAY = 19726;

// Même découpage que App\Enums\PlanningView.
function period(view, index) {
    const date = dateOf(index);
    const [year, month] = [date.getUTCFullYear(), date.getUTCMonth() + 1];

    return {
        day: () => [index - (index % 2), index - (index % 2) + 2],
        week: () => [mondayOf(index), mondayOf(index) + 14],
        month: () => [indexOf(year, month, 1), month === 12 ? indexOf(year + 1, 1, 1) : indexOf(year, month + 1, 1)],
    }[view]();
}

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

let app;
let root;

async function mount(userId = '7') {
    app?.unmount();
    root?.remove();
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, {
        windowUrl: '/planning/window',
        refreshUrl: '/planning/window/refresh',
        ordersUrl: '/planning/manufacturing-orders',
        loginUrl: '/login',
        peopleScheduleUrl: '/planning/people-schedule',
        userId,
    });
    app.mount(root);
    await flush();
}

const button = (text) => [...root.querySelectorAll('button')].find((b) => b.textContent.trim() === text);
const click = async (text) => {
    button(text).click();
    await flush();
};
const pressed = () =>
    [...root.querySelectorAll('.planning-toolbar__views [aria-pressed="true"]')].map((b) => b.textContent.trim());
const shownPeriod = () => root.querySelector('.planning-toolbar__period .sr-only').textContent;
const months = () =>
    [...root.querySelectorAll('.planning-scale__month')].map((month) => [
        month.querySelector('.planning-scale__month-name').textContent,
        month.style.getPropertyValue('--span'),
    ]);
const columns = () => root.querySelectorAll('.planning-scale__half').length;

beforeEach(() => {
    localStorage.clear();
    fetchWindow.mockReset();
    fetchWindow.mockImplementation((url, { view, start }) => {
        const [first, end] = period(view, start ?? TODAY);

        return Promise.resolve({ ...structuredClone(fixture), window: { start: first, end, today: TODAY } });
    });
});

afterEach(() => {
    app?.unmount();
    root?.remove();
    app = root = undefined;
    localStorage.clear();
});

describe('vues de la frise (V-1 à V-7)', () => {
    it('trois vues, « Mois » par défaut, en demi-journées (V-1)', async () => {
        await mount();
        const group = root.querySelector('.planning-toolbar__views');
        expect(group.getAttribute('aria-label')).toBe('Affichage');
        expect([...group.querySelectorAll('button')].map((b) => b.textContent.trim())).toEqual(['Jour', 'Semaine', 'Mois']);
        expect(pressed()).toEqual(['Mois']);
        expect(shownPeriod()).toBe('Période du 1 janv. 2027 au 31 janv. 2027');
        expect(columns()).toBe(62);
        expect(root.querySelector('.planning').style.getPropertyValue('--planning-columns')).toBe('62');
        expect([...root.querySelectorAll('.planning-scale__week')].map((w) => w.textContent.trim())).toEqual([
            'S53', 'Semaine 1', 'Semaine 2', 'Semaine 3', 'Semaine 4',
        ]);
        expect(months()).toEqual([['Janvier 2027', '62']]);

        await click('Semaine');
        expect(pressed()).toEqual(['Semaine']);
        expect(columns()).toBe(14);
        expect(root.querySelector('.planning').style.getPropertyValue('--planning-columns')).toBe('14');

        await click('Jour');
        expect(shownPeriod()).toBe('Période lun. 4 janv. 2027');
        expect([...root.querySelectorAll('.planning-scale__half')].map((h) => h.textContent.trim())).toEqual(['M', 'A']);
        expect(root.querySelector('.planning-scale__week').textContent.trim()).toBe('Semaine 1');
    });

    it('bandeau des mois : deux segments au changement d’année (D-24)', async () => {
        await mount();
        await click('Semaine');
        expect(months()).toEqual([['Janvier 2027', '14']]);
        await click('Semaine précédente');
        expect(months()).toEqual([['Décembre 2026', '8'], ['Janvier 2027', '6']]);
        await click('Jour');
        expect(months()).toHaveLength(1);
    });

    it.each([
        ['Jour', 'Jour précédent', 'Jour suivant', 'lun. 4 janv. 2027', 'mar. 5 janv. 2027', 'dim. 3 janv. 2027'],
        ['Semaine', 'Semaine précédente', 'Semaine suivante', 'du 4 janv. 2027 au 10 janv. 2027', 'du 11 janv. 2027 au 17 janv. 2027', 'du 28 déc. 2026 au 3 janv. 2027'],
        ['Mois', 'Mois précédent', 'Mois suivant', 'du 1 janv. 2027 au 31 janv. 2027', 'du 1 févr. 2027 au 28 févr. 2027', 'du 1 déc. 2026 au 31 déc. 2026'],
    ])('vue « %s » : navigation du pas de la vue (V-3)', async (view, previous, next, current, after, before) => {
        await mount();
        await click(view);
        await click(next);
        expect(shownPeriod()).toBe(`Période ${after}`);
        await click(previous);
        await click(previous);
        expect(shownPeriod()).toBe(`Période ${before}`);
        await click("Aujourd'hui");
        expect(shownPeriod()).toBe(`Période ${current}`);
        expect(pressed()).toEqual([view]);
    });

    it('changer de vue garde la date regardée (V-4)', async () => {
        await mount();
        await click('Jour');
        for (let day = 0; day < 8; day++) {
            await click('Jour suivant');
        }
        expect(shownPeriod()).toBe('Période mar. 12 janv. 2027');
        await click('Semaine');
        expect(shownPeriod()).toBe('Période du 11 janv. 2027 au 17 janv. 2027');
        await click('Semaine suivante');
        await click('Jour');
        expect(shownPeriod()).toBe('Période lun. 18 janv. 2027');

        // Jour courant de nouveau affiché après une navigation : il est repris.
        await click("Aujourd'hui");
        await click('Mois');
        await click('Mois suivant');
        await click('Mois précédent');
        await click('Jour');
        expect(shownPeriod()).toBe('Période lun. 4 janv. 2027');
    });

    it('mémorisée par utilisateur, reprise à l’ouverture (V-5)', async () => {
        await mount('7');
        expect(localStorage).toHaveLength(0);
        await click('Semaine');
        expect(localStorage.getItem(KEY)).toBe('week');

        await mount('7');
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'week', start: null, completed: false });
        expect(pressed()).toEqual(['Semaine']);

        await mount('8');
        expect(pressed()).toEqual(['Mois']);

        localStorage.setItem(KEY, 'year');
        await mount('7');
        expect(pressed()).toEqual(['Mois']);
    });

    it('sans utilisateur : rien n’est mémorisé', async () => {
        await mount('');
        await click('Jour');
        expect(pressed()).toEqual(['Jour']);
        expect(localStorage).toHaveLength(0);
    });

    it('échec du changement : ancienne vue conservée, « Réessayer » rejoue la demande', async () => {
        await mount();
        fetchWindow.mockRejectedValueOnce(Object.assign(new Error('Le serveur ne répond pas.'), { kind: 'network' }));
        await click('Jour');
        expect(pressed()).toEqual(['Mois']);
        expect(columns()).toBe(62);
        expect(localStorage).toHaveLength(0);
        await click('Réessayer');
        expect(pressed()).toEqual(['Jour']);
        expect(shownPeriod()).toBe('Période lun. 4 janv. 2027');
    });
});

describe('demandes qui se croisent', () => {
    // Prochaine requête laissée en attente ; renvoie de quoi y répondre.
    function holdNext() {
        const answer = fetchWindow.getMockImplementation();
        let release;
        fetchWindow.mockImplementationOnce(
            (...args) => new Promise((resolve) => (release = () => resolve(answer(...args)))),
        );

        return async () => {
            release();
            await flush();
        };
    }

    it('« Aujourd’hui » oublie la date regardée auparavant (LH4)', async () => {
        await mount();
        await click('Semaine');
        await click('Semaine suivante');
        await click('Mois');
        await click("Aujourd'hui");
        await click('Jour');
        expect(shownPeriod()).toBe('Période lun. 4 janv. 2027');
    });

    it('cocher le filtre pendant un changement de vue ne l’annule pas', async () => {
        await mount();
        const release = holdNext();
        await click('Semaine');
        const filter = root.querySelector('.planning-toolbar__filter input');
        filter.checked = true;
        filter.dispatchEvent(new Event('change'));
        await flush();
        await release();
        expect(fetchWindow).toHaveBeenLastCalledWith('/planning/window', { view: 'week', start: null, completed: true });
        expect(pressed()).toEqual(['Semaine']);
        expect(localStorage.getItem(KEY)).toBe('week');
    });

    it('« suivant » est sans effet pendant un changement de vue', async () => {
        await mount();
        const release = holdNext();
        await click('Semaine');
        button('Mois suivant').click();
        await release();
        expect(fetchWindow).toHaveBeenCalledTimes(2);
        expect(shownPeriod()).toBe('Période du 4 janv. 2027 au 10 janv. 2027');
    });

    it('« Réessayer » survit à une actualisation automatique réussie', async () => {
        vi.useFakeTimers();
        const settle = () => vi.advanceTimersByTimeAsync(1);

        try {
            const mounted = mount();
            await settle();
            await mounted;
            fetchWindow.mockRejectedValueOnce(Object.assign(new Error('Le serveur ne répond pas.'), { kind: 'network' }));
            button('Jour').click();
            await settle();
            const calls = fetchWindow.mock.calls.length;
            await vi.advanceTimersByTimeAsync(61_000);
            expect(fetchWindow.mock.calls.length).toBeGreaterThan(calls);
            button('Réessayer').click();
            await settle();
            expect(pressed()).toEqual(['Jour']);
            expect(button('Réessayer')).toBeUndefined();
        } finally {
            vi.useRealTimers();
        }
    });

    it('page restée ouverte au changement de mois : le jour courant reste suivi', async () => {
        await mount();
        const february = indexOf(2027, 2, 1);
        fetchWindow.mockImplementation((url, { view, start }) => {
            const [first, end] = period(view, start ?? february);

            return Promise.resolve({ ...structuredClone(fixture), window: { start: first, end, today: february } });
        });
        await click('Actualiser maintenant');
        expect(shownPeriod()).toBe('Période du 1 janv. 2027 au 31 janv. 2027');
        await click('Jour');
        expect(shownPeriod()).toBe('Période lun. 1 févr. 2027');
    });
});

describe('nextFocus', () => {
    const february = { start: 100, end: 156, today: 20 };

    it('garde la date si elle est affichée, sinon le jour courant, sinon le début', () => {
        expect(nextFocus(110, february)).toBe(110);
        expect(nextFocus(null, february)).toBe(100);
        expect(nextFocus(156, february)).toBe(100);
        expect(nextFocus(110, { start: 0, end: 60, today: 20 })).toBeNull();
        expect(nextFocus(null, { start: 0, end: 60, today: 20 })).toBeNull();
    });
});

describe('Export PDF des ressources humaines (section 20)', () => {
    const link = () => [...root.querySelectorAll('a')].find((a) => a.textContent.trim() === 'Exporter PDF');

    it('suit la vue, la période et le filtre affichés', async () => {
        await mount();
        await click('Semaine');
        expect(link().getAttribute('href')).toBe(
            `/planning/people-schedule?view=week&start=${mondayOf(TODAY)}&completed=0`,
        );

        await click('Jour');
        await click('Jour suivant');
        expect(link().getAttribute('href')).toBe(`/planning/people-schedule?view=day&start=${TODAY + 2}&completed=0`);

        root.querySelector('.planning-toolbar__filter input').click();
        await flush();
        expect(link().getAttribute('href')).toContain('completed=1');
    });

    it('est désactivé et expliqué en vue « Mois »', async () => {
        await mount();
        await click('Mois');
        expect(link()).toBeUndefined();

        const disabled = [...root.querySelectorAll('button')].find((b) => b.textContent.includes('Exporter PDF'));
        expect(disabled.getAttribute('aria-disabled')).toBe('true');
        expect(disabled.title).toContain('choisir la vue « Jour » ou « Semaine »');
    });
});
