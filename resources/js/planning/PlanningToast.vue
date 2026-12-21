<script setup>
/*
 * Notification de la frise, affichée en haut à droite (LD14, D-16).
 *
 * - Succès : s'efface seul après `duration` millisecondes (5 s par défaut,
 *   TOAST_DURATION). Il est annoncé par la région aria-live de la frise, pas
 *   par la notification elle-même (pas de double lecture). Le délai est
 *   suspendu tant que le pointeur survole la notification ou que le focus y
 *   est (bouton d'action), puis repart à zéro.
 * - Erreur : role="alert", reste affichée jusqu'à « Fermer » (ou jusqu'à ce
 *   que le parent la retire : nouvelle action, chargement réussi).
 *
 * Positionnée par la classe planning-toasts (position: fixed) : aucun style
 * en ligne (CSP, ADR 0008).
 */
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    type: { type: String, required: true },
    text: { type: String, required: true },
    // Bouton d'action facultatif (« Effacer la recherche », « Réessayer »).
    actionLabel: { type: String, default: '' },
    // Effacement automatique d'un succès, en millisecondes (0 : jamais).
    duration: { type: Number, default: 0 },
});

const emit = defineEmits(['action', 'close']);

let timer = null;
const hovered = ref(false);
const focused = ref(false);

function clear() {
    if (timer !== null) {
        clearTimeout(timer);
        timer = null;
    }
}

function arm() {
    clear();

    if (props.type === 'success' && props.duration > 0 && !hovered.value && !focused.value) {
        timer = setTimeout(() => {
            timer = null;
            emit('close');
        }, props.duration);
    }
}

function onFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        focused.value = false;
    }
}

watch(() => [props.type, props.text], arm);
watch([hovered, focused], arm);
onMounted(arm);
onBeforeUnmount(clear);
</script>

<template>
    <div
        class="planning-toast"
        :class="type === 'error' ? 'planning-toast--error' : 'planning-toast--success'"
        :role="type === 'error' ? 'alert' : null"
        @mouseenter="hovered = true"
        @mouseleave="hovered = false"
        @focusin="focused = true"
        @focusout="onFocusOut"
    >
        <svg
            v-if="type === 'error'"
            class="planning-icon planning-toast__icon"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
            focusable="false"
        >
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v6M12 16.5v.5" />
        </svg>
        <svg
            v-else
            class="planning-icon planning-toast__icon"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            aria-hidden="true"
            focusable="false"
        >
            <path d="M5 12.5l4.5 4.5L19 7.5" />
        </svg>
        <span class="planning-toast__text">{{ text }}</span>
        <button
            v-if="actionLabel"
            type="button"
            class="bouton bouton-secondaire bouton-compact planning-toast__action"
            @click="emit('action')"
        >
            {{ actionLabel }}
        </button>
        <button
            type="button"
            class="planning-toast__close"
            title="Fermer"
            @click="emit('close')"
        >
            <span class="sr-only">Fermer</span>
            <svg class="planning-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                aria-hidden="true" focusable="false">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>
</template>
