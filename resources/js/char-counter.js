/*
 * Nombre de caractères saisis dans un champ (composant x-form.field, option
 * « compteur »). Repère visuel : la limite est écrite dans l'aide du champ et
 * appliquée par « maxlength », puis par le serveur.
 */
export function initCharCounters(root = document) {
    root.querySelectorAll('[data-char-counter]').forEach((counter) => {
        const input = counter.parentElement.querySelector('input[maxlength]');

        if (!input) {
            return;
        }

        const refresh = () => {
            counter.textContent = `${input.value.length}/${input.maxLength}`;
            counter.classList.toggle('est-plein', input.value.length >= input.maxLength);
        };

        input.addEventListener('input', refresh);
        counter.hidden = false;
        refresh();
    });
}
