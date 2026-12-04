import { expect, test, type Locator, type Page } from '@playwright/test';
import { randomUUID } from 'node:crypto';
import { writeFile } from 'node:fs/promises';
import { ensureMapOptions, openMapInspector, openNewMap, openUpload } from './video-ui';

const password = 'FreecastBetaTeste2026!';
const wait = { timeout: 20_000 };
const viewport = { width: 1440, height: 900 };
const characterCommand = '/personagens/comandos';
const combatCommand = '/combate/comandos';
const weaponDamage = '2d4+3';
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, name: string) => scope.getByLabel(name, { exact: true });
const select = (scope: Page | Locator, name: string) => scope.getByRole('combobox', { name, exact: true });
const character = (page: Page, id: number) => page.locator(`[data-character-id="${id}"]`);
const chat = (page: Page, body: string) => page.locator('.chat-message').filter({ has: page.getByText(body, { exact: true }) });
const roll = (page: Page, expression: string) => page.locator('.chat-message-roll').filter({ hasText: `/r ${expression} =` });
const groupDialog = (page: Page) => page.getByRole('dialog', { name: 'Grupos privados' });
const references = (page: Page) => page.getByRole('region', { name: 'Mapas e fichas vinculados' });
const persona = (page: Page) => field(page, 'Interpretar personagem ou NPC');
const navigation = { waitUntil: 'domcontentloaded' } as const;

function postResponse(page: Page, path: string) {
    return page.waitForResponse(response => response.request().method() === 'POST'
        && new URL(response.url()).pathname.endsWith(path));
}

async function submitRedirect(page: Page, path: string, action: () => Promise<unknown>) {
    const [response] = await Promise.all([postResponse(page, path), action()]);
    expect(response.status()).toBe(302);
}

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await submitRedirect(page, '/register', () => button(page, 'Criar conta').click());
}

async function command(page: Page, suffix: string, action: () => Promise<unknown>) {
    const [response] = await Promise.all([postResponse(page, suffix), action()]);
    expect(response.ok(), response.ok() ? undefined : await response.text()).toBe(true);
    return response.json();
}

async function send(page: Page, type: string, message: string) {
    await field(page, 'Tipo da mensagem').selectOption(type);
    const editor = field(page, 'Digite uma mensagem');
    await editor.fill(message);
    await command(page, '/mensagens', () => button(page, 'Enviar mensagem').click());
    await expect(editor).toHaveValue('', wait);
}

async function createMap(page: Page, name: string) {
    await openNewMap(page);
    await field(page, 'Nome do mapa').fill(name);
    await submitRedirect(page, '/mapas', () => button(page, 'Criar mapa').click());
    await expect(page.locator('.map-editor-page')).toBeVisible(wait);
    await expect(page).toHaveTitle(new RegExp(name));
    return new URL(page.url()).pathname;
}

async function addReference(page: Page, kind: 'map' | 'character', source: string, label: string, folder: string) {
    await button(page, 'Organizar mapa ou ficha').click();
    const dialog = page.getByRole('dialog', { name: 'Organizar mapa ou ficha' });
    await select(dialog, 'Tipo de recurso').selectOption(kind);
    await select(dialog, 'Recurso original').selectOption({ label: source });
    await field(dialog, 'Nome do vínculo (opcional)').fill(label);
    await select(dialog, 'Pasta do vínculo').selectOption({ label: folder });
    await button(dialog, 'Salvar vínculo').click();
    await expect(dialog).toBeHidden(wait);
}

async function openSheet(page: Page, id: number, name: string) {
    await button(character(page, id), name).click();
    await expect(button(page, 'Salvar personagem')).toBeEnabled(wait);
}

async function disclosure(page: Page, heading: string) {
    const summary = page.getByText(heading, { exact: true });
    const section = summary.locator('..');
    if (await section.getAttribute('open') === null) await summary.click();
    return section;
}

async function sheetProjection(page: Page, roomPath: string, id: number) {
    const response = await page.request.get(`${roomPath}/personagens`);
    expect(response.ok()).toBe(true);
    const projected = (await response.json()).characters.find((entry: { id: number }) => entry.id === id);
    expect(projected).toBeDefined();
    return projected;
}

test('Beta privado em uma campanha com três sessões e 46 etapas aplicáveis', async ({ browser, browserName, page: master, baseURL }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do beta em três contextos Chromium');
    test.setTimeout(600_000);
    const [playerContext, observerContext] = await Promise.all([
        browser.newContext({ baseURL, viewport }), browser.newContext({ baseURL, viewport }),
    ]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    const pages = [master, player, observer];
    const roles = ['mestre', 'jogador-a', 'jogador-b'];
    await master.setViewportSize(viewport);
    for (const page of pages) {
        const session = await page.context().newCDPSession(page);
        await session.send('Network.enable');
        await session.send('Network.setBlockedURLs', { urls: ['https://fonts.bunny.net/*'] });
        page.setDefaultTimeout(25_000);
    }

    const ledger = Array.from({ length: 50 }, (_, index) => ({
        id: String(index + 1).padStart(2, '0'),
        status: index >= 42 && index <= 45 ? 'DEFERRED' : 'NOT_RUN',
        description: '',
        error: '',
        screenshots: [] as string[],
        stateBefore: [] as string[],
        stateObserved: [] as string[],
    }));
    async function step(number: number, description: string, perform: () => Promise<void>, evidence = false) {
        const row = ledger[number - 1];
        row.description = description;
        row.stateBefore = pages.map(page => new URL(page.url()).pathname);
        await test.step(`${row.id}. ${description}`, async () => {
            async function capture(page: Page, index: number) {
                const name = `${row.id}-${roles[index]}.png`;
                await page.screenshot({ path: info.outputPath(name), timeout: 5_000 });
                row.screenshots.push(name);
                await info.attach(name, { path: info.outputPath(name), contentType: 'image/png' });
            }
            try {
                await perform();
                if (evidence) await Promise.all(pages.map(capture));
                row.status = 'PASS';
            } catch (error) {
                row.status = 'FAIL';
                row.error = error instanceof Error ? error.message : String(error);
                await Promise.allSettled(pages.map(capture));
                throw error;
            } finally {
                row.stateObserved = pages.map(page => new URL(page.url()).pathname);
            }
        });
    }

    const suffix = randomUUID().slice(0, 8);
    const masterEmail = `mestre-beta-${suffix}@freecast.test`;
    const roomName = `Porto do Beta ${suffix}`;
    const masterName = 'Mestra do Porto';
    const playerName = 'Lia do Porto';
    const observerName = 'Ivo do Porto';
    const hero = 'Batedora';
    const npc = 'Faroleiro';
    const weapon = 'Lâmina de ensaio';
    const resource = 'Fôlego';
    const spell = 'Farol protetor';
    const folder = 'Cartas de navegação';
    const documentTitle = 'Canal secreto';
    const documentBody = `Atracar ao norte ${suffix}.`;
    const tokenName = 'Marcador da Batedora';
    const macro = 'Sondagem';
    const privateMessage = `Recado reservado ${suffix}.`;
    const groupMessage = `Sinal dos vigias ${suffix}.`;
    const publicDice = '131+7';
    const restrictedDice = '283+2';
    let roomPath = '';
    let libraryPath = '';
    let heroId = 0;
    let npcId = 0;
    let groupId = 0;
    let documentPath = '';
    let mapPath = '';
    let tokenTestId = '';
    let damageTotal = 0;
    const folderButton = () => master.getByRole('complementary', { name: 'Pastas da biblioteca' })
        .getByRole('button', { name: new RegExp(`^${folder}\\s*Mestre$`) });

    async function acceptInvite(page: Page, email: string, name: string) {
        const { id } = await command(master, '/convites', () => button(master, 'Criar convite').click());
        const link = new URL(await field(master, `Link do convite ${id}`).inputValue());
        await page.goto(link.href, navigation);
        await expect(page).toHaveURL(/\/login$/);
        await page.getByRole('link', { name: 'Criar conta' }).click();
        await register(page, email, name);
        await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
        await submitRedirect(page, link.pathname, () => button(page, 'Aceitar convite').click());
        await expect(page).toHaveURL(new RegExp(`${roomPath}$`), wait);
        await expect(field(page, 'Digite uma mensagem')).toBeVisible(wait);
    }

    try {
        await step(1, 'Cadastrar e entrar como mestre', async () => {
            await master.goto('/register', navigation);
            await register(master, masterEmail, masterName);
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.context().clearCookies();
            await master.goto('/login', navigation);
            await field(master, 'E-mail').fill(masterEmail);
            await field(master, 'Senha').fill(password);
            await submitRedirect(master, '/login', () => button(master, 'Entrar').click());
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
        });
        await step(2, 'Criar a campanha privada', async () => {
            await master.goto('/mesas/nova', navigation);
            await field(master, 'Nome da mesa').fill(roomName);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await field(master, 'Senha da mesa').fill(password);
            await submitRedirect(master, '/mesas', () => button(master, 'Criar mesa').click());
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            roomPath = new URL(master.url()).pathname;
            libraryPath = `${roomPath}/mapas`;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();
        });
        await step(3, 'Entrar com o convite do jogador A', async () => {
            await acceptInvite(player, `a-beta-${suffix}@freecast.test`, playerName);
        });
        await step(4, 'Entrar com o convite do jogador B', async () => {
            await acceptInvite(observer, `b-beta-${suffix}@freecast.test`, observerName);
            await master.goto(roomPath, navigation);
            await expect(field(master, 'Digite uma mensagem')).toBeVisible(wait);
            for (const name of [playerName, observerName]) {
                const participant = master.locator('.participant-card').filter({ hasText: name });
                await expect(participant).toContainText('Conectado agora', wait);
            }
        }, true);
        await step(5, 'Criar a ficha D&D 2024', async () => {
            await button(master, 'Novo personagem').click();
            await field(master, 'Modelo da ficha').selectOption('dnd5e-2024');
            await field(master, 'Nome do personagem').fill(hero);
            await field(master, 'Nível').fill('3');
            await field(master, 'Força').fill('16');
            await field(master, 'Constituição').fill('14');
            await field(master, 'PV máximo').fill('24');
            await field(master, 'PV atual').fill('24');
            await field(master, 'Nome e PV visíveis à mesa').check();
            ({ characterId: heroId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            for (const page of pages) await expect(character(page, heroId)).toContainText('PV 24/24', wait);
        });
        await step(6, 'Atribuir a ficha ao jogador A', async () => {
            await openSheet(master, heroId, hero);
            await master.getByLabel('Jogador responsável').selectOption({ label: playerName });
            await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await expect(button(character(player, heroId), 'Interpretar')).toBeVisible(wait);
            await expect(button(character(observer, heroId), 'Interpretar')).toHaveCount(0);
        });
        await step(7, 'Cadastrar uma arma na ficha', async () => {
            await openSheet(master, heroId, hero);
            await disclosure(master, 'Armas e ataques');
            await button(master, 'Adicionar arma').click();
            await field(master, 'Nome da arma').fill(weapon);
            await field(master, 'Dados de dano').fill('2d4');
            await field(master, 'Tipo de dano da arma').selectOption('slashing');
            await field(master, 'Proficiente com a arma').check();
            await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await openSheet(master, heroId, hero);
            await disclosure(master, 'Armas e ataques');
            await expect(field(master, 'Nome da arma')).toHaveValue(weapon, wait);
            await button(master, 'Fechar ficha').click();
        });
        await step(8, 'Cadastrar um recurso recuperável na ficha', async () => {
            await openSheet(master, heroId, hero);
            await master.getByRole('tab', { name: 'Contadores' }).click();
            await button(master, 'Adicionar recurso').click();
            await field(master, 'Nome do recurso').fill(resource);
            await field(master, 'Recurso máximo').fill('2');
            await field(master, 'Recurso atual').fill('2');
            await field(master, 'Descanso do contador').selectOption('long');
            await field(master, 'Reposição do contador').selectOption('full');
            await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await openSheet(master, heroId, hero);
            await master.getByRole('tab', { name: 'Contadores' }).click();
            await expect(field(master, 'Nome do recurso')).toHaveValue(resource);
            await expect(field(master, 'Recurso atual')).toHaveValue('2');
            await expect(field(master, 'Descanso do contador')).toHaveValue('long');
            await button(master, 'Fechar ficha').click();
        });
        await step(9, 'Cadastrar magia preparada com cura e concentração', async () => {
            await openSheet(master, heroId, hero);
            await master.getByRole('tab', { name: 'Magias' }).click();
            await button(master, 'Configurar espaços nível 1').click();
            await field(master, 'Espaços totais nível 1').fill('1');
            await button(master, 'Nova magia 1').click();
            const editor = master.getByRole('dialog', { name: 'Informações da magia' });
            await field(editor, 'Nome da magia').fill(spell);
            await field(editor, 'Preparada').check();
            await field(editor, 'Tipo de efeito').selectOption('heal');
            await field(editor, 'Dados do efeito').fill('1d4');
            await field(editor, 'Exige concentração').check();
            await button(editor, 'Concluir edição da magia').click();
            await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await openSheet(player, heroId, hero);
            const recovery = await disclosure(player, 'Dados de vida, descansos e recursos');
            await expect(field(recovery, 'Magia para conjurar').locator('option').filter({ hasText: spell })).toHaveCount(1, wait);
            await button(player, 'Fechar ficha').click();
        });
        await step(10, 'Ativar o personagem atribuído', async () => {
            await command(player, characterCommand, () => button(character(player, heroId), 'Interpretar').click());
            await expect(persona(player)).toHaveValue(String(heroId), wait);
        });
        await step(11, 'Enviar uma fala com a autoria do personagem', async () => {
            const body = `O canal está livre ${suffix}.`;
            await send(player, 'public', body);
            await expect(chat(observer, body).locator('header')).toContainText(hero, wait);
        });
        await step(12, 'Enviar uma ação com a autoria do personagem', async () => {
            const body = `Observa o cais ${suffix}.`;
            await send(player, 'action', body);
            await expect(chat(observer, body)).toHaveClass(/chat-message-action/, wait);
            await expect(chat(master, body).locator('header')).toContainText(hero, wait);
        });
        await step(13, 'Enviar um pensamento com a autoria do personagem', async () => {
            const body = `A maré pode virar ${suffix}.`;
            await send(player, 'thought', body);
            await expect(chat(master, body)).toHaveClass(/chat-message-thought/, wait);
            await expect(chat(observer, body).locator('header')).toContainText(hero, wait);
        });
        await step(14, 'Interpretar um NPC como mestre', async () => {
            await button(master, 'Novo personagem').click();
            await field(master, 'Modelo da ficha').selectOption('dnd5e-2024');
            await field(master, 'Nome do personagem').fill(npc);
            await field(master, 'NPC controlado pelo mestre').check();
            ({ characterId: npcId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            await command(master, characterCommand, () => button(character(master, npcId), 'Interpretar').click());
            await expect(persona(master)).toHaveValue(String(npcId), wait);
            const body = `Trago a chave ${suffix}.`;
            await send(master, 'public', body);
            await expect(chat(player, body).locator('header')).toContainText(npc, wait);
        });
        await step(15, 'Narrar com o nome do mestre', async () => {
            await persona(master).selectOption({ label: 'Sem persona' });
            const body = `O farol acende ${suffix}.`;
            await send(master, 'narration', body);
            await expect(chat(observer, body)).toHaveClass(/chat-message-narration/, wait);
            await expect(chat(observer, body).locator('header')).toContainText(masterName);
        });
        await step(16, 'Criar pasta e documento na biblioteca', async () => {
            await Promise.all(pages.map(page => page.goto(libraryPath, navigation)));
            await master.getByText('Organizar pastas', { exact: true }).click();
            await field(master, 'Nome da pasta').fill(folder);
            await master.locator('.folder-create-form').getByRole('checkbox').check();
            await button(master, 'Criar pasta').click();
            await expect(folderButton()).toBeVisible(wait);
            await button(master, 'Novo documento').click();
            await field(master, 'Título do documento').fill(documentTitle);
            await field(master, 'Conteúdo do documento').fill(documentBody);
            await field(master, 'Somente mestre').check();
            const { document_id } = await command(master, '/biblioteca/documentos', () => button(master, 'Salvar documento').click());
            documentPath = `${roomPath}/biblioteca/documentos/${document_id}`;
            await expect(master.getByRole('dialog').getByText(documentBody, { exact: true })).toBeVisible(wait);
        });
        await step(17, 'Mover o documento para a pasta criada', async () => {
            await button(master, 'Editar documento').click();
            await select(master.getByRole('dialog', { name: 'Editar documento' }), 'Pasta do documento').selectOption({ label: folder });
            const [response] = await Promise.all([
                master.waitForResponse(response => response.request().method() === 'PATCH'
                    && new URL(response.url()).pathname === documentPath),
                button(master, 'Salvar documento').click(),
            ]);
            expect(response.ok()).toBeTruthy();
            await button(master, `Fechar ${documentTitle}`).click();
            await master.reload(navigation);
            await folderButton().click();
            await expect(button(master, documentTitle)).toBeVisible(wait);
            await expect(button(observer, documentTitle)).toHaveCount(0, wait);
        });
        await step(18, 'Abrir mapa e ficha vinculados pela árvore', async () => {
            const referenceMap = 'Mapa de referência do porto';
            const mapLabel = 'Mapa na pasta';
            const sheetLabel = 'Ficha na pasta';
            const referencePath = await createMap(master, referenceMap);
            await master.goto(libraryPath, navigation);
            await folderButton().click();
            await addReference(master, 'map', referenceMap, mapLabel, folder);
            await addReference(master, 'character', hero, sheetLabel, folder);
            await master.reload(navigation);
            await folderButton().click();
            await button(references(master), sheetLabel).click();
            const preview = master.getByRole('dialog', { name: `Ficha de ${hero}` });
            await expect(preview).toContainText(hero, wait);
            await button(preview, `Fechar Ficha de ${hero}`).click();
            await references(master).getByRole('link', { name: mapLabel, exact: true }).click();
            await expect(master).toHaveURL(new RegExp(`${referencePath}$`), wait);
            await expect(master.locator('.map-editor-page')).toBeVisible(wait);
            await master.goto(libraryPath, navigation);
        });
        await step(19, 'Compartilhar o handout com o jogador A', async () => {
            await folderButton().click();
            await button(master, documentTitle).click();
            await button(master, 'Compartilhar handout').click();
            await field(master, playerName).check();
            await button(master, 'Salvar compartilhamento').click();
            await button(player, documentTitle).click();
            await expect(player.getByRole('dialog').getByText(documentBody, { exact: true })).toBeVisible(wait);
        });
        await step(20, 'Verificar isolamento do handout no jogador B', async () => {
            await expect(button(observer, documentTitle)).toHaveCount(0, wait);
            expect((await observer.request.get(documentPath)).status()).toBe(404);
            expect((await player.request.get(documentPath)).ok()).toBe(true);
        }, true);
        await step(21, 'Recolher o handout aberto na sessão do jogador A', async () => {
            await button(master, 'Compartilhar handout').click();
            await field(master, playerName).uncheck();
            await button(master, 'Salvar compartilhamento').click();
            await expect(player.getByRole('dialog')).toBeHidden(wait);
            expect((await player.request.get(documentPath)).status()).toBe(404);
        });
        await step(22, 'Criar grupo privado com o jogador A', async () => {
            for (const page of pages) {
                await page.goto(roomPath, navigation);
                await button(page, 'Grupos privados').click();
                await expect(groupDialog(page).getByText('Nenhum grupo disponível.')).toBeVisible(wait);
            }
            await button(groupDialog(master), 'Criar grupo').click();
            await field(groupDialog(master), 'Nome do grupo').fill('Vigias do porto');
            await groupDialog(master).getByRole('checkbox', { name: playerName }).check();
            ({ groupId } = await command(master, '/grupos-privados', () => button(groupDialog(master), 'Salvar grupo').click()));
            await expect(select(groupDialog(player), 'Grupo')).toHaveValue(String(groupId), wait);
            await expect(groupDialog(observer).getByText('Nenhum grupo disponível.')).toBeVisible(wait);
        });
        await step(23, 'Enviar mensagem privada direta e mensagem ao grupo', async () => {
            await field(groupDialog(master), 'Mensagem ao grupo').fill(groupMessage);
            await command(master, `/grupos-privados/${groupId}/mensagens`, () => button(groupDialog(master), 'Enviar ao grupo').click());
            await expect(groupDialog(player).getByText(groupMessage, { exact: true })).toBeVisible(wait);
            await expect(groupDialog(observer).getByText(groupMessage, { exact: true })).toHaveCount(0);
            for (const page of pages) await button(groupDialog(page), 'Fechar Grupos privados').click();
            await field(master, 'Tipo da mensagem').selectOption('private');
            await field(master, 'Destinatário da mensagem privada').selectOption({ label: playerName });
            await field(master, 'Digite uma mensagem').fill(privateMessage);
            await command(master, '/mensagens', () => button(master, 'Enviar mensagem').click());
            await expect(chat(player, privateMessage)).toHaveClass(/chat-message-private/, wait);
            await expect(chat(observer, privateMessage)).toHaveCount(0);
        });
        await step(24, 'Rolar dados para toda a mesa', async () => {
            await field(player, 'Digite uma mensagem').fill(`/r ${publicDice}`);
            await field(player, 'Audiência da rolagem').selectOption('room');
            await command(player, '/mensagens', () => button(player, 'Enviar mensagem').click());
            for (const page of pages) await expect(roll(page, publicDice)).toContainText('138', wait);
        });
        await step(25, 'Rolar dados para a audiência autor e mestres', async () => {
            await field(player, 'Digite uma mensagem').fill(`/r ${restrictedDice}`);
            await field(player, 'Audiência da rolagem').selectOption('author_masters');
            await command(player, '/mensagens', () => button(player, 'Enviar mensagem').click());
            for (const page of [master, player]) await expect(roll(page, restrictedDice)).toContainText('285', wait);
        });
        await step(26, 'Confirmar a audiência nas três sessões e no replay', async () => {
            for (const [index, page] of pages.entries()) {
                const response = await page.request.get(`${roomPath}/eventos`);
                expect(response.ok()).toBeTruthy();
                const { events } = await response.json() as { events: Array<{ type: string; payload: { total?: number } }> };
                expect(events.filter(event => event.type === 'dice.rolled').map(event => event.payload.total))
                    .toEqual(index === 2 ? [138] : [138, 285]);
                await expect(roll(page, restrictedDice)).toHaveCount(index === 2 ? 0 : 1);
            }
            expect((await observer.request.get(`${roomPath}/grupos-privados/${groupId}/mensagens`)).status()).toBe(404);
        }, true);
        await step(27, 'Criar o mapa jogável', async () => {
            await master.goto(libraryPath, navigation);
            mapPath = await createMap(master, 'Tabuleiro do cais');
            await Promise.all([player, observer].map(page => page.goto(mapPath, navigation)));
            for (const page of pages) await expect(page.locator('.map-editor-page')).toBeVisible(wait);
        });
        await step(28, 'Enviar imagem e posicionar um token no mapa', async () => {
            await master.goto(libraryPath, navigation);
            await openUpload(master);
            await field(master, 'Nome do recurso').fill(tokenName);
            await select(master.getByRole('dialog', { name: 'Enviar imagem' }), 'Tipo de recurso').selectOption('token');
            await master.locator('input[type=file]').setInputFiles({
                name: 'token-beta.png',
                mimeType: 'image/png',
                buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', 'base64'),
            });
            await button(master, 'Enviar').click();
            await expect(master.locator('.asset-library-card').getByText(tokenName)).toBeVisible(wait);
            await master.goto(mapPath, navigation);
            await openMapInspector(master);
            await ensureMapOptions(master);
            master.once('dialog', dialog => dialog.accept());
            await button(master, 'Revelar tudo').click();
            await button(master, `Adicionar token ${tokenName} ao mapa`).click();
            const token = master.locator('.map-object-list button').filter({ hasText: tokenName });
            await expect(token).toBeVisible(wait);
            await expect(token.locator('small')).toHaveText('0, 0', wait);
            tokenTestId = (await token.getAttribute('data-testid'))!;
            expect(tokenTestId).toMatch(/^map-object-select-/);
            await token.click();
        });
        await step(29, 'Vincular o token à ficha e verificar a projeção', async () => {
            await command(master, characterCommand, () => button(character(master, heroId), 'Vincular token').click());
            for (const page of pages) {
                await openMapInspector(page);
                await expect(page.getByTestId(tokenTestId)).toContainText('PV 24/24', wait);
            }
        }, true);
        await step(30, 'Rolar iniciativa coletiva e iniciar combate', async () => {
            await Promise.all(pages.map(page => page.goto(roomPath, navigation)));
            for (const id of [heroId, npcId]) {
                await field(master, 'Personagem no combate').selectOption(String(id));
                await command(master, combatCommand, () => button(master, 'Adicionar ao combate').click());
            }
            const initiative = await command(master, combatCommand, () => button(master, 'Rolar iniciativa coletiva').click());
            const list = master.locator('.combat-list');
            await expect(list.getByRole('listitem')).toHaveCount(2, wait);
            for (const name of [hero, npc]) {
                await expect(field(master, `Iniciativa de ${name}`)).toHaveValue(/^(?:[1-9]|1[0-9]|20)$/, wait);
            }
            const started = await command(master, combatCommand, () => button(master, 'Iniciar combate').click());
            expect(started.revision).toBe(initiative.revision + 1);
            await expect(list.locator('li.active')).toHaveCount(1, wait);
            for (const page of pages) await expect(page.getByText('Combate · Rodada 1', { exact: true })).toBeVisible(wait);
        });
        await step(31, 'Rolar ataque com a arma salva', async () => {
            await openSheet(player, heroId, hero);
            const weapons = await disclosure(player, 'Armas e ataques');
            await expect(field(weapons, 'Nome da arma')).toHaveValue(weapon);
            const attack = await command(player, characterCommand, () => button(weapons, 'Rolar ataque com vantagem').click());
            expect(attack.result.expression).toBe('2d20kh1+5');
            await expect(roll(master, attack.result.expression)).toContainText(weapon, wait);
        });
        await step(32, 'Rolar dano da mesma arma', async () => {
            const damage = await command(player, characterCommand, () => button(player, 'Rolar dano da arma').click());
            expect(damage.result.expression).toBe(weaponDamage);
            damageTotal = damage.result.total;
            expect(damageTotal).toBeGreaterThanOrEqual(5);
            expect(damageTotal).toBeLessThanOrEqual(11);
            await button(player, 'Fechar ficha').click();
            await expect(roll(master, weaponDamage)).toContainText(weapon, wait);
            await expect(roll(player, weaponDamage)).toContainText(weapon, wait);
        });
        await step(33, 'Mestre aplica o dano do cartão', async () => {
            const action = 'Aplicar dano do cartão';
            await expect(button(roll(player, weaponDamage), action)).toHaveCount(0);
            await observer.goto(mapPath, navigation);
            await openMapInspector(observer);
            await expect(observer.getByTestId(tokenTestId)).toContainText('PV 24/24', wait);
            await button(roll(master, weaponDamage), action).click();
            const dialog = master.getByRole('dialog', { name: 'Aplicar dano da rolagem' });
            await dialog.getByLabel('Alvo do dano').selectOption(String(heroId));
            const applied = await command(master, characterCommand, () => button(dialog, 'Aplicar dano').click());
            expect(applied).toMatchObject({ characterId: heroId, summary: { hp: 24 - damageTotal } });
            await expect(dialog).toBeHidden(wait);
        });
        await step(34, 'Confirmar os mesmos PV na ficha e no token', async () => {
            const hp = 24 - damageTotal;
            for (const page of [master, player]) await expect(character(page, heroId)).toContainText(`PV ${hp}/24`, wait);
            await expect(observer.getByTestId(tokenTestId)).toContainText(`PV ${hp}/24`, wait);
        }, true);
        await step(35, 'Aplicar condição e verificar a projeção para os jogadores', async () => {
            await observer.goto(roomPath, navigation);
            await openSheet(master, heroId, hero);
            const rules = await disclosure(master, 'Condições e concentração');
            await rules.getByRole('combobox', { name: /^Condição\b/ }).selectOption('frightened');
            await command(master, characterCommand, () => button(rules, 'Aplicar condição').click());
            await expect(rules.locator('.condition-list')).toContainText('Amedrontado', wait);
            for (const page of [player, observer]) {
                expect((await sheetProjection(page, roomPath, heroId)).conditions).toEqual([
                    expect.objectContaining({ name: 'Amedrontado' }),
                ]);
            }
            await button(master, 'Fechar ficha').click();
        });
        await step(36, 'Conjurar a magia preparada e aplicar a cura do cartão', async () => {
            await openSheet(player, heroId, hero);
            const recovery = await disclosure(player, 'Dados de vida, descansos e recursos');
            await field(recovery, 'Magia para conjurar').selectOption({ label: `${spell} · Nível 1` });
            await field(recovery, 'Espaço para gastar').selectOption('1');
            const cast = await command(player, characterCommand, () => button(recovery, 'Conjurar magia salva').click());
            expect(cast.summary).toMatchObject({ spell_name: spell, slot_level: 1, slot_spent: true });
            await button(player, 'Fechar ficha').click();
            const spellCard = master.locator('.chat-message').filter({ has: master.getByText(`${hero} conjurou ${spell}`, { exact: true }) });
            await button(spellCard, 'Aplicar efeito da magia').click();
            const dialog = master.getByRole('dialog', { name: 'Aplicar efeito de magia' });
            await dialog.getByRole('combobox', { name: /Alvo da magia/ }).selectOption(String(heroId));
            const healed = await command(master, characterCommand, () => button(dialog, 'Aplicar efeito').click());
            expect(healed.spell.amount).toBeGreaterThanOrEqual(1);
            expect(healed.spell.amount).toBeLessThanOrEqual(4);
            expect(healed.summary.hp).toBe(24 - damageTotal + healed.spell.amount);
            await expect(character(observer, heroId)).toContainText(`PV ${healed.summary.hp}/24`, wait);
        });
        await step(37, 'Gastar um uso do recurso salvo', async () => {
            await openSheet(player, heroId, hero);
            const recovery = await disclosure(player, 'Dados de vida, descansos e recursos');
            await field(recovery, 'Recurso para gastar').selectOption('0');
            const spent = await command(player, characterCommand, () => button(recovery, 'Gastar recurso').click());
            expect(spent.summary.resource_after).toBe(1);
            await expect(field(recovery, 'Recurso para gastar').locator('option[value="0"]')).toHaveText(`${resource} (1/2)`, wait);
            expect((await sheetProjection(player, roomPath, heroId)).resources[0].current).toBe(1);
        });
        await step(38, 'Resolver a concentração da magia ativa', async () => {
            const rules = await disclosure(player, 'Condições e concentração');
            await expect(rules.locator('p').filter({ hasText: 'Concentrando em' })).toContainText(spell, wait);
            await field(rules, 'CD do teste de concentração').fill('100');
            const resolved = await command(player, characterCommand, () => button(rules, 'Solicitar teste de concentração').click());
            expect(resolved.maintained).toBe(false);
            await expect(rules.locator('p').filter({ hasText: 'Concentrando em' })).toHaveCount(0, wait);
            await button(player, 'Fechar ficha').click();
        }, true);
        await step(39, 'Executar uma macro estruturada com a ficha atribuída', async () => {
            await field(master, 'Nome da nova macro').fill(macro);
            await field(master, 'Formato da nova macro').selectOption('structured');
            await field(master, 'Escopo da nova macro').selectOption('shared_room');
            const action = master.getByRole('group', { name: 'Passo 1', exact: true });
            await action.getByRole('combobox', { name: 'Tipo de ação' }).selectOption('sheet-check');
            await action.getByRole('combobox', { name: 'Tipo de teste' }).selectOption('skill');
            await action.getByRole('combobox', { name: 'Perícia', exact: true }).selectOption('athletics');
            const { macroId } = await command(master, '/macros', () => button(master, 'Criar macro').click());
            await button(player, `Executar macro ${macro}`).click();
            const dialog = player.getByRole('dialog', { name: 'Executar macro estruturada' });
            await field(dialog, 'Personagem da macro').selectOption(String(heroId));
            const execution = await command(player, `/macros/${macroId}/executar`, () => button(dialog, 'Executar macro').click());
            expect(execution.actions).toEqual([expect.objectContaining({ type: 'sheet-check' })]);
            await expect(player.locator('.chat-message-roll').filter({ hasText: `${hero} · Atletismo` })).toHaveCount(1, wait);
        });
        await step(40, 'Fazer um descanso longo pela ficha', async () => {
            await openSheet(player, heroId, hero);
            const recovery = await disclosure(player, 'Dados de vida, descansos e recursos');
            player.once('dialog', dialog => dialog.accept());
            const rested = await command(player, characterCommand, () => button(recovery, 'Fazer descanso longo').click());
            expect(rested.summary.hp_before).toBeLessThan(24);
            expect(rested.summary.hp_after).toBe(24);
        });
        await step(41, 'Confirmar recuperação de PV, contador e espaço de magia', async () => {
            await player.getByRole('tab', { name: 'Contadores' }).click();
            await expect(field(player, 'Recurso atual')).toHaveValue('2', wait);
            await player.getByRole('tab', { name: 'Magias' }).click();
            await expect(field(player, 'Espaços gastos nível 1')).toHaveValue('0', wait);
            await button(player, 'Fechar ficha').click();
            for (const page of pages) await expect(character(page, heroId)).toContainText('PV 24/24', wait);
        });
        await step(42, 'Reverter uma alteração de PV como mestre', async () => {
            await openSheet(master, heroId, hero);
            await select(master, 'Ação de pontos de vida').selectOption('damage');
            await field(master, 'Quantidade de PV').fill('3');
            const changed = await command(master, characterCommand, () => button(master, 'Aplicar alteração de PV').click());
            expect(changed.summary.hp).toBe(21);
            await expect(field(master, 'PV atual')).toHaveValue('21', wait);
            const reverted = await command(master, characterCommand, () => button(master, 'Reverter última alteração de PV').click());
            expect(reverted.summary.hp).toBe(24);
            await button(master, 'Fechar ficha').click();
            for (const page of pages) await expect(character(page, heroId)).toContainText('PV 24/24', wait);
        });
        await step(47, 'Recarregar e verificar ficha, persona e combate', async () => {
            await Promise.all(pages.map(page => page.reload(navigation)));
            for (const page of pages) {
                await expect(character(page, heroId)).toContainText('PV 24/24', wait);
                await expect(page.getByText('Combate · Rodada 1', { exact: true })).toBeVisible(wait);
            }
            await expect(persona(player)).toHaveValue(String(heroId), wait);
            await observer.goto(mapPath, navigation);
            await openMapInspector(observer);
            await expect(observer.getByTestId(tokenTestId)).toContainText('PV 24/24', wait);
            await observer.goto(roomPath, navigation);
        });
        await step(48, 'Reconectar o jogador B e sincronizar mensagem perdida', async () => {
            const offlineMessage = `O barco atracou durante a queda ${suffix}.`;
            await observerContext.setOffline(true);
            try {
                await expect.poll(() => observer.evaluate(() => navigator.onLine)).toBe(false);
                await send(master, 'public', offlineMessage);
                await expect(chat(player, offlineMessage)).toBeVisible(wait);
                await expect(chat(observer, offlineMessage)).toHaveCount(0);
            } finally {
                await observerContext.setOffline(false);
            }
            await expect.poll(() => observer.evaluate(() => navigator.onLine)).toBe(true);
            await expect(chat(observer, offlineMessage)).toHaveCount(1, wait);
        });
        await step(49, 'Paginar o histórico anterior e manter as audiências', async () => {
            const first = `Entrada do diário ${suffix} 1.`;
            const last = `Entrada do diário ${suffix} 52.`;
            await master.evaluate(async ({ roomPath, suffix }) => {
                // These filler messages establish a second page. The history interaction is performed in the UI.
                const cookie = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='));
                if (!cookie) throw new Error('A sessão do mestre não recebeu o cookie XSRF.');
                for (let index = 1; index <= 52; index++) {
                    const response = await fetch(`${roomPath}/mensagens`, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) },
                        body: JSON.stringify({ body: `Entrada do diário ${suffix} ${index}.`, message_type: 'public', idempotency_key: crypto.randomUUID() }),
                    });
                    if (!response.ok) throw new Error(`Entrada ${index}: HTTP ${response.status}`);
                }
            }, { roomPath, suffix });
            for (const page of [player, observer]) {
                await page.reload(navigation);
                await expect(chat(page, last)).toHaveCount(1, wait);
                await expect(chat(page, first)).toHaveCount(0);
                await button(page, 'Carregar mensagens anteriores').click();
                await expect(chat(page, first)).toHaveCount(1, wait);
                await expect(chat(page, last)).toHaveCount(1);
            }
            await expect(roll(player, restrictedDice)).toHaveCount(1, wait);
            await expect(roll(observer, restrictedDice)).toHaveCount(0);
            await expect(chat(player, privateMessage)).toHaveCount(1);
            await expect(chat(observer, privateMessage)).toHaveCount(0);
        });
        await step(50, 'Recusar alteração de ficha por jogador sem permissão', async () => {
            const before = await sheetProjection(master, roomPath, heroId);
            await expect(button(character(observer, heroId), 'Interpretar')).toHaveCount(0);
            const cookie = (await observerContext.cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
            expect(cookie).toBeDefined();
            const denied = await observer.request.post(roomPath + characterCommand, {
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(cookie!.value) },
                data: { action: 'damage', character_id: heroId, expected_revision: before.revision, amount: 3, idempotency_key: randomUUID() },
            });
            expect(denied.status()).toBe(403);
            expect(await sheetProjection(master, roomPath, heroId)).toMatchObject({ revision: before.revision, hp_current: 24 });
            await expect(character(master, heroId)).toContainText('PV 24/24', wait);
        }, true);
        expect(ledger.filter(row => row.status === 'PASS')).toHaveLength(46);
    } finally {
        const result = info.outputPath('beta-acceptance.json');
        await writeFile(result, JSON.stringify({ browser: browserName, viewport, roles, steps: ledger }, null, 2));
        await info.attach('beta-acceptance', { path: result, contentType: 'application/json' });
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
