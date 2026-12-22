// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
    previewImport: vi.fn(),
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

const PREVIEW_URL = '/planning/manufacturing-orders/import/preview';
let app;
let root;

const flush = async () => {
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};
const button = (label) => [...root.querySelectorAll('button')].find((item) => item.textContent.trim() === label);
const dialog = () => root.querySelector('dialog');

async function mount(importPreviewUrl = PREVIEW_URL) {
    root = document.createElement('div');
    document.body.appendChild(root);
    app = createApp(PlanningApp, { windowUrl: '/w', ordersUrl: '/o', loginUrl: '/login', importPreviewUrl });
    app.mount(root);
    await flush();
}

async function openImport() {
    button('Importer').focus();
    button('Importer').click();
    await flush();
}

async function choose(file) {
    const input = dialog().querySelector('input[type=file]');
    Object.defineProperty(input, 'files', { value: [file], configurable: true });
    input.dispatchEvent(new Event('change'));
    await flush();
}

const workbook = (name = 'export.xlsx') => new File(['x'], name);

beforeEach(() => {
    vi.clearAllMocks();
    api.fetchWindow.mockResolvedValue(structuredClone(fixture));
});

afterEach(() => {
    app?.unmount();
    root?.remove();
});

describe('Import Altior : aperçu (003, lot 2)', () => {
    it('I-15 : bouton masqué sans URL d’aperçu', async () => {
        await mount('');
        expect(button('Importer')).toBeUndefined();
        expect(button('Nouvel OF')).toBeDefined();
    });

    it('I-3 : envoie le fichier choisi et affiche nombres et lignes ignorées', async () => {
        await mount();
        await openImport();
        expect(document.activeElement).toBe(dialog().querySelector('input[type=file]'));

        api.previewImport.mockResolvedValue({
            created: 3,
            updated: 2,
            unchanged: 1,
            ignored: [{ line: 7, number: null, reason: 'Référence vide' }],
        });
        const file = workbook();
        await choose(file);

        expect(api.previewImport).toHaveBeenCalledWith(PREVIEW_URL, file);
        expect([...dialog().querySelectorAll('dd')].map((item) => item.textContent)).toEqual(['3', '2', '1', '1']);
        expect([...dialog().querySelectorAll('tbody td')].map((item) => item.textContent)).toEqual(['7', '—', 'Référence vide']);
        expect(dialog().textContent).toContain('aucun OF n\'a été créé ni modifié');
        expect(document.activeElement.textContent).toContain('Aperçu de export.xlsx');

        button('Fermer').click();
        await flush();
        expect(dialog()).toBeNull();
        expect(document.activeElement).toBe(button('Importer'));
    });

    it('I-2 : affiche le refus sous le champ, puis accepte un autre fichier', async () => {
        await mount();
        await openImport();
        api.previewImport.mockRejectedValueOnce(
            Object.assign(new Error('Invalide'), { kind: 'validation', errors: { file: 'La feuille est absente.' } }),
        );
        await choose(workbook());

        const input = dialog().querySelector('input[type=file]');
        expect(input.getAttribute('aria-invalid')).toBe('true');
        expect(dialog().querySelector('.erreur-champ').textContent).toContain('export.xlsx : La feuille est absente.');
        expect(document.activeElement).toBe(input);

        api.previewImport.mockResolvedValueOnce({ created: 0, updated: 0, unchanged: 0, ignored: [] });
        await choose(workbook());
        expect(dialog().querySelector('.erreur-champ')).toBeNull();
        expect(dialog().querySelector('table')).toBeNull();
    });

    it('R16 : un fichier de plus de 2 Mo n’est pas envoyé', async () => {
        await mount();
        await openImport();
        await choose(new File([new Uint8Array(2 * 1024 * 1024 + 1)], 'gros.xlsx'));

        expect(api.previewImport).not.toHaveBeenCalled();
        expect(dialog().textContent).toContain('2 Mo au plus');
    });

    it('n’affiche que la réponse du dernier fichier choisi', async () => {
        await mount();
        await openImport();
        let answerFirst;
        api.previewImport.mockReturnValueOnce(new Promise((resolve) => (answerFirst = resolve)));
        await choose(workbook('premier.xlsx'));
        expect(dialog().querySelector('[role=status]').textContent).toContain('Analyse de premier.xlsx');

        api.previewImport.mockResolvedValueOnce({ created: 5, updated: 0, unchanged: 0, ignored: [] });
        await choose(workbook('second.xlsx'));
        answerFirst({ created: 9, updated: 9, unchanged: 9, ignored: [] });
        await flush();

        expect(dialog().querySelector('h3').textContent).toContain('second.xlsx');
        expect(dialog().querySelector('dd').textContent).toBe('5');
    });
});
