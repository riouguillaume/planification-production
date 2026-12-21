/*
 * Menu principal (DESIGN_SYSTEM.md, « Menu principal » ; spécification 002,
 * C-52 à C-54). Simple confort d'affichage : les droits d'accès restent
 * contrôlés par le serveur.
 *
 * - [data-nav-toggle] : bouton « Menu » qui déplie les entrées sous 1024 px ;
 * - [data-nav-disclosure] : déclencheur d'un sous-menu (Administration,
 *   compte), suivi de la liste qu'il contrôle (aria-controls).
 *
 * Le point de bascule (1024 px) n'est défini que dans resources/css/app.css :
 * ce script n'en dépend pas.
 *
 * L'état ouvert ou fermé est porté par aria-expanded ; la feuille de style
 * en déduit l'affichage. Un seul sous-menu ouvert à la fois ; fermeture par
 * Échap (focus rendu au déclencheur), clic à l'extérieur ou sortie du focus.
 */

const isOpen = (button) => button.getAttribute('aria-expanded') === 'true';

const setOpen = (button, open) => button.setAttribute('aria-expanded', open ? 'true' : 'false');

export function initNavigation(root = document) {
    const header = root.querySelector('[data-nav-root]');

    if (!header) {
        return;
    }

    // Active les styles « avec JavaScript » (sous-menus repliés, bouton Menu).
    document.documentElement.classList.add('js');

    const toggle = header.querySelector('[data-nav-toggle]');
    const disclosures = [...header.querySelectorAll('[data-nav-disclosure]')];

    const closeDisclosures = (except = null) => {
        disclosures.forEach((button) => {
            if (button !== except) {
                setOpen(button, false);
            }
        });
    };

    disclosures.forEach((button) => {
        const container = button.parentElement;

        button.addEventListener('click', () => {
            const open = !isOpen(button);

            closeDisclosures(button);
            setOpen(button, open);
        });

        // Le focus clavier quitte le sous-menu : il se referme.
        container.addEventListener('focusout', (event) => {
            if (event.relatedTarget && !container.contains(event.relatedTarget)) {
                setOpen(button, false);
            }
        });
    });

    toggle?.addEventListener('click', () => {
        const open = !isOpen(toggle);

        setOpen(toggle, open);

        if (!open) {
            closeDisclosures();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const openDisclosure = disclosures.find(isOpen);

        if (openDisclosure) {
            setOpen(openDisclosure, false);
            openDisclosure.focus();

            return;
        }

        // Bouton « Menu » masqué sur écran large : rien à refermer.
        if (toggle && isOpen(toggle) && toggle.offsetParent !== null) {
            setOpen(toggle, false);
            toggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        disclosures.forEach((button) => {
            if (isOpen(button) && !button.parentElement.contains(event.target)) {
                setOpen(button, false);
            }
        });

        if (toggle && isOpen(toggle) && !header.contains(event.target)) {
            setOpen(toggle, false);
        }
    });
}
