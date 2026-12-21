<script setup>
// Fenêtre de détail d'une opération (E13) : consultation seule dans le prototype.
// Élément <dialog> natif : piège du focus et touche Échap fournis par le navigateur.
import { nextTick, ref, watch } from 'vue';
import { libelleDuree, libellePeriode } from './temps.js';

const props = defineProps({
    // { operation, of, type, ressources: [{ id, libelle, genre, double }] } ou null
    detail: { type: Object, default: null },
});
const emit = defineEmits(['fermer']);
const dialogue = ref(null);

watch(
    () => props.detail,
    async (detail) => {
        await nextTick();
        if (detail && !dialogue.value.open) dialogue.value.showModal();
        if (!detail && dialogue.value.open) dialogue.value.close();
    },
);
</script>

<template>
    <dialog ref="dialogue" class="fenetre-detail" aria-labelledby="titre-detail" @close="emit('fermer')">
        <template v-if="detail">
            <header>
                <h2 id="titre-detail">{{ detail.type.nom }} — {{ detail.of.numero }}</h2>
            </header>
            <dl>
                <dt>OF</dt>
                <dd>{{ detail.of.numero }} · {{ detail.of.description }}</dd>
                <dt>Type</dt>
                <dd>{{ detail.type.nom }}</dd>
                <dt>Période</dt>
                <dd>{{ libellePeriode(detail.operation.debut, detail.operation.fin) }}</dd>
                <dt>Durée</dt>
                <dd>{{ libelleDuree(detail.operation.fin - detail.operation.debut) }}</dd>
                <dt>Ressources</dt>
                <dd>
                    <ul v-if="detail.ressources.length">
                        <li v-for="r in detail.ressources" :key="r.id">
                            {{ r.libelle }} ({{ r.genre === 'personne' ? 'personne' : 'machine' }})
                            <span v-if="r.double" class="texte-erreur">— double affectation</span>
                        </li>
                    </ul>
                    <span v-else>Aucune ressource affectée</span>
                </dd>
            </dl>
            <footer>
                <button type="button" class="bouton" @click="emit('fermer')">Fermer</button>
            </footer>
        </template>
    </dialog>
</template>
