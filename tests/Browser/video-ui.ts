import { expect, type Page } from '@playwright/test';

export async function openNewMap(page: Page) {
    await page.getByRole('button', { name: 'Novo mapa', exact: true }).click();
    await expect(page.getByRole('dialog', { name: 'Novo mapa', exact: true })).toBeVisible();
}
export async function openUpload(page: Page) {
    await page.getByRole('button', { name: 'Enviar imagem', exact: true }).click();
}
export async function openImport(page: Page) {
    const dialog = page.getByRole('dialog', { name: 'Importar mapa .dd2vtt', exact: true });
    if (!await dialog.isVisible()) await page.getByRole('button', { name: 'Importar .dd2vtt', exact: true }).click();
    await dialog.getByRole('button', { name: 'Importar dd2vtt', exact: true }).click();
}
export async function toggleMapOptions(page: Page) {
    const options = page.locator('.map-tool-settings');
    const wasOpen = await options.getAttribute('open') !== null;
    await options.locator(':scope > summary').click();
    if (!wasOpen) {
        const scale = options.locator('details');
        if (await scale.count() && await scale.getAttribute('open') === null) await scale.locator('summary').click();
    }
}
export async function openMapInspector(page: Page) {
    const toggle = page.getByRole('button', { name: 'Propriedades e itens do mapa', exact: true });
    if (await toggle.getAttribute('aria-expanded') !== 'true') await toggle.click();
}
export async function chooseMapTool(page: Page, name: string) {
    const button = page.getByRole('button', { name, exact: true });
    if (!await button.isVisible()) await toggleMapOptions(page);
    await button.click();
    const options = page.locator('.map-tool-settings');
    if (await options.getAttribute('open') !== null) await options.locator(':scope > summary').click();
}
export async function ensureMapOptions(page: Page) {
    if (await page.locator('.map-tool-settings').getAttribute('open') === null) await toggleMapOptions(page);
}
