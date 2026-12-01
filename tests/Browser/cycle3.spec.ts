import { expect, test, type Page } from '@playwright/test';

const password = 'Ciclo3Freecast2026!';
const wait = { timeout: 20_000 };
const button = (page: Page, name: string) => page.getByRole('button', { name, exact: true });
const field = (page: Page, label: string) => page.getByLabel(label, { exact: true });
const character = (page: Page, id: number) => page.locator(`[data-character-id="${id}"]`);

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function command(page: Page, action: () => Promise<unknown>, suffix = '/personagens/comandos') {
    const [response] = await Promise.all([
        page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith(suffix)),
        action(),
    ]);
    expect(response.ok(), await response.text()).toBeTruthy();
    return response.json();
}

async function openNewCharacter(page: Page, name: string, maximum: number, current: number) {
    await button(page, 'Novo personagem').click();
    await field(page, 'Modelo da ficha').selectOption('dnd5e-2024');
    await field(page, 'Nome do personagem').fill(name);
    await field(page, 'PV máximo').fill(String(maximum));
    await field(page, 'PV atual').fill(String(current));
    await field(page, 'Nome e PV visíveis à mesa').check();
}

test('Ciclo 3 pela mesa privada: armas, dano, descansos e histórico', async ({ browser, browserName, page: master }) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 3 em Chromium');
    test.setTimeout(240_000);
    const suffix = String(Date.now());
    const roomName = `Mesa da Fortaleza ${suffix}`;
    const names = ['Rosa do Ciclo 3', 'Ivo do Ciclo 3'];
    const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    const pages = [master, player, observer];
    for (const page of pages) {
        page.setDefaultTimeout(25_000);
        await page.setViewportSize({ width: 1366, height: 850 });
    }
    let roomPath = '';
    let attackerId = 0;
    let targetId = 0;
    let criticalTotal = 0;
    const privateText = `Recado de teste reservado ${suffix}`;
    const card = (page: Page, expression: string) => page.locator('.chat-message-roll').filter({ hasText: `/r ${expression} =` });

    try {
        await test.step('Mesa protegida com mestre e dois jogadores em sessões independentes', async () => {
            await master.goto('/register');
            await register(master, `mestre-c3-${suffix}@freecast.test`, 'Mestre do Ciclo 3');
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.goto('/mesas/nova');
            await field(master, 'Nome da mesa').fill(roomName);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await field(master, 'Senha da mesa').fill(password);
            await button(master, 'Criar mesa').click();
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            roomPath = new URL(master.url()).pathname;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();

            for (const [index, page] of [player, observer].entries()) {
                const { id } = await command(master, () => button(master, 'Criar convite').click(), '/convites');
                await page.goto(await field(master, `Link do convite ${id}`).inputValue());
                await expect(page).toHaveURL(/\/login$/);
                await page.getByRole('link', { name: 'Criar conta' }).click();
                await register(page, `jogador-c3-${index}-${suffix}@freecast.test`, names[index]);
                await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
                await button(page, 'Aceitar convite').click();
                await expect(page.getByRole('link', { name: `Mesa: ${roomName}` })).toBeVisible(wait);
            }
            await master.goto(roomPath);
        });

        await test.step('Arma, dados de vida, magia e recurso salvos na ficha D&D 2024', async () => {
            await openNewCharacter(master, 'Sentinela', 24, 10);
            await field(master, 'Nível').fill('3');
            await field(master, 'Força').fill('16');
            await field(master, 'Constituição').fill('14');
            await master.getByText('Armas e ataques', { exact: true }).click();
            await button(master, 'Adicionar arma').click();
            await field(master, 'Nome da arma').fill('Lâmina de treino');
            await field(master, 'Dados de dano').fill('1d4');
            await field(master, 'Tipo de dano da arma').selectOption('slashing');
            await field(master, 'Proficiente com a arma').check();
            await master.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
            await button(master, 'Adicionar dado de vida').click();
            await field(master, 'Classe do dado de vida').fill('Guerreiro');
            await field(master, 'Total de dados de vida').fill('3');
            await master.getByRole('tab', { name: 'Contadores' }).click();
            await button(master, 'Adicionar recurso').click();
            await field(master, 'Nome do recurso').fill('Fôlego');
            await field(master, 'Recurso máximo').fill('2');
            await field(master, 'Recurso atual').fill('2');
            await field(master, 'Descanso do contador').selectOption('short');
            await field(master, 'Reposição do contador').selectOption('full');
            await master.getByRole('tab', { name: 'Magias' }).click();
            await button(master, 'Configurar espaços nível 1').click();
            await field(master, 'Espaços totais nível 1').fill('2');
            await button(master, 'Nova magia 1').click();
            await field(master, 'Nome da magia').fill('Sinal da sentinela');
            await field(master, 'Preparada').check();
            await button(master, 'Concluir edição da magia').click();
            await master.getByLabel('Jogador responsável').selectOption({ label: names[0] });
            ({ characterId: attackerId } = await command(master, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);

            await openNewCharacter(master, 'Guardião', 30, 30);
            ({ characterId: targetId } = await command(master, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
            for (const page of pages) {
                await expect(character(page, attackerId)).toContainText('PV 10/24', wait);
                await expect(character(page, targetId)).toContainText('PV 30/30', wait);
            }
        });

        await test.step('Jogador rola arma salva. Apenas autor e mestre recebem os cartões', async () => {
            await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
            await player.getByText('Armas e ataques', { exact: true }).click();
            await expect(field(player, 'Nome da arma')).toHaveValue('Lâmina de treino');
            await expect(button(player, 'Reverter última alteração de PV')).toHaveCount(0);
            const attack = await command(player, () => button(player, 'Rolar ataque com vantagem').click());
            expect(attack.result.expression).toBe('2d20kh1+5');
            const damage = await command(player, () => button(player, 'Rolar dano da arma').click());
            expect(damage.result.expression).toBe('1d4+3');
            const critical = await command(player, () => button(player, 'Rolar dano crítico').click());
            expect(critical.result.expression).toBe('2d4+3');
            criticalTotal = critical.result.total;
            await expect(player.getByRole('status').filter({ hasText: 'Rolagem publicada para você e para o mestre.' })).toBeVisible(wait);
            await button(player, 'Fechar ficha').click();
            for (const page of [player, master]) {
                await expect(card(page, attack.result.expression)).toContainText('Lâmina de treino', wait);
                await expect(card(page, attack.result.expression)).toContainText('Mantidos:', wait);
                await expect(card(page, damage.result.expression)).toContainText('Lâmina de treino', wait);
                await expect(card(page, critical.result.expression)).toContainText('Lâmina de treino', wait);
            }
            await expect(button(player, 'Aplicar dano do cartão')).toHaveCount(0);
            await expect(observer.locator('.chat-message-roll')).toHaveCount(0);
            const token = (await player.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
            expect(token).toBeDefined();
            const denied = await player.request.post(`${roomPath}/personagens/comandos`, {
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token!.value) },
                data: { action: 'undo-health', character_id: attackerId, expected_revision: 1, idempotency_key: globalThis.crypto.randomUUID() },
            });
            expect(denied.status()).toBe(403);
            const image = test.info().outputPath('cartao-critico-mestre.png');
            await card(master, '2d4+3').screenshot({ path: image });
            await test.info().attach('cartao-critico-mestre', { path: image, contentType: 'image/png' });
        });

        await test.step('Mestre aplica dano do cartão ao alvo e reverte a alteração de PV', async () => {
            await card(master, '2d4+3').getByRole('button', { name: 'Aplicar dano do cartão', exact: true }).click();
            const dialog = master.getByRole('dialog', { name: 'Aplicar dano da rolagem' });
            await expect(dialog.getByLabel('Alvo do dano')).toHaveCSS('background-color', 'rgb(36, 36, 36)');
            await dialog.getByLabel('Alvo do dano').selectOption(String(targetId));
            const applied = await command(master, () => dialog.getByRole('button', { name: 'Aplicar dano', exact: true }).click());
            expect(applied.summary.hp).toBe(30 - criticalTotal);
            for (const page of pages) await expect(character(page, targetId)).toContainText(`PV ${30 - criticalTotal}/30`, wait);
            await expect(observer.locator('.chat-message-roll')).toHaveCount(0);

            await character(master, targetId).getByRole('button', { name: 'Guardião' }).click();
            const reverted = await command(master, () => button(master, 'Reverter última alteração de PV').click());
            expect(reverted.summary.hp).toBe(30);
            await expect(field(master, 'PV atual')).toHaveValue('30', wait);
            await button(master, 'Fechar ficha').click();
            for (const page of pages) await expect(character(page, targetId)).toContainText('PV 30/30', wait);
        });

        await test.step('Descansos recuperam PV e atualizam dados de vida com persistência', async () => {
            await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
            await player.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
            await expect(field(player, 'Classe do dado de vida')).toHaveValue('Guerreiro');
            await expect(field(player, 'Recurso para gastar')).toHaveCSS('color', 'rgb(238, 238, 238)');
            await expect(field(player, 'Recurso para gastar')).toHaveCSS('background-color', 'rgb(36, 36, 36)');
            await field(player, 'Recurso para gastar').selectOption('0');
            const spend = await command(player, () => button(player, 'Gastar recurso').click());
            expect(spend.summary.resource_after).toBe(1);
            await expect(player.getByRole('status').filter({ hasText: 'Fôlego: 2 → 1.' })).toBeVisible(wait);
            await field(player, 'Magia para conjurar').selectOption('0');
            await field(player, 'Espaço para gastar').selectOption('1');
            const cast = await command(player, () => button(player, 'Conjurar magia salva').click());
            expect(cast.summary.spell_name).toBe('Sinal da sentinela');
            expect(cast.summary.slot_level).toBe(1);
            await expect(player.getByRole('status').filter({ hasText: 'Sinal da sentinela conjurada' })).toBeVisible(wait);
            await field(player, 'Dados a gastar no descanso').fill('1');
            player.once('dialog', dialog => dialog.accept());
            const short = await command(player, () => button(player, 'Fazer descanso curto').click());
            expect(short.summary.hp_before).toBe(10);
            expect(short.summary.hit_dice_healing).toHaveLength(1);
            const recovered = short.summary.hit_dice_healing[0].roll.total + 2;
            expect(short.summary.hp_after).toBe(10 + recovered);
            expect(short.summary.resources_restored).toEqual([expect.objectContaining({ resource_name: 'Fôlego', resource_after: 2 })]);
            await expect(field(player, 'Dados de vida gastos')).toHaveValue('1', wait);
            await expect(character(observer, attackerId)).toContainText(`PV ${10 + recovered}/24`, wait);

            player.once('dialog', dialog => dialog.accept());
            const long = await command(player, () => button(player, 'Fazer descanso longo').click());
            expect(long.summary.hp_after).toBe(24);
            expect(long.summary.hit_dice_restored).toBe(1);
            expect(long.summary.spell_slots_restored).toBe(1);
            await expect(field(player, 'Dados de vida gastos')).toHaveValue('0', wait);
            await player.reload();
            await expect(character(player, attackerId)).toContainText('PV 24/24', wait);
            await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
            await player.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
            await expect(field(player, 'Dados de vida gastos')).toHaveValue('0');
            const image = test.info().outputPath('descanso-persistido.png');
            await player.getByText('Dados de vida, descansos e recursos', { exact: true }).locator('..').screenshot({ path: image });
            await test.info().attach('descanso-persistido', { path: image, contentType: 'image/png' });
            await button(player, 'Fechar ficha').click();
        });

        await test.step('A conversa pagina mensagens anteriores sem expor conteúdo privado', async () => {
            await field(master, 'Digite uma mensagem').fill('/r 1d20+50');
            await command(master, () => button(master, 'Enviar mensagem').click(), '/mensagens');
            for (const page of pages) await expect(card(page, '1d20+50')).toHaveCount(1, wait);
            await field(master, 'Tipo da mensagem').selectOption('private');
            await field(master, 'Destinatário da mensagem privada').selectOption({ label: names[0] });
            await field(master, 'Digite uma mensagem').fill(privateText);
            await command(master, () => button(master, 'Enviar mensagem').click(), '/mensagens');
            await expect(player.getByText(privateText, { exact: true })).toBeVisible(wait);

            // Fill one page through the authenticated browser endpoint without adding UI click delays.
            await master.evaluate(async ({ roomPath, suffix }) => {
                const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='));
                if (!token) throw new Error('O navegador não tem o token XSRF da sessão.');
                for (let index = 1; index <= 52; index++) {
                    const result = await fetch(`${roomPath}/mensagens`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token.slice('XSRF-TOKEN='.length)) },
                        body: JSON.stringify({ body: `Registro ${suffix} · ${index}`, message_type: 'public', idempotency_key: crypto.randomUUID() }),
                    });
                    if (!result.ok) throw new Error(`Mensagem ${index}: HTTP ${result.status}`);
                }
            }, { roomPath, suffix });

            await Promise.all([player.reload(), observer.reload()]);
            for (const page of [player, observer]) {
                const first = page.getByText(`Registro ${suffix} · 1`, { exact: true });
                const load = button(page, 'Carregar mensagens anteriores');
                await expect(page.getByText(`Registro ${suffix} · 52`, { exact: true })).toBeAttached(wait);
                await expect(first).toHaveCount(0);
                await load.click();
                await expect(first).toHaveCount(1, wait);
                await expect(load).toHaveCount(0);
            }
            await expect(player.getByText(privateText, { exact: true })).toHaveCount(1);
            await expect(observer.getByText(privateText, { exact: true })).toHaveCount(0);
            await expect(observer.locator('.chat-message-roll')).toHaveCount(1);
            await expect(card(observer, '1d20+50')).toHaveCount(1);
        });
    } finally {
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
