// @vitest-environment jsdom
/*
 * Listes du paramétrage : recherche et tri sans requête (settings-list.js) ;
 * œil des champs mot de passe (password-reveal.js).
 */
import { beforeEach, describe, expect, it } from 'vitest';
import { initPasswordReveal } from '../../resources/js/password-reveal.js';
import { initSettingsLists } from '../../resources/js/settings-list.js';

globalThis.CSS ??= {};
globalThis.CSS.escape ??= (value) => value;

const row = (last, first) =>
    `<tr data-search="${last}|${first}"><td>${last}</td><td>${first}</td><td><button>Modifier ${last}</button></td></tr>`;

function render(rows) {
    document.body.innerHTML = `
        <span data-list-count>${rows.length}</span>
        <div data-list>
            <div data-list-search hidden><input type="search"><p role="status"></p></div>
            <table data-list-table>
                <thead><tr><th data-sort aria-sort="ascending">Nom</th><th data-sort>Prénom</th><th>Actions</th></tr></thead>
                <tbody>${rows.map(([last, first]) => row(last, first)).join('')}
                    <tr data-list-empty hidden><td colspan="3">Aucun résultat.</td></tr></tbody>
            </table>
        </div>`;
    initSettingsLists();
}

const input = () => document.querySelector('[data-list-search] input');
const shown = () =>
    [...document.querySelectorAll('tr[data-search]')].filter((tr) => !tr.hidden).map((tr) => tr.cells[0].textContent);
const header = (index) => document.querySelectorAll('th')[index];
const count = () => document.querySelector('[data-list-count]').textContent;
const status = () => document.querySelector('[role="status"]').textContent;

function search(value) {
    input().value = value;
    input().dispatchEvent(new Event('input'));
}

describe('Listes du paramétrage', () => {
    beforeEach(() =>
        render([
            ['Durand', 'Zoé'],
            ['Éloi', 'Bernard'],
            ['Martin', 'Paul'],
        ]),
    );

    it('affiche la recherche et filtre sans tenir compte des accents ni de la casse', () => {
        expect(document.querySelector('[data-list-search]').hidden).toBe(false);
        search('eloi');
        expect(shown()).toEqual(['Éloi']);
        expect(count()).toBe('1 sur 3');
        expect(status()).toBe('1 résultat');

        // Pas de correspondance à cheval sur deux champs (« Durand » + « Zoé »).
        search('dz');
        expect(shown()).toEqual([]);
        search('paul mar');
        expect(shown()).toEqual(['Martin']);
        search('');
        expect(shown()).toHaveLength(3);
        expect(count()).toBe('3');
        expect(status()).toBe('');
    });

    it('ne cherche pas dans les boutons d’action et signale l’absence de résultat', () => {
        const empty = document.querySelector('[data-list-empty]');
        expect(empty.hidden).toBe(true);
        search('modifier');
        expect(shown()).toEqual([]);
        expect(empty.hidden).toBe(false);
        expect(count()).toBe('0 sur 3');
        expect(status()).toBe('0 résultats');
    });

    it('trie par colonne, dans les deux sens, avec aria-sort', () => {
        header(1).querySelector('button').click();
        expect(shown()).toEqual(['Éloi', 'Martin', 'Durand']);
        expect(header(1).getAttribute('aria-sort')).toBe('ascending');
        expect(header(0).hasAttribute('aria-sort')).toBe(false);

        header(1).querySelector('button').click();
        expect(shown()).toEqual(['Durand', 'Martin', 'Éloi']);
        expect(header(1).getAttribute('aria-sort')).toBe('descending');

        // Ordre alphabétique français : É avec E, entre D et M.
        header(0).querySelector('button').click();
        expect(shown()).toEqual(['Durand', 'Éloi', 'Martin']);
        expect(header(2).querySelector('button')).toBeNull();
        // La ligne « aucun résultat » reste la dernière.
        expect(document.querySelector('tbody').lastElementChild.hasAttribute('data-list-empty')).toBe(true);
    });

    it('les nombres sont triés par valeur', () => {
        render([
            ['Tour 10', 'a'],
            ['Tour 2', 'b'],
        ]);
        header(1).querySelector('button').click();
        header(0).querySelector('button').click();
        expect(shown()).toEqual(['Tour 2', 'Tour 10']);
    });

    it('une liste vide ne montre que son message d’origine', () => {
        render([]);
        search('x');
        expect(document.querySelector('[data-list-empty]').hidden).toBe(true);
    });
});

describe('Œil d’un champ mot de passe', () => {
    it('affiche puis masque la saisie, et la masque à l’envoi', () => {
        document.body.innerHTML = `
            <form><input id="password" type="password">
            <button type="button" data-password-reveal aria-controls="password" aria-pressed="false" hidden></button></form>`;
        initPasswordReveal();
        const field = document.querySelector('#password');
        const eye = document.querySelector('button');
        expect(eye.hidden).toBe(false);

        eye.click();
        expect(field.type).toBe('text');
        expect(eye.getAttribute('aria-pressed')).toBe('true');
        eye.click();
        expect(field.type).toBe('password');

        eye.click();
        document.querySelector('form').dispatchEvent(new Event('submit', { cancelable: true }));
        expect(field.type).toBe('password');
        expect(eye.getAttribute('aria-pressed')).toBe('false');
    });
});
