<script setup>
/*
 * Échelle de temps (C-3, C-7) : semaines ISO, jours (abrégé + date),
 * demi-journées M / A ; week-ends distingués ; colonne du jour courant mise
 * en évidence (sans repère de demi-journée). Décorative pour les lecteurs
 * d'écran : la période est annoncée par la barre d'outils et chaque barre
 * porte ses dates en toutes lettres.
 */
import { computed } from 'vue';
import { dateLabel, dayNumberLabel, isoWeekOf, weekdayLabel, windowColumns } from './time.js';

const props = defineProps({
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    today: { type: Number, default: null },
});

const columns = computed(() => windowColumns(props.windowStart, props.windowEnd, props.today));

const days = computed(() =>
    columns.value
        .filter((column) => column.morning)
        .map((column) => ({
            ...column,
            weekday: weekdayLabel(column.index),
            number: dayNumberLabel(column.index),
            title: dateLabel(column.index),
        })),
);

// Semaines : découpage par tranches de 14 demi-journées depuis le début de
// la fenêtre (toujours un lundi matin, validé par le serveur).
const weeks = computed(() => {
    const list = [];

    for (let index = props.windowStart; index < props.windowEnd; index += 14) {
        list.push({ index, number: isoWeekOf(index) });
    }

    return list;
});
</script>

<template>
    <div class="planning-scale">
        <!-- En-tête de la colonne des OF (bouton de tri), seule partie accessible. -->
        <div class="planning-scale__corner"><slot name="corner" /></div>
        <div class="planning-scale__grid" aria-hidden="true">
            <div v-for="week in weeks" :key="'w' + week.index" class="planning-scale__week">
                Semaine {{ week.number }}
            </div>
            <div
                v-for="day in days"
                :key="'d' + day.index"
                class="planning-scale__day"
                :class="{ 'is-weekend': day.weekend, 'is-today': day.today }"
                :title="day.title"
            >
                <span>{{ day.weekday }}</span>
                <span>{{ day.number }}</span>
            </div>
            <div
                v-for="column in columns"
                :key="'h' + column.index"
                class="planning-scale__half"
                :class="{ 'is-weekend': column.weekend, 'is-today': column.today }"
            >
                {{ column.morning ? 'M' : 'A' }}
            </div>
        </div>
    </div>
</template>
