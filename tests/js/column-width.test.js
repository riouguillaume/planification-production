// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import ColumnResizer from '../../resources/js/planning/ColumnResizer.vue';
import { clampWidth, parseWidth, widthLimits } from '../../resources/js/planning/columnWidth.js';

/* Largeur de la colonne des OF (D-21). jsdom : 16 px de texte, cadre sans largeur. */
const KEY = 'planning.order-column-width.7';
const VARIABLE = '--planning-order-width';

let app;
let frame;

async function mount(userId = '7') {
    app?.unmount();
    frame?.remove();
    frame = document.createElement('div');
    const host = document.createElement('div');
    document.body.appendChild(frame).appendChild(host);
    app = createApp(ColumnResizer, { target: frame, userId });
    app.mount(host);
    await nextTick();
}

const handle = () => frame.querySelector('[role="separator"]');
const now = () => Number(handle().getAttribute('aria-valuenow'));
const applied = () => frame.style.getPropertyValue(VARIABLE);

async function press(key, options = {}) {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...options });
    handle().dispatchEvent(event);
    await nextTick();

    return event;
}

async function pointer(type, clientX, pointerId = 1) {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX, button: 0 });
    Object.defineProperty(event, 'pointerId', { value: pointerId });
    handle().dispatchEvent(event);
    await nextTick();
}

afterEach(() => {
    app?.unmount();
    frame?.remove();
    app = frame = null;
    vi.restoreAllMocks();
    localStorage.clear();
});

describe('bornes', () => {
    it('13 à 40 rem, moitié du cadre au plus, jamais sous la largeur par défaut', () => {
        expect(widthLimits(16, 240, Infinity)).toEqual({ min: 208, max: 640 });
        expect(widthLimits(16, 240, 1000)).toEqual({ min: 208, max: 500 });
        expect(widthLimits(16, 240, 360)).toEqual({ min: 208, max: 240 });
        expect(clampWidth(100, { min: 208, max: 640 })).toBe(208);
        expect(clampWidth(300.4, { min: 208, max: 640 })).toBe(300);
        expect(clampWidth(900, { min: 208, max: 640 })).toBe(640);
    });

    it('valeur mémorisée illisible ignorée', () => {
        expect(parseWidth('320')).toBe(320);
        [null, '', 'large', '-5', 'Infinity'].forEach((value) => expect(parseWidth(value)).toBeNull());
    });
});

describe('ColumnResizer', () => {
    it('séparateur libellé, atteignable au clavier ; largeur par défaut laissée à la feuille de style', async () => {
        await mount();
        expect(handle().getAttribute('aria-label')).toBe('Largeur de la colonne des OF');
        expect(handle().getAttribute('aria-orientation')).toBe('vertical');
        expect(handle().tabIndex).toBe(0);
        expect([now(), handle().getAttribute('aria-valuemin'), handle().getAttribute('aria-valuemax')]).toEqual([240, '208', '640']);
        expect(applied()).toBe('');
        expect(localStorage).toHaveLength(0);
    });

    it('flèches, Début et Fin : largeur appliquée, bornée et mémorisée', async () => {
        await mount();
        expect((await press('ArrowRight')).defaultPrevented).toBe(true);
        expect(applied()).toBe('256px');
        expect(localStorage.getItem(KEY)).toBe('256');
        await press('ArrowLeft');
        await press('ArrowLeft');
        expect(now()).toBe(224);
        await press('Home');
        await press('ArrowLeft');
        expect(now()).toBe(208);
        await press('End');
        await press('ArrowRight');
        expect(applied()).toBe('640px');
        expect(handle().getAttribute('aria-valuetext')).toBe('640 pixels');

        // Autres touches et raccourcis du navigateur (Alt + flèche) : sans effet.
        expect((await press('ArrowLeft', { altKey: true })).defaultPrevented).toBe(false);
        expect((await press('a')).defaultPrevented).toBe(false);
        expect(now()).toBe(640);
    });

    it('glisser : suit le pointeur, mémorise au relâchement', async () => {
        await mount();
        await pointer('pointerdown', 250);
        await pointer('pointermove', 330);
        expect(applied()).toBe('320px');
        expect(localStorage.getItem(KEY)).toBeNull();
        await pointer('pointermove', 900, 2); // autre doigt : ignoré
        await pointer('pointerup', 330);
        expect(localStorage.getItem(KEY)).toBe('320');
        await pointer('pointermove', 500);
        expect(now()).toBe(320);
    });

    it.each([
        ['Échap', () => press('Escape')],
        ['geste interrompu', () => pointer('pointercancel', 400)],
    ])('%s : largeur précédente rétablie, rien de mémorisé', async (_, cancel) => {
        await mount();
        await pointer('pointerdown', 250);
        await pointer('pointermove', 400);
        await cancel();
        expect(applied()).toBe('');
        expect(now()).toBe(240);
        expect(localStorage).toHaveLength(0);
    });

    it('relue au chargement, pour cet utilisateur seulement', async () => {
        await mount();
        await press('ArrowRight');
        await mount();
        expect(applied()).toBe('256px');
        await mount('8');
        expect(applied()).toBe('');
        expect(now()).toBe(240);
    });

    it('fenêtre étroite : affichage borné, choix conservé', async () => {
        localStorage.setItem(KEY, '600');
        vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockReturnValue(1000);
        await mount();
        expect(applied()).toBe('500px');
        expect(localStorage.getItem(KEY)).toBe('600');
    });
});
