import { expect as playwrightExpect, test, type Locator, type Page } from '@playwright/test';

const expect = playwrightExpect.configure({ timeout: 20_000 });
const password = 'Ciclo5Biblioteca2026!';
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, name: string) => scope.getByLabel(name, { exact: true });

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function addReference(page: Page, kind: 'map' | 'character', source: string, label: string, folder: string) {
    await button(page, 'Organizar mapa ou ficha').click();
    const dialog = page.getByRole('dialog', { name: 'Organizar mapa ou ficha' });
    await dialog.getByRole('combobox', { name: 'Tipo de recurso', exact: true }).selectOption(kind);
    await dialog.getByRole('combobox', { name: 'Recurso original', exact: true }).selectOption({ label: source });
    await field(dialog, 'Nome do vínculo (opcional)').fill(label);
    await dialog.getByRole('combobox', { name: 'Pasta do vínculo', exact: true }).selectOption({ label: folder });
    await button(dialog, 'Salvar vínculo').click();
    await expect(dialog).not.toBeVisible();
}

test('Ciclo 5 etapa 18 organiza mapa e ficha, respeita a audiência e reabre os vínculos após recarga', async ({ browser, browserName, page: master }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 5 em Chromium');
    test.setTimeout(180_000);
    const suffix = Date.now();
    const room = `Arquivo da costa ${suffix}`;
    const folder = 'Expedição da costa';
    const map = 'Mapa da enseada';
    const sheet = 'Exploradora da costa';
    const mapLabel = 'Costa norte';
    const sheetLabel = 'Guia da expedição';
    const notes = 'A passagem secreta fica no farol.';
    const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    const referenceSection = (page: Page) => page.getByRole('region', { name: 'Mapas e fichas vinculados' });
    const mapLink = (page: Page) => referenceSection(page).getByRole('link', { name: mapLabel, exact: true });
    const preview = (page: Page) => page.getByRole('dialog', { name: `Ficha de ${sheet}` });

    try {
        await master.goto('/register');
        await register(master, `biblioteca-mestre-${suffix}@freecast.test`, 'Mestre da Biblioteca');
        await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible();
        await master.goto('/mesas/nova');
        await field(master, 'Nome da mesa').fill(room);
        await master.getByRole('radio', { name: 'Com senha' }).check();
        await field(master, 'Senha da mesa').fill(password);
        await button(master, 'Criar mesa').click();
        await expect(button(master, 'Novo personagem')).toBeVisible();
        const roomPath = new URL(master.url()).pathname;
        const libraryPath = `${roomPath}/mapas`;
        await master.getByRole('link', { name: 'Convidar jogadores' }).click();

        for (const [page, email, name] of [[player, 'dona', 'Dona da Ficha'], [observer, 'visitante', 'Visitante da Biblioteca']] as const) {
            const [response] = await Promise.all([
                master.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith('/convites')),
                button(master, 'Criar convite').click(),
            ]);
            expect(response.ok()).toBe(true);
            const { id } = await response.json();
            await page.goto(await field(master, `Link do convite ${id}`).inputValue());
            await page.getByRole('link', { name: 'Criar conta' }).click();
            await register(page, `biblioteca-${email}-${suffix}@freecast.test`, name);
            await expect(page.getByRole('heading', { name: `Convite para ${room}` })).toBeVisible();
            await button(page, 'Aceitar convite').click();
            await expect(page.getByRole('link', { name: `Mesa: ${room}` })).toBeVisible();
        }

        await master.goto(roomPath);
        await button(master, 'Novo personagem').click();
        await field(master, 'Nome do personagem').fill(sheet);
        await field(master, 'PV máximo').fill('18');
        await field(master, 'PV atual').fill('11');
        await field(master, 'Anotações privadas').fill(notes);
        await master.getByRole('combobox', { name: 'Jogador responsável', exact: true }).selectOption({ label: 'Dona da Ficha' });
        await button(master, 'Salvar personagem').click();
        await expect(button(master, sheet)).toBeVisible();

        await master.goto(libraryPath);
        await button(master, 'Novo mapa').click();
        await field(master, 'Nome do mapa').fill(map);
        await button(master, 'Criar mapa').click();
        await expect(master).toHaveURL(new RegExp(`${libraryPath}/\\d+$`));
        await master.goto(libraryPath);
        await master.getByText('Organizar pastas', { exact: true }).click();
        await field(master, 'Nome da pasta').fill(folder);
        await button(master, 'Criar pasta').click();
        await button(master, folder).click();
        await addReference(master, 'map', map, mapLabel, folder);
        await addReference(master, 'character', sheet, sheetLabel, folder);

        await master.reload();
        await button(master, folder).click();
        await expect(mapLink(master)).toBeVisible();
        await button(referenceSection(master), sheetLabel).click();
        await expect(preview(master)).toContainText(notes);
        const path = info.outputPath('ciclo5-ficha-vinculada.png');
        await preview(master).screenshot({ path });
        await info.attach('Ficha aberta pela pasta da biblioteca', { path, contentType: 'image/png' });
        await button(preview(master), `Fechar Ficha de ${sheet}`).click();
        await mapLink(master).click();
        await expect(master).toHaveURL(new RegExp(`${libraryPath}/\\d+$`));
        await expect(master).toHaveTitle(new RegExp(map));

        for (const page of [player, observer]) {
            await page.goto(libraryPath);
            await button(page, folder).click();
            await expect(mapLink(page)).toBeVisible();
        }
        await button(referenceSection(player), sheetLabel).click();
        await expect(preview(player)).toContainText(notes);
        await expect(button(referenceSection(observer), sheetLabel)).toHaveCount(0);
    } finally {
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
