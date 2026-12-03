import { expect, test, type Page } from '@playwright/test';
import { openNewMap } from './video-ui';

const password = 'MesaCiclo6Senha!';
const wait = { timeout: 20_000 };

async function register(page: Page, name: string, email: string) {
    await page.getByLabel('Nome de jogador').fill(name);
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill(password);
    await page.getByLabel('Confirmar senha').fill(password);
    await page.getByRole('button', { name: 'Criar conta' }).click();
}

test('Ciclo 6 atualiza papéis e revoga o acesso de uma sessão aberta', async ({ browser, page: owner }, info) => {
    test.setTimeout(300_000);
    const playerContext = await browser.newContext();
    const player = await playerContext.newPage();
    const suffix = Date.now();
    const title = `Porto do Amanhã ${suffix}`;
    const updatedTitle = `Porto de Inverno ${suffix}`;
    const playerName = 'Iara do Porto';

    try {
        await owner.goto('/register');
        await register(owner, 'Mestre do Porto', `owner-cycle6-${suffix}@freecast.test`);
        await expect(owner.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
        await owner.goto('/mesas/nova');
        await owner.getByLabel('Nome da mesa').fill(title);
        await owner.getByRole('button', { name: 'Criar mesa', exact: true }).click();
        const inviteLink = owner.getByRole('link', { name: 'Convidar jogadores', exact: true });
        await expect(inviteLink).toBeVisible(wait);
        const roomPath = new URL(owner.url()).pathname;
        await inviteLink.click();
        const [invite] = await Promise.all([
            owner.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith('/convites')),
            owner.getByRole('button', { name: 'Criar convite', exact: true }).click(),
        ]);
        expect(invite.status()).toBe(201);
        const { id } = await invite.json();
        await player.goto(await owner.getByLabel(`Link do convite ${id}`).inputValue());
        await player.getByRole('link', { name: 'Criar conta' }).click();
        await register(player, playerName, `player-cycle6-${suffix}@freecast.test`);
        await expect(player.getByRole('heading', { name: `Convite para ${title}` })).toBeVisible(wait);
        await player.getByRole('button', { name: 'Aceitar convite' }).click();
        await expect(player.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible(wait);

        await owner.goto(roomPath);
        await owner.getByRole('link', { name: 'Configurações da mesa' }).click();
        await owner.getByLabel('Nome da mesa').fill(updatedTitle);
        await owner.getByLabel('Descrição').fill('Uma campanha de teste no inverno.');
        await owner.getByRole('button', { name: 'Salvar configurações' }).click();
        await expect(owner.getByRole('status')).toContainText('Configurações salvas.', wait);
        await expect(player).toHaveTitle(new RegExp(updatedTitle), wait);

        await owner.getByLabel(`Papel de ${playerName}`, { exact: true }).selectOption('master');
        await owner.getByRole('button', { name: `Salvar papel de ${playerName}` }).click();
        await expect(owner.getByRole('status')).toContainText('Papel atualizado.', wait);
        await expect(player.getByRole('link', { name: 'Convidar jogadores' })).toBeVisible(wait);
        expect((await player.request.get(`${roomPath}/configuracoes`)).status()).toBe(403);
        await owner.screenshot({ path: info.outputPath('ciclo6-papeis-da-mesa.png') });

        await player.goto(`${roomPath}/mapas`);
        await openNewMap(player);
        await player.getByLabel('Nome do mapa').fill('Cais de inverno');
        await player.getByRole('button', { name: 'Criar mapa', exact: true }).click();
        const mapControls = player.getByRole('button', { name: 'Propriedades do tabuleiro', exact: true });
        await expect(mapControls).toBeVisible(wait);

        await playerContext.setOffline(true);
        await owner.getByLabel(`Papel de ${playerName}`, { exact: true }).selectOption('player');
        await owner.getByRole('button', { name: `Salvar papel de ${playerName}` }).click();
        await expect(owner.getByRole('status')).toContainText('Papel atualizado.', wait);
        await playerContext.setOffline(false);
        await expect(mapControls).toHaveCount(0, wait);
        expect((await player.request.get(`${roomPath}/convites`)).status()).toBe(403);

        owner.once('dialog', dialog => dialog.accept());
        await owner.getByRole('button', { name: `Banir ${playerName}`, exact: true }).click();
        await expect(owner.getByRole('status')).toContainText('Participante banido.', wait);
        await expect(player).toHaveURL(/\/mesas$/, wait);
        expect((await player.request.get(`${roomPath}/eventos`)).status()).toBe(403);
        await expect(owner.getByRole('button', { name: `Remover banimento de ${playerName}` })).toBeVisible(wait);
    } finally {
        await playerContext.close();
    }
});
