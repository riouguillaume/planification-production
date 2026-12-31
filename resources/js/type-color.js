/*
 * Couleur d'un type d'opération ou d'une catégorie RH (formulaire du paramétrage, ADR 0016) :
 * sélecteur du navigateur et champ hexadécimal synchronisés, aperçu en volume
 * et dans le planning. Sans JavaScript, les teintes et le champ hexadécimal
 * suffisent ; le sélecteur et l'aperçu restent alors masqués.
 */
import { colorStyle, DARK_TEXT, luminance, normalizeHex, textColorOn } from './planning/colors.js';

/** « Texte blanc, contraste 7,6 pour 1 » : arrondi vers le bas, jamais flatteur. */
export function contrastCaption(hex) {
    const light = luminance(hex) + 0.05;
    const dark = textColorOn(hex) === DARK_TEXT;
    const ratio = Math.floor((dark ? light / 0.05 : 1.05 / light) * 10) / 10;

    return `Texte ${dark ? 'noir' : 'blanc'}, contraste ${ratio.toLocaleString('fr-FR')} pour 1`;
}

function initTypeEditor(form) {
    const field = form.querySelector('[data-color-field]');
    const custom = field.querySelector('[data-color-custom]');
    const hex = field.querySelector('[data-color-hex]');
    const picker = field.querySelector('[data-color-picker]');
    const panel = form.querySelector('[data-type-preview]');
    const part = (name) => panel.querySelector(`[data-color-${name}]`);
    const name = form.querySelector('input[name="name"]');

    const refresh = () => {
        const checked = field.querySelector('input[name="color"]:checked');
        const color = normalizeHex(checked === custom ? hex.value : checked?.value);

        part('preview').hidden = color === null;
        part('empty').hidden = color !== null;
        part('sample').textContent = name.value.trim() || panel.dataset.sample;

        if (color === null) {
            panel.style.removeProperty('--couleur-type');
            panel.style.removeProperty('--couleur-type-texte');
            part('caption').textContent = 'Aucune couleur choisie';
            part('contrast').textContent = '';

            return;
        }

        Object.entries(colorStyle(color)).forEach(([property, value]) => panel.style.setProperty(property, value));
        part('caption').textContent = `${checked.dataset.colorLabel ?? 'Personnalisée'} · ${color}`;
        part('contrast').textContent = contrastCaption(color);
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
    name.addEventListener('input', refresh);

    picker.hidden = false;
    panel.hidden = false;
    syncPicker();
    refresh();
}

export function initTypeColor(root = document) {
    root.querySelectorAll('[data-type-editor]').forEach(initTypeEditor);
}
