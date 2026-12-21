<script setup>
/*
 * Fenêtre de confirmation d'une action (suppression d'un OF au lot C.2,
 * C-17 ; réutilisable pour « Rétablir le tri », C-24). Le texte est fourni
 * par le parent (slot). Le focus part sur « Annuler » : une validation
 * involontaire par Entrée ne déclenche pas l'action.
 */
import ModalDialog from './ModalDialog.vue';

defineProps({
    title: { type: String, required: true },
    confirmLabel: { type: String, required: true },
    destructive: { type: Boolean, default: false },
    busy: { type: Boolean, default: false },
    message: { type: String, default: '' },
});

const emit = defineEmits(['confirm', 'close']);
</script>

<template>
    <ModalDialog :title="title" :busy="busy" @close="emit('close')">
        <div v-if="message" class="planning-dialog__alert" role="alert">{{ message }}</div>

        <div class="planning-dialog__body">
            <slot />
        </div>

        <div class="planning-dialog__actions">
            <button type="button" class="bouton bouton-secondaire" :disabled="busy" autofocus @click="emit('close')">
                Annuler
            </button>
            <button
                type="button"
                class="bouton"
                :class="destructive ? 'bouton-destructif' : 'bouton-principal'"
                :disabled="busy"
                @click="emit('confirm')"
            >
                {{ confirmLabel }}
            </button>
        </div>
    </ModalDialog>
</template>
