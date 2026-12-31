<script setup>
/*
 * Icône décorative de la frise (mêmes tracés que le composant Blade
 * x-icone) : masquée aux lecteurs d'écran, le sens est porté par le texte
 * voisin.
 */
const PATHS = {
    // « Calendar » de Lucide (licence ISC).
    calendar: ['M8 2v4M16 2v4M3 10h18', 'M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
    // « Copy » de Lucide (licence ISC).
    copy: [
        'M10 8h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2z',
        'M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2',
    ],
    machine: [
        'M14.8 12a2.8 2.8 0 1 1-5.6 0 2.8 2.8 0 0 1 5.6 0z',
        'M10.2 5.6L10.4 2.9L13.6 2.9L13.8 5.6L15.3 6.3L17.3 4.5L19.5 6.7L17.7 8.7L18.4 10.2L21.1 10.4L21.1 13.6L18.4 13.8L17.7 15.3L19.5 17.3L17.3 19.5L15.3 17.7L13.8 18.4L13.6 21.1L10.4 21.1L10.2 18.4L8.7 17.7L6.7 19.5L4.5 17.3L6.3 15.3L5.6 13.8L2.9 13.6L2.9 10.4L5.6 10.2L6.3 8.7L4.5 6.7L6.7 4.5L8.7 6.3z',
    ],
    people: ['M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0z', 'M4.5 20.5c.6-4 3.6-6.5 7.5-6.5s6.9 2.5 7.5 6.5'],
    trash: [
        'M4 6.5h16M9 6.5V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M6 6.5l1 13a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-13M10 10.5v6M14 10.5v6',
    ],
};

defineProps({
    name: { type: String, required: true },
});
</script>

<template>
    <svg class="line-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
        stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path v-for="path in PATHS[name]" :key="path" :d="path" />
    </svg>
</template>
