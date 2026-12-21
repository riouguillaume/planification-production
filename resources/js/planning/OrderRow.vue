<script setup>
/*
 * Ligne d'un OF : colonne fixe à gauche (numéro, description tronquée avec
 * info-bulle, mention « Terminé », menu d'actions) et piste des barres
 * empilées (C-9). Un OF sans opération dans la fenêtre est une ligne vide
 * (C-12).
 *
 * Actions (C.2, LC3, QC18) : Modifier, Marquer terminé ou Rouvrir,
 * Supprimer, regroupées derrière un bouton compact (motif « disclosure » :
 * aria-expanded, liste de boutons) pour tenir dans la colonne à 1024 px.
 * Au choix d'une action, le menu se ferme et le focus revient sur le bouton
 * du menu avant l'émission : le parent le retrouve comme élément d'origine.
 */
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue';
import OperationBar from './OperationBar.vue';

const props = defineProps({
    order: { type: Object, required: true },
    bars: { type: Array, required: true },
    trackCount: { type: Number, required: true },
    typesById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['edit', 'complete', 'reopen', 'delete']);

const label = computed(() => {
    const parts = [`OF ${props.order.number}`];

    if (props.order.description) {
        parts.push(props.order.description);
    }

    if (props.order.completed) {
        parts.push('Terminé');
    }

    return parts.join(', ');
});

const menuId = useId();
const open = ref(false);
const wrapper = ref(null);
const toggle = ref(null);
const menu = ref(null);

function items() {
    return menu.value ? [...menu.value.querySelectorAll('button')] : [];
}

function onDocumentPointerDown(event) {
    if (wrapper.value && !wrapper.value.contains(event.target)) {
        closeMenu(false);
    }
}

async function openMenu() {
    open.value = true;
    document.addEventListener('pointerdown', onDocumentPointerDown);
    await nextTick();
    items()[0]?.focus();
}

function closeMenu(returnFocus) {
    if (!open.value) {
        return;
    }

    open.value = false;
    document.removeEventListener('pointerdown', onDocumentPointerDown);

    if (returnFocus) {
        toggle.value?.focus();
    }
}

function onToggle() {
    if (open.value) {
        closeMenu(true);
    } else {
        openMenu();
    }
}

function onMenuKeydown(event) {
    const list = items();
    const index = list.indexOf(document.activeElement);

    if (event.key === 'Escape') {
        event.preventDefault();
        closeMenu(true);
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        list[(index + 1) % list.length]?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        list[(index - 1 + list.length) % list.length]?.focus();
    } else if (event.key === 'Home') {
        event.preventDefault();
        list[0]?.focus();
    } else if (event.key === 'End') {
        event.preventDefault();
        list[list.length - 1]?.focus();
    }
}

// Tab qui sort du menu : il se ferme. relatedTarget est nul lors d'un clic
// sur un bouton dans certains navigateurs : le clic extérieur est traité par
// pointerdown.
function onFocusOut(event) {
    if (event.relatedTarget && wrapper.value && !wrapper.value.contains(event.relatedTarget)) {
        closeMenu(false);
    }
}

function choose(action) {
    closeMenu(true);
    emit(action, props.order);
}

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
});
</script>

<template>
    <li
        class="planning-row"
        :class="{ 'is-completed': order.completed, 'has-menu-open': open }"
        :style="{ '--tracks': trackCount }"
    >
        <div class="planning-row__label">
            <div class="planning-row__text" :title="label">
                <span class="planning-row__number">{{ order.number }}</span>
                <span v-if="order.completed" class="planning-row__completed">Terminé</span>
                <span v-if="order.description" class="planning-row__description">{{ order.description }}</span>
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
            <ul v-if="bars.length" class="planning-row__bars" :aria-label="`Opérations de l'OF ${order.number}`">
                <OperationBar
                    v-for="bar in bars"
                    :key="bar.operation.id"
                    :bar="bar"
                    :type="typesById.get(bar.operation.operation_type_id)"
                    :order-number="order.number"
                    :window-start="windowStart"
                />
            </ul>
        </div>
    </li>
</template>
