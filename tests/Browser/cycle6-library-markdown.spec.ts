import { expect as playwrightExpect, test, type Locator, type Page } from '@playwright/test';

const expect = playwrightExpect.configure({ timeout: 20_000 });
const password = 'Ciclo6HandoutSeguro!';
const button = (scope: Page | Locator, name: string) => scope.getByRole('button', { name, exact: true });
const field = (scope: Page | Locator, name: string) => scope.getByLabel(name, { exact: true });
const png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==';

async function register(page: Page, email: string, name: string) {
    await field(page, 'Nome de jogador').fill(name);
    await field(page, 'E-mail').fill(email);
    await field(page, 'Senha').fill(password);
    await field(page, 'Confirmar senha').fill(password);
    await button(page, 'Criar conta').click();
}

async function upload(page: Page, name: string, privateAsset = false) {
    await button(page, 'Enviar imagem').click();
    const dialog = page.getByRole('dialog', { name: 'Enviar imagem' });
    await field(dialog, 'Nome do recurso').fill(name);
    await field(dialog, 'Imagem de mapa ou token').setInputFiles({ name: 'imagem.png', mimeType: 'image/png', buffer: Buffer.from(png, 'base64') });
    if (privateAsset) await field(dialog, 'Exclusivo do mestre').check();
    await button(dialog, 'Enviar').click();
    await expect(dialog).not.toBeVisible();
    const thumbnail = page.locator('.asset-library-card').getByRole('img', { name, exact: true });
    await expect(thumbnail).toBeVisible();
    return (await thumbnail.getAttribute('src'))!;
}

test('Ciclo 6 prévia e leitura Markdown respeitam as permissões de mídia', async ({ browser, page: owner }, info) => {
    test.setTimeout(240_000);
    const suffix = Date.now();
    const room = `Caderno de marés ${suffix}`;
    const title = 'Roteiro da expedição';
    const rawHtml = '<em data-markdown-fixture="literal">HTML cru</em>';
    const context = await browser.newContext();
    const player = await context.newPage();

    try {
        await owner.goto('/register');
        await register(owner, `mestre-markdown-${suffix}@freecast.test`, 'Mestre do caderno');
        await expect(owner.getByRole('heading', { name: 'Início' })).toBeVisible();
        await owner.goto('/mesas/nova');
        await field(owner, 'Nome da mesa').fill(room);
        await owner.getByRole('radio', { name: 'Com senha' }).check();
        await field(owner, 'Senha da mesa').fill(password);
        await button(owner, 'Criar mesa').click();
        const inviteLink = owner.getByRole('link', { name: 'Convidar jogadores' });
        await expect(inviteLink).toBeVisible();
        const roomPath = new URL(owner.url()).pathname;
        await inviteLink.click();
        const [invite] = await Promise.all([
            owner.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith('/convites')),
            button(owner, 'Criar convite').click(),
        ]);
        expect(invite.ok()).toBeTruthy();
        const { id } = await invite.json();
        await player.goto(await field(owner, `Link do convite ${id}`).inputValue());
        await player.getByRole('link', { name: 'Criar conta' }).click();
        await register(player, `jogador-markdown-${suffix}@freecast.test`, 'Leitor do caderno');
        await expect(player.getByRole('heading', { name: `Convite para ${room}` })).toBeVisible();
        await button(player, 'Aceitar convite').click();
        await expect(player.getByRole('link', { name: `Mesa: ${room}` })).toBeVisible();

        await owner.goto(`${roomPath}/mapas`);
        const publicImage = await upload(owner, 'Farol público');
        const privateImage = await upload(owner, 'Farol reservado', true);
        const markdown = [
            '# Saída do cais',
            '',
            '- **Cordas**',
            '- *Lanternas*',
            '',
            '3. Atravessar o estuário',
            '4. Acender o farol',
            '',
            '| Ponto | Hora |',
            '| --- | --- |',
            '| Cais | 08h |',
            '',
            '[Mapa textual](https://example.invalid/rota) [Atalho inseguro](javascript:probe)',
            '',
            `![Farol da expedição](${publicImage})`,
            `![Vista reservada](${privateImage})`,
            `[Abrir vista reservada](${privateImage})`,
            '![Vista externa](https://example.invalid/imagem.png)',
            '',
            rawHtml,
        ].join('\n');

        await button(owner, 'Novo documento').click();
        const editor = owner.getByRole('dialog', { name: 'Novo documento' });
        await field(editor, 'Título do documento').fill(title);
        await field(editor, 'Conteúdo do documento').fill(markdown);
        await expect(editor.getByRole('status').filter({ hasText: 'Alterações ainda não salvas.' })).toBeVisible();
        const toggle = button(editor, 'Mostrar prévia');
        await toggle.focus();
        await toggle.press('Enter');
        await expect(button(editor, 'Ocultar prévia')).toBeFocused();
        const preview = editor.getByRole('region', { name: 'Prévia do documento' });
        await expect(preview.getByRole('heading', { name: 'Saída do cais' })).toBeVisible();
        await expect(preview.locator('ul li')).toHaveText(['Cordas', 'Lanternas']);
        await expect(preview.locator('ol')).toHaveAttribute('start', '3');
        await expect(preview.locator('strong')).toHaveText('Cordas');
        await expect(preview.locator('em')).toHaveText('Lanternas');
        await expect(preview.getByRole('columnheader', { name: 'Hora' })).toBeVisible();
        await expect(preview.getByRole('cell', { name: '08h' })).toBeVisible();
        await expect(preview.getByRole('img', { name: 'Farol da expedição' })).toBeVisible();
        await expect(preview.getByRole('img', { name: 'Vista reservada' })).toBeVisible();
        await expect(preview.getByRole('link', { name: 'Mapa textual' })).toHaveAttribute('href', 'https://example.invalid/rota');
        await expect(preview.getByRole('link', { name: 'Atalho inseguro' })).toHaveCount(0);
        await expect(preview.getByRole('img', { name: 'Vista externa' })).toHaveCount(0);
        await expect(preview.getByText(rawHtml, { exact: true })).toBeVisible();
        await expect(preview.locator('[data-markdown-fixture]')).toHaveCount(0);
        await preview.getByRole('table').screenshot({ path: info.outputPath('ciclo6-previa-tabela.png') });

        await button(editor, 'Salvar documento').click();
        const saved = owner.getByRole('dialog', { name: title });
        await expect(saved.getByRole('status').filter({ hasText: 'Documento salvo.' })).toBeVisible();
        await expect(saved.getByRole('table')).toBeVisible();
        await owner.reload();
        await button(owner, title).click();
        await expect(saved.getByRole('table')).toBeVisible();

        await player.goto(`${roomPath}/mapas`);
        await button(player, title).click();
        const reading = player.getByRole('dialog', { name: title });
        await expect(reading.getByRole('table')).toBeVisible();
        await expect(reading.getByRole('img', { name: 'Farol da expedição' })).toBeVisible();
        await expect(reading.getByText('Vista reservada', { exact: false }).first()).toBeVisible();
        await expect(reading.getByRole('img', { name: 'Vista reservada' })).toHaveCount(0);
        await expect(reading.getByRole('link', { name: 'Abrir vista reservada' })).toHaveCount(0);
        expect((await player.request.get(privateImage)).status()).toBe(403);
        expect((await player.request.get(publicImage)).ok()).toBeTruthy();
    } finally {
        await context.close();
    }
});
