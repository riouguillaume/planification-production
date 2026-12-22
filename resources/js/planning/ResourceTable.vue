<script setup>
/*
 * Tableau des ressources (lot E ; spécification 002, LE3, LE4, E-4 à E-6,
 * E-10). Placé dans le cadre de défilement de la frise, sous les lignes
 * d'OF (condition 2 de l'ADR 0009) : même échelle de temps, mêmes colonnes,
 * colonne des noms fixe à gauche comme celle des OF ; il défile avec la
 * frise dans les deux sens.
 *
 * Sections « Personnes » puis « Machines », une ligne par ressource, y
 * compris sans opération. Les lignes (regroupement, empilement, double
 * affectation) sont calculées par PlanningApp avec resources.js, sur les
 * opérations chargées qui passent le filtre des OF terminés ; la recherche
 * n'a pas d'effet ici.
 *
 * Consultation seule (E-5) : aucune action, aucun élément focalisable.
 */
import { useId } from 'vue';
import ResourceRow from './ResourceRow.vue';

defineProps({
    people: { type: Array, required: true },
    machines: { type: Array, required: true },
    columns: { type: Array, required: true },
    typesById: { type: Map, required: true },
    ordersById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    previewFor: { type: Function, default: () => null },
});

const id = useId();
</script>

<template>
    <div class="planning-resources" data-resource-table>
        <div class="planning-background" aria-hidden="true">
            <div
                v-for="column in columns"
                :key="column.index"
                :class="{ 'is-weekend': column.weekend, 'is-today': column.today, 'is-morning': column.morning }"
            ></div>
        </div>

        <section
            v-for="section in [
                { key: 'people', title: 'Personnes', rows: people, empty: 'Aucune personne dans le paramétrage.' },
                { key: 'machines', title: 'Machines', rows: machines, empty: 'Aucune machine dans le paramétrage.' },
            ]"
            :key="section.key"
            class="planning-resources__section"
            :aria-labelledby="`${id}-${section.key}`"
            :data-resource-section="section.key"
        >
            <div class="planning-resources__heading">
                <h2 :id="`${id}-${section.key}`" class="planning-resources__title">{{ section.title }}</h2>
            </div>
            <ul v-if="section.rows.length" class="planning-resources__rows">
                <ResourceRow
                    v-for="row in section.rows"
                    :key="row.resource.id"
                    :row="row"
                    :detail="section.key === 'machines' ? (row.resource.description ?? '') : ''"
                    :types-by-id="typesById"
                    :orders-by-id="ordersById"
                    :window-start="windowStart"
                    :window-end="windowEnd"
                    :preview-for="previewFor"
                />
            </ul>
            <p v-else class="planning-resources__empty">{{ section.empty }}</p>
        </section>
    </div>
</template>
