// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, h, nextTick } from 'vue';
import ResourceResizer from '../../resources/js/planning/ResourceResizer.vue';
import { heightLimits } from '../../resources/js/planning/frameSizes.js';

/*
 * Hauteur du tableau des ressources (D-22). jsdom ne calcule pas de mise en
 * page : cadre de 700 px, zone des OF de 500 px, échelle de 80 px et lignes de
 * 50 px. Bornes attendues : 700 - 580 = 120 et 700 - 180 = 520.
 */
const KEY = 'planning.resources-height.7';
let app;
let host;
let frameHeight;

async function mount(userId = '7') {
    app?.unmount();
    host?.remove();
    host = document.body.appendChild(document.createElement('div'));
    app = createApp({
        render: () => h('div', { class: 'frame' }, [
            h('div', { class: 'orders', style: 'min-height: 130px; max-height: 580px' }),
            h(ResourceResizer, { userId }),
            h('div'),
        ]),
    });
    app.mount(host);
    await nextTick();
}

const handle = () => host.querySelector('[role="separator"]');
const now = () => Number(handle().getAttribute('aria-valuenow'));
const applied = () => host.querySelector('.frame').style.getPropertyValue('--planning-resources-height');
const isSet = () => handle().classList.contains('is-set');

async function press(key, options = {}) {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...options });
    handle().dispatchEvent(event);
    await nextTick();

    return event;
}

async function pointer(type, clientY) {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientY, button: 0 });
    Object.defineProperty(event, 'pointerId', { value: 1 });
    handle().dispatchEvent(event);
    await nextTick();
}

beforeEach(() => {
    frameHeight = 700;
    vi.spyOn(HTMLElement.prototype, 'clientHeight', 'get').mockImplementation(() => frameHeight);
    vi.spyOn(HTMLElement.prototype, 'offsetHeight', 'get').mockImplementation(function () {
        return this.className === 'orders' ? 500 : 0;
    });
});

afterEach(() => {
    app?.unmount();
    host?.remove();
    app = host = null;
    vi.restoreAllMocks();
    localStorage.clear();
});

describe('bornes', () => {
    it('la zone des OF garde sa part, le tableau ses onglets et une ligne', () => {
        const orders = { ordersMin: 192, ordersMax: 648 };
        expect(heightLimits(16, { available: 600, ...orders })).toEqual({ min: 80, max: 408 });
        // Grand écran : au-delà de 10 lignes d'OF, la place revient au tableau.
        expect(heightLimits(16, { available: 900, ...orders })).toEqual({ min: 252, max: 708 });
        // Fenêtre très basse : le minimum du tableau l'emporte.
        expect(heightLimits(16, { available: 200, ...orders })).toEqual({ min: 80, max: 80 });
    });
});

describe('ResourceResizer', () => {
    it('séparateur libellé, atteignable au clavier ; partage automatique sans choix', async () => {
        await mount();
        expect(handle().getAttribute('aria-label')).toBe('Hauteur du tableau des ressources');
        expect(handle().getAttribute('aria-orientation')).toBe('horizontal');
        expect(handle().tabIndex).toBe(0);
        expect([now(), handle().getAttribute('aria-valuemin'), handle().getAttribute('aria-valuemax')]).toEqual([200, '120', '520']);
        expect(isSet()).toBe(false);
        expect(localStorage).toHaveLength(0);
    });

    it('flèche haut : tableau plus haut ; flèche bas : moins ; Début et Fin : bornes ; mémorisé', async () => {
        await mount();
        expect((await press('ArrowUp')).defaultPrevented).toBe(true);
        expect(applied()).toBe('216px');
        expect(isSet()).toBe(true);
        expect(localStorage.getItem(KEY)).toBe('216');
        await press('ArrowDown');
        await press('ArrowDown');
        expect(now()).toBe(184);
        await press('Home');
        await press('ArrowDown');
        expect(now()).toBe(120);
        await press('End');
        await press('ArrowUp');
        expect(now()).toBe(520);
        expect((await press('ArrowDown', { altKey: true })).defaultPrevented).toBe(false);
        expect((await press('ArrowLeft')).defaultPrevented).toBe(false);
        expect(now()).toBe(520);
    });

    it('tirée vers le haut, elle agrandit le tableau, sans dépasser les bornes ; mémorisée au relâchement', async () => {
        await mount();
        await pointer('pointerdown', 500);
        await pointer('pointermove', 400);
        expect(applied()).toBe('300px');
        expect(localStorage.getItem(KEY)).toBeNull();
        await pointer('pointermove', 0);
        expect(applied()).toBe('520px');
        await pointer('pointermove', 900);
        expect(applied()).toBe('120px');
        await pointer('pointerup', 900);
        expect(localStorage.getItem(KEY)).toBe('120');
    });

    it.each([
        ['Échap', () => press('Escape')],
        ['geste interrompu', () => pointer('pointercancel', 400)],
    ])('%s : partage précédent rétabli, rien de mémorisé', async (_, cancel) => {
        await mount();
        await pointer('pointerdown', 500);
        await pointer('pointermove', 400);
        await cancel();
        expect(isSet()).toBe(false);
        expect(now()).toBe(200);
        expect(localStorage).toHaveLength(0);
    });

    it('relue au chargement, pour cet utilisateur seulement ; valeur illisible ignorée', async () => {
        localStorage.setItem(KEY, '300');
        await mount();
        expect([applied(), isSet()]).toEqual(['300px', true]);
        await mount('8');
        expect(isSet()).toBe(false);
        localStorage.setItem(KEY, 'haute');
        await mount();
        expect(isSet()).toBe(false);
    });

    it('fenêtre basse : affichage borné, choix conservé', async () => {
        localStorage.setItem(KEY, '500');
        frameHeight = 400;
        await mount();
        expect(applied()).toBe('220px');
        expect(localStorage.getItem(KEY)).toBe('500');
    });
});
