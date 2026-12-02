import { expect, test, type Locator, type Page, type Request, type TestInfo } from '@playwright/test';

const password = 'Ciclo4cFreecast2026!';
const wait = { timeout: 20_000 };
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, label: string) => scope.getByLabel(label, { exact: true });
const character = (page: Page, id: number) => page.locator(`[data-character-id="${id}"]`);
const message = (page: Page, body: string) => page.locator('.chat-message').filter({ has: page.getByText(body, { exact: true }) });
const persona = (page: Page) => field(page, 'Interpretar personagem ou NPC');

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function command(page: Page, path: string, action: () => Promise<unknown>) {
    const [response] = await Promise.all([
        page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith(path)),
        action(),
    ]);
    expect(response.ok(), response.ok() ? undefined : await response.text()).toBe(true);
    return response.json();
}

async function snapshot(page: Page, roomPath: string, id: number) {
    const response = await page.request.get(`${roomPath}/personagens`, { headers: { Accept: 'application/json' } });
    expect(response.ok()).toBe(true);
    return (await response.json()).characters.find((entry: { id: number }) => entry.id === id);
}

async function postAs(page: Page, url: string, data: Record<string, unknown>, idempotencyKey = globalThis.crypto.randomUUID()) {
    const cookie = (await page.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
    if (!cookie) throw new Error('A sessão de teste não recebeu o cookie XSRF.');
    return page.request.post(url, {
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(cookie.value) },
        data: { ...data, idempotency_key: idempotencyKey },
    });
}

async function capture(locator: Locator, info: TestInfo, name: string) {
    const path = info.outputPath(`${name}.png`);
    await locator.screenshot({ path });
    await info.attach(name, { path, contentType: 'image/png' });
}

async function openRules(page: Page, id: number, name: string) {
    await button(character(page, id), name).click();
    const heading = page.getByText('Condições e concentração', { exact: true });
    await heading.click();
    return heading.locator('..');
}

test('Ciclo 4C em três sessões com condições, concentração e personas', async ({ browser, browserName, page: master }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 4C em Chromium');
    test.setTimeout(300_000);
    const suffix = Date.now();
    const ownerName = 'Jogadora do Ciclo 4C';
    const observerName = 'Observador do Ciclo 4C';
    const masterName = 'Mestre do Ciclo 4C';
    const hero = 'Vigia da ponte';
    const npc = 'Guarda das torres';
    const hiddenCondition = 'Marca velada do mestre';
    const roomName = `Mesa das Torres ${suffix}`;
    const [ownerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [owner, observer] = await Promise.all([ownerContext.newPage(), observerContext.newPage()]);
    const pages = [master, owner, observer];
    for (const page of pages) {
        page.setDefaultTimeout(25_000);
        await page.setViewportSize({ width: 1366, height: 850 });
    }
    let roomPath = '';
    let heroId = 0;
    let npcId = 0;
    const characterCommand = '/personagens/comandos';
    const combatCommand = '/combate/comandos';

    try {
        await test.step('Mesa privada, convites e fichas salvas em três contextos', async () => {
            await master.goto('/register');
            await register(master, `mestre-c4c-${suffix}@freecast.test`, masterName);
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.goto('/mesas/nova');
            await field(master, 'Nome da mesa').fill(roomName);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await field(master, 'Senha da mesa').fill(password);
            await button(master, 'Criar mesa').click();
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            roomPath = new URL(master.url()).pathname;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();
            for (const [page, index, name] of [[owner, 0, ownerName], [observer, 1, observerName]] as const) {
                const { id } = await command(master, '/convites', () => button(master, 'Criar convite').click());
                await page.goto(await field(master, `Link do convite ${id}`).inputValue());
                await page.getByRole('link', { name: 'Criar conta' }).click();
                await register(page, `jogador-c4c-${index}-${suffix}@freecast.test`, name);
                await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
                await button(page, 'Aceitar convite').click();
                await expect(page.getByRole('link', { name: `Mesa: ${roomName}` })).toBeVisible(wait);
            }
            await master.goto(roomPath);

            await button(master, 'Novo personagem').click();
            await field(master, 'Modelo da ficha').selectOption('dnd5e-2024');
            await field(master, 'Nome do personagem').fill(hero);
            await field(master, 'Constituição').fill('14');
            await field(master, 'PV máximo').fill('24');
            await field(master, 'PV atual').fill('24');
            await master.getByLabel('Jogador responsável').selectOption({ label: ownerName });
            await field(master, 'Nome e PV visíveis à mesa').check();
            ({ characterId: heroId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);

            await button(master, 'Novo personagem').click();
            await field(master, 'Nome do personagem').fill(npc);
            await field(master, 'NPC controlado pelo mestre').check();
            ({ characterId: npcId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
            await expect(character(master, npcId)).toContainText(npc, wait);
            for (const page of [owner, observer]) {
                await expect(character(page, heroId)).toContainText(hero, wait);
                await expect(character(page, npcId)).toHaveCount(0);
            }
        });

        await test.step('Condição nativa pública, condição personalizada privada, remoção e expiração', async () => {
            const rules = await openRules(master, heroId, hero);
            const conditionSelect = rules.getByRole('combobox', { name: /^Condição\b/ });
            await conditionSelect.selectOption('frightened');
            await field(rules, 'Duração em rodadas').fill('1');
            const native = await command(master, characterCommand, () => button(rules, 'Aplicar condição').click());
            await expect(rules.locator('.condition-list strong').filter({ hasText: 'Amedrontado' })).toBeVisible(wait);

            await conditionSelect.selectOption('custom');
            await field(rules, 'Nome personalizado').fill(hiddenCondition);
            await field(rules, 'Duração em rodadas').fill('');
            await rules.getByRole('combobox', { name: /^Visibilidade/ }).first().selectOption('masters');
            const hidden = await command(master, characterCommand, () => button(rules, 'Aplicar condição').click());
            expect(hidden.revision).toBe(native.revision + 1);
            const hiddenRow = rules.locator('.condition-list article').filter({ hasText: hiddenCondition });
            await expect(hiddenRow).toBeVisible(wait);
            await capture(rules.locator('.condition-list'), info, 'condicoes-mestre');

            const ownerRules = await openRules(owner, heroId, hero);
            await expect(ownerRules.locator('.condition-list strong').filter({ hasText: 'Amedrontado' })).toBeVisible(wait);
            await expect(ownerRules.locator('.condition-list')).not.toContainText(hiddenCondition);
            await capture(ownerRules.locator('.condition-list'), info, 'condicoes-proprietaria');
            const projected = await snapshot(observer, roomPath, heroId);
            expect(projected.can_edit).toBe(false);
            expect(projected.conditions).toEqual([expect.objectContaining({ name: 'Amedrontado', duration_rounds: 1, expires_round: 2 })]);
            const replay = await observer.request.get(`${roomPath}/eventos`);
            expect(replay.ok()).toBe(true);
            expect(await replay.text()).not.toContain(hiddenCondition);
            const denied = await postAs(observer, roomPath + characterCommand, {
                action: 'apply-condition', character_id: heroId, expected_revision: hidden.revision, condition_key: 'prone',
            });
            expect(denied.status()).toBe(403);

            await command(master, characterCommand, () => button(hiddenRow, 'Remover').click());
            await expect(hiddenRow).toHaveCount(0, wait);
            await button(master, 'Fechar ficha').click();
            await field(master, 'Personagem no combate').selectOption(String(heroId));
            await command(master, combatCommand, () => button(master, 'Adicionar ao combate').click());
            await command(master, combatCommand, () => button(master, 'Iniciar combate').click());
            await expect(master.getByText('Combate · Rodada 1', { exact: true })).toBeVisible(wait);
            await command(master, combatCommand, () => button(master, 'Próximo turno').click());
            await expect(master.getByText('Combate · Rodada 2', { exact: true })).toBeVisible(wait);
            await expect(ownerRules.locator('.condition-list article')).toHaveCount(0, wait);
            await observer.reload();
            await expect(character(observer, heroId)).toBeVisible(wait);
            expect((await snapshot(observer, roomPath, heroId)).conditions).toEqual([]);
            await button(owner, 'Fechar ficha').click();
        });

        await test.step('Concentração autoritativa com substituição, sucesso, falha e decisão do mestre', async () => {
            const rules = await openRules(owner, heroId, hero);
            const source = field(rules, 'Fonte da concentração');
            await source.fill('Sinal da ponte');
            const activationRequest = owner.waitForRequest(request =>
                request.method() === 'POST' && new URL(request.url()).pathname.endsWith(characterCommand)
                && request.postDataJSON().action === 'start-concentration');
            const started = await command(owner, characterCommand, () => button(rules, 'Ativar concentração').click());
            await expect(rules.getByText('Sinal da ponte', { exact: true })).toBeVisible(wait);
            const { idempotency_key: originalKey, ...activation } = (await activationRequest).postDataJSON();
            const replayed = await postAs(owner, roomPath + characterCommand, activation, originalKey);
            expect(replayed.ok()).toBe(true);
            expect(await replayed.json()).toMatchObject({ replayed: true, revision: started.revision });
            await source.fill('Véu do vigia');
            const replaced = await command(owner, characterCommand, () => button(rules, 'Ativar concentração').click());
            expect(replaced.revision).toBe(started.revision + 1);
            await expect(rules.getByText('Véu do vigia', { exact: true })).toBeVisible(wait);
            await expect(rules.getByText('Sinal da ponte', { exact: true })).toHaveCount(0);
            expect((await snapshot(observer, roomPath, heroId)).concentration).toMatchObject({ source_name: 'Véu do vigia', status: 'active' });

            await field(rules, 'CD do teste de concentração').fill('1');
            const saved = await command(owner, characterCommand, () => button(rules, 'Solicitar teste de concentração').click());
            expect(saved.result.expression).toBe('1d20+2');
            expect(saved.maintained).toBe(true);
            await field(rules, 'CD do teste de concentração').fill('100');
            const failed = await command(owner, characterCommand, () => button(rules, 'Solicitar teste de concentração').click());
            expect(failed.maintained).toBe(false);
            await expect(rules.getByText('Véu do vigia', { exact: true })).toHaveCount(0, wait);
            await button(owner, 'Fechar ficha').click();

            const masterRules = await openRules(master, heroId, hero);
            await field(masterRules, 'Fonte da concentração').fill('Escudo da torre');
            await masterRules.getByRole('combobox', { name: /^Visibilidade/ }).last().selectOption('masters');
            await command(master, characterCommand, () => button(masterRules, 'Ativar concentração').click());
            await expect(masterRules.getByText('Escudo da torre', { exact: true })).toBeVisible(wait);
            expect((await snapshot(observer, roomPath, heroId)).concentration).toBeNull();
            await capture(masterRules, info, 'concentracao-ativa');
            await command(master, characterCommand, () => button(masterRules, 'Mestre encerra').click());
            await expect(masterRules.getByText('Escudo da torre', { exact: true })).toHaveCount(0, wait);
            await master.reload();
            await expect(character(master, heroId)).toBeVisible(wait);
            expect((await snapshot(master, roomPath, heroId)).concentration).toMatchObject({ source_name: 'Escudo da torre', status: 'ended' });
        });

        await test.step('Persona ativa, ação e pensamento de NPC, recarga e reconexão', async () => {
            expect(await character(observer, heroId).count()).toBe(1);
            await expect(button(character(observer, heroId), 'Interpretar')).toHaveCount(0);
            await command(owner, characterCommand, () => button(character(owner, heroId), 'Interpretar').click());
            await expect(persona(owner)).toHaveValue(String(heroId), wait);
            await owner.reload();
            await expect(persona(owner)).toHaveValue(String(heroId), wait);
            await command(master, characterCommand, () => button(character(master, npcId), 'Interpretar').click());
            await expect(persona(master)).toHaveValue(String(npcId), wait);

            const unauthorized = await postAs(observer, `${roomPath}/mensagens`, {
                body: 'Mensagem de teste recusada', message_type: 'thought', persona_character_id: npcId,
            });
            expect(unauthorized.status()).toBe(403);
            const speech = `A ponte está livre ${suffix}`;
            await field(owner, 'Digite uma mensagem').fill(speech);
            await command(owner, '/mensagens', () => button(owner, 'Enviar mensagem').click());
            await expect(message(observer, speech).locator('header')).toContainText(hero, wait);
            const action = `Examina a ponte ${suffix}`;
            await field(owner, 'Tipo da mensagem').selectOption('action');
            await field(owner, 'Digite uma mensagem').fill(action);
            await command(owner, '/mensagens', () => button(owner, 'Enviar mensagem').click());
            for (const page of pages) {
                const card = message(page, action);
                await expect(card).toHaveClass(/chat-message-action/, wait);
                await expect(card.locator('header')).toContainText(hero);
            }

            const thought = `A patrulha atrasou ${suffix}`;
            await observerContext.setOffline(true);
            try {
                await expect.poll(() => observer.evaluate(() => navigator.onLine)).toBe(false);
                await field(master, 'Tipo da mensagem').selectOption('thought');
                await field(master, 'Digite uma mensagem').fill(thought);
                await command(master, '/mensagens', () => button(master, 'Enviar mensagem').click());
                await expect(message(owner, thought)).toHaveClass(/chat-message-thought/, wait);
            } finally {
                await observerContext.setOffline(false);
            }
            await expect(message(observer, thought)).toHaveCount(1, wait);
            await expect(message(observer, thought).locator('header')).toContainText(npc);
            await capture(message(observer, thought), info, 'pensamento-npc-reconectado');

            const history = await observer.request.get(`${roomPath}/historico`);
            expect(history.ok()).toBe(true);
            expect((await history.json()).messages).toEqual(expect.arrayContaining([
                expect.objectContaining({ author: ownerName, persona_name: hero, message_type: 'action', body: action }),
                expect.objectContaining({ author: masterName, persona_name: npc, message_type: 'thought', body: thought }),
            ]));
            await master.reload();
            await expect(persona(master)).toHaveValue(String(npcId), wait);
            await expect(message(master, thought).locator('header')).toContainText(npc, wait);
            await persona(master).selectOption({ label: 'Sem persona' });
            const narration = `O sino toca ${suffix}`;
            await field(master, 'Tipo da mensagem').selectOption('narration');
            await field(master, 'Digite uma mensagem').fill(narration);
            await command(master, '/mensagens', () => button(master, 'Enviar mensagem').click());
            await expect(message(observer, narration).locator('header')).toContainText(masterName, wait);
        });

        await test.step('Alteração concorrente preserva o rascunho e impede salvar com outra revisão', async () => {
            const before = await snapshot(master, roomPath, heroId);
            await button(character(owner, heroId), hero).click();
            await expect(button(owner, 'Salvar personagem')).toBeEnabled(wait);
            await field(owner, 'Constituição').fill('16');
            await expect(field(owner, 'Constituição')).toHaveValue('16');
            const damage = await postAs(master, roomPath + characterCommand, {
                action: 'damage', character_id: heroId, expected_revision: before.revision, amount: 2,
            });
            expect(damage.status()).toBe(200);
            const after = await damage.json();
            expect(after.revision).toBe(before.revision + 1);
            await expect(owner.getByRole('alert').filter({ hasText: 'A ficha salva mudou.' })).toBeVisible(wait);
            await expect(field(owner, 'Constituição')).toHaveValue('16');
            await expect(field(owner, 'PV atual')).toHaveValue('24');
            await expect(button(owner, 'Salvar personagem')).toBeDisabled();
            const saved = await snapshot(owner, roomPath, heroId);
            expect(saved).toMatchObject({ hp_current: 22, revision: after.revision, sheet_data: { abilities: { constitution: 14 } } });
            await button(owner, 'Fechar ficha').click();
            await button(character(owner, heroId), hero).click();
            await expect(field(owner, 'PV atual')).toHaveValue('22');
            await expect(field(owner, 'Constituição')).toHaveValue('14');
            await button(owner, 'Fechar ficha').click();
        });

        await test.step('Reatribuição revoga a persona e remoção do NPC conserva a autoria histórica', async () => {
            await button(character(master, heroId), hero).click();
            await expect(button(master, 'Salvar personagem')).toBeEnabled(wait);
            await master.getByLabel('Jogador responsável').selectOption({ label: observerName });
            await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await expect(persona(owner)).toHaveCount(0, wait);
            const denied = await postAs(owner, `${roomPath}/mensagens`, {
                body: 'Fala recusada após reatribuição', message_type: 'public', persona_character_id: heroId,
            });
            expect(denied.status()).toBe(403);

            await button(character(master, npcId), 'Interpretar').click();
            await expect(persona(master)).toHaveValue(String(npcId), wait);
            await button(character(master, npcId), npc).click();
            master.once('dialog', dialog => dialog.accept());
            await command(master, characterCommand, () => button(master, 'Remover personagem').click());
            await expect(persona(master).locator('option:checked')).toHaveText('Sem persona', wait);
            const history = await observer.request.get(`${roomPath}/historico`);
            expect((await history.json()).messages).toEqual(expect.arrayContaining([
                expect.objectContaining({ author: masterName, persona_name: npc, persona_character_id: null }),
            ]));
        });

        await test.step('Mede chamadas de recuperação e ficha em três sessões ociosas', async () => {
            const before = Date.now();
            const counters = pages.map(() => ({ eventos: 0, personagens: 0 }));
            const listeners = pages.map((_, index) => (request: Request) => {
                if (request.method() !== 'GET') return;
                const path = new URL(request.url()).pathname;
                if (path === `${roomPath}/eventos`) counters[index].eventos++;
                if (path === `${roomPath}/personagens`) counters[index].personagens++;
            });
            pages.forEach((page, index) => page.on('request', listeners[index]));
            await new Promise(resolve => setTimeout(resolve, 12000));
            pages.forEach((page, index) => page.off('request', listeners[index]));
            await info.attach('requisicoes-em-ociosidade', {
                body: JSON.stringify({ duration_ms: Date.now() - before, master: counters[0], owner: counters[1], observer: counters[2] }),
                contentType: 'application/json',
            });
            console.log('C4C chamadas ociosas em 12 s', counters);
            for (const count of counters) expect(count.eventos + count.personagens).toBeLessThanOrEqual(8);
        });
    } finally {
        await Promise.all([ownerContext.close(), observerContext.close()]);
    }
});
