import { expect, test, type Page } from '@playwright/test';
import path from 'node:path';
import { ensureMapOptions, openImport, openMapInspector, openUpload } from './video-ui';

const password = 'Ciclo2Freecast2026!';

async function register(page: Page, email: string, name: string) {
    await page.getByLabel('Nome de jogador').fill(name);
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill(password);
    await page.getByLabel('Confirmar senha').fill(password);
    await page.getByRole('button', { name: 'Criar conta', exact: true }).click();
}

function afterMutation(page: Page, suffix: string, action: () => Promise<unknown>, method = 'POST') {
    return Promise.all([
        page.waitForResponse(response => response.request().method() === method && new URL(response.url()).pathname.endsWith(suffix)),
        action(),
    ]).then(([response]) => response);
}

const button = (page: Page, name: string) => page.getByRole('button', { name, exact: true });
const wait = { timeout: 20_000 };

test('36 etapas da mesa privada com biblioteca, D&D 2024 e combate', async ({ browser, page: master }) => {
    test.setTimeout(420_000);
    const suffix = String(Date.now());
    const roomName = `Rota de Sal ${suffix}`;
    const players = await Promise.all([browser.newContext(), browser.newContext()]);
    const [a, b] = await Promise.all(players.map(context => context.newPage()));
    const chats = [master, a, b];
    for (const page of chats) page.setDefaultTimeout(25_000);
    const names = ['Lia do Ciclo', 'Teo do Ciclo'];
    let roomPath = '';
    let publicDocument = '';
    let privateDocument = '';
    let characterId = 0;
    let mapPath = '';
    let tokenSelector = '';

    try {
        await test.step('01–04 e 16. Cadastro, campanha privada, convites e três contextos', async () => {
            await master.goto('/register');
            await register(master, `mestre-${suffix}@freecast.test`, 'Mestre do Ciclo');
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.goto('/mesas/nova');
            await master.getByLabel('Nome da mesa').fill(roomName);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await master.getByLabel('Senha da mesa').fill(password);
            await button(master, 'Criar mesa').click();
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            roomPath = new URL(master.url()).pathname;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();
            for (const [index, page] of [a, b].entries()) {
                const invite = await afterMutation(master, '/convites', () => button(master, 'Criar convite').click());
                expect(invite.status()).toBe(201);
                const { id } = await invite.json();
                await page.goto(await master.getByLabel(`Link do convite ${id}`, { exact: true }).inputValue());
                await expect(page).toHaveURL(/\/login$/);
                await page.getByRole('link', { name: 'Criar conta' }).click();
                await register(page, `jogador-${index}-${suffix}@freecast.test`, names[index]);
                await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
                await button(page, 'Aceitar convite').click();
                await expect(page.getByRole('link', { name: `Mesa: ${roomName}` })).toBeVisible(wait);
            }
            await master.goto(roomPath);
        });

        await test.step('05–06. Personagem e ficha D&D 2024 criada pela interface', async () => {
            await button(master, 'Novo personagem').click();
            await master.getByLabel('Modelo da ficha').selectOption('dnd5e-2024');
            await master.getByLabel('Nome do personagem').fill('Navegadora');
            await master.getByLabel('Nível', { exact: true }).fill('5');
            await master.getByLabel('Inteligência', { exact: true }).fill('16');
            await master.getByText('Proficiências e especializações', { exact: true }).click();
            await master.getByLabel('Arcanismo', { exact: true }).selectOption('expertise');
            await master.getByLabel('PV máximo', { exact: true }).fill('20');
            await master.getByLabel('PV atual', { exact: true }).fill('18');
            await master.getByLabel('Jogador responsável').selectOption({ label: names[0] });
            await master.getByLabel('Nome e PV visíveis à mesa').check();
            const response = await afterMutation(master, '/personagens/comandos', () => button(master, 'Salvar personagem').click());
            expect(response.status()).toBe(200);
            characterId = (await response.json()).characterId;
            await expect(master.locator(`[data-character-id="${characterId}"]`)).toContainText('18/20', wait);
        });

        await test.step('07–11. Pastas, documentos, herança, handout e revogação em tempo real', async () => {
            const library = `${roomPath}/mapas`;
            await Promise.all(chats.map(page => page.goto(library)));
            await expect(button(master, 'Novo documento')).toBeVisible(wait);
            await master.getByText('Organizar pastas', { exact: true }).click();
            const makeFolder = async (name: string, parent?: string, locked = false) => {
                await master.getByLabel('Nome da pasta', { exact: true }).fill(name);
                if (parent) await master.getByLabel('Pasta superior').selectOption({ label: parent });
                if (locked) await master.locator('.folder-create-form').getByRole('checkbox').check();
                await button(master, 'Criar pasta').click();
                await expect(master.getByRole('complementary', { name: 'Pastas da biblioteca' }).getByRole('button', { name: new RegExp(name) })).toBeVisible(wait);
            };
            await makeFolder('Universo');
            await makeFolder('História', 'Universo');
            await makeFolder('Segredos', 'Universo', true);
            await makeFolder('Rascunhos', 'Universo');
            const tree = master.getByRole('complementary', { name: 'Pastas da biblioteca' });
            const source = tree.getByRole('button', { name: 'Rascunhos', exact: true });
            const target = tree.getByRole('button', { name: 'História', exact: true });
            master.once('dialog', dialog => dialog.accept());
            const [patch] = await Promise.all([
                master.waitForResponse(response =>
                    response.request().method() === 'PATCH'
                    && new URL(response.url()).pathname.startsWith(`${roomPath}/biblioteca/pastas/`)),
                source.dragTo(target),
            ]);
            expect(patch.status()).toBe(302);
            const payload = patch.request().postDataJSON();
            expect(payload).toMatchObject({ name: 'Rascunhos', is_master_only: false, revision: 1 });
            await expect.poll(async () => {
                const response = await master.request.get(`${roomPath}/biblioteca/projecao`);
                const { folders } = await response.json() as { folders: Array<{ id: number; name: string; parent_id: number | null }> };
                const draftFolder = folders.find(folder => folder.name === 'Rascunhos');
                const historyFolder = folders.find(folder => folder.name === 'História');
                return draftFolder !== undefined && historyFolder !== undefined && draftFolder.parent_id === historyFolder.id
                    && payload.parent_id === historyFolder.id && new URL(patch.url()).pathname.endsWith(`/pastas/${draftFolder.id}`);
            }, wait).toBe(true);
            await master.reload();
            await expect(target.locator('xpath=../..').getByRole('button', { name: 'Rascunhos', exact: true })).toBeVisible(wait);
            const makeDocument = async (title: string, body: string, folder: string) => {
                await button(master, 'Novo documento').click();
                await master.getByLabel('Título do documento').fill(title);
                await master.getByLabel('Conteúdo do documento').fill(body);
                await master.getByLabel('Pasta do documento').selectOption({ label: folder });
                const result = await afterMutation(master, '/biblioteca/documentos', () => button(master, 'Salvar documento').click());
                expect(result.status()).toBe(200);
                await expect(master.getByRole('dialog').getByText(body, { exact: true })).toBeVisible(wait);
                return `${roomPath}/biblioteca/documentos/${(await result.json()).document_id}`;
            };
            publicDocument = await makeDocument('Atlas do estuário', 'A rota segue o rio.', 'Universo / História');
            await button(master, 'Fechar Atlas do estuário').click();
            privateDocument = await makeDocument('Rota secreta', 'O cais escondido fica ao norte.', 'Universo / Segredos');
            for (const player of [a, b]) {
                await expect(button(player, 'Atlas do estuário')).toBeVisible(wait);
                expect((await player.request.get(privateDocument)).status()).toBe(404);
                await expect(button(player, 'Rota secreta')).toHaveCount(0);
            }
            await button(master, 'Compartilhar handout').click();
            await master.getByLabel(names[0], { exact: true }).check();
            await button(master, 'Salvar compartilhamento').click();
            await button(a, 'Rota secreta').click(wait);
            await expect(a.getByText('O cais escondido fica ao norte.', { exact: true })).toBeVisible(wait);
            expect((await b.request.get(privateDocument)).status()).toBe(404);
            await button(master, 'Compartilhar handout').click();
            await master.getByLabel(names[0], { exact: true }).uncheck();
            await button(master, 'Salvar compartilhamento').click();
            await expect(a.getByRole('dialog')).not.toBeVisible(wait);
            expect((await a.request.get(privateDocument)).status()).toBe(404);
            await a.reload();
            await expect(button(a, 'Atlas do estuário')).toBeVisible(wait);
            await expect(button(a, 'Rota secreta')).toHaveCount(0);
            await button(master, 'Fechar Rota secreta').click();
            await button(master, 'Atlas do estuário').click();
            await button(master, 'Editar documento').click();
            await master.getByLabel('Pasta do documento').selectOption({ label: 'Universo / Segredos' });
            await button(master, 'Salvar documento').click();
            await expect(a.getByRole('button', { name: 'Atlas do estuário', exact: true })).toHaveCount(0, wait);
            expect((await a.request.get(publicDocument)).status()).toBe(404);
            await button(master, 'Fechar Atlas do estuário').click();
            await master.screenshot({ path: test.info().outputPath('biblioteca.png'), fullPage: true });
        });

        await test.step('12–15, 17–18. Upload, grid, token vinculado e movimento sincronizado', async () => {
            await openUpload(master);
            await master.getByLabel('Nome do recurso').fill('Token da navegadora');
            await master.getByLabel('Tipo de recurso').selectOption('token');
            await master.locator('input[type=file]').setInputFiles({
                name: 'token.png', mimeType: 'image/png',
                buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', 'base64'),
            });
            await button(master, 'Enviar').click();
            await expect(master.locator('.asset-library-card').getByText('Token da navegadora')).toBeVisible(wait);
            await openImport(master);
            await master.getByLabel('Arquivo dd2vtt', { exact: true }).setInputFiles(path.resolve('tests/Fixtures/dd2vtt/geometria.dd2vtt'));
            await button(master, 'Validar e preparar prévia').click();
            await button(master, 'Confirmar importação e abrir novo mapa').click();
            await expect(master.locator('.map-editor-page')).toBeVisible(wait);
            mapPath = new URL(master.url()).pathname;
            await openMapInspector(master);
            await button(master, 'Propriedades do tabuleiro').click();
            const grid = master.getByLabel('Tamanho da célula do mapa');
            await expect(grid).toBeVisible(wait);
            await expect(grid).toHaveValue('50', wait);
            const editor = master.locator('.map-editor-page');
            const revision = Number(await editor.getAttribute('data-map-revision'));
            expect((await afterMutation(master, mapPath, () => grid.press('ArrowUp'), 'PATCH')).status()).toBe(303);
            await expect(editor).toHaveAttribute('data-map-revision', String(revision + 1), wait);
            await expect(grid).toHaveValue('51', wait);
            expect((await afterMutation(master, mapPath, () => grid.press('ArrowDown'), 'PATCH')).status()).toBe(303);
            await expect(editor).toHaveAttribute('data-map-revision', String(revision + 2), wait);
            await expect(grid).toHaveValue('50', wait);
            await button(master, 'Fechar Propriedades do tabuleiro').click();
            await ensureMapOptions(master);
            master.once('dialog', dialog => dialog.accept());
            await button(master, 'Revelar tudo').click();
            await button(master, 'Adicionar token Token da navegadora ao mapa').click();
            const token = master.locator('.map-object-list button').filter({ hasText: 'Token da navegadora' });
            const id = await token.getAttribute('data-testid');
            tokenSelector = id ?? '';
            await token.click();
            const playerPicker = master.getByLabel('Jogador autorizado a mover o token');
            const playerId = await playerPicker.getByRole('option', { name: names[0], exact: true }).getAttribute('value');
            const tokenId = tokenSelector.replace('map-object-select-', '');
            expect((await afterMutation(master, `/objetos/${tokenId}`, () => playerPicker.selectOption({ label: names[0] }), 'PATCH')).ok()).toBeTruthy();
            await expect(playerPicker).toHaveValue(playerId ?? '', wait);
            const linked = await afterMutation(master, '/personagens/comandos', () => master.locator(`[data-character-id="${characterId}"]`).getByRole('button', { name: 'Vincular token' }).click());
            expect(linked.ok()).toBeTruthy();
            await expect(master.getByTestId(tokenSelector)).toContainText('PV 18/20', wait);
            await Promise.all([a, b].map(page => page.goto(mapPath)));
            await a.setViewportSize({ width: 1440, height: 900 });
            await openMapInspector(a);
            await a.getByTestId(tokenSelector).click();
            await expect(a.getByText('Você pode mover este token.')).toBeVisible(wait);
            const canvas = a.locator('.map-canvas-host');
            await canvas.scrollIntoViewIfNeeded();
            const rect = (await canvas.boundingBox())!;
            const map = a.locator('.map-editor-page');
            const x = Number(await map.getAttribute('data-camera-x'));
            const y = Number(await map.getAttribute('data-camera-y'));
            const scale = Number(await map.getAttribute('data-camera-scale'));
            type Token = { id: number; x: number; y: number; width: number; height: number };
            const snapshot = JSON.parse((await a.locator('#app').getAttribute('data-page')) ?? '{}');
            const marker = (snapshot.props.layers as Array<{ objects: Token[] }>).flatMap(layer => layer.objects).find(item => item.id === Number(tokenId));
            expect(marker).toBeDefined();
            const startX = rect.x + 1 + x + (marker!.x + marker!.width / 2) * scale;
            const startY = rect.y + 1 + y + (marker!.y + marker!.height / 2) * scale;
            const moved = await afterMutation(a, `/objetos/${tokenId}`, async () => {
                await a.mouse.move(startX, startY);
                await a.mouse.down();
                await a.mouse.move(startX + 50 * scale, startY + 50 * scale, { steps: 8 });
                await a.mouse.up();
            }, 'PATCH');
            expect(moved.ok()).toBeTruthy();
            for (const page of chats) await expect(page.getByTestId(tokenSelector)).toContainText('50, 50', wait);
        });

        await test.step('19–28. Narração, dados, perícia, macro, iniciativa e dano com PV vinculado', async () => {
            await Promise.all(chats.map(page => page.goto(roomPath)));
            await master.getByLabel('Tipo da mensagem').selectOption('narration');
            await master.getByLabel('Digite uma mensagem').fill('O farol acende junto ao porto.');
            await button(master, 'Enviar mensagem').click();
            await expect(b.locator('.chat-message-narration')).toContainText('O farol acende junto ao porto.', wait);
            await a.getByLabel('Digite uma mensagem').fill('/r 1d20+2');
            await button(a, 'Enviar mensagem').click();
            await expect(master.locator('.chat-message-roll')).toContainText('1d20+2', wait);
            await button(a, 'Navegadora').click();
            await expect(button(a, 'Rolar pela ficha')).toBeEnabled(wait);
            await a.getByLabel('Modo da rolagem').selectOption('advantage');
            await button(a, 'Rolar pela ficha').click();
            await expect(a.getByText('Rolagem publicada para você e para o mestre.')).toBeVisible(wait);
            await button(a, 'Fechar ficha').click();
            await expect(master.locator('.chat-message-roll').filter({ hasText: 'Navegadora · Arcanismo' })).toContainText('2d20kh1+9', wait);
            await expect(b.locator('.chat-message-roll').filter({ hasText: 'Navegadora · Arcanismo' })).toHaveCount(0);
            await master.getByLabel('Nome da nova macro').fill('Sinal');
            await master.getByLabel('Ações da nova macro').fill('SINAL DO PORTO');
            await master.getByLabel('Escopo da nova macro').selectOption('shared_room');
            await button(master, 'Criar macro').click();
            await button(a, 'Executar macro Sinal').click(wait);
            await expect(b.locator('.chat-message').filter({ hasText: 'SINAL DO PORTO' })).toHaveCount(1, wait);
            await master.getByLabel('Personagem no combate').selectOption({ label: 'Navegadora' });
            await button(master, 'Adicionar ao combate').click();
            await button(master, 'Iniciar combate').click();
            await button(master, 'Rolar iniciativa de Navegadora').click();
            await expect(master.locator('.chat-message-roll').filter({ hasText: 'Navegadora · Iniciativa' })).toBeVisible(wait);
            await a.goto(mapPath);
            await openMapInspector(a);
            await button(a, 'Navegadora').click();
            const applyHealth = button(a, 'Aplicar alteração de PV');
            await expect(applyHealth).toBeEnabled(wait);
            await a.getByLabel('Quantidade de PV').fill('5');
            const damage = await afterMutation(a, '/personagens/comandos', () => applyHealth.click());
            expect(damage.request().postDataJSON()).toMatchObject({ action: 'damage', amount: 5 });
            await expect(a.getByText('Pontos de vida atualizados.')).toBeVisible(wait);
            await expect(a.getByLabel('PV atual', { exact: true })).toHaveValue('13');
            await button(a, 'Fechar ficha').click();
            await expect(a.getByTestId(tokenSelector)).toContainText('PV 13/20', wait);
            await expect(b.locator(`[data-character-id="${characterId}"]`)).toContainText('PV 13/20', wait);
        });

        await test.step('29–36. Persistência, desconexão, bloqueio, fim do combate e histórico', async () => {
            await Promise.all(chats.map(page => page.reload()));
            await openMapInspector(a);
            await expect(a.getByTestId(tokenSelector)).toContainText('PV 13/20', wait);
            await expect(master.locator('.combat-list')).toContainText('Navegadora', wait);
            await a.goto(roomPath);
            await players[0].setOffline(true);
            await master.getByLabel('Digite uma mensagem').fill('De volta ao cais.');
            await button(master, 'Enviar mensagem').click();
            await expect(b.locator('.chat-message').filter({ hasText: 'De volta ao cais.' })).toHaveCount(1, wait);
            await players[0].setOffline(false);
            await expect(a.locator('.chat-message').filter({ hasText: 'De volta ao cais.' })).toHaveCount(1, wait);
            // The disallowed user tries opening the established handout URL.
            expect((await b.request.get(privateDocument)).status()).toBe(404);
            await button(master, 'Encerrar combate').click();
            for (const page of chats) await expect(page.locator('.character-panel')).toContainText('Encerrado', wait);
            const history = await a.request.get(`${roomPath}/historico`);
            expect(history.ok()).toBeTruthy();
            const recovered = await history.json();
            expect(recovered.messages.map((item: { body: string }) => item.body)).toEqual(expect.arrayContaining(['O farol acende junto ao porto.', 'SINAL DO PORTO', 'De volta ao cais.']));
            await master.screenshot({ path: test.info().outputPath('mesa.png') });
        });
    } finally {
        await Promise.all(players.map(context => context.close()));
    }
});
