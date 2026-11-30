import { expect, test, type Page } from '@playwright/test';

const password = 'ConviteFreecast2026!';

async function register(page: Page, email: string, name: string) {
    await page.getByLabel('Nome de jogador').fill(name);
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill(password);
    await page.getByLabel('Confirmar senha').fill(password);
    await page.getByRole('button', { name: 'Criar conta', exact: true }).click();
}

async function createInvite(page: Page) {
    const [response] = await Promise.all([
        page.waitForResponse(response => response.request().method() === 'POST' && response.url().endsWith('/convites')),
        page.getByRole('button', { name: 'Criar convite' }).click(),
    ]);
    expect(response.status()).toBe(201);
    const { id } = await response.json() as { id: number };
    return page.getByLabel(`Link do convite ${id}`, { exact: true }).inputValue();
}

test('a master invites two players, revokes an unused link and plays in a private room', async ({ browser, page }) => {
    test.setTimeout(120_000);
    const suffix = Date.now();
    const title = `Mesa privada ${suffix}`;

    await page.goto('/register');
    await register(page, `mestre-${suffix}@freecast.test`, 'Mestre dos convites');
    await expect(page.getByRole('heading', { name: 'Início' })).toBeVisible();
    await page.goto('/mesas/nova');
    await page.getByLabel('Nome da mesa').fill(title);
    await page.getByRole('radio', { name: 'Com senha' }).check();
    await page.getByLabel('Senha da mesa').fill(password);
    await page.getByRole('button', { name: 'Criar mesa', exact: true }).click();
    await expect(page.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible();
    const roomUrl = page.url();

    await page.getByRole('link', { name: 'Convidar jogadores' }).click();
    await expect(page.getByRole('heading', { name: 'Convidar jogadores' })).toBeVisible();

    const playerA = await browser.newContext();
    const playerB = await browser.newContext();
    const usedUrls: string[] = [];
    const players: Page[] = [];
    try {
        for (const [index, context] of [playerA, playerB].entries()) {
            const inviteUrl = await createInvite(page);
            usedUrls.push(inviteUrl);

            const player = await context.newPage();
            players.push(player);
            await player.goto(inviteUrl);
            await expect(player).toHaveURL(/\/login$/);
            await player.getByRole('link', { name: 'Criar conta' }).click();
            await register(player, `jogador-${index}-${suffix}@freecast.test`, `Jogador convidado ${index}`);
            await expect(player.getByRole('heading', { name: `Convite para ${title}` })).toBeVisible();
            const toRoomBeforeConsent = await context.request.get(roomUrl);
            expect(toRoomBeforeConsent.status()).toBe(403);
            await player.getByRole('button', { name: 'Aceitar convite' }).click();
            await expect(player.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible();
            await player.reload();
            await expect(player.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible();
        }
        expect((await playerB.request.get(usedUrls[0])).status()).toBe(404);

        await page.reload();
        await expect(page.getByText('Nenhum convite ativo.')).toBeVisible();
        const revokedUrl = await createInvite(page);
        await page.getByRole('button', { name: /Revogar convite/ }).click();
        await expect(page.getByText('Nenhum convite ativo.')).toBeVisible();
        expect((await playerA.request.get(revokedUrl)).status()).toBe(404);

        await page.goto(roomUrl);
        await page.getByLabel('Tipo da mensagem').selectOption('narration');
        await page.getByLabel('Digite uma mensagem').fill('A neblina avança pela trilha.');
        await page.getByRole('button', { name: 'Enviar mensagem' }).click();
        for (const player of players) {
            await expect(player.locator('.chat-message-narration')).toContainText('A neblina avança pela trilha.', { timeout: 15_000 });
        }

        await page.getByLabel('Nome da nova macro').fill('Vigília');
        await page.getByLabel('Ações da nova macro').fill('VIGÍLIA INÍCIO\n/r 2d20kh1+4\n/r 2d20kl1+4\nVIGÍLIA FIM');
        await page.getByLabel('Escopo da nova macro').selectOption('shared_room');
        await page.getByRole('button', { name: 'Criar macro' }).click();
        await players[0].getByRole('button', { name: 'Executar macro Vigília' }).click({ timeout: 15_000 });

        for (const chat of [page, ...players]) {
            for (const expression of ['2d20kh1+4', '2d20kl1+4']) {
                await expect(chat.locator('.chat-message-roll').filter({ hasText: expression })).toContainText('Mantidos:', { timeout: 15_000 });
            }
            await expect(chat.locator('.chat-message').filter({ hasText: 'VIGÍLIA INÍCIO' })).toHaveCount(1);
            await expect(chat.locator('.chat-message').filter({ hasText: 'VIGÍLIA FIM' })).toHaveCount(1);
        }
        await players[1].reload();
        await expect(players[1].locator('.chat-message-roll')).toHaveCount(2, { timeout: 15_000 });
        await expect(players[1].locator('.chat-message-narration')).toContainText('A neblina avança pela trilha.');
    } finally {
        await playerA.close();
        await playerB.close();
    }
});
