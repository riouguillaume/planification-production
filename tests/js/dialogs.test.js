// @vitest-environment jsdom
/*
 * Pages Blade : fenêtres de confirmation (dialogs.js), compteur de caractères
 * (char-counter.js), légende de contraste (type-color.js).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initCharCounters } from '../../resources/js/char-counter.js';
import { confirmSubmit, openRemoval } from '../../resources/js/dialogs.js';
import { contrastCaption } from '../../resources/js/type-color.js';

globalThis.CSS ??= {};
globalThis.CSS.escape ??= (value) => value;

// jsdom n'implémente ni showModal ni close : simulation minimale (attribut open).
HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.setAttribute('open', '');
};
HTMLDialogElement.prototype.close ??= function close() {
    this.removeAttribute('open');
};

// ModalDialog place le focus après deux tours de boucle.
const settle = () => new Promise((resolve) => setTimeout(resolve));
const dialog = () => document.querySelector('dialog');
const button = (label) => [...dialog().querySelectorAll('button')].find((item) => item.textContent.trim() === label);

afterEach(() => {
    window.dispatchEvent(new Event('pagehide'));
    vi.unstubAllGlobals();
});

describe('Confirmation d’un formulaire', () => {
    let form;
    let opener;

    beforeEach(async () => {
        document.body.innerHTML = `
            <div data-action-row><svg></svg>
                <form data-confirm="Confirmer ?" data-confirm-title="Désactiver" data-confirm-label="Oui" data-confirm-danger>
                    <button>Désactiver…</button></form></div>`;
        form = document.querySelector('form');
        opener = form.querySelector('button');
        form.submit = vi.fn();
        confirmSubmit(form, opener);
        await settle();
    });

    it('reprend titre, message et icône, focus sur « Annuler »', () => {
        expect(dialog().querySelector('h2').textContent).toBe('Désactiver');
        expect(dialog().textContent).toContain('Confirmer ?');
        expect(dialog().querySelector('.fenetre-action__icone svg')).not.toBeNull();
        expect(button('Oui').className).toContain('bouton-destructif');
        expect(document.activeElement).toBe(button('Annuler'));
    });

    it('« Annuler » n’envoie rien et rend le focus', () => {
        button('Annuler').click();
        expect(form.submit).not.toHaveBeenCalled();
        expect(dialog()).toBeNull();
        expect(document.activeElement).toBe(opener);
    });

    it('confirme une seule fois, même en double clic', async () => {
        button('Oui').click();
        await settle();
        expect(button('Oui').disabled).toBe(true);
        button('Oui').click();
        expect(form.submit).toHaveBeenCalledTimes(1);
    });
});

describe('Suppression d’un compte', () => {
    const page = `<h1>Supprimer un compte</h1><div data-removal><form method="POST" action="/admin/accounts/7/removal">
        <input type="hidden" name="_token" value="jeton"><input name="email"><input type="password" name="password">
        <a href="/x" data-removal-cancel>Annuler</a></form></div>`;
    const reply = (html, ok = true) => vi.stubGlobal('fetch', vi.fn(async () => ({ ok, text: async () => html })));

    beforeEach(() => {
        document.body.innerHTML = '<a href="#removal" data-removal-link>Supprimer…</a>';
    });

    it('montre le formulaire du serveur tel quel : adresse, mot de passe et jeton', async () => {
        reply(page);
        const link = document.querySelector('a');
        await openRemoval(link);
        await settle();
        const form = dialog().querySelector('form');
        expect(dialog().querySelector('h2').textContent).toBe('Supprimer un compte');
        expect(form.getAttribute('action')).toBe('/admin/accounts/7/removal');
        expect(form.elements._token.value).toBe('jeton');
        expect(form.elements.password.type).toBe('password');
        expect(document.activeElement).toBe(form.elements.email);
        dialog().querySelector('[data-removal-cancel]').click();
        expect(dialog()).toBeNull();
        expect(document.activeElement).toBe(link);
    });

    it('sans le formulaire attendu, ouvre la page', async () => {
        reply('<h1>Connexion</h1>');
        await openRemoval(document.querySelector('a'));
        expect(dialog()).toBeNull();
        expect(window.location.hash).toBe('#removal');
    });
});

describe('Formulaire d’un type d’opération', () => {
    it('compte les caractères saisis', () => {
        document.body.innerHTML = '<div><input maxlength="5" value="ab"><span data-char-counter hidden></span></div>';
        initCharCounters();
        const input = document.querySelector('input');
        const counter = document.querySelector('span');
        expect(counter.hidden).toBe(false);
        expect(counter.textContent).toBe('2/5');
        input.value = 'abcde';
        input.dispatchEvent(new Event('input'));
        expect(counter.textContent).toBe('5/5');
        expect(counter.className).toBe('est-plein');
    });

    it('annonce la couleur du texte et son contraste', () => {
        expect(contrastCaption('#FFFFFF')).toBe('Texte noir, contraste 21 pour 1');
        expect(contrastCaption('#6B7280')).toBe('Texte blanc, contraste 4,8 pour 1');
    });
});
