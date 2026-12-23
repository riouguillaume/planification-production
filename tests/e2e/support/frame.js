/*
 * La frise s'ouvre sur le jour courant : dans la vue « Mois », elle peut donc
 * être déjà défilée, selon la date. Les tests de géométrie partent du début.
 */
export async function scrollToStart(page) {
    await page.locator('.planning-row').first().waitFor();
    await page.locator('.planning-scroll').evaluate((element) => {
        element.scrollLeft = 0;
    });
}
