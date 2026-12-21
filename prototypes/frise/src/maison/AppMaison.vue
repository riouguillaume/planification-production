<script setup>
// P2 : frise maison (Vue 3 + CSS, aucune bibliothèque de frise).
import { computed, ref, shallowRef } from 'vue';
import PaletteTypes from '../commun/PaletteTypes.vue';
import FenetreDetail from '../commun/FenetreDetail.vue';
import BandeauNavigation from '../commun/BandeauNavigation.vue';
import Frise from './Frise.vue';
import { charger, creerOperation, modifierOperation, reordonnerOf, retablirTriParNumero } from '../commun/serveur.js';
import { calculerDoubles } from '../commun/doubles.js';
import { construireDetail } from '../commun/detail.js';
import { useActualisation } from '../commun/actualisation.js';
import { DEMI_JOURNEES_PAR_SEMAINE, libellePeriode } from '../commun/temps.js';

const donnees = shallowRef(charger());
const doubles = computed(() => calculerDoubles(donnees.value.operations));
const debutFenetre = ref(0);
const detailId = ref(null);
const typeArme = ref(null);
const annonce = ref('');

let occupe = false;
const { derniereActualisation, message, actualiserMaintenant, relacher } = useActualisation({
    appliquer: (nouvelles) => (donnees.value = nouvelles),
    estOccupe: () => occupe,
});

function changerOccupation(valeur) {
    occupe = valeur;
    if (!valeur) relacher();
}

const types = computed(() => new Map(donnees.value.types.map((t) => [t.id, t])));
const ofs = computed(() => new Map(donnees.value.ofs.map((o) => [o.id, o])));

const lignesOf = computed(() =>
    [...donnees.value.ofs].sort((a, b) => a.ordre - b.ordre).map((of) => ({ id: of.id, titre: of.numero, sousTitre: of.description })),
);

const barresOf = computed(() =>
    donnees.value.operations.map((op) => {
        const type = types.value.get(op.typeId);
        const double = doubles.value.has(op.id);
        return {
            id: `op-${op.id}`,
            operationId: op.id,
            ligneId: op.ofId,
            debut: op.debut,
            fin: op.fin,
            nom: type.nom,
            couleur: type.couleur,
            double,
            description: `${type.nom}, ${ofs.value.get(op.ofId).numero}, ${libellePeriode(op.debut, op.fin)}${double ? ', double affectation' : ''}`,
        };
    }),
);

const lignesRessources = computed(() =>
    donnees.value.ressources.map((r) => ({ id: r.id, titre: r.libelle, sousTitre: r.genre === 'personne' ? 'Personne' : `Machine${r.descriptif ? ' · ' + r.descriptif : ''}` })),
);

const barresRessources = computed(() =>
    donnees.value.operations.flatMap((op) => {
        const type = types.value.get(op.typeId);
        const enDouble = doubles.value.get(op.id) ?? new Set();
        const numero = ofs.value.get(op.ofId).numero;
        return op.ressources.map((r) => ({
            id: `${op.id}-${r}`,
            operationId: op.id,
            ligneId: r,
            debut: op.debut,
            fin: op.fin,
            nom: `${type.nom} · ${numero}`,
            couleur: type.couleur,
            double: enDouble.has(r),
            description: `${type.nom}, ${numero}, ${libellePeriode(op.debut, op.fin)}${enDouble.has(r) ? ', double affectation' : ''}`,
        }));
    }),
);

const detail = computed(() => (detailId.value === null ? null : construireDetail(donnees.value, doubles.value, detailId.value)));

// --- Actions : appel au « serveur » puis rechargement, comme le ferait l'application ---
function creer({ ligneId, typeId, debut }) {
    const op = creerOperation({ ofId: ligneId, typeId, debut });
    donnees.value = charger();
    annonce.value = `Opération ${types.value.get(typeId).nom} créée : ${libellePeriode(op.debut, op.fin)}.`;
}

function modifier({ operationId, debut, fin }) {
    modifierOperation(operationId, { debut, fin });
    donnees.value = charger();
}

function reordonner(ids) {
    reordonnerOf(ids);
    donnees.value = charger();
}

function retablirTri() {
    retablirTriParNumero();
    donnees.value = charger();
}

function armer(typeId) {
    typeArme.value = typeArme.value === typeId ? null : typeId;
    annonce.value = typeArme.value ? `Type ${types.value.get(typeId).nom} armé : Entrée sur le libellé d'un OF pour créer l'opération.` : 'Type désarmé.';
}
</script>

<template>
    <header class="entete">
        <h1>P2 — Frise maison</h1>
        <a href="./index.html">Retour à la comparaison</a>
        <a href="./vis.html">Voir P1 (vis-timeline)</a>
    </header>
    <BandeauNavigation
        :debut-fenetre="debutFenetre"
        :derniere-actualisation="derniereActualisation"
        :message="message"
        @decaler="(n) => (debutFenetre += n * DEMI_JOURNEES_PAR_SEMAINE)"
        @aujourdhui="debutFenetre = 0"
        @actualiser="actualiserMaintenant"
        @retablir-tri="retablirTri"
    />
    <div class="corps">
        <PaletteTypes :types="donnees.types" :type-arme="typeArme" avec-clavier @armer="armer" />
        <div class="frises">
            <section aria-labelledby="titre-of">
                <h2 id="titre-of">Planning des OF</h2>
                <p class="aide">
                    Glisser une barre pour la déplacer, ses bords pour la redimensionner, Échap pour annuler. Glisser le
                    libellé d'un OF pour réordonner. Clavier : Tab jusqu'à une barre, Entrée = détail, flèches = déplacer,
                    Maj + flèches = durée ; Alt + flèches haut/bas sur un libellé d'OF = réordonner.
                </p>
                <p class="visuellement-cache" aria-live="polite">{{ annonce }}</p>
                <div class="defilement">
                    <Frise
                        titre="OF"
                        :lignes="lignesOf"
                        :barres="barresOf"
                        :debut-fenetre="debutFenetre"
                        :type-arme="typeArme"
                        modifiable
                        @creer="creer"
                        @modifier="modifier"
                        @detail="(id) => (detailId = id)"
                        @reordonner="reordonner"
                        @occupe="changerOccupation"
                    />
                </div>
            </section>
            <section aria-labelledby="titre-ressources">
                <h2 id="titre-ressources">Ressources (consultation)</h2>
                <div class="defilement">
                    <Frise
                        titre="Ressource"
                        :lignes="lignesRessources"
                        :barres="barresRessources"
                        :debut-fenetre="debutFenetre"
                        @detail="(id) => (detailId = id)"
                    />
                </div>
            </section>
        </div>
    </div>
    <FenetreDetail :detail="detail" @fermer="detailId = null" />
</template>
