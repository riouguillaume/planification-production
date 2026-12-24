/*
 * Fenêtres de confirmation des pages Blade : les composants de la frise
 * (ConfirmDialog, ModalDialog), montés à la demande. Chargé seulement à la
 * première ouverture (app.js), Vue n'étant pas utile au reste de ces pages.
 *
 * Simple habillage : les formulaires envoyés sont ceux de la page, avec leur
 * jeton CSRF, vers les mêmes routes ; droits, mot de passe et limites
 * d'essais restent contrôlés par le serveur.
 */
import { createApp, h, ref } from 'vue';
import ConfirmDialog from './planning/ConfirmDialog.vue';
import ModalDialog from './planning/ModalDialog.vue';
import { initPasswordReveal } from './password-reveal';

/** Monte une fenêtre ; le focus revient à `opener` à la fermeture. */
function openDialog(opener, render) {
    const host = document.body.appendChild(document.createElement('div'));
    let app = null;

    const close = () => {
        if (app === null) {
            return;
        }

        window.removeEventListener('pagehide', close);
        app.unmount();
        app = null;
        host.remove();
        opener?.focus();
    };

    app = createApp({ render: () => render(close) });
    app.mount(host);
    // Retour arrière du navigateur : la page ne revient pas fenêtre ouverte.
    window.addEventListener('pagehide', close);
}

/** Confirmation d'un formulaire portant data-confirm et data-confirm-title. */
export function confirmSubmit(form, opener) {
    const { confirm, confirmTitle, confirmLabel, confirmDanger } = form.dataset;
    const busy = ref(false);
    // Même icône que la ligne de l'action.
    const icon = form.closest('[data-action-row]')?.querySelector('svg')?.cloneNode(true);

    openDialog(opener, (close) =>
        h(
            ConfirmDialog,
            {
                class: ['fenetre-action', { 'fenetre-action--danger': confirmDanger !== undefined }],
                title: confirmTitle,
                confirmLabel: confirmLabel ?? 'Confirmer',
                destructive: confirmDanger !== undefined,
                busy: busy.value,
                onClose: close,
                onConfirm: () => {
                    busy.value = true;
                    // submit() n'émet pas d'événement : pas de seconde confirmation.
                    form.submit();
                },
            },
            () =>
                h('div', { class: 'fenetre-action__message' }, [
                    icon &&
                        h('span', {
                            class: 'fenetre-action__icone',
                            onVnodeMounted: ({ el }) => el.append(icon),
                        }),
                    h('p', confirm),
                ]),
        ),
    );
}

/**
 * Suppression d'un compte (ADR 0015) : le formulaire de la page de
 * suppression, tel que le serveur l'a rendu, montré dans une fenêtre. S'il
 * n'est pas dans la réponse (session expirée, compte supprimé entre-temps,
 * refus), la page elle-même est ouverte.
 */
export async function openRemoval(link) {
    // Au-delà du délai, l'appelant ouvre la page (app.js).
    const response = await fetch(link.href, {
        signal: AbortSignal.timeout(5000),
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const content = page.querySelector('[data-removal]');

    if (!response.ok || !content) {
        window.location.assign(link.href);

        return;
    }

    document.adoptNode(content);
    content.querySelector('input[name="email"]').setAttribute('autofocus', '');
    initPasswordReveal(content);

    openDialog(link, (close) =>
        h(ModalDialog, { class: 'fenetre-action fenetre-action--danger', title: page.querySelector('h1').textContent, onClose: close }, () =>
            h('div', {
                onVnodeMounted: ({ el }) => {
                    el.append(content);
                    content.querySelector('[data-removal-cancel]').addEventListener('click', (event) => {
                        event.preventDefault();
                        close();
                    });
                },
            }),
        ),
    );
}
