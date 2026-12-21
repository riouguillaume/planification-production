// Actualisation périodique simulée (G9 : toutes les 60 s).
// Avant chaque rechargement, un « autre utilisateur » décale une opération.
// Si un glisser est en cours, le rechargement est différé jusqu'au relâchement.
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { charger, simulerAutreUtilisateur } from './serveur.js';

export const PERIODE_ACTUALISATION_MS = 60_000;

export function useActualisation({ appliquer, estOccupe }) {
    const derniereActualisation = ref(new Date());
    const message = ref('');
    let enAttente = false;
    let minuterie = null;

    function executer() {
        appliquer(charger());
        derniereActualisation.value = new Date();
        enAttente = false;
    }

    function tic() {
        const id = simulerAutreUtilisateur();
        if (estOccupe()) {
            enAttente = true;
            message.value = `Glisser en cours : actualisation différée (opération ${id} modifiée par un autre utilisateur).`;
            return;
        }
        message.value = `Opération ${id} modifiée par un autre utilisateur.`;
        executer();
    }

    // À appeler à la fin d'un glisser : applique une actualisation différée.
    function relacher() {
        if (enAttente) {
            message.value += ' Actualisation appliquée après le glisser.';
            executer();
        }
    }

    onMounted(() => {
        minuterie = setInterval(tic, PERIODE_ACTUALISATION_MS);
    });
    onBeforeUnmount(() => clearInterval(minuterie));

    return { derniereActualisation, message, actualiserMaintenant: tic, relacher };
}
