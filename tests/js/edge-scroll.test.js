/*
 * Défilement aux bords (D-23) : zones sensibles, vitesse, bornes, butée et
 * arrêt. Horloge et zone de défilement simulées.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
    createEdgeScroll,
    EDGE_ZONE,
    edgeSpeed,
    LIMIT_DELAY,
    MAX_SPEED,
    MIN_SPEED,
    START_DELAY,
} from '../../resources/js/planning/edgeScroll.js';

const LEFT = 200;
const RIGHT = 1000;

describe('edgeSpeed', () => {
    it('nulle hors des zones sensibles, seuil exclu', () => {
        expect(edgeSpeed(600, LEFT, RIGHT)).toBe(0);
        expect(edgeSpeed(LEFT + EDGE_ZONE, LEFT, RIGHT)).toBe(0);
        expect(edgeSpeed(RIGHT - EDGE_ZONE, LEFT, RIGHT)).toBe(0);
    });

    it('proportionnelle à la proximité du bord, signée, plafonnée au-delà', () => {
        const half = MIN_SPEED + (MAX_SPEED - MIN_SPEED) / 2;
        expect(edgeSpeed(RIGHT - EDGE_ZONE + 1, LEFT, RIGHT)).toBeGreaterThan(MIN_SPEED);
        expect(edgeSpeed(RIGHT - EDGE_ZONE / 2, LEFT, RIGHT)).toBe(half);
        expect(edgeSpeed(LEFT + EDGE_ZONE / 2, LEFT, RIGHT)).toBe(-half);
        expect(edgeSpeed(RIGHT, LEFT, RIGHT)).toBe(MAX_SPEED);
        expect(edgeSpeed(RIGHT + 500, LEFT, RIGHT)).toBe(MAX_SPEED);
        expect(edgeSpeed(0, LEFT, RIGHT)).toBe(-MAX_SPEED);
    });

    it('zone visible étroite : le milieu reste neutre ; largeur nulle : aucune vitesse', () => {
        expect(edgeSpeed(130, 100, 160)).toBe(0);
        expect(edgeSpeed(100, 100, 100)).toBe(0);
    });
});

describe('createEdgeScroll', () => {
    let now;
    let callbacks;
    let element;
    let onScroll;
    let onLimit;
    let scroll;

    // Fait avancer l'horloge image par image.
    async function run(duration, frame = 16) {
        for (const end = now + duration; now < end; ) {
            now += frame;
            const pending = [...callbacks.values()];
            callbacks.clear();
            pending.forEach((callback) => callback(now));
            await Promise.resolve();
            await Promise.resolve();
        }
    }

    // Comme le navigateur : position entière et bornée.
    function scrollable(left, scrollWidth = 3000) {
        let value = left;

        return {
            clientWidth: 1000,
            scrollWidth,
            get scrollLeft() {
                return value;
            },
            set scrollLeft(next) {
                value = Math.round(Math.min(this.scrollWidth - this.clientWidth, Math.max(0, next)));
            },
        };
    }

    function start(startX = 600, left = 500, scrollWidth = 3000) {
        element = scrollable(left, scrollWidth);
        scroll = createEdgeScroll({ element, left: LEFT, right: RIGHT, startX, onScroll, onLimit });
    }

    beforeEach(() => {
        now = 0;
        callbacks = new Map();
        let id = 0;
        vi.stubGlobal('requestAnimationFrame', (callback) => {
            callbacks.set(++id, callback);

            return id;
        });
        vi.stubGlobal('cancelAnimationFrame', (key) => callbacks.delete(key));
        onScroll = vi.fn();
        onLimit = vi.fn(() => Promise.resolve(false));
    });

    afterEach(() => {
        scroll?.stop();
        vi.unstubAllGlobals();
    });

    it('défile après le maintien, sans autre mouvement, et prévient à chaque avancée', async () => {
        start();
        scroll.move(RIGHT);
        await run(START_DELAY - 16);
        expect(element.scrollLeft).toBe(500);

        await run(1016);
        expect(element.scrollLeft).toBeGreaterThan(500 + MAX_SPEED * 0.9);
        expect(element.scrollLeft).toBeLessThan(500 + MAX_SPEED * 1.1);
        expect(onScroll.mock.calls.length).toBeGreaterThan(50);
    });

    it('même distance à 60 et 120 images par seconde, y compris à petite vitesse', async () => {
        const distances = [];

        for (const frame of [16, 8]) {
            start();
            scroll.move(RIGHT - EDGE_ZONE + 1);
            await run(2000, frame);
            distances.push(element.scrollLeft - 500);
            scroll.stop();
        }

        expect(distances[0]).toBeGreaterThan(100);
        expect(Math.abs(distances[0] - distances[1])).toBeLessThanOrEqual(3);
    });

    it("s'arrête hors de la zone sensible, et à la fin du geste", async () => {
        start();
        scroll.move(RIGHT);
        await run(500);
        scroll.move(600);
        await run(32);
        const left = element.scrollLeft;
        await run(500);
        expect(element.scrollLeft).toBe(left);
        expect(callbacks.size).toBe(0);

        scroll.move(LEFT);
        await run(400);
        expect(element.scrollLeft).toBeLessThan(left);
        scroll.stop();
        expect(callbacks.size).toBe(0);
        scroll.move(LEFT);
        expect(callbacks.size).toBe(0);
    });

    it('barre saisie près du bord : rien sans aller vers ce bord', async () => {
        start(RIGHT - 20);
        scroll.move(RIGHT - 25);
        await run(1000);
        expect(element.scrollLeft).toBe(500);

        scroll.move(RIGHT - 10);
        await run(1000);
        expect(element.scrollLeft).toBeGreaterThan(500);
    });

    it('bornes respectées ; butée maintenue : une seule demande, renouvelée après avoir quitté la zone', async () => {
        start(600, 1990);
        scroll.move(RIGHT);
        await run(START_DELAY + LIMIT_DELAY - 100);
        expect(element.scrollLeft).toBe(2000);
        expect(onLimit).not.toHaveBeenCalled();

        await run(2000);
        expect(element.scrollLeft).toBe(2000);
        expect(onLimit).toHaveBeenCalledExactlyOnceWith(1);

        scroll.move(600);
        await run(32);
        scroll.move(RIGHT);
        await run(1000);
        expect(onLimit).toHaveBeenCalledTimes(2);
    });

    it('zone agrandie : le défilement reprend, puis une nouvelle butée redemande', async () => {
        onLimit.mockImplementationOnce(() => {
            element.scrollWidth += 600;

            return Promise.resolve(true);
        });
        // Aucun défilement possible au départ (mois entier à l'écran).
        start(600, 0, 1000);
        scroll.move(RIGHT);
        await run(3000);
        expect(element.scrollLeft).toBe(600);
        expect(onLimit).toHaveBeenCalledTimes(2);
    });

    it('période ajoutée à gauche : repart de la position décalée', async () => {
        onLimit.mockImplementationOnce(() => {
            element.scrollWidth += 600;
            element.scrollLeft += 600;

            return Promise.resolve(true);
        });
        start(600, 0);
        scroll.move(LEFT);
        await run(START_DELAY + LIMIT_DELAY + 100);
        expect(onLimit).toHaveBeenCalledExactlyOnceWith(-1);
        expect(element.scrollLeft).toBeLessThan(600);
        expect(element.scrollLeft).toBeGreaterThan(400);
    });
});
