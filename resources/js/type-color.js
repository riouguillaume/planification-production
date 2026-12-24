/*
 * Couleur d'un type d'opération (formulaire du paramétrage, ADR 0016) :
 * sélecteur du navigateur et champ hexadécimal synchronisés, aperçu de la
 * barre. Sans JavaScript, les teintes et le champ hexadécimal suffisent ;
 * le sélecteur et l'aperçu restent alors masqués.
 */
import { colorStyle, normalizeHex } from './planning/colors.js';

function initColorField(field) {
    const form = field.closest('form');
    const custom = field.querySelector('[data-color-custom]');
    const hex = field.querySelector('[data-color-hex]');
    const picker = field.querySelector('[data-color-picker]');
    const preview = field.querySelector('[data-color-preview]');
    const sample = field.querySelector('[data-color-sample]');
    const name = form?.querySelector('input[name="name"]');

    const refresh = () => {
        const checked = field.querySelector('input[name="color"]:checked');
        const color = checked === custom ? normalizeHex(hex.value) : normalizeHex(checked?.value);

        preview.hidden = color === null;

        if (color !== null) {
            Object.entries(colorStyle(color)).forEach(([property, value]) => sample.style.setProperty(property, value));
        }

        sample.textContent = name?.value.trim() || 'Aperçu';
    };

    // Le sélecteur n'admet que des minuscules et une couleur complète.
    const syncPicker = () => {
        const color = normalizeHex(hex.value);

        if (color !== null) {
            picker.value = color.toLowerCase();
        }
    };

    picker.addEventListener('input', () => {
        hex.value = picker.value.toUpperCase();
        custom.checked = true;
        refresh();
    });

    hex.addEventListener('input', () => {
        custom.checked = true;
        syncPicker();
        refresh();
    });

    field.addEventListener('change', (event) => {
        // « Personnalisée » sans code : la couleur montrée par le sélecteur.
        if (event.target === custom && hex.value.trim() === '') {
            hex.value = picker.value.toUpperCase();
        }

        refresh();
    });
    name?.addEventListener('input', refresh);

    picker.hidden = false;
    syncPicker();
    refresh();
}

export function initTypeColor(root = document) {
    root.querySelectorAll('[data-color-field]').forEach(initColorField);
}
