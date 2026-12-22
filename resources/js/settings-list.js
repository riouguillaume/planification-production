/*
 * Listes du paramétrage (types d'opérations, personnes, machines) :
 * recherche instantanée et tri par colonne, sur les lignes déjà envoyées par
 * le serveur (aucune requête). Sans JavaScript, la liste complète reste
 * affichée, triée par nom ; la recherche est alors masquée.
 *
 * Attributs lus :
 * - [data-list] : la zone (une recherche, un ou plusieurs tableaux) ;
 * - [data-list-search] : bloc de recherche (hidden au départ) ;
 * - table[data-list-table], th[data-sort] : colonnes triables ;
 * - tr[data-search] : ligne, avec ses champs cherchés, séparés par « | » ;
 * - td[data-sort-value] : valeur de tri, sinon le texte de la cellule ;
 * - [data-list-empty] : message d'un tableau sans résultat ;
 * - [data-list-count] : nombre d'éléments, à côté du titre de la page.
 *
 * Même normalisation que la recherche des OF (majuscules, accents,
 * ponctuation ignorés ; chaque mot doit être trouvé dans l'un des champs).
 */
import { normalizeSearchText, searchTerms } from './planning/search.js';

const collator = new Intl.Collator('fr', { numeric: true, sensitivity: 'base' });

function sortValue(row, index) {
    const cell = row.cells[index];

    return cell.dataset.sortValue ?? cell.textContent.trim();
}

function initSorting(table) {
    const headers = [...table.querySelectorAll('th[data-sort]')];

    headers.forEach((header) => {
        const button = document.createElement('button');
        const arrow = document.createElement('span');

        button.type = 'button';
        button.className = 'tri';
        arrow.className = 'tri__fleche';
        arrow.setAttribute('aria-hidden', 'true');
        button.append(...header.childNodes, arrow);
        header.append(button);

        button.addEventListener('click', () => {
            const direction = header.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
            const sign = direction === 'ascending' ? 1 : -1;
            const rows = [...table.tBodies[0].querySelectorAll('tr[data-search]')];

            headers.forEach((other) => other.removeAttribute('aria-sort'));
            header.setAttribute('aria-sort', direction);
            rows.sort((a, b) => sign * collator.compare(sortValue(a, header.cellIndex), sortValue(b, header.cellIndex)));
            table.tBodies[0].prepend(...rows);
        });
    });
}

function initSearch(list, counter) {
    const block = list.querySelector('[data-list-search]');
    const input = block?.querySelector('input');

    if (!input) {
        return;
    }

    const status = block.querySelector('[role="status"]');
    const rows = [...list.querySelectorAll('tr[data-search]')].map((element) => ({
        element,
        keys: element.dataset.search.split('|').map(normalizeSearchText),
    }));

    const apply = () => {
        const terms = searchTerms(input.value);
        let shown = 0;

        rows.forEach(({ element, keys }) => {
            const match = terms.every((term) => keys.some((key) => key.includes(term)));

            element.hidden = !match;
            shown += match ? 1 : 0;
        });

        list.querySelectorAll('[data-list-table]').forEach((table) => {
            const tableRows = [...table.querySelectorAll('tr[data-search]')];
            const empty = table.querySelector('[data-list-empty]');

            if (empty) {
                empty.hidden = !tableRows.length || tableRows.some((row) => !row.hidden);
            }
        });

        if (counter) {
            counter.textContent = terms.length ? `${shown} sur ${rows.length}` : String(rows.length);
        }

        status.textContent = !terms.length ? '' : shown === 1 ? '1 résultat' : `${shown} résultats`;
    };

    input.addEventListener('input', apply);
    block.hidden = false;
}

export function initSettingsLists(root = document) {
    root.querySelectorAll('[data-list]').forEach((list) => {
        list.querySelectorAll('[data-list-table]').forEach(initSorting);
        initSearch(list, root.querySelector('[data-list-count]'));
    });
}
