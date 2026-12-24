import './bootstrap';
import { initCharCounters } from './char-counter';
import { initNavigation } from './navigation';
import { initPasswordReveal } from './password-reveal';
import { initSettingsLists } from './settings-list';
import { initTypeColor } from './type-color';

// Menu principal : sous-menus et repli sous 1024 px (navigation.js).
initNavigation();

// Œil des champs mot de passe ; recherche, tri et couleurs du paramétrage.
initPasswordReveal();
initSettingsLists();
initCharCounters();
initTypeColor();

/*
 * Confirmation avant une action destructive (DESIGN_SYSTEM.md, « Fenêtres de
 * confirmation »). Un formulaire portant data-confirm="message" n'est envoyé
 * qu'après accord de l'utilisateur : dans une fenêtre de l'application s'il
 * porte aussi data-confirm-title, sinon dans celle du navigateur. Simple
 * garde-fou d'interface : les droits et la confirmation du mot de passe
 * restent contrôlés par le serveur.
 */
let opening = false;

/** Charge les fenêtres et en ouvre une ; un second clic pendant ce temps est ignoré. */
async function withDialogs(open, fallback) {
    if (opening) {
        return;
    }

    opening = true;

    try {
        await open(await import('./dialogs'));
    } catch {
        // Fichier ou réseau indisponible : comportement sans fenêtre.
        fallback();
    } finally {
        opening = false;
    }
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
        return;
    }

    if (form.dataset.confirmTitle) {
        event.preventDefault();
        withDialogs(
            ({ confirmSubmit }) => confirmSubmit(form, event.submitter),
            () => window.confirm(form.dataset.confirm) && form.submit(),
        );
    } else if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

// Suppression d'un compte : sa page dans une fenêtre ; un clic avec une
// touche de modification (nouvel onglet) reste un lien ordinaire.
document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[data-removal-link]') : null;

    if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    withDialogs(
        ({ openRemoval }) => openRemoval(link),
        () => window.location.assign(link.href),
    );
});
