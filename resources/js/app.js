import './bootstrap';
import { initNavigation } from './navigation';
import { initPasswordReveal } from './password-reveal';
import { initSettingsLists } from './settings-list';

// Menu principal : sous-menus et repli sous 1024 px (navigation.js).
initNavigation();

// Œil des champs mot de passe ; recherche et tri des listes du paramétrage.
initPasswordReveal();
initSettingsLists();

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
