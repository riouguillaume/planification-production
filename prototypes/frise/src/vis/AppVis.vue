<script setup>
// P1 : frise construite sur vis-timeline (build « peer », CSS en fichier).
// Les objets vis (Timeline, DataSet) restent hors de la réactivité Vue.
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import moment from 'moment';
import 'moment/locale/fr';
import { Timeline } from 'vis-timeline/peer';
import { DataSet } from 'vis-data/peer/esm/vis-data.js'; // même module que celui importé par vis-timeline

import PaletteTypes from '../commun/PaletteTypes.vue';
import FenetreDetail from '../commun/FenetreDetail.vue';
import BandeauNavigation from '../commun/BandeauNavigation.vue';
import { charger, creerOperation, modifierOperation, reordonnerOf, retablirTriParNumero } from '../commun/serveur.js';
import { calculerDoubles } from '../commun/doubles.js';
import { construireDetail } from '../commun/detail.js';
import { useActualisation } from '../commun/actualisation.js';
import { DEMI_JOURNEES_PAR_SEMAINE, NB_COLONNES, creneau, dateVersIndex, indexVersDate, libellePeriode } from '../commun/temps.js';

moment.locale('fr');

const donnees = shallowRef(charger());
let doubles = calculerDoubles(donnees.value.operations);
const debutFenetre = ref(0);
const detail = ref(null);
const conteneurOf = ref(null);
const conteneurRessources = ref(null);

let frise = null;
let friseRessources = null;
const groupesOf = new DataSet();
const elementsOf = new DataSet();
const groupesRessources = new DataSet();
const elementsRessources = new DataSet();

// --- Occupation (glisser en cours) pour différer l'actualisation ---
let pointeurEnfonce = false;
let dernierGlisser = 0; // le clic natif suit aussi la fin d'un glisser : on l'ignore
const { derniereActualisation, message, actualiserMaintenant, relacher } = useActualisation({
    appliquer,
    estOccupe: () => pointeurEnfonce,
});
function finPointeur() {
    if (!pointeurEnfonce) return;
    pointeurEnfonce = false;
    relacher();
}

// --- Conversion des données métier en éléments vis ---
const typeParId = (id) => donnees.value.types.find((t) => t.id === id);
const ofParId = (id) => donnees.value.ofs.find((o) => o.id === id);

function elementOperation(op) {
    const type = typeParId(op.typeId);
    const double = doubles.has(op.id);
    return {
        id: op.id,
        group: op.ofId,
        start: indexVersDate(op.debut),
        end: indexVersDate(op.fin),
        className: `couleur-${type.couleur}${double ? ' double' : ''}`,
        // Champs propres au prototype, lus par le gabarit :
        nom: type.nom,
        double,
        description: `${type.nom}, ${ofParId(op.ofId).numero}, ${libellePeriode(op.debut, op.fin)}${double ? ', double affectation' : ''}`,
    };
}

function elementsRessourcesDe(operations) {
    const liste = [];
    for (const op of operations) {
        const type = typeParId(op.typeId);
        const enDouble = doubles.get(op.id) ?? new Set();
        for (const r of op.ressources) {
            liste.push({
                id: `${op.id}-${r}`,
                operationId: op.id,
                group: r,
                start: indexVersDate(op.debut),
                end: indexVersDate(op.fin),
                className: `couleur-${type.couleur}${enDouble.has(r) ? ' double' : ''}`,
                nom: `${type.nom} · ${ofParId(op.ofId).numero}`,
                double: enDouble.has(r),
                description: `${type.nom}, ${ofParId(op.ofId).numero}`,
            });
        }
    }
    return liste;
}

// Week-ends en arrière-plan sur une large plage autour de l'origine.
function elementsWeekEnds() {
    const liste = [];
    for (let semaine = -26; semaine <= 52; semaine++) {
        const samedi = semaine * DEMI_JOURNEES_PAR_SEMAINE + 10;
        liste.push({ id: `we-${semaine}`, type: 'background', className: 'week-end', start: indexVersDate(samedi), end: indexVersDate(samedi + 4) });
    }
    return liste;
}

// Met à jour un DataSet sans le vider : conserve défilement, sélection et glisser.
function synchroniser(dataset, nouveaux, garder = () => false) {
    const ids = new Set(nouveaux.map((e) => e.id));
    dataset.remove(dataset.getIds({ filter: (e) => !ids.has(e.id) && !garder(e) }));
    dataset.update(nouveaux);
}

function appliquer(nouvellesDonnees) {
    donnees.value = nouvellesDonnees;
    doubles = calculerDoubles(nouvellesDonnees.operations);
    synchroniser(groupesOf, nouvellesDonnees.ofs.map((of) => ({ id: of.id, ordre: of.ordre, content: gabaritGroupeOf(of) })));
    synchroniser(elementsOf, nouvellesDonnees.operations.map(elementOperation), (e) => e.type === 'background');
    synchroniser(
        groupesRessources,
        nouvellesDonnees.ressources.map((r, k) => ({ id: r.id, ordre: k, content: `${r.libelle}${r.genre === 'machine' ? ' (machine)' : ''}` })),
    );
    synchroniser(elementsRessources, elementsRessourcesDe(nouvellesDonnees.operations), (e) => e.type === 'background');
    if (detail.value) detail.value = construireDetail(nouvellesDonnees, doubles, detail.value.operation.id);
}

// --- Gabarits : éléments DOM construits par textContent (pas de HTML injecté) ---
function gabaritGroupeOf(of) {
    const el = document.createElement('span');
    el.className = 'libelle-of';
    const numero = document.createElement('strong');
    numero.textContent = of.numero;
    const description = document.createElement('span');
    description.textContent = of.description;
    el.append(numero, description);
    return el;
}

function gabaritElement(item) {
    if (item.type === 'background') return '';
    const el = document.createElement('span');
    el.className = 'contenu-op';
    el.tabIndex = 0; // ajout du prototype : vis-timeline ne rend pas les éléments focalisables
    el.dataset.opId = item.operationId ?? item.id;
    el.setAttribute('aria-label', item.description);
    el.title = item.description;
    if (item.double) {
        const pastille = document.createElement('span');
        pastille.className = 'pastille-double';
        pastille.textContent = '!';
        el.append(pastille);
    }
    el.append(document.createTextNode(item.nom));
    return el;
}

// --- Options communes ---
const aimanter = (date) => indexVersDate(dateVersIndex(date));

function formatEtiquettes() {
    return {
        minorLabels: (date) => (creneau(dateVersIndex(date.toDate ? date.toDate() : date)) === 0 ? 'M' : 'A'),
        majorLabels: (date) => moment(date).format('ddd D MMM'),
    };
}

function optionsCommunes() {
    return {
        locale: 'fr',
        moment,
        start: indexVersDate(debutFenetre.value),
        end: indexVersDate(debutFenetre.value + NB_COLONNES),
        moveable: false,
        zoomable: false,
        stack: true,
        orientation: { axis: 'top', item: 'top' },
        timeAxis: { scale: 'hour', step: 12 },
        format: formatEtiquettes(),
        showCurrentTime: false,
        groupOrder: 'ordre',
        margin: { item: { horizontal: 0, vertical: 2 } },
        template: gabaritElement,
        verticalScroll: true,
        maxHeight: 520,
    };
}

// --- Actions utilisateur ---
function ouvrirDetail(operationId) {
    detail.value = construireDetail(donnees.value, doubles, operationId);
}

function enregistrerOperation(id, debut, fin) {
    modifierOperation(id, { debut, fin });
    appliquer(charger());
}

// Clavier (ajout du prototype, vis-timeline n'offre rien) :
// Entrée = détail ; flèches = déplacer ; Maj + flèches = raccourcir / allonger.
function auClavier(event) {
    const cible = event.target.closest?.('[data-op-id]');
    if (!cible) return;
    const id = Number(cible.dataset.opId);
    const op = donnees.value.operations.find((o) => o.id === id);
    if (!op) return;
    if (event.key === 'Enter') {
        ouvrirDetail(id);
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        const pas = event.key === 'ArrowLeft' ? -1 : 1;
        if (event.shiftKey) {
            enregistrerOperation(id, op.debut, Math.max(op.debut + 1, op.fin + pas));
        } else {
            enregistrerOperation(id, op.debut + pas, op.fin + pas);
        }
        // vis remplace le contenu de l'élément (libellé modifié) : on rend le focus après le rendu.
        setTimeout(() => conteneurOf.value.querySelector(`[data-op-id="${id}"]`)?.focus(), 50);
    } else {
        return;
    }
    event.preventDefault();
}

function decaler(semaines) {
    debutFenetre.value += semaines * DEMI_JOURNEES_PAR_SEMAINE;
    appliquerFenetre();
}

function aujourdhui() {
    debutFenetre.value = 0;
    appliquerFenetre();
}

function appliquerFenetre() {
    const debut = indexVersDate(debutFenetre.value);
    const fin = indexVersDate(debutFenetre.value + NB_COLONNES);
    frise.setWindow(debut, fin, { animation: false });
    friseRessources.setWindow(debut, fin, { animation: false });
}

function retablirTri() {
    retablirTriParNumero();
    appliquer(charger());
}

onMounted(() => {
    elementsOf.add(elementsWeekEnds());
    elementsRessources.add(elementsWeekEnds());
    appliquer(donnees.value);

    frise = new Timeline(conteneurOf.value, elementsOf, groupesOf, {
        ...optionsCommunes(),
        snap: aimanter,
        itemsAlwaysDraggable: { item: true, range: true },
        editable: { add: true, updateTime: true, updateGroup: false, remove: false, overrideItems: false },
        groupEditable: { order: true },
        groupOrderSwap(a, b) {
            const ordre = a.ordre;
            a.ordre = b.ordre;
            b.ordre = ordre;
        },
        // Dépôt depuis la palette : vis propose un élément ; on le remplace par l'opération créée « côté serveur ».
        onAdd(item, callback) {
            callback(null);
            if (!item.typeId || item.group === undefined) return;
            creerOperation({ ofId: item.group, typeId: item.typeId, debut: dateVersIndex(item.start) });
            appliquer(charger());
        },
        // Pendant le glisser : au moins une demi-journée.
        onMoving(item, callback) {
            dernierGlisser = Date.now();
            if (item.end - item.start < 12 * 3600000) item.end = new Date(item.start.getTime() + 12 * 3600000);
            callback(item);
        },
        onMove(item, callback) {
            callback(item);
            const debut = dateVersIndex(item.start);
            enregistrerOperation(item.id, debut, Math.max(debut + 1, dateVersIndex(item.end)));
        },
    });

    friseRessources = new Timeline(conteneurRessources.value, elementsRessources, groupesRessources, {
        ...optionsCommunes(),
        selectable: true,
        editable: false,
    });

    frise.on('mouseDown', () => (pointeurEnfonce = true));
    frise.on('groupDragged', () => reordonnerOf(groupesOf.getIds({ order: 'ordre' })));
    frise.on('click', (proprietes) => {
        if (Date.now() - dernierGlisser < 400) return;
        if (proprietes.what === 'item' && typeof proprietes.item === 'number') ouvrirDetail(proprietes.item);
    });
    friseRessources.on('click', (proprietes) => {
        const element = proprietes.item ? elementsRessources.get(proprietes.item) : null;
        if (element?.operationId) ouvrirDetail(element.operationId);
    });
    window.addEventListener('pointerup', finPointeur);
});

onBeforeUnmount(() => {
    window.removeEventListener('pointerup', finPointeur);
    frise?.destroy();
    friseRessources?.destroy();
});
</script>

<template>
    <header class="entete">
        <h1>P1 — Frise vis-timeline</h1>
        <a href="./index.html">Retour à la comparaison</a>
        <a href="./maison.html">Voir P2 (maison)</a>
    </header>
    <BandeauNavigation
        :debut-fenetre="debutFenetre"
        :derniere-actualisation="derniereActualisation"
        :message="message"
        @decaler="decaler"
        @aujourdhui="aujourdhui"
        @actualiser="actualiserMaintenant"
        @retablir-tri="retablirTri"
    />
    <div class="corps">
        <PaletteTypes :types="donnees.types" />
        <div class="frises">
            <section aria-labelledby="titre-of" @keydown="auClavier">
                <h2 id="titre-of">Planning des OF</h2>
                <p class="aide">
                    Glisser une barre pour la déplacer, ses bords pour la redimensionner. Glisser le libellé d'un OF pour
                    réordonner. Clavier : Tab jusqu'à une barre, Entrée = détail, flèches = déplacer, Maj + flèches = durée.
                </p>
                <div ref="conteneurOf" class="frise-vis"></div>
            </section>
            <section aria-labelledby="titre-ressources">
                <h2 id="titre-ressources">Ressources (consultation)</h2>
                <div ref="conteneurRessources" class="frise-vis frise-ressources"></div>
            </section>
        </div>
    </div>
    <FenetreDetail :detail="detail" @fermer="detail = null" />
</template>
