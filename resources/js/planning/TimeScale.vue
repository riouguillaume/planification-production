<script setup>
/*
 * Échelle de temps (C-3, C-7, D-24) : mois et année, semaines ISO, jours (abrégé + date),
 * demi-journées M / A ; week-ends distingués ; colonne du jour courant mise
 * en évidence (sans repère de demi-journée). Décorative pour les lecteurs
 * d'écran : la période est annoncée par la barre d'outils et chaque barre
 * porte ses dates en toutes lettres.
 */
import { computed } from 'vue';
import { dateLabel, dayNumberLabel, weekdayLabel, windowColumns, windowMonths, windowWeeks } from './time.js';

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

const months = computed(() => windowMonths(props.windowStart, props.windowEnd));

// Semaine entamée ou finie dans un autre mois : « S53 » si elle n'a que
// trois jours affichés au plus, faute de place.
const SHORT_WEEK = 6;

const weeks = computed(() => {
    const list = windowWeeks(props.windowStart, props.windowEnd);

    return list.map((week) => ({
        ...week,
        label: list.length > 1 && week.span <= SHORT_WEEK ? `S${week.number}` : `Semaine ${week.number}`,
    }));
});
</script>

<template>
    <div class="planning-scale">
        <!-- En-tête de la colonne des OF (bouton de tri), seule partie accessible. -->
        <div class="planning-scale__corner"><slot name="corner" /></div>
        <div class="planning-scale__grid" aria-hidden="true">
            <div
                v-for="month in months"
                :key="'m' + month.index"
                class="planning-scale__month"
                :style="{ '--span': month.span }"
                :title="month.label"
            >
                <span class="planning-scale__month-name">{{ month.label }}</span>
                <span class="planning-scale__month-short">{{ month.shortLabel }}</span>
            </div>
            <div
                v-for="week in weeks"
                :key="'w' + week.index"
                class="planning-scale__week"
                :style="{ '--span': week.span }"
                :title="`Semaine ${week.number}`"
            >
                {{ week.label }}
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
                :class="{ 'is-morning': column.morning, 'is-weekend': column.weekend, 'is-today': column.today }"
            >
                {{ column.morning ? 'M' : 'A' }}
            </div>
        </div>
    </div>
</template>
