import './bootstrap';

/*
 * Confirmation avant une action destructive (DESIGN_SYSTEM.md, « Bouton
 * destructif »). Un formulaire portant data-confirm="message" n'est envoyé
 * qu'après accord de l'utilisateur. Simple garde-fou d'interface : les droits
 * et la confirmation du mot de passe restent contrôlés par le serveur.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
        return;
    }

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});
