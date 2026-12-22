<script setup>
/*
 * Repère de double affectation (LE4, E-6) : pastille ocre (couleur d'état
 * « alerte » du design system) portant un point d'exclamation. Jamais la
 * couleur seule : icône, info-bulle et texte accessible
 * (« double affectation : Nom Prénom »). Purement informatif : aucun
 * blocage, aucune action.
 *
 * `label` : texte accessible complet. `announce` : faux quand le parent
 * porte déjà ce texte dans son propre texte accessible (barres).
 */
defineProps({
    label: { type: String, required: true },
    announce: { type: Boolean, default: true },
});
</script>

<template>
    <span class="planning-conflict" :title="label" data-double-assignment>
        <svg class="planning-conflict__icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
            <rect x="7" y="2.5" width="2" height="7" rx="0.5" />
            <rect x="7" y="11" width="2" height="2.25" rx="0.5" />
        </svg>
        <span v-if="announce" class="sr-only">{{ label }}</span>
    </span>
</template>
