import { expect, test, type Locator, type Page } from '@playwright/test';

const password = 'Ciclo5Freecast2026!';
const wait = { timeout: 20_000 };
const characterCommand = '/personagens/comandos';
const combatCommand = '/combate/comandos';
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, label: string) => scope.getByLabel(label, { exact: true });
const character = (page: Page, id: number) => page.locator(`[data-character-id="${id}"]`);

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

async function postAs(page: Page, url: string, data: Record<string, unknown>) {
    const cookie = (await page.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
    if (!cookie) throw new Error('A sessão de teste não recebeu o cookie XSRF.');
    return page.request.post(url, {
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(cookie.value) },
        data: { ...data, idempotency_key: globalThis.crypto.randomUUID() },
    });
}

async function openNewDndCharacter(page: Page, name: string, maximum: number, current: number) {
    await button(page, 'Novo personagem').click();
    await field(page, 'Modelo da ficha').selectOption('dnd5e-2024');
    await field(page, 'Nome do personagem').fill(name);
    await field(page, 'PV máximo').fill(String(maximum));
    await field(page, 'PV atual').fill(String(current));
    await field(page, 'Nome e PV visíveis à mesa').check();
}

test('Ciclo 5 aplica uma cura preparada com concentração em três sessões', async ({ browser, browserName, page: master }, info) => {
    test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 5 em Chromium');
    test.setTimeout(300_000);
    const suffix = Date.now();
    const room = `Farol do Ciclo 5 ${suffix}`;
    const masterEmail = `mestre-c5-${suffix}@freecast.test`;
    const ownerName = 'Conjuradora do Ciclo 5';
    const caster = 'Guardiã da enseada';
    const target = 'Vigia ferido';
    const spell = 'Brisa restauradora';
    const cardTitle = `${caster} conjurou ${spell}`;
    const initialHealth = 9;
    const maxHealth = 20;
    const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
    const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
    const pages = [master, player, observer];
    const card = (page: Page) => page.locator('.chat-message').filter({ has: page.getByText(cardTitle, { exact: true }) });
    let roomPath = '';
    let casterId = 0;
    let targetId = 0;
    let castId = '';

    try {
        for (const page of pages) {
            page.setDefaultTimeout(25_000);
            await page.setViewportSize({ width: 1366, height: 850 });
        }

        await test.step('Cria mesa privada e recebe dois jogadores por convites independentes', async () => {
            await master.goto('/register');
            await register(master, masterEmail, 'Mestre do Ciclo 5');
            await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
            await master.goto('/mesas/nova');
            await field(master, 'Nome da mesa').fill(room);
            await master.getByRole('radio', { name: 'Com senha' }).check();
            await field(master, 'Senha da mesa').fill(password);
            await button(master, 'Criar mesa').click();
            await expect(button(master, 'Novo personagem')).toBeVisible(wait);
            roomPath = new URL(master.url()).pathname;
            await master.getByRole('link', { name: 'Convidar jogadores' }).click();

            for (const [page, index, name] of [[player, 0, ownerName], [observer, 1, 'Observador do Ciclo 5']] as const) {
                const { id } = await command(master, '/convites', () => button(master, 'Criar convite').click());
                await page.goto(await field(master, `Link do convite ${id}`).inputValue());
                await page.getByRole('link', { name: 'Criar conta' }).click();
                await register(page, `jogador-c5-${index}-${suffix}@freecast.test`, name);
                await expect(page.getByRole('heading', { name: `Convite para ${room}` })).toBeVisible(wait);
                await button(page, 'Aceitar convite').click();
                await expect(page.getByRole('link', { name: `Mesa: ${room}` })).toBeVisible(wait);
            }

            await master.goto(roomPath);
        });

        await test.step('Prepara a magia na ficha e salva um alvo com PV reduzidos', async () => {
            await openNewDndCharacter(master, caster, maxHealth, maxHealth);
            await master.getByLabel('Jogador responsável').selectOption({ label: ownerName });
            await master.getByRole('tab', { name: 'Magias' }).click();
            await button(master, 'Configurar espaços nível 1').click();
            await field(master, 'Espaços totais nível 1').fill('1');
            await button(master, 'Nova magia 1').click();
            const editor = master.getByRole('dialog', { name: 'Informações da magia' });
            await field(editor, 'Nome da magia').fill(spell);
            await field(editor, 'Preparada').check();
            await field(editor, 'Pode ser conjurada como ritual').check();
            await field(editor, 'Tipo de efeito').selectOption('heal');
            await field(editor, 'Dados do efeito').fill('1d4+10');
            await field(editor, 'Exige concentração').check();
            await button(editor, 'Concluir edição da magia').click();
            ({ characterId: casterId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);

            await openNewDndCharacter(master, target, maxHealth, initialHealth);
            ({ characterId: targetId } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click()));
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
            await Promise.all(pages.map(page => expect(character(page, targetId)).toContainText(`PV ${initialHealth}/${maxHealth}`, wait)));
        });

        await test.step('Jogadora conjura e somente ela e o mestre recebem o cartão', async () => {
            await button(character(player, casterId), caster).click();
            await expect(button(player, 'Salvar personagem')).toBeEnabled(wait);
            const heading = player.getByText('Dados de vida, descansos e recursos', { exact: true });
            await heading.click();
            const recovery = heading.locator('..');
            await field(recovery, 'Magia para conjurar').selectOption({ label: `${spell} · Nível 1` });
            await expect(recovery.getByText('Cura · 1d4+10 · Concentração', { exact: true })).toBeVisible();
            await field(recovery, 'Espaço para gastar').selectOption('1');
            const cast = await command(player, characterCommand, () => button(recovery, 'Conjurar magia salva').click());
            expect(cast.summary).toMatchObject({ spell_name: spell, slot_level: 1, slot_spent: true });
            castId = cast.commandId;
            await expect(player.getByRole('status').filter({ hasText: `${spell} conjurada` })).toBeVisible(wait);
            await button(player, 'Fechar ficha').click();

            await expect(card(player)).toBeVisible(wait);
            await expect(card(master)).toBeVisible(wait);
            await expect(button(card(player), 'Aplicar efeito da magia')).toHaveCount(0);
            await expect(card(observer)).toHaveCount(0);
            const observableEvents = await observer.request.get(`${roomPath}/eventos`);
            expect(observableEvents.ok()).toBe(true);
            const { events } = await observableEvents.json();
            expect(events.some((event: { type: string }) => event.type === 'spell.cast')).toBe(false);

            const path = info.outputPath('ciclo5-cartao-de-magia.png');
            await card(master).screenshot({ path });
            await info.attach('Cartão de conjuração do mestre', { path, contentType: 'image/png' });
        });

        await test.step('O mestre aplica a cura, os PV sincronizam e a recarga conserva o efeito', async () => {
            await button(card(master), 'Aplicar efeito da magia').click();
            const dialog = master.getByRole('dialog', { name: 'Aplicar efeito de magia' });
            await dialog.getByRole('combobox', { name: /Alvo da magia/ }).selectOption(String(targetId));
            const applied = await command(master, characterCommand, () => button(dialog, 'Aplicar efeito').click());
            expect(applied.characterId).toBe(targetId);
            expect(applied.summary.hp).toBe(maxHealth);
            await expect(dialog).toBeHidden(wait);
            await Promise.all(pages.map(page => expect(character(page, targetId)).toContainText(`PV ${maxHealth}/${maxHealth}`, wait)));

            await Promise.all(pages.map(page => page.reload()));
            await Promise.all(pages.map(page => expect(character(page, targetId)).toContainText(`PV ${maxHealth}/${maxHealth}`, wait)));
            await expect(card(master)).toBeVisible(wait);
            await expect(card(player)).toBeVisible(wait);
            await expect(card(observer)).toHaveCount(0);

            await button(character(player, casterId), caster).click();
            await expect(button(player, 'Salvar personagem')).toBeEnabled(wait);
            const heading = player.getByText('Condições e concentração', { exact: true });
            await heading.click();
            await expect(heading.locator('..').locator('p').filter({ hasText: 'Concentrando em' })).toContainText(spell, wait);
            await player.getByRole('tab', { name: 'Magias' }).click();
            await expect(field(player, 'Espaços gastos nível 1')).toHaveValue('1');
        });

        await test.step('Duas sessões do mestre disputam a aplicação do efeito na mesma revisão', async () => {
            const competingMaximum = 40;
            await openNewDndCharacter(master, 'Marinheira ferida', competingMaximum, initialHealth);
            const { characterId, revision } = await command(master, characterCommand, () => button(master, 'Salvar personagem').click());
            await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);

            const secondContext = await browser.newContext();
            try {
                const secondMaster = await secondContext.newPage();
                await secondMaster.goto('/login');
                await field(secondMaster, 'E-mail').fill(masterEmail);
                await field(secondMaster, 'Senha').fill(password);
                await button(secondMaster, 'Entrar').click();
                await expect(secondMaster.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
                await secondMaster.goto(roomPath);
                await expect(card(secondMaster)).toBeVisible(wait);

                const url = roomPath + characterCommand;
                const effect = {
                    action: 'apply-spell-effect', spell_cast_id: castId,
                    character_id: characterId, expected_revision: revision,
                };
                const responses = await Promise.all([postAs(master, url, effect), postAs(secondMaster, url, effect)]);
                const [success, conflict] = responses.sort((first, second) => first.status() - second.status());
                expect(responses.map(response => response.status())).toEqual([200, 409]);
                expect((await conflict.json()).message).toContain('A ficha foi alterada');
                const winner = await success.json();
                expect(winner.revision).toBe(revision + 1);
                const health = winner.summary.hp;
                expect(health).toBe(initialHealth + winner.spell.amount);
                expect(health).toBeGreaterThanOrEqual(initialHealth + 11);
                expect(health).toBeLessThanOrEqual(initialHealth + 14);
                await expect(character(observer, characterId)).toContainText(`PV ${health}/${competingMaximum}`, wait);

                const snapshot = await master.request.get(`${roomPath}/personagens`);
                expect(snapshot.ok()).toBe(true);
                const { characters } = await snapshot.json();
                const saved = characters.find((entry: { id: number }) => entry.id === characterId);
                expect(saved).toMatchObject({ revision: revision + 1, hp_current: health });
                await info.attach('Respostas simultâneas de aplicação do efeito', {
                    body: JSON.stringify({
                        status: responses.map(response => response.status()),
                        before: { revision, hp: initialHealth },
                        after: { revision: saved.revision, hp: saved.hp_current },
                    }),
                    contentType: 'application/json',
                });
            } finally {
                await secondContext.close();
            }
        });

        await test.step('O mestre rola iniciativa coletiva, ajusta o empate e revisita o turno anterior', async () => {
            for (const id of [casterId, targetId]) {
                await field(master, 'Personagem no combate').selectOption(String(id));
                await command(master, combatCommand, () => button(master, 'Adicionar ao combate').click());
            }
            const rolled = await command(master, combatCommand, () => button(master, 'Rolar iniciativa coletiva').click());
            expect(rolled.revision).toBeGreaterThan(2);
            const list = master.locator('.combat-list');
            await expect(list.getByRole('listitem')).toHaveCount(2, wait);
            for (const name of [caster, target]) {
                const input = field(master, `Iniciativa de ${name}`);
                if (await input.inputValue() === '25') continue;
                await input.fill('25');
                await command(master, combatCommand, () => input.press('Tab'));
                await expect(input).toHaveValue('25', wait);
            }
            const lower = list.getByRole('listitem').nth(1);
            const move = lower.getByRole('button', { name: /^Antecipar / });
            const movedName = (await move.getAttribute('aria-label'))!.replace(/^Antecipar | no empate$/g, '');
            await command(master, combatCommand, () => move.click());
            await expect(list.getByRole('listitem').first()).toContainText(movedName, wait);

            await command(master, combatCommand, () => button(master, 'Iniciar combate').click());
            await command(master, combatCommand, () => button(master, 'Próximo turno').click());
            await expect(list.locator('li.active')).not.toContainText(movedName, wait);
            await command(master, combatCommand, () => button(master, 'Turno anterior').click());
            await master.reload();
            await expect(list.locator('li.active')).toContainText(movedName, wait);
        });

        await test.step('Conjura a magia como ritual com o espaço já gasto', async () => {
            await player.reload();
            await button(character(player, casterId), caster).click();
            await expect(button(player, 'Salvar personagem')).toBeEnabled(wait);
            const recovery = player.getByText('Dados de vida, descansos e recursos', { exact: true });
            await recovery.click();
            await field(recovery.locator('..'), 'Magia para conjurar').selectOption({ label: `${spell} · Nível 1` });
            const result = await command(player, characterCommand, () => button(player, 'Conjurar como ritual (+10 min)').click());
            expect(result.summary).toMatchObject({ ritual: true, additional_casting_minutes: 10, slot_spent: false });
            await expect(card(master).filter({ hasText: 'Ritual (+10 min)' })).toBeVisible(wait);
        });

        await test.step('Dois danos mantêm solicitações distintas de concentração após recarga', async () => {
            await button(character(master, casterId), caster).click();
            const amount = field(master, 'Quantidade de PV');
            const apply = button(master, 'Aplicar alteração de PV');
            await expect(apply).toBeEnabled(wait);
            for (const damage of [25, 60]) {
                await amount.fill(String(damage));
                const result = await command(master, characterCommand, () => apply.click());
                expect(result.summary.adjusted).toBe(damage);
                await expect(apply).toBeEnabled(wait);
            }

            await player.reload();
            await button(character(player, casterId), caster).click();
            const heading = player.getByText('Condições e concentração', { exact: true });
            await heading.click();
            const pending = heading.locator('..').getByRole('status');
            await expect(pending).toContainText('Testes pendentes: 2. Próximo teste de concentração com CD 12', wait);
            const path = info.outputPath('ciclo6-concentracao-pendente.png');
            await pending.screenshot({ path });
            await info.attach('Solicitações de concentração em ordem de dano', { path, contentType: 'image/png' });

            await command(master, characterCommand, () => button(master, 'Reverter última alteração de PV').click());
            await expect(pending).toContainText('Testes pendentes: 1. Próximo teste de concentração com CD 12', wait);
            const snapshot = await observer.request.get(`${roomPath}/personagens`);
            expect(snapshot.ok()).toBe(true);
            const { characters } = await snapshot.json();
            expect(characters.find((entry: { id: number }) => entry.id === casterId).concentration)
                .toMatchObject({ pending_dc: null, pending_count: 0 });
        });
    } finally {
        await Promise.all([playerContext.close(), observerContext.close()]);
    }
});
