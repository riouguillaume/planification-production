/*
 * Demi-journées de la frise (spécification 002, E3 ; conception du lot C,
 * § 2.2). Même convention que App\Support\HalfDay côté serveur :
 *
 * - une demi-journée est un entier : 0 pour le matin du lundi 3 janvier 2000,
 *   puis 2 × (jours écoulés depuis cette date) + créneau (0 matin,
 *   1 après-midi) ; les index négatifs sont admis ;
 * - une période est [début, fin[ : la fin est exclusive.
 *
 * Aucune Date locale : les dates sont calculées en UTC à minuit (Date.UTC)
 * et formatées avec timeZone: 'UTC'. Les changements d'heure n'ont donc
 * aucun effet (C-6). « Aujourd'hui » n'est jamais calculé ici : il vient du
 * serveur (window.today).
 */

const ORIGIN_MS = Date.UTC(2000, 0, 3);
const DAY_MS = 86_400_000;

export const HALF_DAYS_PER_WEEK = 14;

/** Créneau : 0 matin, 1 après-midi (index négatifs compris). */
export function slotOf(index) {
    return ((index % 2) + 2) % 2;
}

/** Numéro de jour depuis l'origine (négatif avant le 3 janvier 2000). */
export function dayOf(index) {
    return (index - slotOf(index)) / 2;
}

/** Date calendaire de la demi-journée (objet Date à minuit UTC). */
export function dateOf(index) {
    return new Date(ORIGIN_MS + dayOf(index) * DAY_MS);
}

/** Index d'une date calendaire (mois de 1 à 12) et d'un créneau. */
export function indexOf(year, month, day, slot = 0) {
    const days = Math.round((Date.UTC(year, month - 1, day) - ORIGIN_MS) / DAY_MS);

    return 2 * days + slot;
}

/** Jour de la semaine : 0 lundi … 6 dimanche. */
export function weekdayOf(index) {
    return ((dayOf(index) % 7) + 7) % 7;
}

export function isWeekend(index) {
    return weekdayOf(index) >= 5;
}

/** Matin du lundi de la semaine de la demi-journée. */
export function mondayOf(index) {
    return 2 * (dayOf(index) - weekdayOf(index));
}

/** Numéro de semaine ISO 8601 (la semaine du jeudi). */
export function isoWeekOf(index) {
    const thursday = dateOf(mondayOf(index) + 6);
    const firstOfYear = Date.UTC(thursday.getUTCFullYear(), 0, 1);

    return Math.floor((thursday.getTime() - firstOfYear) / DAY_MS / 7) + 1;
}

const fmtWeekday = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', weekday: 'short' });
const fmtDayNumber = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', day: 'numeric' });
const fmtDate = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric' });
const fmtDateWithWeekday = new Intl.DateTimeFormat('fr-FR', {
    timeZone: 'UTC',
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/** « lun. » */
export function weekdayLabel(index) {
    return fmtWeekday.format(dateOf(index));
}

/** « 4 » */
export function dayNumberLabel(index) {
    return fmtDayNumber.format(dateOf(index));
}

/** « 4 janv. 2027 » */
export function dateLabel(index) {
    return fmtDate.format(dateOf(index));
}

/** « lun. 4 janv. 2027 matin » */
export function halfDayLabel(index) {
    return `${fmtDateWithWeekday.format(dateOf(index))} ${slotOf(index) === 0 ? 'matin' : 'après-midi'}`;
}

/** Période d'une opération [start, end[ : « du … matin au … après-midi ». */
export function periodLabel(start, end) {
    if (end - start === 1) {
        return halfDayLabel(start);
    }

    return `du ${halfDayLabel(start)} au ${halfDayLabel(end - 1)}`;
}

/** Durée en demi-journées, en toutes lettres : « 1 demi-journée », « 1,5 jour », « 2 jours ». */
export function durationLabel(halfDays) {
    if (halfDays === 1) {
        return '1 demi-journée';
    }

    const days = halfDays / 2;

    return `${String(days).replace('.', ',')} ${days < 2 ? 'jour' : 'jours'}`;
}

/**
 * Colonnes (demi-journées) de la fenêtre [start, end[, avec ce qu'il faut
 * pour l'échelle et le fond : week-end, matin, jour courant (today = index
 * du matin du jour courant, fourni par le serveur).
 */
export function windowColumns(start, end, today) {
    const columns = [];

    for (let index = start; index < end; index++) {
        columns.push({
            index,
            morning: slotOf(index) === 0,
            weekend: isWeekend(index),
            today: today !== null && dayOf(index) === dayOf(today),
        });
    }

    return columns;
}

/**
 * Date civile « AAAA-MM-JJ » (délai d'un OF) au format « 15/01/2027 », ou
 * « 15/01/27 » si `short`. Simple réécriture du texte : aucun fuseau, donc
 * aucun décalage d'un jour. Chaîne vide si la date est absente ou invalide.
 */
export function civilDateLabel(value, short = false) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value ?? '');

    return match ? `${match[3]}/${match[2]}/${short ? match[1].slice(2) : match[1]}` : '';
}

/**
 * Semaines ISO de la fenêtre [start, end[, tronquées à ses bornes : `span`
 * est le nombre de demi-journées affichées.
 */
export function windowWeeks(start, end) {
    const weeks = [];

    for (let index = start; index < end; ) {
        const next = Math.min(mondayOf(index) + HALF_DAYS_PER_WEEK, end);
        weeks.push({ index, number: isoWeekOf(index), span: next - index });
        index = next;
    }

    return weeks;
}

const fmtMonth = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', month: 'long', year: 'numeric' });
const fmtShortMonth = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', month: '2-digit', year: 'numeric' });

/**
 * Mois civils de la fenêtre [start, end[, tronqués à ses bornes : `span` est
 * le nombre de demi-journées affichées, `label` « Décembre 2026 » et
 * `shortLabel` « 12/2026 » (segment étroit).
 */
export function windowMonths(start, end) {
    const months = [];

    for (let index = start; index < end; ) {
        const date = dateOf(index);
        // Mois 13 : Date.UTC passe à janvier de l'année suivante.
        const next = Math.min(indexOf(date.getUTCFullYear(), date.getUTCMonth() + 2, 1), end);
        const label = fmtMonth.format(date);
        months.push({
            index,
            label: label.charAt(0).toUpperCase() + label.slice(1),
            shortLabel: fmtShortMonth.format(date),
            span: next - index,
        });
        index = next;
    }

    return months;
}

const isSingleDay = (start, end) => dayOf(start) === dayOf(end - 1);

/**
 * Période de la fenêtre [start, end[ : « du 1 janv. 2027 au 31 janv. 2027 »,
 * ou « lun. 4 janv. 2027 » pour un seul jour.
 */
export function windowLabel(start, end) {
    if (isSingleDay(start, end)) {
        return fmtDateWithWeekday.format(dateOf(start));
    }

    return `du ${dateLabel(start)} au ${dateLabel(end - 1)}`;
}

const fmtDayMonth = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', day: 'numeric', month: 'short' });

/**
 * Période de la fenêtre [start, end[ en texte court, pour la barre d'outils
 * (LD14) : « 1 janv. – 31 janv. 2027 ». L'année n'est écrite qu'une fois si
 * les deux bornes sont dans la même année, sinon aux deux bornes :
 * « 28 déc. 2026 – 3 janv. 2027 ». Un seul jour : comme windowLabel.
 */
export function shortWindowLabel(start, end) {
    if (isSingleDay(start, end)) {
        return windowLabel(start, end);
    }

    const first = dateOf(start);
    const last = dateOf(end - 1);

    if (first.getUTCFullYear() === last.getUTCFullYear()) {
        return `${fmtDayMonth.format(first)} – ${fmtDate.format(last)}`;
    }

    return `${fmtDate.format(first)} – ${fmtDate.format(last)}`;
}

/**
 * Date d'une demi-journée au format des champs date (« 2027-01-04 »), pour
 * les fenêtres d'opération (LD5, LD7).
 */
export function isoDateOf(index) {
    return dateOf(index).toISOString().slice(0, 10);
}

/**
 * Index de la demi-journée d'une date « AAAA-MM-JJ » et d'un créneau
 * (0 matin, 1 après-midi) ; null si la date est vide ou invalide.
 */
export function indexFromIsoDate(value, slot = 0) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value ?? '');

    if (!match) {
        return null;
    }

    const [year, month, day] = match.slice(1).map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));

    if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
        return null;
    }

    return indexOf(year, month, day, slot === 1 ? 1 : 0);
}
