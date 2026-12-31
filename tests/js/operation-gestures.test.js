// @vitest-environment jsdom
/*
 * useTimelineGestures et useOperationGestures (revue du lot D, I2) : un mouvement du pointeur qui
 * ne change pas de demi-journée ne réaffecte ni la période prévue, ni la
 * cible d'un dépôt, ni l'info-bulle ; seule la position du pointeur change
 * (lue par GestureTip seul).
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, ref } from 'vue';
import { useOperationData } from '../../resources/js/planning/useOperationData.js';
import { useOperationGestures } from '../../resources/js/planning/useOperationGestures.js';
import { useTimelineGestures } from '../../resources/js/planning/useTimelineGestures.js';

vi.mock('../../resources/js/planning/api.js', () => ({
    createOperation: vi.fn(),
    updateOperation: vi.fn(),
    sessionExpiredUrl: (url) => url,
}));

const WINDOW = { start: 1000, end: 1070, today: 1000 };

let app;
let host;

function setup() {
    host = document.createElement('div');
    host.innerHTML = '<div class="planning-row" data-order-id="10"><div class="planning-row__track"><div class="bar"></div></div></div>';
    document.body.appendChild(host);
    const track = host.querySelector('.planning-row__track');
    track.getBoundingClientRect = () => ({ left: 0, top: 0, width: 700, height: 50, right: 700, bottom: 50 });
    document.elementFromPoint = (x, y) => (x >= 0 && x < 700 && y >= 0 && y < 50 ? track : document.body);

    let result;
    app = createApp({
        setup() {
            const data = ref({
                window: WINDOW,
                operation_types: [{ id: 1, name: 'Usinage', color: '#0072B2', archived: false }],
                manufacturing_orders: [{ id: 10, number: 'OF-1' }],
                operations: [{ id: 5, manufacturing_order_id: 10, operation_type_id: 1, start: 1010, end: 1012, version: 1 }],
            });
            const notifications = { announce: vi.fn(), failure: vi.fn(), clearNotice: vi.fn() };
            const operations = useOperationData({ props: { operationsUrl: '/ops' }, data, markMutated: () => {} });
            const timeline = useTimelineGestures({
                props: { loginUrl: '/login' },
                data,
                root: ref(host),
                scroller: ref(null),
                loading: ref(false),
                reload: vi.fn(),
                notifications,
                extension: { extend: vi.fn(), restore: vi.fn(), settle: vi.fn(), undo: vi.fn() },
            });
            result = {
                ...timeline,
                ...useOperationGestures({
                    props: { operationsUrl: '/ops' },
                    scroller: ref(null),
                    timeline,
                    orderActions: { handleCommonError: () => false },
                    operations,
                    openOperation: vi.fn(),
                }),
            };

            return () => null;
        },
    });
    app.mount(document.createElement('div'));

    return { gestures: result, bar: host.querySelector('.bar') };
}

function pointer(type, target, x, y) {
    const event = new MouseEvent(type, { bubbles: true, cancelable: true, clientX: x, clientY: y, button: 0 });
    Object.defineProperty(event, 'pointerId', { value: 1 });
    target.dispatchEvent(event);

    return event;
}

afterEach(() => {
    app?.unmount();
    host?.remove();
    delete document.elementFromPoint;
});

describe('useOperationGestures — réaffectations limitées (I2)', () => {
    it('étirement : même période prévue et même info-bulle tant que la demi-journée ne change pas', () => {
        const { gestures, bar } = setup();
        const operation = { id: 5, manufacturing_order_id: 10, operation_type_id: 1, start: 1010, end: 1012, version: 1 };
        gestures.startBarGesture('resize-end', operation, { id: 10, number: 'OF-1' }, pointer('pointerdown', bar, 115, 10), bar);

        pointer('pointermove', window, 141, 10);
        const preview = gestures.previewFor(5);
        const tip = gestures.tip.value;
        expect(preview).toEqual({ start: 1010, end: 1015 });

        pointer('pointermove', window, 143, 12);
        expect(gestures.previewFor(5)).toBe(preview);
        expect(gestures.tip.value).toBe(tip);
        expect(gestures.pointerPosition.value).toEqual({ x: 143, y: 12 });

        pointer('pointermove', window, 152, 12);
        expect(gestures.previewFor(5)).toEqual({ start: 1010, end: 1016 });
        pointer('pointercancel', window, 152, 12);
    });

    it('pastille : même cible et même info-bulle dans la même demi-journée', () => {
        const { gestures } = setup();
        const chip = document.createElement('span');
        gestures.startCreate({ id: 1, name: 'Usinage', color: '#0072B2' }, pointer('pointerdown', chip, 5, -30));

        pointer('pointermove', window, 121, 20);
        const target = gestures.dropTargetFor(10);
        const tip = gestures.tip.value;
        expect(target.start).toBe(1012);

        pointer('pointermove', window, 128, 30);
        expect(gestures.tip.value).toBe(tip);
        expect(gestures.dropTargetFor(10).start).toBe(1012);
        expect(gestures.pointerPosition.value).toEqual({ x: 128, y: 30 });
        pointer('pointercancel', window, 128, 30);
    });
});
