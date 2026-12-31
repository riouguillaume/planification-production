/*
 * Moteur commun des gestes sur la frise (lot D : LD2 à LD5, LD11 à LD13 ;
 * entrées RH : section 21, LK3), par Pointer Events (souris, stylet et doigt,
 * LD12) :
 *
 * - création (LD2) : une pastille est glissée puis déposée sur la piste d'une
 *   ligne ; l'élément d'une demi-journée commence à la demi-journée sous le
 *   pointeur. Dépôt hors d'une piste ou Échap : rien n'est créé ;
 * - étirement (LD3) par les poignées de bord, déplacement (LD4) par le corps
 *   de la barre, par pas d'une demi-journée (calculs dans gestures.js) ;
 * - déplacement et étirement tenus contre un bord de la frise : elle défile
 *   puis s'étend à la période voisine (useEdgeFollowing.js, D-23) ;
 * - clic (moins de 4 px de déplacement) : ouverture de l'élément (LD5).
 *
 * Un seul geste à la fois. Ce qui dépend de l'élément manipulé est fourni par
 * un adaptateur, enregistré par attach() : useOperationGestures.js pour les
 * opérations, useHrEntryGestures.js pour les entrées RH.
 *
 * Retour visuel (LD13) : pendant le geste, la barre est dessinée à sa
 * future période (previewFor) et une info-bulle suit le pointeur. Après
 * relâchement, mise à jour optimiste : la barre reste à sa nouvelle place
 * pendant l'enregistrement, puis revient à sa place d'origine si le serveur
 * refuse (LD8 : message, puis rechargement pour une modification
 * concurrente ou un élément disparu).
 *
 * Rendu : le geste lui-même (`gesture`) ne change qu'au début et à la fin ;
 * la période prévue (`preview`) et la cible d'un dépôt (`target`) ne sont
 * réaffectées que lorsqu'elles changent de demi-journée ; la position du
 * pointeur (`pointerPosition`) n'est lue que par l'info-bulle (GestureTip).
 * Un mouvement de souris ne redessine donc pas toute la frise.
 *
 * Aucun geste ne commence pendant un chargement de la fenêtre (`loading`) :
 * sa réponse pourrait remplacer l'état du geste.
 */
import { computed, onBeforeUnmount, shallowRef } from 'vue';
import { sessionExpiredUrl } from './api.js';
import { columnAt, createPeriod, halfDayDelta, isClick, nextPeriod, samePeriod, verticalScrollStep } from './gestures.js';
import { halfDayLabel, periodLabel } from './time.js';
import { useEdgeFollowing } from './useEdgeFollowing.js';

/*
 * Défilement automatique du cadre pendant une création, quand le pointeur
 * reste près du bord haut (sous l'échelle) ou bas : après un temps de
 * maintien, pour que traverser l'échelle en venant de la palette ne fasse
 * pas défiler la frise sous le pointeur.
 */
const EDGE_DELAY = 300;

/*
 * Clic qui suit un toucher bref ayant ouvert une fenêtre : le
 * navigateur l'envoie à l'endroit touché, donc dans la fenêtre tout juste
 * ouverte (étiquette ou liste du lot E, par exemple). Il est ignoré s'il arrive
 * dans ce délai et à cet endroit ; tout autre clic passe.
 */
const GHOST_CLICK_DELAY = 600;
const GHOST_CLICK_DISTANCE = 12;

function swallowGhostClick(x, y) {
    const swallow = (event) => {
        if (Math.abs(event.clientX - x) > GHOST_CLICK_DISTANCE || Math.abs(event.clientY - y) > GHOST_CLICK_DISTANCE) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        stop();
    };
    const stop = () => {
        clearTimeout(timer);
        window.removeEventListener('click', swallow, true);
    };
    const timer = setTimeout(stop, GHOST_CLICK_DELAY);
    window.addEventListener('click', swallow, true);
}

/**
 * @typedef {object} GestureAdapter
 * @property {import('vue').Ref<boolean>} editable
 * @property {string} trackSelector      piste d'une ligne
 * @property {(track: HTMLElement) => number|null} rowIdOf  ligne qui accepte un dépôt, sinon null
 * @property {import('vue').Ref<HTMLElement|null>} scroller  cadre à défilement vertical des lignes
 * @property {string} headerSelector     en-tête fixe de ce cadre
 * @property {ReturnType<import('./useLocalItems.js').useLocalItems>} items
 * @property {number} firstTemporaryId   identifiant de la première création en attente (puis décroissant)
 * @property {string} dropHint           info-bulle d'une pastille hors d'une piste
 * @property {string} notDropped         annonce d'un dépôt hors d'une piste
 * @property {(item: object) => string} nameOf
 * @property {(item: object, row: object, element: HTMLElement) => void} open  clic (LD5)
 * @property {(item: object, period: object) => Promise<object>} update
 * @property {(item: object, row: object) => string} updated  annonce d'une période enregistrée
 * @property {(error: object) => object|null} currentOf       élément à jour joint à un refus (LD8)
 * @property {(error: object) => boolean} isOutdated          refus dû à un affichage périmé : à relire
 * @property {(rowId: number) => object|null} findRow
 * @property {(source: object, row: object) => object} draft  élément provisoire, sans identifiant ni période
 * @property {(source: object, row: object, period: object) => Promise<object>} create
 * @property {(item: object, source: object, row: object) => string} created  annonce d'une création
 * @property {(error: object, row: object) => boolean} createRefused  true si le refus est déjà traité
 */

/**
 * @param {object} options
 * @param {{ loginUrl: string }} options.props
 * @param {import('vue').Ref} options.data
 * @param {import('vue').Ref<HTMLElement|null>} options.root
 * @param {import('vue').Ref<HTMLElement|null>} options.scroller  zone des OF, de référence pour le défilement horizontal
 * @param {import('vue').Ref<boolean>} options.loading           chargement de la fenêtre en cours
 * @param {() => void} options.reload
 * @param {ReturnType<import('./useNotifications.js').useNotifications>} options.notifications
 * @param {ReturnType<import('./useWindowExtension.js').useWindowExtension>} options.extension
 */
export function useTimelineGestures({ props, data, root, scroller, loading, reload, notifications, extension }) {
    const { announce, failure, clearNotice } = notifications;

    const firstError = (error) => Object.values(error.errors ?? {})[0] ?? error.message;

    function redirectToLogin() {
        window.location.assign(sessionExpiredUrl(props.loginUrl));
    }

    /*
     * Refus d'un geste (pas de fenêtre ouverte) : la barre est déjà revenue
     * à sa place ; message, puis rechargement si la frise n'est plus à jour.
     */
    function gestureRefused(adapter, error, item) {
        if (error.kind === 'session') {
            redirectToLogin();
        } else if (error.kind === 'missing') {
            adapter.items.remove(item.id);
            failure(error.message);
            reload();
        } else if (error.kind === 'conflict') {
            const current = adapter.currentOf(error);

            if (current) {
                adapter.items.replace(item.id, current);
            }

            failure(error.message);
            reload();
        } else {
            // Validation (durée, bornes), limite atteinte, réseau, serveur.
            failure(firstError(error));

            if (adapter.isOutdated(error)) {
                reload();
            }
        }
    }

    /* ---------- État du geste ---------- */

    // Objet simple (non réactif en profondeur) : { adapter, kind, pointerId, x, y, moved, … }.
    const gesture = shallowRef(null);
    const gesturing = computed(() => gesture.value !== null);
    // Période prévue d'une barre (étirement, déplacement).
    const preview = shallowRef(null);
    // Ligne et demi-journée visées par une pastille : { rowId, start }.
    const target = shallowRef(null);
    // Position du pointeur, lue seulement par l'info-bulle.
    const pointerPosition = shallowRef({ x: 0, y: 0 });

    function setPreview(period) {
        if (period === null ? preview.value !== null : !preview.value || !samePeriod(preview.value, period)) {
            preview.value = period;
        }
    }

    function setTarget(next) {
        const current = target.value;

        if (next === null ? current !== null : current?.rowId !== next.rowId || current?.start !== next.start) {
            target.value = next;
        }
    }

    const columns = () => (data.value ? data.value.window.end - data.value.window.start : 0);

    function capture(element, event) {
        try {
            element?.setPointerCapture?.(event.pointerId);
        } catch {
            // Capture impossible (pointeur déjà relâché) : le geste fonctionne sans.
        }
    }

    function canStart(adapter, event) {
        return adapter.editable.value && !gesture.value && data.value && !loading.value && event.button === 0;
    }

    function begin(state, event) {
        gesture.value = { ...state, pointerId: event.pointerId, x: event.clientX, y: event.clientY };
        pointerPosition.value = { x: event.clientX, y: event.clientY };
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        document.addEventListener('keydown', onKeydown, true);
    }

    function stopGesture() {
        stopAutoScroll();
        edges.stop();
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        document.removeEventListener('keydown', onKeydown, true);
        const current = gesture.value;
        gesture.value = null;
        setPreview(null);
        setTarget(null);

        return current;
    }

    /** Début d'un glisser de pastille (LD2). */
    function startCreate(adapter, source, event) {
        if (!canStart(adapter, event)) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(event.currentTarget, event);
        begin({ adapter, kind: 'create', source }, event);
    }

    /**
     * Début d'un geste sur une barre : 'move' (corps), 'resize-start' ou
     * 'resize-end' (poignées). `row` : OF ou personne ; `element` : la barre.
     */
    function startBarGesture(adapter, kind, item, row, event, element) {
        if (!canStart(adapter, event) || item.pending || adapter.items.savingIds.value.has(item.id)) {
            return;
        }

        const track = element?.closest?.(adapter.trackSelector);

        if (!track) {
            return;
        }

        event.preventDefault();
        clearNotice();
        capture(element, event);
        begin(
            {
                adapter,
                kind,
                item: { ...item },
                row,
                element,
                startX: event.clientX,
                startY: event.clientY,
                startScroll: scroller.value?.scrollLeft ?? 0,
                // Rétabli si le geste est annulé ou refusé (startScroll suit les périodes ajoutées).
                originScroll: scroller.value?.scrollLeft ?? 0,
                columnWidth: track.getBoundingClientRect().width / columns(),
                moved: false,
            },
            event,
        );
        edges.start(gesture.value);
    }

    /** Ligne et demi-journée sous le pointeur, ou null (LD2). */
    function dropTargetAt(adapter, x, y) {
        const element = typeof document.elementFromPoint === 'function' ? document.elementFromPoint(x, y) : null;
        const track = element?.closest?.(adapter.trackSelector);

        if (!track || !root.value?.contains(track)) {
            return null;
        }

        const rowId = adapter.rowIdOf(track);
        const rect = track.getBoundingClientRect();
        const column = columnAt(x, rect.left, rect.width, columns());

        if (!rowId || column === null) {
            return null;
        }

        return { rowId, start: data.value.window.start + column };
    }

    /* ---------- Défilement automatique (création) ---------- */

    // { scrollStep, since, frame } pendant le maintien près d'un bord.
    let edge = null;

    function edgeStep({ scroller: rows, headerSelector }, clientY) {
        const element = rows.value;

        if (!element) {
            return 0;
        }

        const { top, bottom } = element.getBoundingClientRect();

        return verticalScrollStep(clientY, top + (element.querySelector(headerSelector)?.offsetHeight ?? 0), bottom);
    }

    function stopAutoScroll() {
        if (edge?.frame && typeof cancelAnimationFrame === 'function') {
            cancelAnimationFrame(edge.frame);
        }

        edge = null;
    }

    function autoScroll(adapter, clientY) {
        const scrollStep = edgeStep(adapter, clientY);

        if (scrollStep === 0 || typeof requestAnimationFrame !== 'function') {
            stopAutoScroll();

            return;
        }

        if (edge?.scrollStep === scrollStep) {
            return;
        }

        stopAutoScroll();
        edge = { scrollStep, since: performance.now(), frame: null };

        const step = (now) => {
            const current = gesture.value;

            if (!edge || current?.kind !== 'create') {
                return;
            }

            if (now - edge.since >= EDGE_DELAY && adapter.scroller.value) {
                adapter.scroller.value.scrollTop += edge.scrollStep;
                setTarget(dropTargetAt(adapter, current.x, current.y));
            }

            edge.frame = requestAnimationFrame(step);
        };

        edge.frame = requestAnimationFrame(step);
    }

    /* ---------- Défilement aux bords (déplacement, étirement : D-23) ---------- */

    const edges = useEdgeFollowing({
        data,
        scroller,
        extension,
        isCurrent: (current) => gesture.value === current,
        updatePreview,
        onError(error, direction) {
            if (error.kind === 'session') {
                redirectToLogin();
            } else {
                failure(`La période ${direction > 0 ? 'suivante' : 'précédente'} n'a pas pu être chargée.`);
            }
        },
    });

    /* ---------- Événements du pointeur ---------- */

    function updatePreview(current) {
        const scrolled = (scroller.value?.scrollLeft ?? 0) - current.startScroll;
        const dx = edges.visibleX(current) - current.startX + scrolled;
        const dy = current.y - current.startY;

        if (!current.moved && isClick(dx, dy)) {
            return;
        }

        current.moved = true;
        const delta = halfDayDelta(dx, current.columnWidth, 1);
        setPreview(nextPeriod(current.kind, current.item, delta, data.value.window));
    }

    function onMove(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        event.preventDefault();
        current.x = event.clientX;
        current.y = event.clientY;
        pointerPosition.value = { x: event.clientX, y: event.clientY };

        if (current.kind === 'create') {
            autoScroll(current.adapter, event.clientY);
            setTarget(dropTargetAt(current.adapter, event.clientX, event.clientY));
        } else {
            updatePreview(current);

            if (current.moved) {
                edges.move(event.clientX);
            }
        }
    }

    function onUp(event) {
        const current = gesture.value;

        if (!current || event.pointerId !== current.pointerId) {
            return;
        }

        if (current.kind === 'create') {
            const dropped = dropTargetAt(current.adapter, event.clientX, event.clientY);
            stopGesture();
            dropCreate(current.adapter, current.source, dropped);

            return;
        }

        current.x = event.clientX;
        current.y = event.clientY;
        updatePreview(current);
        const period = preview.value;
        const held = period ? edges.heldHalfDay(current, period) : null;
        stopGesture();
        const original = { ...current.item };

        if (!current.moved) {
            // Clic (LD5) : le focus va sur la barre, qui le retrouvera à la fermeture.
            if (event.pointerType !== 'mouse') {
                swallowGhostClick(event.clientX, event.clientY);
            }

            current.element?.focus?.();
            current.adapter.open(original, current.row, current.element);
        } else if (period && !samePeriod(period, original)) {
            commitPeriod(current.adapter, original, current.row, { ...period }, () =>
                extension.settle(held, edges.offset(current), current.originScroll),
            );
        } else {
            extension.restore(current.originScroll);
        }
    }

    function cancelGesture() {
        const current = stopGesture();
        extension.restore(current?.originScroll);

        if (current && (current.kind === 'create' || current.moved)) {
            announce(current.kind === 'create' ? 'Création annulée.' : 'Modification annulée.');
        }
    }

    function onCancel(event) {
        if (gesture.value && event.pointerId === gesture.value.pointerId) {
            cancelGesture();
        }
    }

    function onKeydown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            cancelGesture();
        }
    }

    /* ---------- Retours visuels (LD13) ---------- */

    /** Période affichée d'une barre pendant un geste, sinon null. */
    function previewFor(adapter, id) {
        const current = gesture.value;

        return current?.adapter === adapter && current.kind !== 'create' && current.item.id === id ? preview.value : null;
    }

    /** Demi-journée visée sur une ligne pendant le glisser d'une pastille ; `type` : la pastille. */
    function dropTargetFor(adapter, rowId) {
        const current = gesture.value;

        return current?.adapter === adapter && current.kind === 'create' && target.value?.rowId === rowId
            ? { start: target.value.start, type: current.source }
            : null;
    }

    /** Texte et couleur de l'info-bulle (sans la position du pointeur), ou null. */
    const tip = computed(() => {
        const current = gesture.value;

        if (!current) {
            return null;
        }

        if (current.kind === 'create') {
            return {
                color: current.source.color,
                text: target.value
                    ? `${current.source.name} · ${halfDayLabel(target.value.start)}`
                    : `${current.source.name} : ${current.adapter.dropHint}`,
            };
        }

        if (!preview.value) {
            return null;
        }

        return {
            color: null,
            text: `${current.adapter.nameOf(current.item)} · ${periodLabel(preview.value.start, preview.value.end)}`,
        };
    });

    /* ---------- Enregistrement ---------- */

    /** `settle` : retour à une seule période affichée (D-23), une fois la barre à sa nouvelle place. */
    async function commitPeriod(adapter, original, row, period, settle) {
        const { items } = adapter;
        items.replace(original.id, { ...original, ...period });
        const settled = settle();
        items.setSaving(original.id, true);

        try {
            const saved = await adapter.update(original, period);
            items.replace(original.id, saved);
            announce(adapter.updated(saved, row));
        } catch (error) {
            // LD13 : retour à la place d'origine.
            items.replace(original.id, original);

            // Pas pendant un autre geste, calculé sur la période et le défilement affichés.
            if (!gesture.value) {
                extension.undo(settled);
            }

            gestureRefused(adapter, error, original);
        } finally {
            items.setSaving(original.id, false);
        }
    }

    // Créations en attente de réponse.
    let temporaryCount = 0;

    async function dropCreate(adapter, source, dropped) {
        const { items } = adapter;
        const row = dropped ? adapter.findRow(dropped.rowId) : null;

        if (!row) {
            announce(`Création annulée : ${adapter.notDropped}`);

            return;
        }

        const id = adapter.firstTemporaryId - temporaryCount++;
        const period = createPeriod(dropped.start);
        items.add({ id, ...adapter.draft(source, row), ...period, version: 0, pending: true });
        items.setSaving(id, true);

        try {
            const item = await adapter.create(source, row, period);
            // La barre provisoire a pu disparaître (fenêtre rechargée entre-temps) : ajoutée de nouveau.
            items.upsert(id, item);
            announce(adapter.created(item, source, row));
        } catch (error) {
            items.remove(id);

            if (error.kind === 'session') {
                redirectToLogin();
            } else if (!adapter.createRefused(error, row)) {
                failure(firstError(error));

                if (adapter.isOutdated(error)) {
                    reload();
                }
            }
        } finally {
            items.setSaving(id, false);
        }
    }

    onBeforeUnmount(() => {
        stopGesture();
        extension.restore();
    });

    /** Gestes d'une sorte d'élément. @param {GestureAdapter} adapter */
    function attach(adapter) {
        return {
            startCreate: (source, event) => startCreate(adapter, source, event),
            startBarGesture: (kind, item, row, event, element) => startBarGesture(adapter, kind, item, row, event, element),
            previewFor: (id) => previewFor(adapter, id),
            dropTargetFor: (rowId) => dropTargetFor(adapter, rowId),
        };
    }

    return { gesture, gesturing, pointerPosition, tip, cancelGesture, attach };
}
