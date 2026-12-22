/*
 * Bouton œil d'un champ mot de passe (composant x-form.field, attribut
 * « reveal »). Le bouton est masqué par l'attribut hidden tant que ce script
 * ne l'a pas branché : sans JavaScript, le champ reste un mot de passe
 * ordinaire. À l'envoi du formulaire, la saisie est masquée de nouveau, pour
 * que le navigateur la traite toujours comme un mot de passe.
 */
export function initPasswordReveal(root = document) {
    root.querySelectorAll('[data-password-reveal]').forEach((button) => {
        const input = root.querySelector(`#${CSS.escape(button.getAttribute('aria-controls'))}`);

        if (!input) {
            return;
        }

        const show = (visible) => {
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        };

        button.addEventListener('click', () => show(input.type === 'password'));
        input.form?.addEventListener('submit', () => show(false));
        button.hidden = false;
    });
}
