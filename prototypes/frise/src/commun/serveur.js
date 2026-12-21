// Faux serveur en mémoire : simule les points d'entrée du backend.
// Chaque lecture renvoie une copie, comme le ferait une réponse HTTP.
// Aucune persistance : un rechargement de la page repart des données initiales.
import { genererDonnees } from './data.js';

const etat = genererDonnees();
let prochainId = Math.max(...etat.operations.map((o) => o.id)) + 1;

const copie = (valeur) => structuredClone(valeur);

export function charger() {
    return copie(etat);
}

export function creerOperation({ ofId, typeId, debut }) {
    const op = { id: prochainId++, ofId, typeId, debut, fin: debut + 1, ressources: [] }; // E8 : une demi-journée
    etat.operations.push(op);
    return copie(op);
}

export function modifierOperation(id, { debut, fin }) {
    const op = etat.operations.find((o) => o.id === id);
    if (!op || fin <= debut) return null;
    op.debut = debut;
    op.fin = fin;
    return copie(op);
}

export function reordonnerOf(idsDansLOrdre) {
    for (const of of etat.ofs) {
        of.ordre = idsDansLOrdre.indexOf(of.id);
    }
}

export function retablirTriParNumero() {
    [...etat.ofs].sort((a, b) => a.numero.localeCompare(b.numero)).forEach((of, k) => (of.ordre = k));
}

// Simule la modification d'un autre utilisateur entre deux actualisations :
// une opération au hasard est décalée d'une demi-journée.
export function simulerAutreUtilisateur() {
    const op = etat.operations[Math.floor(Math.random() * etat.operations.length)];
    const decalage = Math.random() < 0.5 ? -1 : 1;
    op.debut += decalage;
    op.fin += decalage;
    return op.id;
}
