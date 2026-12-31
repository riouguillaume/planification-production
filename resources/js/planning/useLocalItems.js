/*
 * Liste de la fenêtre affichée modifiée par les gestes et les fenêtres
 * (opérations, entrées RH) : remplacement, ajout, retrait, et éléments en
 * cours d'enregistrement.
 *
 * Toute modification locale passe par markMutated() : une réponse de fenêtre
 * partie avant elle est périmée et n'est pas appliquée (PlanningApp, load()).
 */
import { computed, ref } from 'vue';

/**
 * @param {import('vue').Ref} data   fenêtre affichée
 * @param {'operations'|'hr_entries'} key
 * @param {() => void} markMutated
 */
export function useLocalItems(data, key, markMutated) {
    /** `change` : (liste actuelle) => nouvelle liste. */
    function update(change) {
        if (data.value) {
            markMutated();
            data.value[key] = change(data.value[key] ?? []);
        }
    }

    const add = (item) => update((items) => [...items, item]);
    const remove = (id) => update((items) => items.filter((item) => item.id !== id));
    const replace = (id, next) => update((items) => items.map((item) => (item.id === id ? next : item)));

    /*
     * Remplace l'élément `id`, ou l'ajoute s'il a disparu entre-temps
     * (fenêtre rechargée pendant l'enregistrement d'une création).
     */
    function upsert(id, next) {
        update((items) => {
            // Sans doublon si la fenêtre rechargée contient déjà l'élément enregistré.
            const rest = items.filter((item) => item.id === id || item.id !== next.id);

            return rest.some((item) => item.id === id)
                ? rest.map((item) => (item.id === id ? next : item))
                : [...rest, next];
        });
    }

    // Éléments en cours d'enregistrement (aucun geste sur eux entre-temps).
    const savingIds = ref(new Set());
    const saving = computed(() => savingIds.value.size > 0);

    function setSaving(id, value) {
        const next = new Set(savingIds.value);

        if (value) {
            next.add(id);
        } else {
            next.delete(id);
        }

        savingIds.value = next;
    }

    return { add, remove, replace, upsert, savingIds, saving, setSaving };
}
