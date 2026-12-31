<script setup>
/*
 * Fenêtre modale commune (OrderDialog, ConfirmDialog) : <dialog> natif ouvert
 * par showModal(), qui rend le reste de la page inerte. Titre relié par
 * aria-labelledby, focus placé sur l'élément [autofocus] (sinon le premier
 * élément actif) et piégé par Tab / Maj+Tab, Échap pour fermer (sauf
 * pendant un enregistrement). Le retour du focus à l'élément d'origine est
 * fait par le parent, qui sait si cet élément existe encore.
 *
 * `dismissible` : un appui à l'extérieur ferme aussi ; réservé aux fenêtres
 * sans saisie.
 */
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    busy: { type: Boolean, default: false },
    wide: { type: Boolean, default: false },
    dismissible: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const titleId = useId();
const dialog = ref(null);
let closing = false;

const FOCUSABLE =
    'button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])';

function focusables() {
    return [...dialog.value.querySelectorAll(FOCUSABLE)];
}

function requestClose() {
    if (!props.busy) {
        emit('close');
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        // Empêche la fermeture native : l'état d'ouverture appartient au parent.
        event.preventDefault();
        requestClose();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const items = focusables();

    if (items.length === 0) {
        event.preventDefault();

        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    // Rien d'actif avant le focus : premier élément, ou texte (tabindex="-1") placé avant lui.
    const active = document.activeElement;
    const atStart = active === first || !(first.compareDocumentPosition(active) & Node.DOCUMENT_POSITION_FOLLOWING);

    if (event.shiftKey && atStart) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

// Le fond (::backdrop) appartient au <dialog> : seule la position distingue
// l'extérieur de la marge intérieure.
function isOutside({ target, clientX, clientY }) {
    if (target !== dialog.value) {
        return false;
    }

    const { left, right, top, bottom } = dialog.value.getBoundingClientRect();

    return clientX < left || clientX > right || clientY < top || clientY > bottom;
}

// Appui commencé dehors : sélectionner du texte et relâcher dehors ne ferme pas.
let pressedOutside = false;

function onPointerDown(event) {
    pressedOutside = isOutside(event);
}

function onClick(event) {
    // detail > 1 : second clic d'un double-clic, dont le premier a ouvert la fenêtre.
    if (props.dismissible && pressedOutside && event.detail < 2 && isOutside(event)) {
        requestClose();
    }

    pressedOutside = false;
}

function onCancel(event) {
    event.preventDefault();
    requestClose();
}

// Fermeture imposée par le navigateur (demande de fermeture répétée) :
// le parent est prévenu pour rester cohérent.
function onNativeClose() {
    if (closing) {
        return;
    }

    // Enregistrement en cours : la fenêtre reste, pour montrer son résultat.
    if (props.busy) {
        dialog.value.showModal();
    } else {
        emit('close');
    }
}

onMounted(async () => {
    if (typeof dialog.value.showModal === 'function' && !dialog.value.open) {
        dialog.value.showModal();
    }

    await nextTick();
    const target = dialog.value?.querySelector('[autofocus]') ?? focusables()[0];
    target?.focus();
});

onBeforeUnmount(() => {
    closing = true;

    if (dialog.value?.open && typeof dialog.value.close === 'function') {
        dialog.value.close();
    }
});
</script>

<template>
    <dialog
        ref="dialog"
        class="planning-dialog"
        :class="{ 'planning-dialog--wide': wide }"
        aria-modal="true"
        :aria-labelledby="titleId"
        :aria-busy="busy ? 'true' : 'false'"
        @keydown="onKeydown"
        @pointerdown="onPointerDown"
        @click="onClick"
        @cancel="onCancel"
        @close="onNativeClose"
    >
        <h2 :id="titleId" class="planning-dialog__title">{{ title }}</h2>
        <slot />
    </dialog>
</template>
