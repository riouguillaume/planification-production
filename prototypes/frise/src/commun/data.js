// Données de démonstration communes aux deux prototypes (fictives, déterministes).
// Les noms des types d'opérations sont inventés pour la démonstration : la liste réelle
// n'est pas encore définie (docs/DESIGN_SYSTEM.md § 7).
import { NB_COLONNES } from './temps.js';

function generateurAleatoire(graine) {
    let a = graine;
    return () => {
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

// Palette fermée du design system (§ 7) : nom de couleur -> classe CSS « couleur-<nom> ».
export const TYPES = [
    { id: 1, nom: 'Débit', couleur: 'bleu' },
    { id: 2, nom: 'Usinage', couleur: 'vert' },
    { id: 3, nom: 'Soudure', couleur: 'rose' },
    { id: 4, nom: 'Traitement thermique', couleur: 'bleu-ciel' },
    { id: 5, nom: 'Contrôle', couleur: 'jaune' },
    { id: 6, nom: 'Peinture', couleur: 'violet' },
    { id: 7, nom: 'Montage', couleur: 'turquoise' },
    { id: 8, nom: 'Emballage', couleur: 'gris' },
];

const DESCRIPTIONS = [
    'Bride DN150 inox', 'Arbre de transmission', 'Châssis de convoyeur', 'Cuve 2 000 L',
    'Support moteur', 'Garde-corps galvanisé', 'Trémie de chargement', 'Platine de fixation',
    'Carter de protection', 'Rouleau entraîneur', 'Passerelle technique', 'Échangeur tubulaire',
    'Pied de machine réglable', 'Bâti de presse', 'Goulotte inox', 'Escalier hélicoïdal',
    'Coffret électrique', 'Vérin sur mesure', 'Silo de stockage', 'Charpente de mezzanine',
];

const PERSONNES = [
    ['Martin', 'Julie'], ['Bernard', 'Thomas'], ['Dubois', 'Camille'], ['Durand', 'Nicolas'],
    ['Leroy', 'Sophie'], ['Moreau', 'Antoine'], ['Simon', 'Laura'], ['Laurent', 'Hugo'],
    ['Lefebvre', 'Emma'], ['Michel', 'Lucas'], ['Garcia', 'Chloé'], ['David', 'Maxime'],
    ['Bertrand', 'Léa'], ['Roux', 'Julien'], ['Vincent', 'Manon'], ['Fournier', 'Paul'],
    ['Morel', 'Inès'], ['Girard', 'Romain'],
];

const MACHINES = [
    ['Scie à ruban', 'Coupe jusqu’à 400 mm'], ['Tour CN 1', ''], ['Tour CN 2', ''], ['Centre d’usinage', '5 axes'],
    ['Poste TIG', ''], ['Poste MIG', ''], ['Four de revenu', ''], ['Cabine de peinture', ''],
    ['Presse plieuse', '200 t'], ['Cisaille', ''], ['Pont roulant', '10 t'], ['Banc de contrôle', ''],
];

const DUREES = [1, 1, 1, 2, 2, 2, 3, 3, 4, 4, 6, 8, 10];

export function genererDonnees() {
    const alea = generateurAleatoire(20261221);
    const entier = (max) => Math.floor(alea() * max);

    const ofs = DESCRIPTIONS.map((description, k) => ({
        id: k + 1,
        numero: `OF-26${String(101 + k * 3).padStart(3, '0')}`,
        description,
        ordre: k, // E2 quinquies : tri par numéro par défaut
    }));

    const ressources = [
        ...PERSONNES.map(([nom, prenom], k) => ({ id: `p${k + 1}`, genre: 'personne', libelle: `${prenom} ${nom}` })),
        ...MACHINES.map(([nom, descriptif], k) => ({ id: `m${k + 1}`, genre: 'machine', libelle: nom, descriptif })),
    ];
    const personnes = ressources.filter((r) => r.genre === 'personne');
    const machines = ressources.filter((r) => r.genre === 'machine');

    // Occupation par ressource, pour affecter en priorité des ressources libres.
    const occupation = new Map(ressources.map((r) => [r.id, new Array(NB_COLONNES).fill(false)]));
    const estLibre = (id, debut, fin) => occupation.get(id).slice(debut, fin).every((o) => !o);
    const occuper = (id, debut, fin) => {
        for (let i = debut; i < fin; i++) occupation.get(id)[i] = true;
    };
    const choisirLibre = (liste, debut, fin) => {
        const depart = entier(liste.length);
        for (let k = 0; k < liste.length; k++) {
            const r = liste[(depart + k) % liste.length];
            if (estLibre(r.id, debut, fin)) return r.id;
        }
        return null;
    };

    const operations = [];
    for (let n = 0; n < 300; n++) {
        const of = ofs[n % ofs.length];
        const duree = DUREES[entier(DUREES.length)];
        const debut = entier(NB_COLONNES - duree + 1);
        const fin = debut + duree;
        const affectees = [];
        if (alea() < 0.8) {
            const p = choisirLibre(personnes, debut, fin);
            if (p) affectees.push(p);
        }
        if (alea() < 0.5) {
            const m = choisirLibre(machines, debut, fin);
            if (m) affectees.push(m);
        }
        affectees.forEach((id) => occuper(id, debut, fin));
        operations.push({ id: n + 1, ofId: of.id, typeId: TYPES[entier(TYPES.length)].id, debut, fin, ressources: affectees });
    }

    // Quelques doubles affectations volontaires (E14 quater) : on ajoute une ressource déjà occupée.
    let doubles = 0;
    for (const op of operations) {
        if (doubles >= 8) break;
        if (op.id % 29 !== 0) continue;
        const occupee = ressources.find((r) => !op.ressources.includes(r.id) && !estLibre(r.id, op.debut, op.fin));
        if (occupee) {
            op.ressources.push(occupee.id);
            doubles++;
        }
    }

    return { types: TYPES, ofs, ressources, operations };
}
