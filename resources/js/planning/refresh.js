/*
 * Actualisation automatique de la frise (sous-lot C.5 ; G9, LC5, LC9 ;
 * conception § 3.5 ; C-28, C-29, C-38). Sans Vue ni DOM, testé par Vitest
 * avec de faux minuteurs.
 *
 * Simple sondage par setTimeout (compatible mutualisé : ni WebSocket ni SSE).
 * Le minuteur n'est réarmé qu'après la fin de l'actualisation en cours :
 * deux actualisations ne se recouvrent jamais. Quand l'échéance tombe
 * pendant une saisie (fenêtre ouverte), un glisser ou une autre requête,
 * l'actualisation est différée (C-29, LC9) puis lancée par resume() dès que
 * la cause disparaît.
 */

/** Intervalle entre deux actualisations automatiques (G9 : 60 secondes). */
export const REFRESH_INTERVAL = 60_000;

/**
 * @param {object} options
 * @param {() => Promise<unknown>|unknown} options.refresh  actualisation ; un échec
 *        est à traiter par l'appelant (le minuteur est réarmé dans tous les cas, C-38)
 * @param {() => boolean} [options.shouldDefer]  vrai tant que l'actualisation doit attendre
 * @param {number} [options.interval]
 */
export function createRefreshScheduler({ refresh, shouldDefer = () => false, interval = REFRESH_INTERVAL }) {
    let handle = null;
    let pending = false;
    let running = false;
    let stopped = true;

    function clear() {
        if (handle !== null) {
            clearTimeout(handle);
            handle = null;
        }
    }

    function arm() {
        clear();

        if (!stopped) {
            handle = setTimeout(tick, interval);
        }
    }

    async function run() {
        pending = false;
        running = true;

        try {
            await refresh();
        } catch {
            // L'appelant affiche l'échec ; nouvelle tentative au cycle suivant (C-38).
        } finally {
            running = false;
            arm();
        }
    }

    function tick() {
        handle = null;

        if (stopped || running) {
            return;
        }

        if (shouldDefer()) {
            pending = true;

            return;
        }

        run();
    }

    return {
        /** Démarre le cycle : première actualisation dans `interval`. */
        start() {
            stopped = false;
            pending = false;
            arm();
        },

        /** Arrête le cycle (démontage du composant). */
        stop() {
            stopped = true;
            pending = false;
            clear();
        },

        /**
         * Données fraîches reçues par un autre chemin (action de l'utilisateur) :
         * l'échéance repart de zéro et une actualisation différée est abandonnée.
         */
        restart() {
            pending = false;

            if (!running) {
                arm();
            }
        },

        /** Cause du report disparue : lance l'actualisation différée, s'il y en a une. */
        resume() {
            if (pending && !stopped && !running && !shouldDefer()) {
                run();
            }
        },

        isPending: () => pending,
    };
}

/**
 * Heure d'une actualisation, à l'heure de Paris (« 10:15 »), à partir de
 * generated_at renvoyé par le serveur (§ 3.2) ; heure du poste à défaut.
 */
export function refreshTimeLabel(generatedAt, now = new Date()) {
    const parsed = generatedAt ? new Date(generatedAt) : null;
    const date = parsed && !Number.isNaN(parsed.getTime()) ? parsed : now;

    return new Intl.DateTimeFormat('fr-FR', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Europe/Paris',
    }).format(date);
}
