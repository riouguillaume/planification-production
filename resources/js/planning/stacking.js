/*
 * Empilement des opérations d'une ligne d'OF (spécification 002, C-9, C-10).
 *
 * - Seules les opérations qui chevauchent la fenêtre [windowStart, windowEnd[
 *   sont retenues ; leurs bornes sont tronquées à la fenêtre et l'empilement
 *   est calculé sur ces bornes tronquées (QC9).
 * - Tri : début le plus tôt, puis la plus longue d'abord, puis l'identifiant
 *   (ordre stable d'un affichage à l'autre).
 * - Chaque opération prend la première piste libre en partant du haut ; une
 *   piste est libre si sa dernière opération se termine au plus tard au
 *   début de celle-ci (fin exclusive : pas d'empilement bout à bout).
 *
 * Module pur, sans Vue ni DOM (testé par Vitest, condition 1 de l'ADR 0009).
 */

/**
 * @param {Array<{id:number,start:number,end:number}>} operations
 * @returns {{ bars: Array<{operation:object,start:number,end:number,track:number,continuesBefore:boolean,continuesAfter:boolean}>, trackCount: number }}
 */
export function stackRow(operations, windowStart, windowEnd) {
    const bars = operations
        .filter((operation) => operation.start < windowEnd && operation.end > windowStart)
        .map((operation) => ({
            operation,
            start: Math.max(operation.start, windowStart),
            end: Math.min(operation.end, windowEnd),
            continuesBefore: operation.start < windowStart,
            continuesAfter: operation.end > windowEnd,
            track: 0,
        }))
        .sort((a, b) => a.start - b.start || b.end - a.end || a.operation.id - b.operation.id);

    const trackEnds = [];

    for (const bar of bars) {
        let track = trackEnds.findIndex((end) => end <= bar.start);

        if (track === -1) {
            track = trackEnds.length;
        }

        trackEnds[track] = bar.end;
        bar.track = track;
    }

    return { bars, trackCount: Math.max(1, trackEnds.length) };
}

/** Regroupe les opérations par OF : Map(manufacturing_order_id → opérations). */
export function groupByOrder(operations) {
    const groups = new Map();

    for (const operation of operations) {
        const list = groups.get(operation.manufacturing_order_id);

        if (list) {
            list.push(operation);
        } else {
            groups.set(operation.manufacturing_order_id, [operation]);
        }
    }

    return groups;
}
