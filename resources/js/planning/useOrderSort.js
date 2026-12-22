/*
 * Tri personnel des lignes par numéro, depuis l'en-tête « OF » (D-20 ;
 * décision de l'utilisateur, 2026-12-22). Il ne change que l'affichage de
 * l'onglet : rien n'est enregistré, l'ordre manuel commun est conservé, et le
 * tri est oublié au rechargement (comme le filtre, C-37).
 *
 * `direction` est le sens montré par la flèche : celui du tri personnel ou,
 * sans tri, celui de l'ordre enregistré s'il suit déjà les numéros. Demander
 * un sens que l'ordre enregistré a déjà revient donc à cet ordre, où le
 * réordonnancement manuel est possible.
 */
import { computed, ref } from 'vue';
import { sortByNumber } from './ordering.js';

const sameOrder = (first, second) => first.every((order, index) => order.id === second[index].id);

/** @param {import('vue').ComputedRef<object[]>} orders  OF affichables, dans l'ordre enregistré */
export function useOrderSort(orders) {
    const sort = ref(null);

    const savedDirection = computed(
        () => ['asc', 'desc'].find((direction) => sameOrder(orders.value, sortByNumber(orders.value, direction))) ?? null,
    );
    const direction = computed(() => sort.value ?? savedDirection.value);
    const sortActive = computed(() => sort.value !== null);
    const sortedOrders = computed(() => (sort.value ? sortByNumber(orders.value, sort.value) : orders.value));

    /** Bascule croissant / décroissant ; renvoie le sens affiché. */
    function toggleSort() {
        const next = direction.value === 'asc' ? 'desc' : 'asc';
        sort.value = next === savedDirection.value ? null : next;

        return next;
    }

    function clearSort() {
        sort.value = null;
    }

    return { direction, sortActive, sortedOrders, toggleSort, clearSort };
}
