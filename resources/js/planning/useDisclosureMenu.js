/*
 * Menu déroulant à bouton (motif « disclosure » : aria-expanded,
 * aria-controls, liste de boutons), partagé par le menu « ⋯ » d'une ligne
 * d'OF et le menu « ⋮ » de la barre d'outils (LD14).
 *
 * - ouverture : focus sur le premier élément ;
 * - Échap : fermeture, focus rendu au bouton ;
 * - flèches haut et bas, Début, Fin : déplacement entre les éléments ;
 * - clic à l'extérieur ou Tab qui sort du menu : fermeture.
 *
 * Le composant pose les références `wrapper` (conteneur du bouton et du
 * menu), `toggle` (bouton) et `menu` (liste), et branche `onToggle`,
 * `onMenuKeydown` et `onFocusOut`.
 */
import { nextTick, onBeforeUnmount, ref, useId } from 'vue';

export function useDisclosureMenu() {
    const menuId = useId();
    const open = ref(false);
    const wrapper = ref(null);
    const toggle = ref(null);
    const menu = ref(null);

    function items() {
        return menu.value ? [...menu.value.querySelectorAll('button')] : [];
    }

    function onDocumentPointerDown(event) {
        if (wrapper.value && !wrapper.value.contains(event.target)) {
            closeMenu(false);
        }
    }

    async function openMenu() {
        open.value = true;
        document.addEventListener('pointerdown', onDocumentPointerDown);
        await nextTick();
        items()[0]?.focus();
    }

    function closeMenu(returnFocus) {
        if (!open.value) {
            return;
        }

        open.value = false;
        document.removeEventListener('pointerdown', onDocumentPointerDown);

        if (returnFocus) {
            toggle.value?.focus();
        }
    }

    function onToggle() {
        if (open.value) {
            closeMenu(true);
        } else {
            openMenu();
        }
    }

    function onMenuKeydown(event) {
        const list = items();
        const index = list.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            event.preventDefault();
            closeMenu(true);
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            list[(index + 1) % list.length]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            list[(index - 1 + list.length) % list.length]?.focus();
        } else if (event.key === 'Home') {
            event.preventDefault();
            list[0]?.focus();
        } else if (event.key === 'End') {
            event.preventDefault();
            list[list.length - 1]?.focus();
        }
    }

    // Tab qui sort du menu : il se ferme. relatedTarget est nul lors d'un clic
    // sur un bouton dans certains navigateurs : le clic extérieur est traité par
    // pointerdown.
    function onFocusOut(event) {
        if (event.relatedTarget && wrapper.value && !wrapper.value.contains(event.relatedTarget)) {
            closeMenu(false);
        }
    }

    onBeforeUnmount(() => {
        document.removeEventListener('pointerdown', onDocumentPointerDown);
    });

    return { menuId, open, wrapper, toggle, menu, closeMenu, onToggle, onMenuKeydown, onFocusOut };
}
