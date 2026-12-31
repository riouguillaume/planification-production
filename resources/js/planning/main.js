/*
 * Point d'entrée de la frise de planification (ADR 0003, 0009).
 * Monté sur <div id="planning-app" data-window-url="…" data-refresh-url="…"
 * data-orders-url="…" data-order-reset-url="…" data-operations-url="…"
 * data-hr-entries-url="…"
 * data-people-schedule-url="…" data-user-id="…" data-import-preview-url="…" data-import-url="…" (administrateurs) data-login-url="…">
 * posé par resources/views/planning/index.blade.php. Aucune donnée ni script
 * en ligne (CSP, ADR 0008) : tout passe par les attributs data-* et l'API.
 * Les styles sont dans resources/css/planning.css, importé par app.css.
 */
import { createApp } from 'vue';
import PlanningApp from './PlanningApp.vue';

const element = document.getElementById('planning-app');

if (element) {
    createApp(PlanningApp, {
        windowUrl: element.dataset.windowUrl,
        ordersUrl: element.dataset.ordersUrl,
        loginUrl: element.dataset.loginUrl,
        orderResetUrl: element.dataset.orderResetUrl ?? '',
        refreshUrl: element.dataset.refreshUrl ?? '',
        operationsUrl: element.dataset.operationsUrl ?? '',
        hrEntriesUrl: element.dataset.hrEntriesUrl ?? '',
        importPreviewUrl: element.dataset.importPreviewUrl ?? '',
        importUrl: element.dataset.importUrl ?? '',
        peopleScheduleUrl: element.dataset.peopleScheduleUrl ?? '',
        userId: element.dataset.userId ?? '',
    }).mount(element);
}
