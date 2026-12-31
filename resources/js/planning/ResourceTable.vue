<script setup>
/*
 * Tableau des ressources (lot E ; spécification 002, LE3, LE4, E-4 à E-6,
 * E-10). Placé dans le cadre de la frise, sous la zone des OF : même échelle
 * de temps, mêmes colonnes, colonne des noms fixe à gauche. Il défile
 * horizontalement avec la frise (condition 2 de l'ADR 0009) et verticalement
 * seul, onglets toujours visibles.
 *
 * Deux onglets, « Ressources humaines » (actif par défaut) et « Machines » :
 * un seul est dessiné à la fois, une ligne par ressource, y compris sans
 * opération ; une personne inactive (ADR 0014) seulement si elle a une opération
 * ou une entrée RH sur la période, avec la mention « inactive ». Les lignes (regroupement,
 * empilement, double affectation) sont calculées par PlanningApp avec resources.js, sur les opérations chargées
 * qui passent le filtre des OF terminés ; la recherche n'a pas d'effet ici.
 * La frise des OF ne signale pas les doubles affectations (LE4, révisée).
 *
 * Consultation seule pour les opérations (E-5). Les entrées RH (section 21,
 * LK3) s'ajoutent en glissant le bouton d'une catégorie, à droite de la ligne des onglets, par
 * « + Entrée RH » ou par un clic sur une case vide d'une personne active ; leur
 * barre se déplace, s'étire et s'ouvre. Clavier (modèle ARIA des onglets) : une seule tabulation,
 * flèches gauche et droite, Origine et Fin changent d'onglet.
 */
import { computed, nextTick, ref, useId } from 'vue';
import GesturePalette from './GesturePalette.vue';
import LineIcon from './LineIcon.vue';
import ResourceRow from './ResourceRow.vue';
import { isInactive } from './resources.js';

const props = defineProps({
    people: { type: Array, required: true },
    machines: { type: Array, required: true },
    columns: { type: Array, required: true },
    typesById: { type: Map, required: true },
    ordersById: { type: Map, required: true },
    windowStart: { type: Number, required: true },
    windowEnd: { type: Number, required: true },
    previewFor: { type: Function, default: () => null },
    hrCategoriesById: { type: Map, default: () => new Map() },
    hrEditable: { type: Boolean, default: false },
    // Catégories RH actives, à glisser.
    hrPalette: { type: Array, default: () => [] },
    // Gestes des entrées RH (useHrEntryGestures.js) et entrées en cours d'enregistrement.
    hrPreviewFor: { type: Function, default: () => null },
    hrDropTargetFor: { type: Function, default: () => null },
    hrSavingIds: { type: Set, default: () => new Set() },
});

// hr-add : { personId, start }, nuls depuis le bouton. conflicts-open : (personId, badge).
const emit = defineEmits(['conflicts-open', 'hr-add', 'hr-open', 'hr-drag', 'hr-gesture']);

const TABS = [
    { key: 'people', icon: 'people', title: 'Ressources humaines', empty: 'Aucune personne dans le paramétrage.' },
    { key: 'machines', icon: 'machine', title: 'Machines', empty: 'Aucune machine dans le paramétrage.' },
];

const id = useId();
const activeKey = ref(TABS[0].key);
const tabList = ref(null);

const active = computed(() => TABS.find((tab) => tab.key === activeKey.value));
const rows = computed(() => (activeKey.value === 'machines' ? props.machines : props.people));

/** Complément du nom : descriptif d'une machine, état d'une personne. */
function detailOf({ resource }) {
    return activeKey.value === 'machines' ? (resource.description ?? '') : isInactive(resource) ? 'inactive' : '';
}

function onKeydown(event) {
    // Raccourcis du navigateur (Alt + flèche gauche : page précédente).
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }

    const index = TABS.findIndex((tab) => tab.key === activeKey.value);
    const target = {
        ArrowRight: (index + 1) % TABS.length,
        ArrowLeft: (index - 1 + TABS.length) % TABS.length,
        Home: 0,
        End: TABS.length - 1,
    }[event.key];

    if (target === undefined) {
        return;
    }

    event.preventDefault();
    activeKey.value = TABS[target].key;
    nextTick(() => tabList.value?.querySelector('[aria-selected="true"]')?.focus());
}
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

        <div class="planning-resources__heading">
            <div class="planning-resources__lead">
                <div
                    ref="tabList"
                    class="planning-resources__tabs"
                    role="tablist"
                    aria-label="Tableau des ressources"
                    @keydown="onKeydown"
                >
                    <button
                        v-for="tab in TABS"
                        :id="`${id}-tab-${tab.key}`"
                        :key="tab.key"
                        type="button"
                        role="tab"
                        class="planning-resources__tab"
                        :data-resource-tab="tab.key"
                        :aria-selected="tab.key === activeKey ? 'true' : 'false'"
                        :aria-controls="`${id}-panel`"
                        :tabindex="tab.key === activeKey ? 0 : -1"
                        @click="activeKey = tab.key"
                    >
                        <LineIcon :name="tab.icon" />
                        {{ tab.title }}
                    </button>
                </div>
                <template v-if="hrEditable && activeKey === 'people'">
                    <GesturePalette
                        class="planning-resources__palette"
                        :items="hrPalette"
                        icon="calendar"
                        label="Catégories RH"
                        hint="Glissez une catégorie sur la ligne d'une personne pour créer une entrée RH d'une demi-journée. Au clavier : bouton « + Entrée RH »."
                        :title-of="(name) => `Glisser sur la ligne d'une personne pour créer une entrée RH « ${name} » d'une demi-journée`"
                        id-attribute="data-hr-category-id"
                        @start="(category, event) => emit('hr-drag', category, event)"
                    />
                    <button
                        type="button"
                        class="planning-resources__add"
                        @click="emit('hr-add', { personId: null, start: null })"
                    >
                        + Entrée RH
                    </button>
                </template>
            </div>
        </div>

        <div
            :id="`${id}-panel`"
            class="planning-resources__section"
            :class="{ 'planning-resources__section--people': activeKey === 'people' }"
            role="tabpanel"
            :aria-labelledby="`${id}-tab-${activeKey}`"
            :data-resource-section="activeKey"
        >
            <ul v-if="rows.length" :key="activeKey" class="planning-resources__rows">
                <ResourceRow
                    v-for="row in rows"
                    :key="row.resource.id"
                    :row="row"
                    :detail="detailOf(row)"
                    :types-by-id="typesById"
                    :orders-by-id="ordersById"
                    :window-start="windowStart"
                    :window-end="windowEnd"
                    :preview-for="previewFor"
                    :conflict-badge="activeKey === 'people'"
                    :hr-categories-by-id="hrCategoriesById"
                    :can-add-hr="hrEditable && activeKey === 'people' && !isInactive(row.resource)"
                    :hr-editable="hrEditable"
                    :hr-preview-for="hrPreviewFor"
                    :hr-saving-ids="hrSavingIds"
                    :hr-drop-target="hrDropTargetFor(row.resource.id)"
                    @conflicts-open="(element) => emit('conflicts-open', row.resource.id, element)"
                    @hr-gesture="(...gesture) => emit('hr-gesture', ...gesture)"
                    @hr-add="(start) => emit('hr-add', { personId: row.resource.id, start })"
                    @hr-open="(entry, element) => emit('hr-open', entry, element)"
                />
            </ul>
            <p v-else class="planning-resources__empty">{{ active.empty }}</p>
        </div>
    </div>
</template>
