// Modèle de temps des prototypes : un index entier de demi-journée.
// Index 0 = lundi de la semaine courante, matin ; 1 = même jour, après-midi ; etc.
// Une opération occupe [debut, fin[ (fin exclusive), en demi-journées.

export const SEMAINES_AFFICHEES = 5;
export const DEMI_JOURNEES_PAR_SEMAINE = 14;
export const NB_COLONNES = SEMAINES_AFFICHEES * DEMI_JOURNEES_PAR_SEMAINE;

function lundiDeLaSemaine(date) {
    const jour = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    jour.setDate(jour.getDate() - ((jour.getDay() + 6) % 7));
    return jour;
}

export const ORIGINE = lundiDeLaSemaine(new Date());

export function creneau(index) {
    return ((index % 2) + 2) % 2; // 0 = matin, 1 = après-midi (index négatifs compris)
}

export function indexVersDate(index) {
    const jour = Math.floor(index / 2);
    return new Date(ORIGINE.getFullYear(), ORIGINE.getMonth(), ORIGINE.getDate() + jour, creneau(index) * 12);
}

// Arrondit une date à la limite de demi-journée la plus proche (minuit ou midi).
export function dateVersIndex(date) {
    const minuit = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const jours = Math.round((minuit - ORIGINE) / 86400000); // arrondi : absorbe les changements d'heure
    const heures = date.getHours() + date.getMinutes() / 60; // heure murale : insensible aux jours de 23 ou 25 h
    return jours * 2 + Math.round(heures / 12);
}

export function estWeekEnd(index) {
    const jourSemaine = ((Math.floor(index / 2) % 7) + 7) % 7; // 0 = lundi
    return jourSemaine >= 5;
}

const formatJourLong = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'short' });
const formatJourCourt = new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: 'numeric' });
const formatJourMois = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' });
const formatHeure = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

// « lundi 22 déc. matin »
export function libelleDemiJournee(index) {
    return `${formatJourLong.format(indexVersDate(index))} ${creneau(index) === 0 ? 'matin' : 'après-midi'}`;
}

// Fin exclusive : la dernière demi-journée occupée est fin - 1.
export function libellePeriode(debut, fin) {
    if (fin - debut === 1) {
        return libelleDemiJournee(debut);
    }
    return `du ${libelleDemiJournee(debut)} au ${libelleDemiJournee(fin - 1)}`;
}

export function libelleDuree(nbDemiJournees) {
    return nbDemiJournees === 1 ? '1 demi-journée' : `${nbDemiJournees} demi-journées`;
}

export function libelleJourCourt(index) {
    return formatJourCourt.format(indexVersDate(index)); // « lun. 22 »
}

export function libelleFenetre(debut) {
    const fin = debut + NB_COLONNES - 1;
    return `du ${formatJourMois.format(indexVersDate(debut))} au ${formatJourMois.format(indexVersDate(fin))} ${indexVersDate(fin).getFullYear()}`;
}

export function libelleHeure(date) {
    return formatHeure.format(date);
}
