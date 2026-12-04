import { expect as playwrightExpect, test, type Page } from '@playwright/test';
import { readFile } from 'node:fs/promises';
import { openMapInspector, openNewMap, openUpload } from './video-ui';

const expect = playwrightExpect.configure({ timeout: 20_000 });

async function signIn(page: Page, email: string) {
    await page.route('https://fonts.bunny.net/**', route => route.abort());
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('Mesa2026!');
    const [response] = await Promise.all([
        page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname === '/login'),
        page.getByRole('button', { name: 'Entrar', exact: true }).click(),
    ]);
    expect(response.status()).toBe(302);
    await expect(page.getByRole('heading', { name: 'Início', exact: true })).toBeVisible();
}

test('proprietário baixa ZIP e outro usuário recupera uma mesa privada', async ({ browser, page: owner, baseURL }, info) => {
    test.setTimeout(300_000);
    const viewport = { width: 1440, height: 900 };
    await owner.setViewportSize(viewport);
    const destinationContext = await browser.newContext({ baseURL, viewport });
    const destination = await destinationContext.newPage();
    owner.setDefaultTimeout(20_000);
    destination.setDefaultTimeout(20_000);
    const sourceTitle = `Campanha portátil ${Date.now()}`;
    const restoredTitle = `${sourceTitle} restaurada`;
    const imageName = 'Marcador da expedição';
    const adventurer = 'Cartógrafa da expedição';
    const folder = 'Documentos da expedição';
    const handout = 'Trajeto reservado';
    const handoutBody = 'Volte ao refúgio quando nevar.';
    const macro = 'SinalDoRefugio';
    const navigation = { waitUntil: 'domcontentloaded' } as const;
    try {
        await signIn(owner, 'mestre@freecast.test');
        await signIn(destination, 'jogador@freecast.test');
        await owner.goto('/mesas/nova', { waitUntil: 'domcontentloaded' });
        await owner.getByLabel('Nome da mesa').fill(sourceTitle);
        await owner.getByLabel('Sistema').fill('Sistema próprio');
        await owner.getByRole('button', { name: 'Criar mesa', exact: true }).last().click();
        await expect(owner.getByRole('button', { name: 'Novo personagem', exact: true })).toBeVisible();
        const sourceRoom = new URL(owner.url()).pathname;
        await destination.goto('/mesas', navigation);
        await destination.locator('.room-card').filter({ hasText: sourceTitle }).getByRole('button', { name: 'Entrar na mesa' }).click();
        await expect(destination).toHaveURL(url => url.pathname === sourceRoom);
        const participant = await destination.getByRole('link', { name: /^Perfil de / }).getAttribute('aria-label');
        const participantName = participant?.replace(/^Perfil de /, '') ?? '';
        expect(participantName).toBeTruthy();
        await owner.reload(navigation);

        await owner.getByRole('button', { name: 'Novo personagem', exact: true }).click();
        await owner.getByLabel('Nome do personagem').fill('Guia da expedição');
        await owner.getByLabel('NPC controlado pelo mestre').check();
        await owner.getByLabel('PV máximo').fill('18');
        await owner.getByLabel('PV atual').fill('11');
        await owner.getByRole('button', { name: 'Salvar personagem', exact: true }).click();
        await expect(owner.getByRole('button', { name: 'Guia da expedição', exact: true })).toBeVisible();
        await owner.getByRole('button', { name: 'Novo personagem', exact: true }).click();
        await owner.getByLabel('Nome do personagem').fill(adventurer);
        await owner.getByLabel('Jogador responsável').selectOption({ label: participantName });
        await owner.getByRole('button', { name: 'Salvar personagem', exact: true }).click();
        await expect(owner.getByRole('button', { name: adventurer, exact: true })).toBeVisible();

        await owner.getByLabel('Nome da nova macro').fill(macro);
        await owner.getByLabel('Formato da nova macro').selectOption('text');
        await owner.getByLabel('Ações da nova macro').fill('/r 1d20');
        await owner.getByLabel('Escopo da nova macro').selectOption('shared_room');
        await owner.getByRole('button', { name: 'Criar macro', exact: true }).click();
        await expect(owner.getByRole('button', { name: `Executar macro ${macro}`, exact: true })).toBeVisible();

        await owner.goto(`${sourceRoom}/mapas`, navigation);
        await owner.getByText('Organizar pastas', { exact: true }).click();
        await owner.getByLabel('Nome da pasta').fill(folder);
        await owner.getByRole('button', { name: 'Criar pasta', exact: true }).click();
        await expect(owner.getByRole('complementary', { name: 'Pastas da biblioteca' })
            .getByRole('button', { name: folder })).toBeVisible();
        await owner.getByRole('button', { name: 'Novo documento', exact: true }).click();
        const documentEditor = owner.getByRole('dialog', { name: 'Novo documento' });
        await documentEditor.getByLabel('Título do documento').fill(handout);
        await documentEditor.getByLabel('Conteúdo do documento').fill(handoutBody);
        await documentEditor.getByRole('combobox', { name: /Pasta do documento/ }).selectOption({ label: folder });
        await documentEditor.getByLabel('Somente mestre').check();
        await documentEditor.getByRole('button', { name: 'Salvar documento', exact: true }).click();
        await expect(owner.getByRole('dialog').getByText(handoutBody, { exact: true })).toBeVisible();
        await owner.getByRole('button', { name: 'Compartilhar handout', exact: true }).click();
        await owner.getByLabel(participantName, { exact: true }).check();
        const [shared] = await Promise.all([
            owner.waitForResponse(response => response.request().method() === 'PUT'
                && new URL(response.url()).pathname.endsWith('/compartilhamento')),
            owner.getByRole('button', { name: 'Salvar compartilhamento', exact: true }).click(),
        ]);
        expect(shared.ok()).toBe(true);
        await destination.goto(`${sourceRoom}/mapas`, navigation);
        await destination.getByRole('button', { name: handout, exact: true }).click();
        await expect(destination.getByRole('dialog').getByText(handoutBody, { exact: true })).toBeVisible();
        await owner.getByRole('button', { name: `Fechar ${handout}`, exact: true }).click();
        await openUpload(owner);
        await owner.getByLabel('Nome do recurso').fill(imageName);
        await owner.getByLabel('Tipo de recurso').selectOption('token');
        const fixture = JSON.parse(await readFile('tests/Fixtures/dd2vtt/minimo.dd2vtt', 'utf8'));
        await owner.locator('input[type=file]').setInputFiles({
            name: 'marcador.png', mimeType: 'image/png', buffer: Buffer.from(fixture.image, 'base64'),
        });
        await owner.getByRole('button', { name: 'Enviar', exact: true }).click();
        await expect(owner.locator('.asset-library-card').getByText(imageName)).toBeVisible();
        await openNewMap(owner);
        await owner.getByLabel('Nome do mapa').fill('Passagem da montanha');
        await owner.getByRole('button', { name: 'Criar mapa', exact: true }).click();
        await openMapInspector(owner);
        await owner.getByRole('button', { name: `Adicionar token ${imageName} ao mapa` }).click();
        await owner.locator('.map-object-list button').filter({ hasText: imageName }).click();
        await owner.locator('.character-list article').filter({ hasText: adventurer })
            .getByRole('button', { name: 'Vincular token', exact: true }).click();
        await expect(owner.locator('.character-list article').filter({ hasText: adventurer })
            .getByRole('button', { name: 'Desvincular token', exact: true })).toBeVisible();

        await owner.goto(`${sourceRoom}/configuracoes`, { waitUntil: 'domcontentloaded' });
        expect((await destination.request.get(`${sourceRoom}/exportar`)).status()).toBe(403);
        const [download] = await Promise.all([
            owner.waitForEvent('download'),
            owner.getByRole('link', { name: 'Exportar campanha' }).click(),
        ]);
        const path = info.outputPath('freecast-campaign.zip');
        await download.saveAs(path);

        await destination.goto('/mesas/nova', { waitUntil: 'domcontentloaded' });
        await destination.getByRole('link', { name: 'Importar campanha Freecast' }).click();
        await destination.getByLabel('Pacote da campanha').setInputFiles(path);
        await destination.getByRole('button', { name: 'Verificar pacote' }).click();
        await expect(destination.getByRole('heading', { name: 'Prévia da campanha' })).toBeVisible();
        await expect(destination.getByLabel('Nome da nova mesa')).toHaveValue(sourceTitle);
        await destination.screenshot({ path: info.outputPath('previa.png') });
        await destination.getByLabel('Nome da nova mesa').fill(restoredTitle);
        const [confirmation] = await Promise.all([
            destination.waitForResponse(response => response.request().method() === 'POST'
                && new URL(response.url()).pathname === '/mesas/importar'),
            destination.getByRole('button', { name: 'Confirmar importação' }).click(),
        ]);
        expect(confirmation.ok()).toBe(true);
        const { url: recoveredRoom, counts, reassign } = await confirmation.json();
        expect(counts).toMatchObject({ folders: 1, documents: 1, macros: 1, characters: 2, maps: 1, tokens: 1 });
        expect(reassign).toEqual([adventurer]);
        await expect(destination.getByRole('heading', { name: 'Campanha importada' })).toBeVisible();
        await destination.screenshot({ path: info.outputPath('relatorio.png') });
        await destination.getByRole('link', { name: 'Abrir mesa importada' }).click();
        await expect(destination).toHaveURL(url => url.pathname === recoveredRoom);
        expect(recoveredRoom).not.toBe(sourceRoom);
        expect((await owner.request.get(`${recoveredRoom}/personagens`)).status()).toBe(403);
        const message = 'Expedição retomada nesta nova mesa.';
        await destination.getByLabel('Digite uma mensagem').fill(message);
        await destination.getByRole('button', { name: 'Enviar mensagem' }).click();
        await expect(destination.locator('.chat-message').getByText(message, { exact: true })).toBeVisible();
        await destination.reload({ waitUntil: 'domcontentloaded' });
        await expect(destination.locator('.chat-message').getByText(message, { exact: true })).toBeVisible();
        await expect(destination.getByRole('button', { name: 'Guia da expedição', exact: true })).toBeVisible();
        await expect(destination.getByRole('button', { name: `Executar macro ${macro}`, exact: true })).toBeVisible();
        await destination.goto(`${recoveredRoom}/mapas`, { waitUntil: 'domcontentloaded' });
        await expect(destination.locator('.asset-library-card').getByText(imageName)).toBeVisible();
        await destination.getByRole('complementary', { name: 'Pastas da biblioteca' }).getByRole('button', { name: folder }).click();
        await destination.getByRole('button', { name: handout, exact: true }).click();
        await expect(destination.getByRole('dialog').getByText(handoutBody, { exact: true })).toBeVisible();
        await destination.getByRole('button', { name: `Fechar ${handout}`, exact: true }).click();
        await destination.getByRole('link', { name: 'Abrir mapa Passagem da montanha', exact: true }).click();
        await openMapInspector(destination);
        await destination.locator('.map-object-list button').filter({ hasText: adventurer }).click();
        await expect(destination.locator('.character-list article').filter({ hasText: adventurer })
            .getByRole('button', { name: 'Desvincular token', exact: true })).toBeVisible();

        await destination.goto(recoveredRoom, navigation);
        await destination.getByRole('link', { name: 'Convidar jogadores' }).click();
        const [invitation] = await Promise.all([
            destination.waitForResponse(response => response.request().method() === 'POST'
                && new URL(response.url()).pathname === `${recoveredRoom}/convites`),
            destination.getByRole('button', { name: 'Criar convite', exact: true }).click(),
        ]);
        expect(invitation.ok()).toBe(true);
        const { id: inviteId } = await invitation.json();
        const inviteLink = await destination.getByLabel(`Link do convite ${inviteId}`).inputValue();
        const originalOwnerLabel = await owner.getByRole('link', { name: /^Perfil de / }).getAttribute('aria-label');
        expect(originalOwnerLabel).toBeTruthy();
        await owner.goto(inviteLink, navigation);
        await owner.getByRole('button', { name: 'Aceitar convite', exact: true }).click();
        await expect(owner).toHaveURL(url => url.pathname === recoveredRoom);
        const libraryProjection = await owner.request.get(`${recoveredRoom}/biblioteca/projecao`);
        expect(libraryProjection.ok()).toBe(true);
        expect((await libraryProjection.json()).documents).toEqual([]);

        await destination.goto(recoveredRoom, navigation);
        await destination.getByRole('button', { name: adventurer, exact: true }).click();
        const responsible = destination.getByLabel('Jogador responsável');
        await expect(responsible.locator('option:checked')).toHaveText('Sem atribuição');
        await responsible.selectOption({ label: originalOwnerLabel!.replace(/^Perfil de /, '') });
        await destination.getByRole('button', { name: 'Salvar personagem', exact: true }).click();
        await expect(owner.locator('.character-list article').filter({ hasText: adventurer })
            .getByRole('button', { name: 'Interpretar', exact: true })).toBeVisible();
    } finally {
        await destinationContext.close();
    }
});
