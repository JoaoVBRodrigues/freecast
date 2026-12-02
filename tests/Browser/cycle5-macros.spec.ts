import { expect, test, type Locator, type Page } from '@playwright/test';

const password = 'MacroCiclo5Freecast2026!';
const wait = { timeout: 20_000 };
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, name: string) => scope.getByLabel(name, { exact: true });
const step = (scope: Page | Locator, index: number) => scope.getByRole('group', { name: `Passo ${index}`, exact: true });

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function command(page: Page, method: string, path: string, action: () => Promise<unknown>) {
    const [response] = await Promise.all([
        page.waitForResponse(response => response.request().method() === method && new URL(response.url()).pathname.endsWith(path)),
        action(),
    ]);
    expect(response.ok(), response.ok() ? undefined : await response.text()).toBe(true);
    return response.json();
}

test('Ciclo 5 etapa 39 executa macro estruturada com ficha autorizada e conserva os passos', async ({ browser, browserName, page: master }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 5 em Chromium');
    test.setTimeout(240_000);
    const suffix = Date.now();
    const room = `Torre de Marés ${suffix}`;
    const runnerName = 'Jogadora das marés';
    const character = 'Guia das marés';
    const macro = 'Sondagemdasmarés';
    const message = 'O guia observa a maré antes de zarpar.';
    const roll = '1d8+2';
    const chatMessage = (page: Page) => page.locator('.chat-message').filter({ hasText: message });
    const dice = (page: Page) => page.locator('.chat-message-roll').filter({ hasText: `/r ${roll} =` });
    const check = (page: Page) => page.locator('.chat-message-roll').filter({ hasText: `${character} · Atletismo` });
    const run = (page: Page) => button(page, `Executar macro ${macro}`);
    const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    let macroId = 0;
    let characterId = 0;

    try {
        for (const page of [master, player, observer]) {
            page.setDefaultTimeout(25_000);
            await page.setViewportSize({ width: 1366, height: 900 });
        }

        await test.step('Cria mesa, associa a ficha D&D 2024 e conecta dois jogadores', async () => {
            await master.goto('/register');
            await register(master, `mestre-macro5-${suffix}@freecast.test`, 'Mestre das marés');
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.goto('/mesas/nova');
            await field(master, 'Nome da mesa').fill(room);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await field(master, 'Senha da mesa').fill(password);
            await button(master, 'Criar mesa').click();
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            const roomPath = new URL(master.url()).pathname;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();

            for (const [index, page, name] of [[0, player, runnerName], [1, observer, 'Observador das marés']] as const) {
                const { id } = await command(master, 'POST', '/convites', () => button(master, 'Criar convite').click());
                await page.goto(await field(master, `Link do convite ${id}`).inputValue());
                await page.getByRole('link', { name: 'Criar conta' }).click();
                await register(page, `jogador-macro5-${index}-${suffix}@freecast.test`, name);
                await expect(page.getByRole('heading', { name: `Convite para ${room}` })).toBeVisible(wait);
                await button(page, 'Aceitar convite').click();
                await expect(page.getByRole('link', { name: `Mesa: ${room}` })).toBeVisible(wait);
            }

            await master.goto(roomPath);
            await button(master, 'Novo personagem').click();
            await field(master, 'Modelo da ficha').selectOption('dnd5e-2024');
            await field(master, 'Nome do personagem').fill(character);
            await field(master, 'Força').fill('16');
            await master.getByLabel('Jogador responsável').selectOption({ label: runnerName });
            await field(master, 'Nome e PV visíveis à mesa').check();
            ({ characterId } = await command(master, 'POST', '/personagens/comandos', () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
        });

        await test.step('Cria, reordena e edita os passos da macro compartilhada', async () => {
            await field(master, 'Nome da nova macro').fill(macro);
            await field(master, 'Formato da nova macro').selectOption('structured');
            await field(master, 'Escopo da nova macro').selectOption('shared_room');
            await field(step(master, 1), 'Texto da mensagem').fill(message);
            await button(master, 'Adicionar passo').click();
            await step(master, 2).getByRole('combobox', { name: 'Tipo de ação' }).selectOption('roll');
            await field(step(master, 2), 'Expressão de dados').fill(roll);
            await button(master, 'Adicionar passo').click();
            await step(master, 3).getByRole('combobox', { name: 'Tipo de ação' }).selectOption('sheet-check');
            await step(master, 3).getByRole('combobox', { name: 'Tipo de teste' }).selectOption('skill');
            await step(master, 3).getByRole('combobox', { name: 'Perícia', exact: true }).selectOption('athletics');
            await button(master, 'Subir passo 2').click();
            await button(master, 'Adicionar passo').click();
            await field(step(master, 4), 'Texto da mensagem').fill('Rascunho descartado');
            ({ macroId } = await command(master, 'POST', '/macros', () => button(master, 'Criar macro').click()));

            await expect(run(player)).toBeVisible(wait);
            await button(master, `Editar macro ${macro}`).click();
            const editor = master.getByRole('dialog', { name: 'Editar macro estruturada' });
            await expect(field(step(editor, 1), 'Expressão de dados')).toHaveValue(roll);
            await button(editor, 'Descer passo 1').click();
            await button(editor, 'Remover passo 4').click();
            await command(master, 'PATCH', `/macros/${macroId}`, () => button(editor, 'Salvar macro').click());
            await expect(editor).toBeHidden(wait);
        });

        await test.step('Executa com o personagem autorizado e confere as audiências do chat', async () => {
            await run(observer).click();
            const blocked = observer.getByRole('dialog', { name: 'Executar macro estruturada' });
            await expect(blocked.getByText('Nenhuma ficha D&D 2024 autorizada.')).toBeVisible(wait);
            await expect(button(blocked, 'Executar macro')).toBeDisabled();
            await button(blocked, 'Fechar Executar macro estruturada').click();

            await player.reload();
            await run(player).click();
            const dialog = player.getByRole('dialog', { name: 'Executar macro estruturada' });
            await field(dialog, 'Personagem da macro').selectOption(String(characterId));
            const execution = await command(player, 'POST', `/macros/${macroId}/executar`, () => button(dialog, 'Executar macro').click());
            expect(execution.actions.map((action: { type: string }) => action.type)).toEqual(['message', 'roll', 'sheet-check']);
            await expect(dialog).toBeHidden(wait);

            for (const page of [master, player, observer]) {
                await expect(chatMessage(page)).toHaveCount(1, wait);
                await expect(dice(page)).toHaveCount(1, wait);
            }
            await expect(check(player)).toContainText('/r 1d20+3 =', wait);
            await expect(check(master)).toBeVisible(wait);
            await expect(check(observer)).toHaveCount(0);
            const path = info.outputPath('ciclo5-macro-teste-de-ficha.png');
            await check(player).screenshot({ path });
            await info.attach('Resultado do teste tipado de ficha', { path, contentType: 'image/png' });
        });

        await test.step('Reabre a macro salva e verifica a persistência dos resultados no chat', async () => {
            await Promise.all([master, player, observer].map(page => page.reload()));
            await expect(chatMessage(observer)).toHaveCount(1, wait);
            await expect(dice(observer)).toHaveCount(1, wait);
            await expect(check(player)).toHaveCount(1, wait);
            await expect(check(observer)).toHaveCount(0);
            await button(master, `Editar macro ${macro}`).click();
            const editor = master.getByRole('dialog', { name: 'Editar macro estruturada' });
            await expect(field(step(editor, 1), 'Texto da mensagem')).toHaveValue(message);
            await expect(field(step(editor, 2), 'Expressão de dados')).toHaveValue(roll);
            await expect(step(editor, 3).getByRole('combobox', { name: 'Perícia', exact: true })).toHaveValue('athletics');
            await expect(step(editor, 4)).toHaveCount(0);
        });
    } finally {
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
