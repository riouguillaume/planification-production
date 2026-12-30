import { expect, test } from '@playwright/test';
import {
    completeOrder,
    createMachine,
    createOperation,
    createOrder,
    deleteMachine,
    deleteOrder,
    readWindow,
    updateOperation,
} from './support/api.js';

/*
 * Filtre « OF terminés » (E2 bis révisé, E-10) : une bascule entre les OF en
 * cours et les OF terminés, dans la liste, la frise et les ressources.
 */
let orders = [];
let machine = null;

test.afterEach(async ({ page }) => {
    for (const order of orders) {
        await deleteOrder(page, order);
    }

    if (machine) {
        await deleteMachine(page, machine);
    }

    orders = [];
    machine = null;
});

test('coché : OF terminés seuls, partout ; décoché : OF en cours seuls', async ({ page }, testInfo) => {
    await page.goto('/planning');
    const win = await readWindow(page);
    const type = win.operation_types.find((item) => item.name === 'Usinage' && !item.archived);
    machine = await createMachine(page, `E2E-FILTRE-${Date.now().toString(36)}`);
    const operations = [];

    for (const offset of [2, 8]) {
        const order = await createOrder(page);
        orders.push(order);
        const operation = await createOperation(page, order.id, type.id, win.window.start + offset);
        const { start } = operation;
        operations.push(await updateOperation(page, operation, start, start + 4, { machines: [machine.id] }));
    }

    orders[1] = await completeOrder(page, orders[1]);
    await page.reload();
    await page.getByRole('tab', { name: 'Machines', exact: true }).click();

    const filter = page.locator('.planning-toolbar__filter input');
    const row = (index) => page.locator(`[data-order-id="${orders[index].id}"]`);
    const bar = (index) => page.locator(`[data-operation-id="${operations[index].id}"]`);
    const resourceBar = (index) => page.locator(`[data-resource-operation-id="${operations[index].id}"]`);
    const expectOnly = async (shown, hidden) => {
        for (const locate of [row, bar, resourceBar]) {
            await expect(locate(shown)).toHaveCount(1);
            await expect(locate(hidden)).toHaveCount(0);
        }
    };

    await expect(filter).not.toBeChecked();
    await expectOnly(0, 1);

    await filter.check();
    await expectOnly(1, 0);
    // Aucun OF en cours ne reste, y compris ceux des autres tests.
    await expect(page.locator('.planning-row:not(.is-completed)')).toHaveCount(0);
    await page.screenshot({ path: testInfo.outputPath('of-termines.png') });

    await filter.uncheck();
    await expectOnly(0, 1);
    await expect(page.locator('.planning-row.is-completed')).toHaveCount(0);
});
