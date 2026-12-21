/*
 * Messages de la frise (LD14, D-16 ; découpage de PlanningApp, conception
 * des lots D et E, § 4.3).
 *
 * - `announcement` : texte de la région aria-live (role="status") de la
 *   frise, lue par les lecteurs d'écran ;
 * - `notice` : résultat d'une action, affiché en notification en haut à
 *   droite (PlanningToast) : { id, type: 'success' | 'error', text, action }
 *   (id : nouveau à chaque message, pour relancer le délai d'effacement).
 *   Un succès est annoncé par la région aria-live et s'efface seul
 *   (TOAST_DURATION) ; une erreur porte role="alert" et reste affichée
 *   jusqu'à sa fermeture.
 */
import { nextTick, ref } from 'vue';

/** Durée d'affichage d'une confirmation (LD14, choix par défaut : 5 s). */
export const TOAST_DURATION = 5_000;

export function useNotifications() {
    const announcement = ref('');
    const notice = ref(null);
    let sequence = 0;

    function announce(text) {
        // Remise à vide d'abord : deux annonces identiques successives sont lues.
        announcement.value = '';
        nextTick(() => {
            announcement.value = text;
        });
    }

    function success(text, action = null) {
        notice.value = { id: ++sequence, type: 'success', text, action };
        announcement.value = text;
    }

    function failure(text) {
        notice.value = { id: ++sequence, type: 'error', text, action: null };
    }

    function clearNotice() {
        notice.value = null;
    }

    return { announcement, notice, announce, success, failure, clearNotice };
}
