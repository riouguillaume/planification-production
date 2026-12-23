<script setup>
/*
 * Ligne d'un OF : colonne fixe à gauche (numéro, délai court, description
 * et client tronqués (LI4), info-bulle complète, mention « Terminé », menu
 * d'actions) et piste des barres empilées (C-9). Un OF sans opération dans la fenêtre est une ligne vide
 * (C-12).
 *
 * Actions (C.2, LC3, QC18) : Modifier, Marquer terminé ou Rouvrir,
 * Supprimer, regroupées derrière un bouton compact (motif « disclosure » :
 * aria-expanded, liste de boutons) pour tenir dans la colonne à 1024 px.
 * Au choix d'une action, le menu se ferme et le focus revient sur le bouton
 * du menu avant l'émission : le parent le retrouve comme élément d'origine.
 * Comportement du menu (clavier, clic extérieur) : useDisclosureMenu.js.
 *
 * Libellé (numéro, délai, description, client) : bouton qui ouvre la fenêtre de
 * l'OF, comme « Modifier… » (demande de l'utilisateur, 2026-12-22).
 *
 * Ordre manuel (C.3, LC4, C-21, C-22) : poignée de glisser (Pointer Events,
 * souris et stylet ; le glisser lui-même est piloté par PlanningApp, qui
 * connaît toutes les lignes) et boutons « monter » / « descendre »,
 * alternative clavier et tactile. Extrémités : bouton désactivé (disabled).
 * Requête en cours ou réordonnancement interdit (recherche active, C-47) :
 * aria-disabled, pour que le focus ne soit pas perdu et que l'explication
 * reste lisible au clavier ; le parent ignore alors l'action.
 *
 * Édition des opérations (lot D, si `editable`) : barres interactives
 * (OperationBar), entrée « Ajouter une opération… » du menu (LD7) et
 * repère de la demi-journée visée pendant le glisser d'une pastille
 * (`dropTarget`, LD2). Les gestes sont pilotés par useOperationEditing.
 *
 * Double affectation (lot E, LE4) : `conflicts` associe à une opération les
 * ressources concernées ; la barre porte alors le repère.
 */
import { computed, nextTick, onBeforeUnmount, watch } from 'vue';
import OperationBar from './OperationBar.vue';
import { useDisclosureMenu } from './useDisclosureMenu.js';
import { REORDER_DISABLED_HINT } from './ordering.js';
import { doubleAssignmentLabel } from './resources.js';
import { civilDateLabel } from './time.js';

// Écart entre le bouton « ⋮ » et son menu, en pixels.
const MENU_GAP = 4;

const props = defineProps({
    order: { type: Object, required: true },
    bars: { type: Array, required: true },
    trackCount: { type: Number, required: true },
    typesById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
    busy: { type: Boolean, default: false },
    canMoveUp: { type: Boolean, default: false },
    canMoveDown: { type: Boolean, default: false },
    // Requête d'ordre en cours : actions d'ordre suspendues.
    orderingBusy: { type: Boolean, default: false },
    // Réordonnancement interdit (recherche active, C-47) et explication.
    reorderDisabled: { type: Boolean, default: false },
    reorderHintId: { type: String, default: null },
    // Raison de la désactivation : recherche ou tri personnel.
    reorderHint: { type: String, default: REORDER_DISABLED_HINT },
    // Retour visuel du glisser : ligne glissée, position de dépôt sur cette ligne.
    dragging: { type: Boolean, default: false },
    dropPlacement: { type: String, default: null },
    // Lot D : édition des opérations.
    windowEnd: { type: Number, default: null },
    editable: { type: Boolean, default: false },
    // Période affichée d'une barre pendant un geste : (id) => { start, end } | null.
    previewFor: { type: Function, default: () => null },
    // Identifiants des opérations en cours d'enregistrement.
    savingIds: { type: Set, default: () => new Set() },
    // Demi-journée visée par le glisser d'une pastille : { start, type } | null.
    dropTarget: { type: Object, default: null },
    // Lot E : ressources en double affectation par opération, Map(id → libellés).
    conflicts: { type: Map, default: () => new Map() },
    // Personnes du paramétrage, pour les initiales des barres (LI1).
    peopleById: { type: Map, default: () => new Map() },
});

const emit = defineEmits([
    'edit',
    'complete',
    'reopen',
    'delete',
    'move-up',
    'move-down',
    'drag-start',
    'add-operation',
    'operation-gesture',
    'operation-open',
    'operation-remove',
]);

const dropPosition = computed(() =>
    props.dropTarget ? { '--start': props.dropTarget.start - props.windowStart, '--span': 1 } : null,
);

const dropColorClass = computed(
    () => `couleur-operation-${(props.dropTarget?.type?.color ?? 'gray').replace(/_/g, '-')}`,
);

function barBusy(operation) {
    return Boolean(operation.pending) || props.savingIds.has(operation.id);
}

const moveBlocked = computed(() => props.orderingBusy || props.reorderDisabled);

function move(direction) {
    if (!moveBlocked.value) {
        emit(direction === 'up' ? 'move-up' : 'move-down', props.order);
    }
}

// Bouton principal de la souris, stylet ou doigt (Pointer Events).
function onHandlePointerDown(event) {
    if (moveBlocked.value || props.busy || event.button !== 0) {
        return;
    }

    emit('drag-start', props.order, event, event.currentTarget);
}

const label = computed(() => {
    const parts = [`OF ${props.order.number}`];

    if (props.order.description) {
        parts.push(props.order.description);
    }

    if (props.order.customer) {
        parts.push(`Client : ${props.order.customer}`);
    }

    if (props.order.delivery_date) {
        parts.push(`Délai : ${civilDateLabel(props.order.delivery_date)}`);
    }

    if (props.order.completed) {
        parts.push('Terminé');
    }

    return parts.join(', ');
});

const { menuId, open, wrapper, toggle, menu, closeMenu, onToggle, onMenuKeydown, onFocusOut } = useDisclosureMenu();

/*
 * Menu en position fixe : la zone des OF, limitée à 10 lignes, le rognerait.
 * Il suit son bouton, s'ouvre vers le haut si la place manque en dessous, et
 * se ferme quand son bouton sort de la zone.
 */
function placeMenu() {
    const button = toggle.value.getBoundingClientRect();
    const zone = toggle.value.closest('.planning-scroll')?.getBoundingClientRect();

    if (zone && (button.bottom < zone.top || button.top > zone.bottom)) {
        closeMenu(false);

        return;
    }

    const { offsetHeight: height, offsetWidth: width } = menu.value;
    const below = button.bottom + MENU_GAP;
    const top = below + height <= window.innerHeight ? below : Math.max(0, button.top - MENU_GAP - height);

    menu.value.style.top = `${top}px`;
    menu.value.style.left = `${Math.max(0, button.right - width)}px`;
}

function followButton(active) {
    const change = active ? window.addEventListener : window.removeEventListener;
    change.call(window, 'scroll', placeMenu, { capture: true, passive: true });
    change.call(window, 'resize', placeMenu);
}

watch(open, async (opened) => {
    followButton(opened);
    // Menu mesurable une fois affiché (v-show).
    await nextTick();

    if (open.value) {
        placeMenu();
    }
});

onBeforeUnmount(() => followButton(false));

// Action sur un OF en cours : clic ignoré, sans désactiver le bouton (le focus serait perdu).
function openDetails() {
    if (!props.busy) {
        emit('edit', props.order);
    }
}

function choose(action) {
    closeMenu(true);
    emit(action, props.order);
}
</script>

<template>
    <li
        class="planning-row"
        :class="{
            'is-completed': order.completed,
            'has-menu-open': open,
            'is-dragging': dragging,
            'is-drop-before': dropPlacement === 'before',
            'is-drop-after': dropPlacement === 'after',
        }"
        :style="{ '--tracks': trackCount }"
        :data-order-id="order.id"
    >
        <div class="planning-row__label">
            <!-- Poignée réservée au pointeur : l'alternative clavier est « monter / descendre » (C-22). -->
            <span
                class="planning-row__handle"
                :class="{ 'is-disabled': moveBlocked || busy }"
                :title="reorderDisabled ? reorderHint : 'Glisser pour déplacer la ligne'"
                aria-hidden="true"
                @pointerdown="onHandlePointerDown"
            >
                <svg class="planning-icon" viewBox="0 0 24 24" fill="currentColor" focusable="false">
                    <circle cx="9" cy="6" r="1.6" />
                    <circle cx="15" cy="6" r="1.6" />
                    <circle cx="9" cy="12" r="1.6" />
                    <circle cx="15" cy="12" r="1.6" />
                    <circle cx="9" cy="18" r="1.6" />
                    <circle cx="15" cy="18" r="1.6" />
                </svg>
            </span>

            <!-- Numéro, délai, description et client : ouvrent la même fenêtre que « Modifier… », même pendant une recherche. -->
            <button
                type="button"
                class="planning-row__text"
                :title="label"
                :aria-label="`Modifier l'${label}`"
                aria-haspopup="dialog"
                @click="openDetails"
            >
                <span class="planning-row__heading">
                    <span class="planning-row__number">{{ order.number }}</span>
                    <time v-if="order.delivery_date" class="planning-row__delivery" :datetime="order.delivery_date">
                        <span class="sr-only">Délai : </span>{{ civilDateLabel(order.delivery_date, true) }}
                    </time>
                </span>
                <span v-if="order.completed" class="planning-row__completed">Terminé</span>
                <span v-if="order.description" class="planning-row__description">{{ order.description }}</span>
                <span v-if="order.customer" class="planning-row__customer">{{ order.customer }}</span>
            </button>

            <div class="planning-row__move" role="group" :aria-label="`Ordre de l'OF ${order.number}`">
                <button
                    type="button"
                    class="planning-row__move-button"
                    data-move="up"
                    :aria-label="`Monter l'OF ${order.number}`"
                    :title="reorderDisabled ? reorderHint : `Monter l'OF ${order.number}`"
                    :disabled="!canMoveUp"
                    :aria-disabled="canMoveUp && moveBlocked ? 'true' : null"
                    :aria-describedby="reorderDisabled && reorderHintId ? reorderHintId : null"
                    @click="move('up')"
                >
                    <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5" aria-hidden="true" focusable="false">
                        <path d="M6 15l6-6 6 6" />
                    </svg>
                </button>
                <button
                    type="button"
                    class="planning-row__move-button"
                    data-move="down"
                    :aria-label="`Descendre l'OF ${order.number}`"
                    :title="reorderDisabled ? reorderHint : `Descendre l'OF ${order.number}`"
                    :disabled="!canMoveDown"
                    :aria-disabled="canMoveDown && moveBlocked ? 'true' : null"
                    :aria-describedby="reorderDisabled && reorderHintId ? reorderHintId : null"
                    @click="move('down')"
                >
                    <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5" aria-hidden="true" focusable="false">
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </button>
            </div>

            <div ref="wrapper" class="planning-row__actions" @focusout="onFocusOut">
                <button
                    ref="toggle"
                    type="button"
                    class="planning-row__menu-button"
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-controls="menuId"
                    :aria-label="`Actions de l'OF ${order.number}`"
                    :title="`Actions de l'OF ${order.number}`"
                    :disabled="busy"
                    @click="onToggle"
                >
                    <svg
                        class="planning-icon"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                        focusable="false"
                    >
                        <circle cx="12" cy="5" r="2" />
                        <circle cx="12" cy="12" r="2" />
                        <circle cx="12" cy="19" r="2" />
                    </svg>
                </button>

                <ul v-show="open" :id="menuId" ref="menu" class="planning-row__menu" @keydown="onMenuKeydown">
                    <li>
                        <button type="button" class="planning-row__menu-item" @click="choose('edit')">Modifier…</button>
                    </li>
                    <li v-if="editable">
                        <button type="button" class="planning-row__menu-item" @click="choose('add-operation')">
                            Ajouter une opération…
                        </button>
                    </li>
                    <li v-if="order.completed">
                        <button type="button" class="planning-row__menu-item" @click="choose('reopen')">Rouvrir</button>
                    </li>
                    <li v-else>
                        <button type="button" class="planning-row__menu-item" @click="choose('complete')">
                            Marquer terminé
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            class="planning-row__menu-item planning-row__menu-item--danger"
                            @click="choose('delete')"
                        >
                            Supprimer…
                        </button>
                    </li>
                </ul>
            </div>
        </div>
        <div class="planning-row__track">
            <div v-if="bars.length" class="planning-row__bars" role="group" :aria-label="`Opérations de l'OF ${order.number}`">
                <OperationBar
                    v-for="bar in bars"
                    :key="bar.operation.id"
                    :bar="bar"
                    :type="typesById.get(bar.operation.operation_type_id)"
                    :order-number="order.number"
                    :window-start="windowStart"
                    :window-end="windowEnd"
                    :editable="editable"
                    :busy="barBusy(bar.operation)"
                    :preview="previewFor(bar.operation.id)"
                    :people-by-id="peopleById"
                    :conflict="doubleAssignmentLabel(conflicts.get(bar.operation.id))"
                    @gesture="(kind, event, element) => emit('operation-gesture', kind, bar.operation, order, event, element)"
                    @open="(element) => emit('operation-open', bar.operation, order, element)"
                    @remove="(element) => emit('operation-remove', bar.operation, order, element)"
                />
            </div>
            <div
                v-if="dropTarget"
                class="planning-drop-target"
                :class="dropColorClass"
                :style="dropPosition"
                aria-hidden="true"
            ></div>
        </div>
    </li>
</template>
