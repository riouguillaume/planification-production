/*
 * Gestes de pointeur pour les tests de la frise (lot D, D-15).
 *
 * - Profil « bureau » : souris de Playwright (page.mouse).
 * - Profil « tablette » (hasTouch) : vrais événements tactiles envoyés à
 *   Chrome par le protocole DevTools (Input.dispatchTouchEvent). Chrome les
 *   transforme en Pointer Events de type « touch », comme un doigt sur une
 *   tablette : c'est ce chemin que la frise doit accepter (LD12,
 *   touch-action: none). Playwright n'offre pas de glisser tactile en API
 *   publique (page.touchscreen ne sait que « tap »), d'où le passage par CDP.
 */

const FRAME_COLUMNS = 56;

export function usesTouch(testInfo) {
    return testInfo.project.name === 'tablette';
}

/** Centre d'une boîte englobante. */
export function center(box) {
    return { x: box.x + box.width / 2, y: box.y + box.height / 2 };
}

/** Abscisse du milieu de la demi-journée `column` (0 à 55) d'une piste. */
export function columnX(trackBox, column) {
    return trackBox.x + ((column + 0.5) * trackBox.width) / FRAME_COLUMNS;
}

/** Largeur d'une demi-journée sur une piste. */
export function columnWidth(trackBox) {
    return trackBox.width / FRAME_COLUMNS;
}

/**
 * Pointeur manipulable pas à pas : down(point), move(point), up().
 * Les déplacements sont découpés en `steps` pas, comme un geste réel.
 */
export async function pointer(page, testInfo) {
    if (!usesTouch(testInfo)) {
        let last = null;

        return {
            async down(point) {
                await page.mouse.move(point.x, point.y);
                await page.mouse.down();
                last = point;
            },
            async move(point, steps = 8) {
                await page.mouse.move(point.x, point.y, { steps });
                last = point;
            },
            async up() {
                await page.mouse.up();

                return last;
            },
        };
    }

    const cdp = await page.context().newCDPSession(page);
    let last = null;
    const touch = (type, points) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: points });

    return {
        async down(point) {
            await touch('touchStart', [{ x: point.x, y: point.y }]);
            last = point;
        },
        async move(point, steps = 8) {
            const from = last;

            for (let step = 1; step <= steps; step++) {
                const x = from.x + ((point.x - from.x) * step) / steps;
                const y = from.y + ((point.y - from.y) * step) / steps;
                await touch('touchMove', [{ x, y }]);
            }

            last = point;
        },
        async up() {
            await touch('touchEnd', []);
            await cdp.detach();

            return last;
        },
    };
}

/** Glisser complet d'un point à un autre. */
export async function drag(page, testInfo, from, to, steps = 8) {
    const gesture = await pointer(page, testInfo);
    await gesture.down(from);
    await gesture.move(to, steps);
    await gesture.up();
}

/** Appui bref sans déplacement (clic ou toucher). */
export async function tap(page, testInfo, point) {
    const gesture = await pointer(page, testInfo);
    await gesture.down(point);
    await gesture.up();
}
