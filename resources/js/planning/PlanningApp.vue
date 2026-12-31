<script setup>
/*
 * Frise de planification (sous-lots C.1 à C.5, mise en page D.0).
 * Ce composant garde l'état partagé et l'assemblage ; le reste est dans des
 * composables (conception des lots D et E, § 4.3) :
 *
 * - useNotifications.js : région aria-live et notifications (LD14) ;
 * - useOrderActions.js : fenêtres et actions sur les OF (C.2) ;
 * - useRowOrdering.js : ordre manuel des lignes et glisser de ligne (C.3) ;
 * - useTimelineGestures.js : moteur des gestes, commun aux opérations et aux
 *   entrées RH ;
 * - useOperationEditing.js (lot D) : palette, gestes sur les barres et
 *   fenêtres d'opération (LD1 à LD13) ;
 * - useHrEntries.js : palette, gestes et fenêtres des entrées RH (section 21).
 *
 * État gardé ici : fenêtre affichée, filtre des OF terminés, chargement,
 * erreur de chargement, recherche, actualisation. Position de navigation et
 * filtre propres à l'onglet, jamais mémorisés (C-37) : à chaque ouverture,
 * période du jour courant et filtre désactivé. La vue (jour, semaine, mois),
 * elle, est mémorisée par utilisateur (usePlanningView.js, V-5).
 *
 * Recherche (sous-lot C.4, LC7, C-44 à C-51) : filtre local des lignes,
 * combiné au filtre des OF terminés, sans changer l'ordre. Pendant une
 * recherche active, le réordonnancement est désactivé (C-47). La saisie vit
 * dans cet état seulement : conservée lors de la navigation et des
 * rechargements, jamais mémorisée entre deux visites (C-50).
 *
 * Actualisation (sous-lot C.5, § 3.4 et § 3.5) : toutes les 60 s, lecture
 * passive (data-refresh-url, qui ne compte pas comme activité, C-30),
 * différée pendant une fenêtre, un glisser, un geste sur une opération ou
 * son enregistrement, ou une autre requête (C-29, LC9, LD11).
 * Fenêtre de temps, filtre, recherche, défilement et focus sont conservés.
 * Un échec est signalé discrètement, le dernier affichage reste (C-38).
 * « Actualiser maintenant » est une action de l'utilisateur (data-window-url).
 *
 * Mise en page (LD14, D-16) : barre d'outils sur une ligne, bande de la
 * palette des types d'opération (lot D), puis le cadre de la frise qui
 * prend toute la hauteur restante (planning.css). Dans ce cadre, la zone
 * des OF montre 10 lignes au plus et défile seule verticalement, avec son
 * ascenseur à droite de la colonne des OF (ScrollRail) ; le défilement
 * horizontal est commun à tout le cadre (useSyncedScroll.js).
 *
 * Tableau des ressources (lot E, LE3, LE4) : dans le même cadre, sous la
 * zone des OF, avec son propre défilement vertical (ResourceTable). Ses
 * lignes et les repères de double affectation sont recalculés quand les
 * opérations chargées ou le filtre des OF terminés changent, jamais à un
 * mouvement du pointeur.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { fetchWindow, sessionExpiredUrl } from './api.js';
import { createRefreshScheduler, refreshTimeLabel } from './refresh.js';
import { matchesSearch, searchTerms } from './search.js';
import { groupByOrder, stackRow } from './stacking.js';
import { groupByResource, groupHrEntries, machineLabel, overlapPairs, personLabel, resourceRows, visiblePeopleRows } from './resources.js';
import { periodLabel, slotOf, windowColumns, windowLabel } from './time.js';
import { TOAST_DURATION, useNotifications } from './useNotifications.js';
import { nextFocus, usePlanningView } from './usePlanningView.js';
import { useOrderActions } from './useOrderActions.js';
import { useOrderSort } from './useOrderSort.js';
import { useRowOrdering } from './useRowOrdering.js';
import { useOperationEditing } from './useOperationEditing.js';
import { useHrEntries } from './useHrEntries.js';
import { useSyncedScroll } from './useSyncedScroll.js';
import { useTimelineGestures } from './useTimelineGestures.js';
import { useWindowExtension } from './useWindowExtension.js';
import PlanningToolbar from './PlanningToolbar.vue';
import PlanningSearch from './PlanningSearch.vue';
import PlanningToast from './PlanningToast.vue';
import GesturePalette from './GesturePalette.vue';
import TimeScale from './TimeScale.vue';
import OrderRow from './OrderRow.vue';
import OrderSortButton from './OrderSortButton.vue';
import OrderDialog from './OrderDialog.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import ConflictsDialog from './ConflictsDialog.vue';
import OperationDialog from './OperationDialog.vue';
import AddOperationDialog from './AddOperationDialog.vue';
import HrEntryDialog from './HrEntryDialog.vue';
import ImportDialog from './ImportDialog.vue';
import GestureTip from './GestureTip.vue';
import ResourceTable from './ResourceTable.vue';
import ScheduleExport from './ScheduleExport.vue';
import ScrollRail from './ScrollRail.vue';
import ColumnResizer from './ColumnResizer.vue';
import ResourceResizer from './ResourceResizer.vue';

const props = defineProps({
    windowUrl: { type: String, required: true },
    ordersUrl: { type: String, required: true },
    loginUrl: { type: String, required: true },
    // Rétablir le tri (C-24) : POST sur data-order-reset-url. Absente : menu « ⋮ » masqué.
    orderResetUrl: { type: String, default: '' },
    // Actualisation automatique passive (C-28). Absente : pas d'actualisation
    // automatique (le bouton « Actualiser maintenant » reste disponible).
    refreshUrl: { type: String, default: '' },
    // Actions sur les opérations (lot D) : data-operations-url. Absente : frise en lecture seule.
    operationsUrl: { type: String, default: '' },
    // Entrées RH (section 21) : data-hr-entries-url. Absente : affichées sans être modifiables.
    hrEntriesUrl: { type: String, default: '' },
    // Planning des ressources humaines en PDF (section 20). Absente : bouton « Exporter PDF » masqué.
    peopleScheduleUrl: { type: String, default: '' },
    // Aperçu et confirmation d'un import Altior (003) : administrateurs seulement. Absentes : bouton « Importer » masqué.
    importPreviewUrl: { type: String, default: '' },
    importUrl: { type: String, default: '' },
    // Utilisateur connecté : clé des préférences mémorisées (D-20, D-21, vue). Absent : rien n'est mémorisé.
    userId: { type: String, default: '' },
});

const data = ref(null);
const showCompleted = ref(false);
const loading = ref(false);
const error = ref('');

// Vue affichée et demi-journée gardée en changeant de vue (section 17).
const { view, setView } = usePlanningView(props.userId);
let focusedHalfDay = null;
// Dernier chargement demandé par l'utilisateur, rejoué par « Réessayer ».
let lastRequest = { start: null, view: view.value, reveal: true };

const root = ref(null);
// Zone des OF (défilement vertical suivi par les gestes), tableau des ressources, barre horizontale.
const scroller = ref(null);
const resourceScroller = ref(null);
const horizontalBar = ref(null);
const { syncFrom, scrollTo } = useSyncedScroll([scroller, resourceScroller, horizontalBar]);
const rowsList = ref(null);

// Heure de la dernière actualisation réussie (C-28) et échec de la dernière
// actualisation automatique (C-38).
const lastRefresh = ref('');
const refreshFailed = ref(false);

// Numéro de la dernière requête : une réponse plus ancienne est ignorée
// (clics de navigation rapprochés).
let requestNumber = 0;
// Compteur des modifications locales de la liste (action de l'utilisateur) :
// une actualisation automatique partie avant l'une d'elles est ignorée, pour
// ne pas écraser un état plus récent.
let mutationCount = 0;

function markMutated() {
    mutationCount++;
}

// Périodes voisines accolées pendant un geste tenu contre un bord (D-23).
const extension = useWindowExtension({
    props,
    data,
    view,
    showCompleted,
    scroller,
    scrollTo,
    markMutated,
    // Opération lâchée dans une autre période : comme une navigation.
    onPeriodChange(period) {
        focusedHalfDay = nextFocus(focusedHalfDay, { ...period, today: data.value.window.today });
        lastRequest = { start: period.start, view: view.value, reveal: false };
    },
});
const { columnWidth, basePeriod } = extension;

const notifications = useNotifications();
const { announcement, notice, announce, clearNotice } = notifications;

/*
 * Lecture de la période de `requestedView` contenant la demi-journée `start`
 * (null : jour courant). La vue n'est adoptée et mémorisée qu'une fois la
 * réponse affichée. `passive` : actualisation automatique (route
 * passive, sans indicateur de chargement ni message d'erreur bloquant).
 * `preserveView` : défilement et focus rétablis après la mise à jour.
 * `reveal` : jour courant amené à l'écran s'il est hors du cadre.
 * Renvoie true si la réponse a été appliquée.
 */
async function load(
    start,
    {
        announce: announcePeriod = true,
        passive = false,
        preserveView = passive,
        requestedView = view.value,
        reveal = false,
    } = {},
) {
    const current = ++requestNumber;
    const mutations = mutationCount;
    const position = preserveView ? captureView() : null;

    if (!passive) {
        lastRequest = { start, view: requestedView, reveal };
        loading.value = true;
        error.value = '';
    }

    try {
        const response = await fetchWindow(passive ? props.refreshUrl : props.windowUrl, {
            view: requestedView,
            start,
            completed: showCompleted.value,
        });

        if (current !== requestNumber) {
            return false;
        }

        // Réponse partie avant une modification locale (geste enregistré,
        // action sur un OF) : périmée. Ignorée pour une actualisation
        // automatique ; relue pour un chargement demandé, qui doit aboutir.
        if (mutations !== mutationCount) {
            return passive ? false : load(start, { announce: announcePeriod, passive, preserveView, requestedView, reveal });
        }

        // Relecture demandée pendant un geste étendu (refus d'un enregistrement
        // précédent) : le geste ne correspondrait plus aux colonnes affichées.
        if (basePeriod.value) {
            timeline.cancelGesture();
        }

        const shown = data.value?.window;
        data.value = response;
        setView(requestedView);

        // Même période relue : la date gardée ne bouge pas, y compris quand
        // le jour courant vient d'en sortir (page ouverte à minuit).
        if (start === null) {
            focusedHalfDay = null;
        } else if (shown?.start !== response.window.start || shown?.end !== response.window.end) {
            focusedHalfDay = nextFocus(focusedHalfDay, response.window);
        }

        lastRefresh.value = refreshTimeLabel(response.generated_at);
        refreshFailed.value = false;

        // Une actualisation automatique n'efface pas l'échec d'une autre
        // demande (vue, période) : « Réessayer » doit rester possible.
        if (!passive || (lastRequest.start === start && lastRequest.view === requestedView)) {
            error.value = '';
        }

        if (position) {
            restoreView(position);
        }

        if (reveal) {
            revealToday();
        }

        if (announcePeriod) {
            announcement.value = `Période affichée : ${windowLabel(response.window.start, response.window.end)}.`;
        }

        if (!passive) {
            scheduler?.restart();
        }

        return true;
    } catch (failure) {
        if (current !== requestNumber) {
            return false;
        }

        if (failure.kind === 'session') {
            window.location.assign(sessionExpiredUrl(props.loginUrl));

            return false;
        }

        if (passive) {
            // C-38 : message discret, dernier affichage conservé.
            refreshFailed.value = true;

            return false;
        }

        error.value = failure.message || 'Le chargement de la frise a échoué.';

        return false;
    } finally {
        if (current === requestNumber && !passive) {
            loading.value = false;
        }
    }
}

/* Défilement du cadre et focus, conservés après une actualisation (C-29). */
function captureView() {
    return {
        top: scroller.value?.scrollTop ?? 0,
        left: scroller.value?.scrollLeft ?? 0,
        focused: document.activeElement,
    };
}

async function restoreView(view) {
    await nextTick();
    const element = scroller.value;

    if (element) {
        element.scrollTop = view.top;
        element.scrollLeft = view.left;
    }

    const focused = view.focused;

    if (!focused || focused === document.body || document.activeElement === focused) {
        return;
    }

    if (focused.isConnected) {
        focused.focus();
    } else if (root.value && !root.value.contains(document.activeElement)) {
        // Élément disparu (OF supprimé ou masqué par un autre utilisateur).
        root.value.focus();
    }
}

const windowStart = computed(() => basePeriod.value?.start ?? data.value?.window.start ?? null);

/*
 * Relit la période affichée ou, si un chargement est en cours, celle qu'il
 * demandait : cocher un filtre n'annule pas un changement de vue.
 */
function reloadPeriod(options = {}) {
    return loading.value
        ? load(lastRequest.start, { requestedView: lastRequest.view, reveal: lastRequest.reveal })
        : load(windowStart.value, options);
}

function reload() {
    reloadPeriod({ announce: false });
}

// Périodes voisines : celles qui contiennent la demi-journée juste avant ou
// juste après la période affichée.
// Sans effet pendant un chargement : la période de départ va changer. Ni
// pendant un geste, calculé sur les colonnes affichées.
function previousPeriod() {
    if (loading.value || gesturing.value) {
        return;
    }

    clearNotice();
    load(windowStart.value - 1);
}

function nextPeriod() {
    if (loading.value || gesturing.value) {
        return;
    }

    clearNotice();
    load(data.value.window.end);
}

// Jour courant donné par le serveur (heure de Paris, C-4).
function today() {
    if (gesturing.value) {
        return;
    }

    clearNotice();
    load(null, { requestedView: loading.value ? lastRequest.view : view.value, reveal: true });
}

function changeView(requestedView) {
    if (gesturing.value || requestedView === (loading.value ? lastRequest.view : view.value)) {
        return;
    }

    clearNotice();
    load(focusedHalfDay, { requestedView, reveal: true });
}

/*
 * Un mois peut dépasser la largeur du cadre : si le jour courant est affiché
 * mais hors de vue, il est amené contre la colonne des OF. Sinon, le
 * défilement ne bouge pas.
 */
async function revealToday() {
    await nextTick();
    const element = scroller.value;
    const day = element?.querySelector('.planning-scale__day.is-today');

    if (!day) {
        return;
    }

    const left = element.querySelector('.planning-scale__corner').getBoundingClientRect().right;
    const box = day.getBoundingClientRect();

    if (box.left < left - 1 || box.right > element.getBoundingClientRect().right + 1) {
        element.scrollLeft += box.left - left;
    }
}

function toggleCompleted(value) {
    showCompleted.value = value;
    clearNotice();
    reloadPeriod();
}

function retry() {
    load(lastRequest.start, { requestedView: lastRequest.view, reveal: lastRequest.reveal });
}

// « Actualiser maintenant » (C-28) : action de l'utilisateur, route habituelle.
async function refreshNow() {
    if (loading.value) {
        return;
    }

    const applied = await load(windowStart.value, { announce: false, preserveView: true });

    if (applied) {
        announce(`Frise actualisée à ${lastRefresh.value}.`);
    }
}

const columns = computed(() =>
    data.value ? windowColumns(data.value.window.start, data.value.window.end, data.value.window.today) : [],
);

// Largeur de colonne figée pendant un geste étendu (D-23), sinon celle de planning.css.
const gridSize = computed(() => {
    if (!columns.value.length) {
        return null;
    }

    return {
        '--planning-columns': columns.value.length,
        ...(columnWidth.value ? { '--planning-column-width': `${columnWidth.value}px` } : {}),
    };
});

const peopleById = computed(() => new Map((data.value?.people ?? []).map((person) => [person.id, person])));
const hrCategoriesById = computed(() => new Map((data.value?.hr_categories ?? []).map((category) => [category.id, category])));
const typesById = computed(() => new Map((data.value?.operation_types ?? []).map((type) => [type.id, type])));

/* ---------- Recherche (sous-lot C.4) ---------- */

const query = ref('');
const terms = computed(() => searchTerms(query.value));
const searchActive = computed(() => terms.value.length > 0);

// Filtre « OF terminés », une bascule (E2 bis) : coché, les OF terminés
// seuls ; décoché, les OF en cours seuls.
const passesFilter = (order) => order.completed === showCompleted.value;

// OF passant le filtre, dans l'ordre enregistré.
const filteredOrders = computed(() => (data.value?.manufacturing_orders ?? []).filter(passesFilter));

// Tri personnel par numéro, depuis l'en-tête « OF », mémorisé par utilisateur (D-20).
const { direction: sortDirection, chosenSort, sortActive, sortedOrders, toggleSort, clearSort, releaseSort } = useOrderSort(
    filteredOrders,
    props.userId,
);

// Lignes affichées : filtre ET recherche (C-45), dans l'ordre enregistré
// (C-46) ou trié.
const visibleOrders = computed(() => sortedOrders.value.filter((order) => matchesSearch(order, terms.value)));

// OF masqués par le filtre mais correspondant à la recherche (C-49).
const hiddenMatches = computed(() =>
    searchActive.value
        ? (data.value?.manufacturing_orders ?? []).filter(
              (order) => !passesFilter(order) && matchesSearch(order, terms.value),
          ).length
        : 0,
);

const hiddenMatchesLabel = computed(() => {
    const [state, action] = showCompleted.value ? ['en cours', 'décochez'] : ['terminé', 'cochez'];

    return hiddenMatches.value === 1
        ? `Un OF ${state} correspond : ${action} « OF terminés » pour le voir.`
        : `${hiddenMatches.value} OF ${showCompleted.value ? state : 'terminés'} correspondent : ${action} « OF terminés » pour les voir.`;
});

const rows = computed(() => {
    if (!data.value) {
        return [];
    }

    const { start, end } = data.value.window;
    const byOrder = groupByOrder(data.value.operations);

    return visibleOrders.value.map((order) => ({ order, ...stackRow(byOrder.get(order.id) ?? [], start, end) }));
});

/* ---------- Tableau des ressources et double affectation (lot E) ---------- */

const ordersById = computed(() => new Map((data.value?.manufacturing_orders ?? []).map((order) => [order.id, order])));

// Opérations chargées qui passent le filtre des OF terminés, sans la
// recherche (LE3, LE4, E-10).
const filteredOperations = computed(() =>
    (data.value?.operations ?? []).filter((operation) => {
        const order = ordersById.value.get(operation.manufacturing_order_id);

        return order !== undefined && passesFilter(order);
    }),
);

const resources = computed(() => {
    if (!data.value) {
        return { people: [], machines: [] };
    }

    const { start, end } = data.value.window;
    const operations = filteredOperations.value;

    return {
        people: visiblePeopleRows(
            resourceRows(
                data.value.people ?? [],
                groupByResource(operations, 'people'),
                personLabel,
                start,
                end,
                // Quel que soit le filtre des OF terminés (LK5).
                groupHrEntries(data.value.hr_entries ?? []),
            ),
        ),
        machines: resourceRows(data.value.machines ?? [], groupByResource(operations, 'machines'), machineLabel, start, end),
    };
});

// Tableau masqué tant qu'aucune personne ni machine n'est paramétrée.
const hasResources = computed(() => resources.value.people.length > 0 || resources.value.machines.length > 0);

// Fenêtre « Double affectation » d'une personne : suit les données affichées.
function openConflicts(personId, badge) {
    if (gesturing.value) {
        return;
    }

    openDialog('conflicts');
    Object.assign(dialog.value, { personId, returnTo: badge });
}

const conflictsDialog = computed(() => {
    if (dialog.value?.kind !== 'conflicts') {
        return null;
    }

    const { personId } = dialog.value;
    const person = (data.value?.people ?? []).find(({ id }) => id === personId);

    return {
        name: person ? personLabel(person) : 'personne supprimée',
        pairs: overlapPairs(groupByResource(filteredOperations.value, 'people').get(personId) ?? []),
    };
});

function changeSort() {
    announce(
        toggleSort() === 'asc' ? 'OF triés par numéro croissant.' : 'OF triés du plus récent au plus ancien.',
    );
    showFirstRows();
}

function restoreManualOrder() {
    clearSort();
    announce("Ordre manuel affiché.");
    showFirstRows();
}

// Nouvel ordre : la liste repart du haut.
function showFirstRows() {
    if (scroller.value) {
        scroller.value.scrollTop = 0;
    }
}

function rowCountLabel(count) {
    return count === 1 ? '1 OF affiché' : `${count} OF affichés`;
}

function clearSearch() {
    query.value = '';

    if (notice.value?.action === 'clear-search') {
        clearNotice();
    }
}

/*
 * Nombre de lignes annoncé aux lecteurs d'écran à chaque changement de la
 * recherche ou du nombre de lignes pendant une recherche (C-49, QC42).
 */
watch(
    [() => terms.value.join(' '), () => (searchActive.value ? rows.value.length : null)],
    (current, [previousKey]) => {
        if (!data.value) {
            return;
        }

        if (!searchActive.value) {
            if (previousKey !== '') {
                announce(`Recherche effacée : ${rowCountLabel(rows.value.length)}.`);
            }
        } else if (rows.value.length === 0) {
            announce(
                hiddenMatches.value > 0
                    ? `Aucun OF ne correspond à la recherche. ${hiddenMatchesLabel.value}`
                    : 'Aucun OF ne correspond à la recherche.',
            );
        } else {
            announce(`${rowCountLabel(rows.value.length)} pour la recherche.`);
        }
    },
);

// OF créé ou modifié masqué par la recherche active (C-51, QC41).
function hiddenBySearch(order) {
    return searchActive.value && !matchesSearch(order, terms.value);
}

// OF créé, donc en cours, alors que seuls les OF terminés sont affichés.
const HIDDEN_BY_FILTER = 'décochez « OF terminés » pour';

function createdHint(count) {
    if (!showCompleted.value || count === 0) {
        return '';
    }

    return count === 1 ? ` Il est masqué : ${HIDDEN_BY_FILTER} le voir.` : ` Ils sont masqués : ${HIDDEN_BY_FILTER} les voir.`;
}

/* ---------- Actions sur les OF (C.2) et ordre des lignes (C.3) ---------- */

const orderActions = useOrderActions({ props, data, root, reload, markMutated, hiddenBySearch, createdHint, notifications });
const {
    dialog,
    acting,
    openDialog,
    closeDialog,
    restoreFocus,
    openCreate,
    openEdit,
    openDelete,
    submitOrder,
    confirmDelete,
    changeCompletion,
    deleteSummary,
} = orderActions;

const {
    reorderDisabled,
    reorderHintId,
    reorderHint,
    ordering,
    orderingBlocked,
    drag,
    dragging,
    moveUp,
    moveDown,
    startDrag,
    dropPlacementFor,
    openReset,
    confirmReset,
} = useRowOrdering({
    props,
    data,
    rows,
    searchActive,
    sortActive,
    chosenSort,
    clearSort,
    releaseSort,
    loading,
    rowsList,
    scroller,
    reload,
    markMutated,
    notifications,
    orderActions,
});

/* ---------- Import depuis Altior (spécification 003) ---------- */

function imported({ created, updated, unchanged, ignored }) {
    const count = (number, one, many) => `${number} ${number > 1 ? many : one}`;

    markMutated();
    closeDialog();
    notifications.success(
        `Import terminé : ${count(created, 'OF créé', 'OF créés')}, ${updated} mis à jour, ` +
            `${count(unchanged, 'inchangé', 'inchangés')}, ${count(ignored, 'ligne ignorée', 'lignes ignorées')}.${createdHint(created)}`,
    );
    reload();
}

function importSessionExpired() {
    window.location.assign(sessionExpiredUrl(props.loginUrl));
}

/* ---------- Édition des opérations (lot D) ---------- */

// Un seul geste à la fois, opérations et entrées RH confondues.
const timeline = useTimelineGestures({ props, data, root, scroller, loading, reload, notifications, extension });
const { gesture, gesturing, tip, pointerPosition } = timeline;

const editing = useOperationEditing({
    props,
    data,
    scroller,
    reload,
    markMutated,
    timeline,
    notifications,
    orderActions,
});
const { editable, paletteTypes, savingIds, previewFor, dropTargetFor } = editing;

// Lue seulement par GestureTip : un mouvement du pointeur ne redessine pas la frise.
const readPointer = () => pointerPosition.value;

const activeTypes = paletteTypes;

// Début proposé par « Ajouter une opération… » : aujourd'hui s'il est affiché, sinon le début de la période.
const defaultOperationStart = computed(() => {
    const window = data.value?.window;

    if (!window) {
        return 0;
    }

    return window.today !== null && window.today >= window.start && window.today < window.end
        ? window.today
        : window.start;
});


const operationDeleteSummary = computed(() => {
    const current = dialog.value;

    if (current?.kind !== 'operation-delete') {
        return '';
    }

    const type = typesById.value.get(current.operation.operation_type_id)?.name ?? 'Type inconnu';

    return `L'opération ${type} de l'OF ${current.order.number}, ${periodLabel(current.operation.start, current.operation.end)}, sera supprimée.`;
});

/* ---------- Entrées RH (section 21) ---------- */

const {
    hrEditable,
    hrPalette,
    hrSaving,
    hrSavingIds,
    hrGestures,
    openHrCreate,
    openHrEntry,
    requestHrDelete,
    submitHrEntry,
    confirmHrDelete,
    hrDeleteSummary,
} = useHrEntries({ props, data, scroller: resourceScroller, timeline, markMutated, reload, notifications, orderActions });

// Case cliquée : cette demi-journée. Bouton : la journée proposée pour une opération, entière.
function addHrEntry({ personId, start }) {
    if (gesturing.value) {
        return;
    }

    const morning = defaultOperationStart.value - slotOf(defaultOperationStart.value);

    openHrCreate(start === null ? { personId, start: morning, end: morning + 2 } : { personId, start, end: start + 1 });
}

/* ---------- Notifications (LD14) ---------- */

// Fermeture d'une notification : si elle avait le focus (bouton d'action ou
// « Fermer »), il revient au conteneur de la frise.
const toasts = ref(null);

function closeToast(clear) {
    const hadFocus = toasts.value?.contains(document.activeElement) ?? false;
    clear();

    if (hadFocus) {
        restoreFocus(null);
    }
}

function dismissNotice() {
    closeToast(clearNotice);
}

function dismissError() {
    closeToast(() => {
        error.value = '';
    });
}

function noticeAction() {
    if (notice.value?.action === 'clear-search') {
        closeToast(clearSearch);
    }
}

function retryFromToast() {
    closeToast(retry);
}

/* ---------- Actualisation automatique (sous-lot C.5) ---------- */

// Report pendant une saisie (fenêtre ouverte, y compris la saisie conservée
// après un refus, LC9), un glisser, ou une autre requête en cours (C-29).
const refreshDeferred = computed(
    () =>
        dialog.value !== null ||
        dragging.value ||
        gesturing.value ||
        editing.saving.value ||
        hrSaving.value ||
        loading.value ||
        acting.value ||
        ordering.value,
);

const scheduler = props.refreshUrl
    ? createRefreshScheduler({
          refresh: () => load(windowStart.value, { announce: false, passive: true }),
          shouldDefer: () => refreshDeferred.value,
      })
    : null;

watch(refreshDeferred, (deferred) => {
    if (!deferred) {
        scheduler?.resume();
    }
});

onBeforeUnmount(() => {
    scheduler?.stop();
});

onMounted(() => {
    today();
    scheduler?.start();
});
</script>

<template>
    <div
        ref="root"
        class="planning"
        :class="[{ 'is-dragging-row': dragging, 'is-gesturing': gesturing }, gesture ? `is-gesturing-${gesture.kind}` : null]"
        tabindex="-1"
        :style="gridSize"
    >
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>

        <PlanningToolbar
            v-if="data"
            :view="view"
            :window-start="data.window.start"
            :window-end="data.window.end"
            :show-completed="showCompleted"
            :busy="loading"
            :can-import="importPreviewUrl !== ''"
            :can-reset-order="orderResetUrl !== ''"
            :reset-blocked="orderingBlocked"
            :reorder-disabled="searchActive"
            :reorder-hint-id="reorderHintId"
            :sorted="chosenSort !== null"
            :last-refresh="lastRefresh"
            :refresh-failed="refreshFailed"
            @refresh="refreshNow"
            @change-view="changeView"
            @previous="previousPeriod"
            @next="nextPeriod"
            @today="today"
            @update:show-completed="toggleCompleted"
            @create="openCreate"
            @import="openDialog('import')"
            @reset-order="openReset"
            @clear-sort="restoreManualOrder"
        >
            <template #search>
                <PlanningSearch v-model="query" />
            </template>
        </PlanningToolbar>

        <!-- Avant le premier chargement réussi : titre seul (il est sinon dans la barre d'outils). -->
        <h1 v-if="!data" class="planning-toolbar__title planning-toolbar__title--alone">Planification</h1>

        <!--
            Bande fine sous la barre d'outils (LD14) : palette des types
            d'opération (lot D, vide jusqu'au sous-lot D.1), explication du
            réordonnancement désactivé pendant une recherche (C-47, QC40) et
            export PDF des ressources humaines (section 20).
        -->
        <div v-if="data" class="planning-strip">
            <GesturePalette
                v-if="editable"
                :items="paletteTypes"
                label="Types d'opération"
                hint="Glissez un type sur la ligne d'un OF pour créer une opération d'une demi-journée. Au clavier : menu Actions d'une ligne, « Ajouter une opération… »."
                :title-of="(name) => `Glisser sur la ligne d'un OF pour créer une opération « ${name} » d'une demi-journée`"
                id-attribute="data-type-id"
                @start="editing.startCreate"
            />
            <p v-if="reorderDisabled" :id="reorderHintId" class="planning-strip__hint">
                {{ reorderHint }}.
            </p>
            <ScheduleExport
                v-if="peopleScheduleUrl"
                :url="peopleScheduleUrl"
                :view="view"
                :window-start="data.window.start"
                :window-end="data.window.end"
                :show-completed="showCompleted"
            />
        </div>

        <!-- Zone de la frise : toute la hauteur restante (D-16). -->
        <div class="planning-main">
            <!--
                Notifications (LD14) en haut à droite de la zone de la frise,
                sous la barre d'outils : succès effacé après 5 s, erreur
                jusqu'à fermeture.
            -->
            <div ref="toasts" class="planning-toasts">
                <PlanningToast
                    v-if="error"
                    type="error"
                    :text="error"
                    action-label="Réessayer"
                    @action="retryFromToast"
                    @close="dismissError"
                />
                <PlanningToast
                    v-if="notice"
                    :key="notice.id"
                    :type="notice.type"
                    :text="notice.text"
                    :action-label="notice.action === 'clear-search' ? 'Effacer la recherche' : ''"
                    :duration="TOAST_DURATION"
                    @action="noticeAction"
                    @close="dismissNotice"
                />
            </div>

            <p v-if="!data && loading" class="planning-loading">Chargement de la frise…</p>
            <p v-else-if="!data && error" class="planning-loading">La frise n'a pas pu être chargée.</p>

            <div
                v-if="data"
                class="planning-frame"
                :class="{ 'planning-frame--busy': loading }"
                :aria-busy="loading ? 'true' : 'false'"
            >
                <!-- Échelle de temps et lignes d'OF : 10 lignes au plus, puis défilement propre. -->
                <div class="planning-zone planning-zone--orders">
                    <div ref="scroller" class="planning-scroll" @scroll.passive="syncFrom">
                        <div class="planning-grid">
                            <TimeScale :window-start="data.window.start" :window-end="data.window.end" :today="data.window.today">
                                <template #corner>
                                    <OrderSortButton :direction="sortDirection" @toggle="changeSort" />
                                </template>
                            </TimeScale>

                            <div v-if="rows.length" class="planning-body">
                                <!-- Fond commun à toutes les lignes : demi-journées, week-ends, jour courant. -->
                                <div class="planning-background" aria-hidden="true">
                                    <div
                                        v-for="column in columns"
                                        :key="column.index"
                                        :class="{ 'is-weekend': column.weekend, 'is-today': column.today, 'is-morning': column.morning }"
                                    ></div>
                                </div>
                                <ul ref="rowsList" class="planning-rows" aria-label="Ordres de fabrication">
                                    <OrderRow
                                        v-for="(row, index) in rows"
                                        :key="row.order.id"
                                        :order="row.order"
                                        :bars="row.bars"
                                        :track-count="row.trackCount"
                                        :types-by-id="typesById"
                                        :window-start="data.window.start"
                                        :busy="acting"
                                        :can-move-up="index > 0"
                                        :can-move-down="index < rows.length - 1"
                                        :ordering-busy="orderingBlocked"
                                        :reorder-disabled="reorderDisabled"
                                        :reorder-hint-id="reorderHintId"
                                        :reorder-hint="reorderHint"
                                        :dragging="drag?.order.id === row.order.id"
                                        :drop-placement="dropPlacementFor(row.order.id)"
                                        :window-end="data.window.end"
                                        :editable="editable"
                                        :preview-for="previewFor"
                                        :saving-ids="savingIds"
                                        :drop-target="dropTargetFor(row.order.id)"
                                        :people-by-id="peopleById"
                                        @move-up="moveUp"
                                        @move-down="moveDown"
                                        @drag-start="startDrag"
                                        @edit="openEdit"
                                        @complete="changeCompletion($event, true)"
                                        @reopen="changeCompletion($event, false)"
                                        @delete="openDelete"
                                        @add-operation="editing.openAddOperation"
                                        @operation-gesture="editing.startBarGesture"
                                        @operation-open="editing.openOperation"
                                        @operation-remove="editing.openOperationDelete"
                                    />
                                </ul>
                            </div>
                            <div v-else-if="searchActive" class="planning-empty">
                                <p>Aucun OF ne correspond à la recherche.</p>
                                <p v-if="hiddenMatches > 0">{{ hiddenMatchesLabel }}</p>
                            </div>
                            <p v-else class="planning-empty">{{ showCompleted ? 'Aucun OF terminé.' : 'Aucun OF à afficher.' }}</p>
                        </div>
                    </div>
                    <ScrollRail :target="scroller" header-selector=".planning-scale" />
                    <ColumnResizer :target="root" :user-id="userId" />
                </div>

                <!-- Poignée de hauteur, directement entre les deux zones (D-22). -->
                <ResourceResizer v-if="hasResources" :user-id="userId" />

                <!-- Tableau des ressources : défilement vertical propre, horizontal commun. -->
                <div v-if="hasResources" class="planning-zone planning-zone--resources">
                    <div ref="resourceScroller" class="planning-scroll-resources" @scroll.passive="syncFrom">
                        <div class="planning-grid">
                            <ResourceTable
                                :people="resources.people"
                                :machines="resources.machines"
                                :columns="columns"
                                :types-by-id="typesById"
                                :orders-by-id="ordersById"
                                :window-start="data.window.start"
                                :window-end="data.window.end"
                                :preview-for="previewFor"
                                :hr-categories-by-id="hrCategoriesById"
                                :hr-editable="hrEditable"
                                :hr-palette="hrPalette"
                                :hr-preview-for="hrGestures.previewFor"
                                :hr-drop-target-for="hrGestures.dropTargetFor"
                                :hr-saving-ids="hrSavingIds"
                                @conflicts-open="openConflicts"
                                @hr-drag="hrGestures.startCreate"
                                @hr-gesture="hrGestures.startBarGesture"
                                @hr-add="addHrEntry"
                                @hr-open="openHrEntry"
                            />
                        </div>
                    </div>
                    <ScrollRail :target="resourceScroller" header-selector=".planning-resources__heading" />
                </div>

                <!-- Barre horizontale native, commune aux deux zones, en bas du cadre. -->
                <div ref="horizontalBar" class="planning-hscroll" tabindex="-1" aria-hidden="true" @scroll.passive="syncFrom">
                    <div class="planning-grid"></div>
                </div>
            </div>
        </div>

        <OrderDialog
            v-if="dialog && (dialog.kind === 'create' || dialog.kind === 'edit')"
            :mode="dialog.kind"
            :order="dialog.order"
            :saving="dialog.saving"
            :errors="dialog.errors"
            :message="dialog.message"
            :conflict="dialog.conflict"
            @submit="submitOrder"
            @close="closeDialog"
        />

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'delete'"
            :title="`Supprimer l'OF ${dialog.order.number} ?`"
            confirm-label="Supprimer"
            destructive
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="confirmDelete"
            @close="closeDialog"
        >
            <p>{{ deleteSummary }}</p>
            <p>Cette suppression est définitive.</p>
        </ConfirmDialog>

        <OperationDialog
            v-if="dialog && dialog.kind === 'operation'"
            :operation="dialog.operation"
            :type="typesById.get(dialog.operation.operation_type_id)"
            :order="dialog.order"
            :people="data?.people ?? []"
            :machines="data?.machines ?? []"
            :operations="filteredOperations"
            :saving="dialog.saving"
            :errors="dialog.errors"
            :message="dialog.message"
            :conflict="dialog.conflict"
            @submit="editing.submitOperation"
            @delete="editing.requestDeleteFromDialog"
            @close="closeDialog"
        />

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'operation-delete'"
            title="Supprimer l'opération ?"
            confirm-label="Supprimer"
            destructive
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="editing.confirmOperationDelete"
            @close="closeDialog"
        >
            <p>{{ operationDeleteSummary }}</p>
            <p>Cette suppression est définitive.</p>
        </ConfirmDialog>

        <AddOperationDialog
            v-if="dialog && dialog.kind === 'operation-add'"
            :order="dialog.order"
            :types="activeTypes"
            :default-start="defaultOperationStart"
            :saving="dialog.saving"
            :errors="dialog.errors"
            :message="dialog.message"
            @submit="editing.submitAddOperation"
            @close="closeDialog"
        />

        <ConflictsDialog
            v-if="conflictsDialog"
            :name="conflictsDialog.name"
            :pairs="conflictsDialog.pairs"
            :types-by-id="typesById"
            :orders-by-id="ordersById"
            @close="closeDialog"
        />

        <HrEntryDialog
            v-if="dialog && dialog.kind === 'hr-entry'"
            :entry="dialog.entry"
            :defaults="dialog.defaults"
            :people="data?.people ?? []"
            :categories="data?.hr_categories ?? []"
            :saving="dialog.saving"
            :errors="dialog.errors"
            :message="dialog.message"
            :conflict="dialog.conflict"
            @submit="submitHrEntry"
            @delete="requestHrDelete"
            @close="closeDialog"
        />

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'hr-entry-delete'"
            title="Supprimer l'entrée RH ?"
            confirm-label="Supprimer"
            destructive
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="confirmHrDelete"
            @close="closeDialog"
        >
            <p>{{ hrDeleteSummary }}</p>
            <p>Cette suppression est définitive.</p>
        </ConfirmDialog>

        <ImportDialog
            v-if="dialog && dialog.kind === 'import'"
            :preview-url="importPreviewUrl"
            :import-url="importUrl"
            @imported="imported"
            @session-expired="importSessionExpired"
            @close="closeDialog"
        />

        <!-- Info-bulle d'un geste en cours (LD13) : suit le pointeur, ignorée par le pointeur. -->
        <GestureTip v-if="tip" :text="tip.text" :color="tip.color" :position="readPointer" />

        <ConfirmDialog
            v-if="dialog && dialog.kind === 'reset'"
            title="Rétablir le tri par numéro ?"
            confirm-label="Rétablir le tri"
            :busy="dialog.saving"
            :message="dialog.message"
            @confirm="confirmReset"
            @close="closeDialog"
        >
            <p>Tous les OF, terminés compris, seront remis dans l'ordre de leur numéro.</p>
            <p>L'ordre manuel actuel sera perdu, pour tous les utilisateurs.</p>
        </ConfirmDialog>
    </div>
</template>
