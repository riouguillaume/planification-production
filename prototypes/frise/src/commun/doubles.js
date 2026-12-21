// Repère de double affectation (E14 quater, E14 sexies) : une ressource affectée
// à deux opérations qui se chevauchent. Calcul côté client pour le prototype ;
// dans l'application, la donnée pourrait venir du serveur.

// Retourne une Map : id d'opération -> Set des ids de ressources en double affectation.
export function calculerDoubles(operations) {
    const parRessource = new Map();
    for (const op of operations) {
        for (const r of op.ressources) {
            if (!parRessource.has(r)) parRessource.set(r, []);
            parRessource.get(r).push(op);
        }
    }
    const resultat = new Map();
    const marquer = (op, r) => {
        if (!resultat.has(op.id)) resultat.set(op.id, new Set());
        resultat.get(op.id).add(r);
    };
    for (const [r, liste] of parRessource) {
        liste.sort((a, b) => a.debut - b.debut);
        for (let i = 0; i < liste.length; i++) {
            for (let j = i + 1; j < liste.length && liste[j].debut < liste[i].fin; j++) {
                marquer(liste[i], r);
                marquer(liste[j], r);
            }
        }
    }
    return resultat;
}
