/*
 * Tri personnel des lignes par numéro, depuis l'en-tête « OF » (D-20 ;
 * décisions de l'utilisateur, 2026-12-22). Il ne change que l'affichage :
 * l'ordre manuel commun est conservé et rien n'est envoyé au serveur. Le sens
 * choisi est mémorisé dans ce navigateur, par utilisateur (sortStorage.js) ;
 * il est réappliqué au chargement et vaut pour chaque actualisation.
 *
 * `direction` est le sens montré par la flèche : celui choisi ou, sans choix,
 * celui de l'ordre enregistré s'il suit déjà les numéros.
 *
 * `sortChosen` : un sens est mémorisé. `sortActive` : ce sens diffère de
 * l'ordre enregistré, le réordonnancement est donc impossible. Quand les deux
 * ordres coïncident, le choix est gardé (un collègue peut déplacer une ligne
 * ensuite) mais le réordonnancement reste possible ; il retire alors le tri
 * (useRowOrdering.js).
 */
import { computed, ref } from 'vue';
import { sortByNumber } from './ordering.js';
import { readSort, writeSort } from './sortStorage.js';

const sameOrder = (first, second) => first.every((order, index) => order.id === second[index].id);

/**
 * @param {import('vue').ComputedRef<object[]>} orders  OF affichables, dans l'ordre enregistré
 * @param {string} userId  identifiant de l'utilisateur ; vide : tri non mémorisé
 */
export function useOrderSort(orders, userId = '') {
    const sort = ref(readSort(userId));

    const savedDirection = computed(
        () => ['asc', 'desc'].find((direction) => sameOrder(orders.value, sortByNumber(orders.value, direction))) ?? null,
    );
    const direction = computed(() => sort.value ?? savedDirection.value);
    const sortChosen = computed(() => sort.value !== null);
    const sortedOrders = computed(() => (sort.value ? sortByNumber(orders.value, sort.value) : orders.value));
    const sortActive = computed(() => sortChosen.value && !sameOrder(orders.value, sortedOrders.value));

    function setSort(value) {
        sort.value = value;
        writeSort(userId, value);
    }

    /** Bascule croissant / décroissant ; renvoie le sens affiché. */
    function toggleSort() {
        setSort(direction.value === 'asc' ? 'desc' : 'asc');

        return sort.value;
    }

    function clearSort() {
        setSort(null);
    }

    return { direction, sortChosen, sortActive, sortedOrders, toggleSort, clearSort };
}
