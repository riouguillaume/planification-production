import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createRefreshScheduler, REFRESH_INTERVAL, refreshTimeLabel } from '../../resources/js/planning/refresh.js';

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((done, fail) => {
        resolve = done;
        reject = fail;
    });

    return { promise, resolve, reject };
}

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
});

describe('createRefreshScheduler (§ 3.5, C-28)', () => {
    it('intervalle de 60 secondes', () => {
        expect(REFRESH_INTERVAL).toBe(60_000);
    });

    it('cadence : une actualisation toutes les 60 s, rien avant le démarrage', async () => {
        const refresh = vi.fn().mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh });

        await vi.advanceTimersByTimeAsync(120_000);
        expect(refresh).not.toHaveBeenCalled();

        scheduler.start();
        await vi.advanceTimersByTimeAsync(59_999);
        expect(refresh).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(1);
        expect(refresh).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(60_000);
        expect(refresh).toHaveBeenCalledTimes(2);
        scheduler.stop();
    });

    it('réarmé après la réponse : pas de recouvrement de requêtes', async () => {
        const pending = deferred();
        const refresh = vi.fn().mockReturnValueOnce(pending.promise).mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh });
        scheduler.start();

        await vi.advanceTimersByTimeAsync(60_000);
        expect(refresh).toHaveBeenCalledTimes(1);
        // Réponse lente : aucune autre requête tant qu'elle n'est pas arrivée.
        await vi.advanceTimersByTimeAsync(180_000);
        expect(refresh).toHaveBeenCalledTimes(1);

        pending.resolve();
        await vi.advanceTimersByTimeAsync(59_999);
        expect(refresh).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(1);
        expect(refresh).toHaveBeenCalledTimes(2);
        scheduler.stop();
    });

    it('échec : nouvelle tentative au cycle suivant (C-38)', async () => {
        const refresh = vi.fn().mockRejectedValueOnce(new Error('réseau')).mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh });
        scheduler.start();

        await vi.advanceTimersByTimeAsync(60_000);
        expect(refresh).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(60_000);
        expect(refresh).toHaveBeenCalledTimes(2);
        scheduler.stop();
    });

    it('report tant que shouldDefer est vrai, puis lancement par resume (C-29)', async () => {
        let defer = true;
        const refresh = vi.fn().mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh, shouldDefer: () => defer });
        scheduler.start();

        await vi.advanceTimersByTimeAsync(300_000);
        expect(refresh).not.toHaveBeenCalled();
        expect(scheduler.isPending()).toBe(true);

        // resume sans que la cause ait disparu : rien.
        scheduler.resume();
        expect(refresh).not.toHaveBeenCalled();

        defer = false;
        scheduler.resume();
        expect(refresh).toHaveBeenCalledTimes(1);
        expect(scheduler.isPending()).toBe(false);

        // Cycle normal ensuite, 60 s après la réponse.
        await vi.advanceTimersByTimeAsync(60_000);
        expect(refresh).toHaveBeenCalledTimes(2);
        scheduler.stop();
    });

    it('resume sans actualisation différée : rien', async () => {
        const refresh = vi.fn().mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh });
        scheduler.start();
        scheduler.resume();
        await vi.advanceTimersByTimeAsync(0);
        expect(refresh).not.toHaveBeenCalled();
        scheduler.stop();
    });

    it('restart : échéance repoussée et report abandonné (données fraîches reçues autrement)', async () => {
        let defer = false;
        const refresh = vi.fn().mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh, shouldDefer: () => defer });
        scheduler.start();

        await vi.advanceTimersByTimeAsync(50_000);
        scheduler.restart();
        await vi.advanceTimersByTimeAsync(50_000);
        expect(refresh).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(10_000);
        expect(refresh).toHaveBeenCalledTimes(1);

        defer = true;
        await vi.advanceTimersByTimeAsync(60_000);
        expect(scheduler.isPending()).toBe(true);
        scheduler.restart();
        expect(scheduler.isPending()).toBe(false);
        defer = false;
        scheduler.resume();
        expect(refresh).toHaveBeenCalledTimes(1);
        scheduler.stop();
    });

    it('stop : plus aucune actualisation', async () => {
        const refresh = vi.fn().mockResolvedValue(undefined);
        const scheduler = createRefreshScheduler({ refresh });
        scheduler.start();
        scheduler.stop();
        await vi.advanceTimersByTimeAsync(600_000);
        scheduler.resume();
        expect(refresh).not.toHaveBeenCalled();
    });
});

describe('refreshTimeLabel', () => {
    it('heure de Paris tirée de generated_at', () => {
        expect(refreshTimeLabel('2027-01-07T09:15:00+01:00')).toBe('09:15');
        expect(refreshTimeLabel('2027-07-07T08:05:00Z')).toBe('10:05');
    });

    it('heure du poste à défaut', () => {
        const now = new Date('2027-01-07T13:40:00+01:00');
        expect(refreshTimeLabel(null, now)).toBe('13:40');
        expect(refreshTimeLabel('n’importe quoi', now)).toBe('13:40');
    });
});
