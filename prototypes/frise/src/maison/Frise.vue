<script setup>
// Frise maison : grille de demi-journées en CSS, barres positionnées par variables CSS
// (posées par Vue via le CSSOM, compatible avec la CSP sans 'unsafe-inline').
// Utilisée en mode modifiable (OF) et en consultation (ressources).
import { computed, nextTick, ref } from 'vue';
import { NB_COLONNES, creneau, estWeekEnd, libelleJourCourt } from '../commun/temps.js';

const props = defineProps({
    titre: { type: String, required: true },
    // [{ id, titre, sousTitre }] dans l'ordre d'affichage
    lignes: { type: Array, required: true },
    // [{ id, operationId, ligneId, debut, fin, nom, couleur, double, description }]
    barres: { type: Array, required: true },
    debutFenetre: { type: Number, required: true },
    modifiable: { type: Boolean, default: false },
    typeArme: { type: Number, default: null },
});
const emit = defineEmits(['creer', 'modifier', 'detail', 'reordonner', 'occupe']);

const racine = ref(null);

// --- Échelle de temps ---
const colonnes = computed(() =>
    Array.from({ length: NB_COLONNES }, (_, k) => {
        const index = props.debutFenetre + k;
        return { index, weekEnd: estWeekEnd(index), matin: creneau(index) === 0 };
    }),
);
const jours = computed(() => colonnes.value.filter((c) => c.matin).map((c) => ({ ...c, libelle: libelleJourCourt(c.index) })));

// --- Glisser d'une barre (déplacer ou redimensionner), aimanté à la demi-journée ---
const glisser = ref(null);

function largeurColonne(element) {
    return element.closest('.piste').getBoundingClientRect().width / NB_COLONNES;
}

function debutGlisser(event, barre, mode) {
    if (!props.modifiable || event.button !== 0) return;
    event.preventDefault();
    const element = event.currentTarget.closest('.barre');
    element.setPointerCapture(event.pointerId);
    glisser.value = {
        operationId: barre.operationId,
        mode,
        xDepart: event.clientX,
        largeur: largeurColonne(element),
        debutOrigine: barre.debut,
        finOrigine: barre.fin,
        debut: barre.debut,
        fin: barre.fin,
        aBouge: false,
    };
    emit('occupe', true);
}

function pendantGlisser(event) {
    const g = glisser.value;
    if (!g) return;
    const pas = Math.round((event.clientX - g.xDepart) / g.largeur);
    if (pas !== 0) g.aBouge = true;
    if (g.mode === 'deplacer') {
        g.debut = g.debutOrigine + pas;
        g.fin = g.finOrigine + pas;
    } else if (g.mode === 'gauche') {
        g.debut = Math.min(g.debutOrigine + pas, g.finOrigine - 1);
    } else {
        g.fin = Math.max(g.finOrigine + pas, g.debutOrigine + 1);
    }
}

function finGlisser(barre) {
    const g = glisser.value;
    if (!g) {
        if (!props.modifiable) emit('detail', barre.operationId); // consultation : un clic ouvre le détail
        return;
    }
    glisser.value = null;
    if (g.aBouge) {
        emit('modifier', { operationId: g.operationId, debut: g.debut, fin: g.fin });
    } else {
        emit('detail', g.operationId);
    }
    emit('occupe', false);
}

function annulerGlisser() {
    if (!glisser.value) return;
    glisser.value = null;
    emit('occupe', false);
}

// --- Empilement : chaque barre reçoit une piste (rang vertical) dans sa ligne ---
const lignesCalculees = computed(() => {
    const g = glisser.value;
    const parLigne = new Map(props.lignes.map((l) => [l.id, []]));
    for (const barre of props.barres) {
        const enCours = g && g.operationId === barre.operationId;
        const b = enCours ? { ...barre, debut: g.debut, fin: g.fin, enCours: true } : barre;
        // La barre en cours de glisser reste dans le DOM même hors fenêtre (sinon perte de la capture du pointeur).
        if (!enCours && (b.fin <= props.debutFenetre || b.debut >= props.debutFenetre + NB_COLONNES)) continue;
        parLigne.get(b.ligneId)?.push(b);
    }
    return props.lignes.map((ligne) => {
        const liste = parLigne.get(ligne.id).sort((a, b) => a.debut - b.debut || b.fin - a.fin || a.id.localeCompare(b.id));
        const finsDesPistes = [];
        const placees = liste.map((barre) => {
            let piste = finsDesPistes.findIndex((fin) => fin <= barre.debut);
            if (piste === -1) piste = finsDesPistes.length;
            finsDesPistes[piste] = barre.fin;
            return { ...barre, piste };
        });
        // Ordre du DOM (donc du Tab) selon les dates d'origine : stable pendant un glisser,
        // car déplacer un nœud dans le DOM ferait perdre la capture du pointeur.
        const origine = new Map(props.barres.map((x) => [x.id, x]));
        placees.sort((a, b) => origine.get(a.id).debut - origine.get(b.id).debut || a.id.localeCompare(b.id));
        return { ligne, barres: placees, nbPistes: Math.max(1, finsDesPistes.length) };
    });
});

function styleBarre(barre) {
    return {
        '--debut': Math.max(barre.debut, props.debutFenetre) - props.debutFenetre,
        '--fin': Math.min(barre.fin, props.debutFenetre + NB_COLONNES) - props.debutFenetre,
        '--piste': barre.piste,
    };
}

// --- Clavier sur une barre : Entrée = détail, flèches = déplacer, Maj + flèches = durée ---
async function clavierBarre(event, barre) {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        emit('detail', barre.operationId);
        return;
    }
    if (!props.modifiable || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) return;
    event.preventDefault();
    const pas = event.key === 'ArrowLeft' ? -1 : 1;
    const modification = event.shiftKey
        ? { debut: barre.debut, fin: Math.max(barre.debut + 1, barre.fin + pas) }
        : { debut: barre.debut + pas, fin: barre.fin + pas };
    emit('modifier', { operationId: barre.operationId, ...modification });
    // La barre peut changer de place dans le DOM (tri par date) : on lui rend le focus.
    await nextTick();
    racine.value.querySelector(`[data-barre="${barre.id}"]`)?.focus();
}

// --- Dépôt d'un type depuis la palette externe ---
const apercuDepot = ref(null);

function indexSousPointeur(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    const k = Math.floor(((event.clientX - rect.left) / rect.width) * NB_COLONNES);
    return props.debutFenetre + Math.min(NB_COLONNES - 1, Math.max(0, k));
}

function survolDepot(event, ligne) {
    if (!props.modifiable || !event.dataTransfer.types.includes('text/plain')) return;
    if (event.dataTransfer.types.includes('application/x-ligne')) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = 'copy';
    apercuDepot.value = { ligneId: ligne.id, debut: indexSousPointeur(event) };
}

function deposer(event, ligne) {
    if (!props.modifiable) return;
    event.preventDefault();
    apercuDepot.value = null;
    let donnees;
    try {
        donnees = JSON.parse(event.dataTransfer.getData('text'));
    } catch {
        return;
    }
    if (!Number.isInteger(donnees?.typeId)) return;
    emit('creer', { ligneId: ligne.id, typeId: donnees.typeId, debut: indexSousPointeur(event) });
}

// --- Réordonner les lignes : glisser le libellé, ou Alt + flèches au clavier ---
const ligneGlissee = ref(null);
const cibleLigne = ref(null);

function debutGlisserLigne(event, ligne) {
    ligneGlissee.value = ligne.id;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('application/x-ligne', String(ligne.id));
}

function survolLigne(event, ligne) {
    if (ligneGlissee.value === null) return;
    event.preventDefault();
    cibleLigne.value = ligne.id;
}

function deposerLigne(event, ligne) {
    event.preventDefault();
    if (ligneGlissee.value !== null && ligneGlissee.value !== ligne.id) {
        const ids = props.lignes.map((l) => l.id).filter((id) => id !== ligneGlissee.value);
        const cible = props.lignes.findIndex((l) => l.id === ligne.id);
        const depart = props.lignes.findIndex((l) => l.id === ligneGlissee.value);
        const position = ids.indexOf(ligne.id) + (depart < cible ? 1 : 0);
        ids.splice(position, 0, ligneGlissee.value);
        emit('reordonner', ids);
    }
    finGlisserLigne();
}

function finGlisserLigne() {
    ligneGlissee.value = null;
    cibleLigne.value = null;
}

async function clavierLigne(event, ligne) {
    if (!props.modifiable) return;
    if (event.key === 'Enter' && props.typeArme !== null) {
        event.preventDefault();
        emit('creer', { ligneId: ligne.id, typeId: props.typeArme, debut: props.debutFenetre });
        return;
    }
    if (!event.altKey || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) return;
    event.preventDefault();
    const ids = props.lignes.map((l) => l.id);
    const k = ids.indexOf(ligne.id);
    const cible = k + (event.key === 'ArrowUp' ? -1 : 1);
    if (cible < 0 || cible >= ids.length) return;
    [ids[k], ids[cible]] = [ids[cible], ids[k]];
    emit('reordonner', ids);
    await nextTick();
    racine.value.querySelector(`[data-ligne="${ligne.id}"]`)?.focus();
}
</script>

<template>
    <div ref="racine" class="frise" :class="{ 'en-glisser': glisser }" @keydown.esc="annulerGlisser">
        <div class="frise-entete" aria-hidden="true">
            <div class="coin">{{ titre }}</div>
            <div class="echelle">
                <div v-for="jour in jours" :key="jour.index" class="jour" :class="{ 'week-end': jour.weekEnd }">
                    {{ jour.libelle }}
                </div>
                <div v-for="c in colonnes" :key="c.index" class="demi" :class="{ 'week-end': c.weekEnd }">
                    {{ c.matin ? 'M' : 'A' }}
                </div>
            </div>
        </div>
        <div class="frise-corps">
            <div class="fond" aria-hidden="true">
                <div v-for="c in colonnes" :key="c.index" :class="{ 'week-end': c.weekEnd, matin: c.matin }"></div>
            </div>
            <div
                v-for="{ ligne, barres: barresLigne, nbPistes } in lignesCalculees"
                :key="ligne.id"
                class="ligne"
                :class="{ cible: cibleLigne === ligne.id, glissee: ligneGlissee === ligne.id }"
                :style="{ '--nb-pistes': nbPistes }"
            >
                <div
                    class="libelle"
                    :data-ligne="ligne.id"
                    :tabindex="modifiable ? 0 : undefined"
                    :draggable="modifiable ? 'true' : undefined"
                    :aria-label="modifiable ? `${ligne.titre}, ${ligne.sousTitre}. Alt + flèches pour déplacer la ligne.` : undefined"
                    @dragstart="modifiable && debutGlisserLigne($event, ligne)"
                    @dragover="survolLigne($event, ligne)"
                    @drop="deposerLigne($event, ligne)"
                    @dragend="finGlisserLigne"
                    @keydown="clavierLigne($event, ligne)"
                >
                    <strong>{{ ligne.titre }}</strong>
                    <span>{{ ligne.sousTitre }}</span>
                </div>
                <div
                    class="piste"
                    @dragover="survolDepot($event, ligne)"
                    @dragleave="apercuDepot = null"
                    @drop="deposer($event, ligne)"
                >
                    <div
                        v-for="barre in barresLigne"
                        :key="barre.id"
                        class="barre"
                        :class="[`couleur-${barre.couleur}`, { double: barre.double, 'en-cours': barre.enCours, modifiable }]"
                        :style="styleBarre(barre)"
                        :data-barre="barre.id"
                        tabindex="0"
                        role="button"
                        :aria-label="barre.description"
                        :title="barre.description"
                        @pointerdown="debutGlisser($event, barre, 'deplacer')"
                        @pointermove="pendantGlisser"
                        @pointerup="finGlisser(barre)"
                        @pointercancel="annulerGlisser"
                        @keydown="clavierBarre($event, barre)"
                    >
                        <span v-if="modifiable" class="poignee gauche" @pointerdown.stop="debutGlisser($event, barre, 'gauche')"></span>
                        <span v-if="barre.double" class="pastille-double">!</span>
                        <span class="nom">{{ barre.nom }}</span>
                        <span v-if="modifiable" class="poignee droite" @pointerdown.stop="debutGlisser($event, barre, 'droite')"></span>
                    </div>
                    <div
                        v-if="apercuDepot && apercuDepot.ligneId === ligne.id"
                        class="apercu-depot"
                        :style="{ '--debut': apercuDepot.debut - debutFenetre, '--fin': apercuDepot.debut - debutFenetre + 1 }"
                    ></div>
                </div>
            </div>
        </div>
    </div>
</template>
