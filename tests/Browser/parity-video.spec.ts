import { expect, test, type Page } from '@playwright/test';
import { openNewMap, openUpload } from './video-ui';

async function login(p: Page, email: string) {
    await p.goto('/login');
    await p.getByLabel('E-mail').fill(email);
    await p.getByLabel('Senha', { exact: true }).fill('Mesa2026!');
    await p.getByRole('button', { name: 'Entrar', exact: true }).click();
    await expect(p.getByRole('heading', { name: 'Início' })).toBeVisible();
}
async function api(p: Page, url: string, body?: Record<string, unknown>, inertia = false, csrf = 'valid') {
    return p.evaluate(async ({ url, body, inertia, csrf }) => {
        const cookie = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='));
        const r = await fetch(url, { method: body ? 'POST' : 'GET', headers: {
            Accept: 'application/json', 'Content-Type': 'application/json',
            ...(inertia ? { 'X-Inertia': 'true', 'X-Requested-With': 'XMLHttpRequest', 'X-Inertia-Version': JSON.parse(document.getElementById('app')!.getAttribute('data-page')!).version } : {}),
            ...(csrf === 'valid' && cookie ? { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice(11)) } : csrf === 'invalid' ? { 'X-CSRF-TOKEN': 'invalid' } : {}),
        }, ...(body ? { body: JSON.stringify(body) } : {}) });
        const text = await r.text(); return { status: r.status, body: text.startsWith('{') ? JSON.parse(text) : text };
    }, { url, body, inertia, csrf });
}
async function state(p: Page) {
    const url = new URL(p.url());
    const response = await api(p, url.pathname + url.search, undefined, true);
    expect(response.status).toBe(200);
    return response.body.props;
}

test('video catalog: ownership, non-owner membership, public privacy, counts, search and server pages', async ({ browser, page: owner }) => {
    test.setTimeout(180_000);
    const otherContext = await browser.newContext(); const other = await otherContext.newPage();
    const prefix = `CatalogoV${Date.now()}`;
    const errors: string[] = []; owner.on('pageerror', e => errors.push(e.message));
    try {
        await login(owner, 'mestre@freecast.test'); await login(other, 'jogador@freecast.test');
        const ownerId = (await state(owner)).auth.user.id;
        const otherId = (await state(other)).auth.user.id;
        // Fixture volume via authenticated guarded HTTP; assertions use actual server and UI navigation.
        for (let n = 1; n <= 13; n++) expect((await api(owner, '/mesas', { title: `${prefix} ${String(n).padStart(2, '0')}`, system: 'Catalogo sintético', is_public: true })).status).toBe(200);
        await owner.goto('/mesas/nova'); await owner.getByLabel('Nome da mesa').fill(`${prefix} Privada`);
        await owner.getByRole('radio', { name: /Com senha/ }).check(); await owner.getByLabel('Senha da mesa', { exact: true }).fill('SenhaSomenteFixture');
        await owner.getByRole('button', { name: 'Criar mesa', exact: true }).last().click();
        await expect(owner.locator('.participant-card')).toHaveCount(1);
        await expect(owner.locator('.participants-panel')).toContainText('Nenhum jogador cadastrado');
        await expect(owner.locator('.participants-panel .health-bars, .participant-bars, .participant-stat-bar')).toHaveCount(0);
        await expect(owner.locator('.chat-message')).toHaveCount(0);
        const privatePath = new URL(owner.url()).pathname;
        const privateId = Number(privatePath.split('/').at(-1));
        expect((await api(other, '/mesas', { title: `${prefix} Outro`, system: 'Outro proprietário', is_public: true, owner_id: ownerId })).status).toBe(200);
        await other.goto(`/mesas?section=minhas&q=${prefix}&owner_id=${ownerId}`);
        expect((await state(other)).rooms.every((r: any) => r.is_owner === true)).toBe(true);
        expect((await state(other)).pagination.total).toBe(1);
        await expect(other.locator('.room-card')).toContainText(`${prefix} Outro`);
        await owner.goto(`/mesas?section=minhas&q=${prefix}&owner_id=${otherId}`);
        let props = await state(owner); expect(props.pagination).toMatchObject({ total: 14, last_page: 2, current_page: 1, per_page: 12 });
        expect(props.rooms.every((r: any) => r.is_owner === true)).toBe(true);
        expect(props.counts.minhas).toBe(14); expect(props.counts.online).toBe(14);
        await expect(owner.locator('.room-card')).toHaveCount(12);
        await owner.getByRole('navigation', { name: 'Páginas das mesas' }).getByRole('link', { name: 'Próximo' }).click();
        await expect(owner).toHaveURL(/page=2/);
        expect((await state(owner)).pagination.current_page).toBe(2); await expect(owner.locator('.room-card')).toHaveCount(2);
        await owner.getByLabel('Procurar mesas').fill(`${prefix} 01`); await owner.getByRole('button', { name: 'Buscar mesas' }).click();
        await expect(owner.locator('.room-card')).toHaveCount(1); expect((await state(owner)).pagination.total).toBe(1);
        const publicRoom = (await state(owner)).rooms[0];
        expect((await api(other, `/mesas/${publicRoom.id}/entrar`, {})).status).toBe(200);
        await other.goto(`/mesas?section=participo&q=${prefix}`); await expect(other.locator('.room-card')).toHaveCount(1);
        await expect(other.locator('.room-card')).toContainText(`${prefix} 01`);
        await other.goto(`/mesas?section=minhas&q=${prefix}`); await expect(other.locator('.room-card')).toHaveCount(1); await expect(other.locator('.room-card')).toContainText('Outro');
        for (const p of [owner, other]) {
            const catalog = (await api(p, `/mesas?section=online&q=${prefix}`, undefined, true)).body.props;
            expect(catalog.pagination.total).toBe(14); expect(catalog.rooms.some((r: any) => r.id === privateId)).toBe(false);
            const home = (await api(p, '/', undefined, true)).body.props;
            expect(home).toHaveProperty('featured');
            expect(home.featured?.id).not.toBe(privateId);
        }
        expect((await other.goto(privatePath))?.status()).toBe(403);
        await owner.goto(`/mesas?section=minhas&q=${prefix}`);
        for (const width of [1920, 867]) { await owner.setViewportSize({ width, height: width === 1920 ? 990 : 465 }); await owner.screenshot({ path: `docs-implementacao/paridade-video/evidencias/final-catalogo-${width}.png` }); }
        expect(errors).toEqual([]);
    } finally { await otherContext.close(); }
});

test('video presence and private structured sheet: three contexts, CSRF, reassignment and reconnect', async ({ browser, page: master }) => {
    test.setTimeout(180_000);
    const contexts = [await browser.newContext(), await browser.newContext()];
    const [player, third] = await Promise.all(contexts.map(c => c.newPage()));
    const errors: string[] = []; const thirdTraffic: string[] = [];
    for (const p of [master, player, third]) p.on('pageerror', e => errors.push(e.message));
    third.on('websocket', s => s.on('framereceived', f => thirdTraffic.push(String(f.payload))));
    third.on('response', async r => { if (r.url().includes('/mesas/') && (r.headers()['content-type'] ?? '').includes('json')) { try { thirdTraffic.push(await r.text()); } catch {} } });
    const title = `PresencaV${Date.now()}`;
    try {
        await login(master, 'mestre@freecast.test'); await master.goto('/mesas/nova'); await master.getByLabel('Nome da mesa').fill(title);
        await master.getByRole('button', { name: 'Criar mesa', exact: true }).last().click(); await expect(master.locator('.participant-card')).toHaveCount(1);
        const room = new URL(master.url()).pathname;
        for (const [p, email] of [[player, 'jogador@freecast.test'], [third, 'convidada@freecast.test']] as const) {
            await login(p, email); await p.goto(`/mesas?q=${title}`); await p.locator('.room-card').getByRole('button', { name: 'Entrar na mesa' }).click();
            await expect(p.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible();
        }
        await master.reload(); await player.reload(); await third.reload();
        await expect(master.locator('.participant-card')).toHaveCount(3);
        await expect(master.locator('.participant-card small').filter({ hasText: 'Conectado agora' })).toHaveCount(3, { timeout: 20_000 });
        const members = (await state(master)).members;
        const assigned = members.find((m: any) => m.name === 'Theo Arantes').id;
        const thirdId = members.find((m: any) => m.name === 'Lia Monte').id;
        await player.goto('/');
        await expect(master.locator('.participant-card small').filter({ hasText: 'Conectado agora' })).toHaveCount(2, { timeout: 20_000 });
        await expect(master.locator('.participant-card')).toHaveCount(3);
        await player.goto(room); await expect(master.locator('.participant-card small').filter({ hasText: 'Conectado agora' })).toHaveCount(3, { timeout: 20_000 });
        await master.getByRole('button', { name: 'Novo personagem', exact: true }).click();
        await master.getByLabel('Modelo da ficha').selectOption('dnd5');
        await master.getByLabel('Nome do personagem').fill('Guardia sintética'); await master.getByLabel('PV máximo', { exact: true }).fill('30'); await master.getByLabel('PV atual', { exact: true }).fill('24');
        await master.getByLabel('Jogador responsável').selectOption(String(assigned)); await master.getByLabel('Nome e PV visíveis à mesa').check();
        await master.getByRole('tab', { name: 'Características', exact: true }).click(); await master.getByLabel('Ideais', { exact: true }).fill('PRIVADO-DND-VIDEO');
        await master.getByRole('tab', { name: 'Anotações', exact: true }).click(); await master.getByLabel('Anotações privadas').fill('NOTA-VIDEO-OCULTA');
        await master.getByRole('button', { name: 'Salvar personagem', exact: true }).click();
        await expect(third.locator('.character-list')).toContainText('PV 24/30');
        const snap = `${room}/personagens`, commands = `${snap}/comandos`;
        let full = (await api(master, snap)).body; let character = full.characters[0];
        const summary = (await api(third, snap)).body.characters[0];
        for (const key of ['sheet_data', 'notes', 'attributes', 'resources']) expect(summary).not.toHaveProperty(key);
        const cmd = { action: 'update', character_id: character.id, expected_revision: character.revision, hp_current: 22, idempotency_key: crypto.randomUUID() };
        for (const csrf of ['none', 'invalid']) { expect((await api(master, commands, cmd, false, csrf)).status).toBe(419); expect((await api(master, snap)).body).toEqual(full); }
        expect((await api(master, commands, cmd)).status).toBe(200); await expect(third.locator('.character-list')).toContainText('PV 22/30');
        await player.getByRole('button', { name: 'Guardia sintética', exact: true }).click();
        await player.getByRole('tab', { name: 'Características', exact: true }).click(); await expect(player.getByLabel('Ideais', { exact: true })).toHaveValue('PRIVADO-DND-VIDEO');
        await player.getByLabel('Ideais', { exact: true }).fill('PRIVADO-DND-EDITADO'); await player.getByRole('button', { name: 'Salvar personagem', exact: true }).click();
        await player.reload(); await player.getByRole('button', { name: 'Guardia sintética', exact: true }).click(); await player.getByRole('tab', { name: 'Características', exact: true }).click();
        await expect(player.getByLabel('Ideais', { exact: true })).toHaveValue('PRIVADO-DND-EDITADO');
        await contexts[0].setOffline(true); await contexts[0].setOffline(false);
        await expect(master.locator('.participant-card')).toHaveCount(3);
        await expect(master.locator('.participant-card small').filter({ hasText: 'Conectado agora' })).toHaveCount(3, { timeout: 20_000 });
        const unauthorizedTraffic = thirdTraffic.join('\n');
        expect(unauthorizedTraffic).not.toContain('PRIVADO-DND-VIDEO');
        expect(unauthorizedTraffic).not.toContain('PRIVADO-DND-EDITADO');
        expect(unauthorizedTraffic).not.toContain('NOTA-VIDEO-OCULTA');
        character = (await api(master, snap)).body.characters[0];
        expect((await api(master, commands, { action: 'update', character_id: character.id, expected_revision: character.revision, assigned_user_id: thirdId, idempotency_key: crypto.randomUUID() })).status).toBe(200);
        await expect(player.getByRole('dialog', { name: 'Ficha do personagem', exact: true })).not.toBeVisible({ timeout: 20_000 });
        expect((await api(player, snap)).body.characters[0]).not.toHaveProperty('sheet_data');
        const after = (await api(third, snap)).body.characters[0]; expect(after.sheet_data.traits.ideals).toBe('PRIVADO-DND-EDITADO');
        expect(thirdTraffic.filter(t => t.includes('characters.changed')).join('\n')).not.toContain('sheet_data');
        await master.setViewportSize({ width: 1920, height: 990 });
        await master.screenshot({ path: 'docs-implementacao/paridade-video/evidencias/final-sala-1920.png' });
        await master.goto(`${room}/mapas`); await openNewMap(master); await master.getByLabel('Nome do mapa').fill('Mapa sintético da revisão');
        await master.getByRole('button', { name: 'Criar mapa', exact: true }).click(); await expect(master.locator('.map-editor-page')).toBeVisible();
        for (const width of [1920, 867]) { await master.setViewportSize({ width, height: width === 1920 ? 990 : 465 }); await master.screenshot({ path: `docs-implementacao/paridade-video/evidencias/final-mapa-${width}.png` }); }
        await master.setViewportSize({ width: 1920, height: 990 }); await master.getByRole('button', { name: 'Propriedades do tabuleiro', exact: true }).click(); await master.screenshot({ path: 'docs-implementacao/paridade-video/evidencias/final-propriedades-1920.png' });
        await master.getByRole('button', { name: 'Fechar Propriedades do tabuleiro', exact: true }).click();
        await master.goto(room); await master.setViewportSize({ width: 867, height: 465 }); await master.screenshot({ path: 'docs-implementacao/paridade-video/evidencias/final-sala-867.png' });
        expect(errors).toEqual([]);
    } finally { await Promise.all(contexts.map(c => c.close())); }
});

test('video library: nested folders expand, filter persisted uploads and cancel map creation', async ({ page }) => {
    test.setTimeout(90_000);
    await login(page, 'mestre@freecast.test'); await page.goto('/mesas/nova');
    await page.getByLabel('Nome da mesa').fill(`ArvoreV${Date.now()}`);
    await page.getByRole('button', { name: 'Criar mesa', exact: true }).last().click();
    await expect(page.getByRole('button', { name: 'Novo personagem', exact: true })).toBeVisible();
    const library = `${new URL(page.url()).pathname}/mapas`; await page.goto(library);
    await page.locator('.folder-manager > summary').click();
    await page.getByLabel('Nome da pasta', { exact: true }).fill('Diretório sintético');
    await page.getByRole('button', { name: 'Criar pasta', exact: true }).click();
    const tree = page.getByRole('complementary', { name: 'Pastas da biblioteca', exact: true });
    await expect(tree.getByRole('button', { name: 'Diretório sintético', exact: true })).toBeVisible();
    await page.getByLabel('Nome da pasta', { exact: true }).fill('Subpasta sintética');
    await page.getByLabel('Pasta superior', { exact: true }).selectOption({ label: 'Diretório sintético' });
    await page.getByRole('button', { name: 'Criar pasta', exact: true }).click();
    await expect(tree.getByRole('button', { name: 'Subpasta sintética', exact: true })).toBeVisible();
    const rootSummary = tree.locator('details > summary').first();
    await rootSummary.focus(); await page.keyboard.press('Enter');
    await expect(tree.getByRole('button', { name: 'Subpasta sintética', exact: true })).not.toBeVisible();
    await rootSummary.focus(); await page.keyboard.press('Enter');
    await expect(tree.getByRole('button', { name: 'Subpasta sintética', exact: true })).toBeVisible();
    await openUpload(page);
    await page.getByLabel('Nome do recurso', { exact: true }).fill('Imagem sintética da subpasta');
    await page.getByLabel('Pasta do recurso', { exact: true }).selectOption({ label: 'Subpasta sintética' });
    await page.getByLabel('Imagem de mapa ou token', { exact: true }).setInputFiles({ name: 'arvore.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', 'base64') });
    await page.getByRole('button', { name: 'Enviar', exact: true }).click();
    await expect(page.locator('.asset-library-card')).toHaveCount(1);
    await tree.getByRole('button', { name: 'Diretório sintético', exact: true }).click(); await expect(page.locator('.asset-library-card')).toHaveCount(0);
    await tree.getByRole('button', { name: 'Subpasta sintética', exact: true }).click(); await expect(page.locator('.asset-library-card')).toHaveCount(1);
    const before = (await state(page)).maps;
    await openNewMap(page); await page.getByLabel('Nome do mapa', { exact: true }).fill('Cancelado sem criação'); await page.keyboard.press('Escape');
    await expect(page.getByRole('dialog', { name: 'Novo mapa', exact: true })).not.toBeVisible();
    expect((await state(page)).maps).toEqual(before);
    await page.reload(); await expect(tree.getByRole('button', { name: 'Subpasta sintética', exact: true })).toBeVisible();
    await tree.getByRole('button', { name: 'Subpasta sintética', exact: true }).click(); await expect(page.locator('.asset-library-card')).toContainText('Imagem sintética da subpasta');
    await page.setViewportSize({ width: 1920, height: 990 }); await page.screenshot({ path: 'docs-implementacao/paridade-video/evidencias/final-arvore-1920.png' });
});
