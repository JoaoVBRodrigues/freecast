import { expect as playwrightExpect, test, type Page } from '@playwright/test';

const expect = playwrightExpect.configure({ timeout: 20_000 });
const password = 'Ciclo6RolagensSeguras!';
const button = (page: Page, name: string) => page.getByRole('button', { name, exact: true });
const field = (page: Page, name: string) => page.getByLabel(name, { exact: true });
const select = (page: Page, name: string) => page.getByRole('combobox', { name, exact: true });
const roll = (page: Page, total: number) => page.getByText(`/r ${total} = ${total}`, { exact: true });

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function sendRoll(page: Page, total: number, audience: string, recipient?: string) {
    const editor = field(page, 'Digite uma mensagem');
    await editor.fill(`/r ${total}`);
    await select(page, 'Audiência da rolagem').selectOption(audience);
    if (recipient) await select(page, 'Destinatário da rolagem').selectOption({ label: recipient });
    await button(page, 'Enviar mensagem').click();
    await expect(editor).toHaveValue('');
}

test('Ciclo 6 entrega rolagens restritas por HTTP e conserva a audiência após recarga', async ({ browser, page: owner }, info) => {
    test.setTimeout(240_000);
    const suffix = Date.now();
    const room = `Rolagens reservadas ${suffix}`;
    const recipientName = 'Sentinela do porto';
    const contexts = await Promise.all([browser.newContext(), browser.newContext()]);
    const [author, recipient] = await Promise.all(contexts.map(context => context.newPage()));
    const pages = [owner, author, recipient];
    const frames: string[] = [];

    try {
        await owner.goto('/register');
        await register(owner, `mestre-rolagem-${suffix}@freecast.test`, 'Mestre do porto');
        await expect(owner.getByRole('heading', { name: 'Início' })).toBeVisible();
        await owner.goto('/mesas/nova');
        await field(owner, 'Nome da mesa').fill(room);
        await owner.getByRole('radio', { name: 'Com senha' }).check();
        await field(owner, 'Senha da mesa').fill(password);
        await button(owner, 'Criar mesa').click();
        await expect(field(owner, 'Digite uma mensagem')).toBeVisible();
        const roomPath = new URL(owner.url()).pathname;
        await owner.getByRole('link', { name: 'Convidar jogadores' }).click();

        for (const [page, name, index] of [[author, 'Autora das rolagens', 0], [recipient, recipientName, 1]] as const) {
            const [response] = await Promise.all([
                owner.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith('/convites')),
                button(owner, 'Criar convite').click(),
            ]);
            expect(response.ok()).toBeTruthy();
            const { id } = await response.json();
            await page.goto(await field(owner, `Link do convite ${id}`).inputValue());
            await page.getByRole('link', { name: 'Criar conta' }).click();
            await register(page, `jogador-rolagem-${index}-${suffix}@freecast.test`, name);
            await expect(page.getByRole('heading', { name: `Convite para ${room}` })).toBeVisible();
            await button(page, 'Aceitar convite').click();
            await expect(page.getByRole('link', { name: `Mesa: ${room}` })).toBeVisible();
        }

        await Promise.all(pages.map(async page => {
            page.on('websocket', socket => socket.on('framereceived', frame => frames.push(frame.payload.toString())));
            await page.goto(roomPath);
            await expect(field(page, 'Digite uma mensagem')).toBeVisible();
        }));

        const totals = [9012, 8023, 7034, 6045, 5056];
        const visibleTotals = [[9012, 8023, 5056], [9012, 7034, 6045, 5056], [9012, 6045]];
        await sendRoll(author, 9012, 'room');
        await Promise.all(pages.map(page => expect(roll(page, 9012)).toBeVisible()));
        await sendRoll(author, 8023, 'masters');
        await expect(author.getByRole('status').filter({ hasText: 'Rolagem enviada aos mestres.' })).toBeVisible();
        await expect(roll(owner, 8023)).toBeVisible();
        await sendRoll(author, 7034, 'self');
        await expect(roll(author, 7034)).toBeVisible();
        await sendRoll(author, 6045, 'recipient', recipientName);
        await expect(roll(recipient, 6045)).toBeVisible();
        await sendRoll(author, 5056, 'author_masters');
        await expect(roll(owner, 5056)).toBeVisible();
        await expect(roll(author, 5056)).toBeVisible();

        expect(frames.some(frame => frame.includes('dice.changed'))).toBe(true);
        for (const restricted of totals.slice(1)) {
            expect(frames.some(frame => frame.includes(`"total":${restricted}`) || frame.includes(`"total\\":${restricted}`))).toBe(false);
        }
        await Promise.all(pages.map(async (page, index) => {
            await page.reload();
            await expect(roll(page, 9012)).toBeVisible();
            const events = await page.request.get(`${roomPath}/eventos`);
            expect(events.ok()).toBe(true);
            const payload = await events.json();
            const replayed = payload.events.filter((event: { type: string }) => event.type === 'dice.rolled')
                .map((event: { payload: { total: number } }) => event.payload.total);
            expect([...replayed].sort()).toEqual([...visibleTotals[index]].sort());
            for (const total of totals) {
                await expect(roll(page, total)).toHaveCount(visibleTotals[index].includes(total) ? 1 : 0);
            }
        }));
        await roll(owner, 8023).locator('..').screenshot({ path: info.outputPath('ciclo6-rolagem-mestres.png') });
    } finally {
        await Promise.all(contexts.map(context => context.close()));
    }
});
