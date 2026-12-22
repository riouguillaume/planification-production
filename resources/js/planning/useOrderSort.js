/*
 * Tri personnel des lignes par numéro, depuis l'en-tête « OF » (D-20 ;
 * décisions de l'utilisateur, 2026-12-22). Il ne change que l'affichage :
 * l'ordre manuel commun est conservé et rien n'est envoyé au serveur. Le sens
 * choisi est mémorisé dans ce navigateur, par utilisateur (userPreferences.js) ;
 * il est réappliqué au chargement et vaut pour chaque actualisation.
 *
 * `direction` est le sens montré par la flèche : celui choisi ou, sans choix,
 * celui de l'ordre enregistré s'il suit déjà les numéros.
 *
 * `chosenSort` : sens choisi, ou null. `sortActive` : ce sens diffère de
 * l'ordre enregistré, le réordonnancement est donc impossible. Quand les deux
 * ordres coïncident, le choix est gardé (un collègue peut déplacer une ligne
 * ensuite) mais le réordonnancement reste possible ; il retire alors le tri
 * (useRowOrdering.js).
 */
import { computed, ref } from 'vue';
import { sortByNumber } from './ordering.js';
import { readPreference, writePreference } from './userPreferences.js';

const PREFERENCE = 'order-sort';
const DIRECTIONS = ['asc', 'desc'];

const sameOrder = (first, second) => first.every((order, index) => order.id === second[index].id);

/**
 * @param {import('vue').ComputedRef<object[]>} orders  OF affichables, dans l'ordre enregistré
 * @param {string} userId  identifiant de l'utilisateur ; vide : tri non mémorisé
 */
export function useOrderSort(orders, userId = '') {
    const remembered = readPreference(PREFERENCE, userId);
    const sort = ref(DIRECTIONS.includes(remembered) ? remembered : null);

    const savedDirection = computed(
        () => DIRECTIONS.find((direction) => sameOrder(orders.value, sortByNumber(orders.value, direction))) ?? null,
    );
    const direction = computed(() => sort.value ?? savedDirection.value);
    const chosenSort = computed(() => sort.value);
    const sortedOrders = computed(() => (sort.value ? sortByNumber(orders.value, sort.value) : orders.value));
    const sortActive = computed(() => sort.value !== null && !sameOrder(orders.value, sortedOrders.value));

    function setSort(value) {
        sort.value = value;
        writePreference(PREFERENCE, userId, value);
    }

    /** Bascule croissant / décroissant ; renvoie le sens affiché. */
    function toggleSort() {
        setSort(direction.value === 'asc' ? 'desc' : 'asc');

        return sort.value;
    }

    function clearSort() {
        setSort(null);
    }

    /*
     * Retrait après un déplacement : la préférence n'est effacée que si elle
     * est encore celle de cet onglet, pas si un autre onglet l'a changée.
     */
    function releaseSort() {
        if (readPreference(PREFERENCE, userId) === sort.value) {
            clearSort();
        } else {
            sort.value = null;
        }
    }

    return { direction, chosenSort, sortActive, sortedOrders, toggleSort, clearSort, releaseSort };
}
