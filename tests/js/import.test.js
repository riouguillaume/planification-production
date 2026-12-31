// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createApp, nextTick } from 'vue';
import fixture from './fixtures/window.json';

vi.mock('../../resources/js/planning/api.js', () => ({
    fetchWindow: vi.fn(),
    previewImport: vi.fn(),
    importOrders: vi.fn(),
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
const IMPORT_URL = '/planning/manufacturing-orders/import';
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
    app = createApp(PlanningApp, { windowUrl: '/w', ordersUrl: '/o', loginUrl: '/login', importPreviewUrl, importUrl: IMPORT_URL });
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

        const [url, sent] = api.previewImport.mock.calls[0];
        expect([url, sent.name, sent.size]).toEqual([PREVIEW_URL, file.name, file.size]);
        expect([...dialog().querySelectorAll('dd')].map((item) => item.textContent)).toEqual(['3', '2', '1', '1']);
        expect([...dialog().querySelectorAll('tbody td')].map((item) => item.textContent)).toEqual(['7', '—', 'Référence vide']);
        expect(dialog().textContent).toContain("Rien n'est encore enregistré");
        expect(document.activeElement.textContent).toContain('Aperçu de export.xlsx');

        button('Annuler').click();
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
        expect(dialog().textContent).toContain('Rien à importer');
        expect(button("Confirmer l'import")).toBeUndefined();
    });

    const PREVIEW = { fingerprint: 'a', created: 2, updated: 1, unchanged: 1, ignored: [] };

    async function previewed() {
        await mount();
        await openImport();
        api.previewImport.mockResolvedValue(PREVIEW);
        await choose(workbook());
    }

    it('Maj+Tab depuis le titre de l’aperçu ne saute pas à « Confirmer l’import »', async () => {
        await previewed();
        const title = document.activeElement;
        expect(title.textContent).toContain('Aperçu de export.xlsx');
        const event = new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true });
        title.dispatchEvent(event);
        // Laissé au navigateur, qui revient au champ de fichier.
        expect(event.defaultPrevented).toBe(false);
        expect(document.activeElement).toBe(title);
    });

    it('confirme avec le même fichier et l’empreinte, puis ferme, annonce et recharge', async () => {
        await previewed();
        api.importOrders.mockResolvedValue({ created: 2, updated: 1, unchanged: 1, ignored: 0 });
        button("Confirmer l'import").click();
        await flush();

        expect(api.importOrders).toHaveBeenCalledWith(IMPORT_URL, api.previewImport.mock.calls[0][1], 'a');
        expect(dialog()).toBeNull();
        expect(root.textContent).toContain('Import terminé : 2 OF créés, 1 mis à jour, 1 inchangé, 0 ligne ignorée.');
        expect(api.fetchWindow).toHaveBeenCalledTimes(2);
        expect(document.activeElement).toBe(button('Importer'));
    });

    it('trop de demandes : l’aperçu reste valable et le focus revient sur la confirmation', async () => {
        await previewed();
        api.importOrders.mockRejectedValueOnce(Object.assign(new Error('Patientez.'), { kind: 'throttled' }));
        button("Confirmer l'import").click();
        await flush();

        expect(dialog().querySelector('[role=alert]').textContent).toBe('Patientez.');
        expect(document.activeElement).toBe(button("Confirmer l'import"));
    });

    it('un fichier lent à lire ne remplace pas le fichier choisi ensuite', async () => {
        await mount();
        await openImport();
        const slow = workbook('lent.xlsx');
        let finishReading;
        slow.arrayBuffer = () => new Promise((resolve) => (finishReading = resolve));
        await choose(slow);
        api.previewImport.mockResolvedValue(PREVIEW);
        await choose(workbook('second.xlsx'));
        finishReading(new ArrayBuffer(1));
        await flush();

        api.importOrders.mockResolvedValue({ created: 2, updated: 1, unchanged: 1, ignored: 0 });
        button("Confirmer l'import").click();
        await flush();
        expect(api.previewImport).toHaveBeenCalledTimes(1);
        expect(api.importOrders.mock.calls[0][1].name).toBe('second.xlsx');
    });

    it('un double clic n’envoie qu’un import, et la fenêtre ne se ferme pas pendant l’envoi', async () => {
        await previewed();
        api.importOrders.mockReturnValue(new Promise(() => {}));
        const confirm = button("Confirmer l'import");
        confirm.click();
        confirm.click();
        await flush();

        expect(api.importOrders).toHaveBeenCalledTimes(1);
        expect(confirm.disabled).toBe(true);
        expect(button('Annuler').disabled).toBe(true);
        dialog().dispatchEvent(new Event('cancel', { cancelable: true }));
        await flush();
        expect(dialog()).not.toBeNull();

        // Fermeture imposée par le navigateur : la fenêtre est rouverte.
        dialog().removeAttribute('open');
        dialog().dispatchEvent(new Event('close'));
        await flush();
        expect(dialog().hasAttribute('open')).toBe(true);
    });

    it('I-12 : un changement entre-temps affiche le nouvel aperçu, à confirmer de nouveau', async () => {
        await previewed();
        api.importOrders.mockRejectedValueOnce(
            Object.assign(new Error('Des OF ont changé.'), { kind: 'import_changed', preview: { ...PREVIEW, fingerprint: 'b', created: 7 } }),
        );
        button("Confirmer l'import").click();
        await flush();

        expect(dialog().querySelector('[role=alert]').textContent).toBe('Des OF ont changé.');
        expect(dialog().querySelector('dd').textContent).toBe('7');

        api.importOrders.mockResolvedValueOnce({ created: 7, updated: 1, unchanged: 1, ignored: 0 });
        button("Confirmer l'import").click();
        await flush();
        expect(api.importOrders.mock.calls[1][2]).toBe('b');
    });

    it.each(['network', 'server'])('réponse perdue (%s) : l’aperçu est retiré et la vérification proposée', async (kind) => {
        await previewed();
        api.importOrders.mockRejectedValueOnce(Object.assign(new Error('x'), { kind }));
        button("Confirmer l'import").click();
        await flush();

        expect(dialog().textContent).toContain('il a peut-être été enregistré');
        expect(button("Confirmer l'import")).toBeUndefined();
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
