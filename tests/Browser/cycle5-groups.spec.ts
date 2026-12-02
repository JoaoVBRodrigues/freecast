import { expect as playwrightExpect, test, type Locator, type Page } from '@playwright/test';

const expect = playwrightExpect.configure({ timeout: 20_000 });
const password = 'Ciclo5Grupos2026!';
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, name: string) => scope.getByLabel(name, { exact: true });
const dialog = (page: Page) => page.getByRole('dialog', { name: 'Grupos privados' });

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

test('Ciclo 5 etapa 22 isola chat, dados e histórico do grupo entre três sessões', async ({ browser, browserName, page: owner }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 5 em Chromium');
    test.setTimeout(240_000);
    const suffix = Date.now();
    const room = 'Mesa dos grupos ' + suffix;
    const group = 'Conselho da enseada';
    const message = 'A senha sintética fica sob a lanterna.';
    const second = 'A vigia já chegou ao cais.';
    const playerName = 'Vigia da enseada';
    const observerName = 'Visitante da enseada';
    const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    const frames: string[] = [];

    try {
        await owner.goto('/register');
        await register(owner, 'grupo-mestre-' + suffix + '@freecast.test', 'Mestre da enseada');
        await expect(owner.getByRole('heading', { name: 'Início' })).toBeVisible();
        await owner.goto('/mesas/nova');
        await field(owner, 'Nome da mesa').fill(room);
        await owner.getByRole('radio', { name: 'Com senha' }).check();
        await field(owner, 'Senha da mesa').fill(password);
        await button(owner, 'Criar mesa').click();
        await expect(button(owner, 'Novo personagem')).toBeVisible();
        const roomPath = new URL(owner.url()).pathname;
        const groupsPath = roomPath + '/grupos-privados';
        await owner.getByRole('link', { name: 'Convidar jogadores' }).click();

        for (const [page, name, index] of [[player, playerName, 0], [observer, observerName, 1]] as const) {
            const [response] = await Promise.all([
                owner.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith('/convites')),
                button(owner, 'Criar convite').click(),
            ]);
            expect(response.ok()).toBeTruthy();
            const { id } = await response.json();
            await page.goto(await field(owner, 'Link do convite ' + id).inputValue());
            await page.getByRole('link', { name: 'Criar conta' }).click();
            await register(page, 'grupo-' + index + '-' + suffix + '@freecast.test', name);
            await expect(page.getByRole('heading', { name: 'Convite para ' + room })).toBeVisible();
            await button(page, 'Aceitar convite').click();
            await expect(page.getByRole('link', { name: 'Mesa: ' + room })).toBeVisible();
        }

        await Promise.all([owner, player, observer].map(async page => {
            page.on('websocket', socket => socket.on('framereceived', frame => frames.push(frame.payload.toString())));
            await page.goto(roomPath);
            await button(page, 'Grupos privados').click();
            await expect(dialog(page).getByText('Nenhum grupo disponível.')).toBeVisible();
        }));

        let groupId = 0;
        await test.step('Cria o grupo e reconhece a notificação ao jogador A', async () => {
            await button(dialog(owner), 'Criar grupo').click();
            await field(dialog(owner), 'Nome do grupo').fill(group);
            await dialog(owner).getByRole('checkbox', { name: playerName }).check();
            const [response] = await Promise.all([
                owner.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname === groupsPath),
                button(dialog(owner), 'Salvar grupo').click(),
            ]);
            expect(response.ok()).toBeTruthy();
            groupId = (await response.json()).groupId;
            await expect(dialog(player).getByRole('combobox', { name: 'Grupo', exact: true })).toHaveValue(String(groupId), { timeout: 25_000 });
            await expect(dialog(observer).getByText('Nenhum grupo disponível.')).toBeVisible();
        });

        const historyPath = groupsPath + '/' + groupId + '/mensagens';
        await test.step('Entrega mensagem e rolagem somente na leitura autorizada', async () => {
            await field(dialog(owner), 'Mensagem ao grupo').fill(message);
            await button(dialog(owner), 'Enviar ao grupo').click();
            await expect(dialog(player).getByText(message)).toBeVisible({ timeout: 25_000 });
            await dialog(player).getByRole('combobox', { name: 'Tipo de mensagem', exact: true }).selectOption('roll');
            await field(dialog(player), 'Expressão de dados').fill('2+5');
            await button(dialog(player), 'Enviar ao grupo').click();
            await expect(dialog(owner).getByText('2+5 = 7')).toBeVisible({ timeout: 25_000 });
            await expect(dialog(observer).getByText(message)).toHaveCount(0);
            expect((await observer.request.get(historyPath)).status()).toBe(404);
            const replay = await player.request.get(roomPath + '/eventos');
            expect(replay.ok()).toBeTruthy();
            expect(await replay.text()).toContain('private-chat.changed');
            expect(await (await observer.request.get(roomPath + '/eventos')).text()).not.toContain('private-chat.changed');
            expect(frames.join('\n')).toContain('private-chat.changed');
            expect(frames.join('\n')).not.toContain(message);
            expect(frames.join('\n')).not.toContain(group);
            await player.screenshot({ path: info.outputPath('ciclo5-grupo-rolagem.png') });
        });

        await test.step('Revoga a sessão aberta e protege o histórico após recarga e nova inclusão', async () => {
            await button(dialog(owner), 'Editar participantes').click();
            await dialog(owner).getByRole('checkbox', { name: playerName }).uncheck();
            await button(dialog(owner), 'Salvar grupo').click();
            await expect(dialog(player).getByText('Nenhum grupo disponível.')).toBeVisible({ timeout: 25_000 });
            expect((await player.request.get(historyPath)).status()).toBe(404);
            await player.reload();
            await button(player, 'Grupos privados').click();
            await expect(dialog(player).getByText('Nenhum grupo disponível.')).toBeVisible();
            await field(dialog(owner), 'Mensagem ao grupo').fill(second);
            await button(dialog(owner), 'Enviar ao grupo').click();
            await expect(dialog(owner).getByText(second)).toBeVisible();
            await button(dialog(owner), 'Editar participantes').click();
            await dialog(owner).getByRole('checkbox', { name: playerName }).check();
            await button(dialog(owner), 'Salvar grupo').click();
            await expect(dialog(player).getByText('Nenhuma mensagem disponível.')).toBeVisible({ timeout: 25_000 });
            await expect(dialog(player).getByText(message)).toHaveCount(0);
            await expect(dialog(player).getByText(second)).toHaveCount(0);
            await player.screenshot({ path: info.outputPath('ciclo5-grupo-nova-participacao.png') });
        });
    } finally {
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
