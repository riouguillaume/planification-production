<script setup>
/*
 * Palette des types d'opération (LD1, lot D ; emplacement réservé par la
 * refonte LD14, sous-lot D.0). Bande fine entre la barre d'outils et la
 * frise. Vide jusqu'au sous-lot D.1, qui y placera une pastille par type
 * actif (geste de création piloté par useOperationEditing).
 */
defineProps({
    // Types d'opération proposés ; aucun avant le sous-lot D.1.
    types: { type: Array, default: () => [] },
});
</script>

<template>
    <ul class="planning-palette" aria-label="Types d'opération">
        <li v-for="type in types" :key="type.id" class="planning-palette__item">{{ type.name }}</li>
    </ul>
</template>
