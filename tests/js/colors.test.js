import { describe, expect, it } from 'vitest';
import { colorStyle, FALLBACK_COLOR, luminance, normalizeHex, textColorOn } from '../../resources/js/planning/colors.js';

const contrast = (hex, text) => {
    const [a, b] = [luminance(hex), luminance(text)].sort((x, y) => y - x);

    return (a + 0.05) / (b + 0.05);
};

describe('couleurs des types d’opérations (ADR 0016)', () => {
    it('normalise les codes à six chiffres, refuse le reste', () => {
        expect(['#a1b2c3', 'A1B2C3', ' #A1b2C3 '].map(normalizeHex)).toEqual(['#A1B2C3', '#A1B2C3', '#A1B2C3']);
        expect(['#ABC', 'blue', '', null, undefined, '#12345G'].map(normalizeHex)).toEqual(Array(6).fill(null));
    });

    // Mêmes fonds de référence que tests/Unit/HexColorTest.php.
    it.each([
        ['#000000', '#FFFFFF'],
        ['#FFFFFF', '#000000'],
        ['#0072B2', '#FFFFFF'],
        ['#009E73', '#000000'],
        ['#DF00C1', '#000000'],
        ['#757575', '#FFFFFF'],
        ['#767676', '#000000'],
    ])('texte sur %s : %s', (background, text) => {
        expect(textColorOn(background)).toBe(text);
    });

    it('au moins 4,5 pour 1 sur tout l’espace des couleurs', () => {
        const steps = Array.from({ length: 18 }, (_, index) => (index * 15).toString(16).padStart(2, '0'));
        let worst = Infinity;

        for (const red of steps) {
            for (const green of steps) {
                for (const blue of steps) {
                    const hex = `#${red}${green}${blue}`;
                    worst = Math.min(worst, contrast(hex, textColorOn(hex)));
                }
            }
        }

        expect(worst).toBeGreaterThanOrEqual(4.5);
    });

    it('variables CSS ; couleur illisible : gris de la palette', () => {
        expect(colorStyle('#f4bd6f')).toEqual({ '--couleur-type': '#F4BD6F', '--couleur-type-texte': '#000000' });
        expect(colorStyle('blue')['--couleur-type']).toBe(FALLBACK_COLOR);
        expect(colorStyle(undefined)['--couleur-type']).toBe(FALLBACK_COLOR);
    });
});
