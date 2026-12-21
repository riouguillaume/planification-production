<script setup>
/*
 * Message d'erreur sous un champ, relié à celui-ci par aria-describedby
 * (équivalent du composant Blade x-form.error ; DESIGN_SYSTEM.md, « Champs »).
 * Icône décorative : le sens est porté par le texte.
 */
defineProps({
    id: { type: String, required: true },
    message: { type: String, required: true },
});
</script>

<template>
    <p :id="id" class="erreur-champ">
        <svg
            class="planning-icon"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            focusable="false"
        >
            <circle cx="12" cy="12" r="9.5" />
            <path d="M12 7.5v5.5M12 16.5v.01" />
        </svg>
        <span>{{ message }}</span>
    </p>
</template>
