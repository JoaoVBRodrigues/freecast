# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: characters.spec.ts >> 4A: sheets, private payloads, linked token, combat and reconnect with three contexts
- Location: tests\Browser\characters.spec.ts:23:1

# Error details

```
Error: expect(locator).toContainText(expected) failed

Locator: locator('.character-list')
Expected substring: "Aurora 4A"
Received string:    "Nenhum personagem visível."
Timeout: 5000ms

Call log:
  - Expect "toContainText" locator('.character-list') with timeout 5000ms
  - waiting for locator('.character-list')
    14 × locator resolved to <div data-v-b46cfdb0="" class="character-list">…</div>
       - unexpected value "Nenhum personagem visível."

```

```yaml
- text: Nenhum personagem visível.
```

# Test source

```ts
  1   | import { openNewMap, openUpload, openImport, toggleMapOptions } from './video-ui';
  2   | import { expect, test, type Page } from '@playwright/test';
  3   | 
  4   | async function signIn(page: Page, email: string) {
  5   |     await page.goto('/login');
  6   |     await page.getByLabel('E-mail').fill(email);
  7   |     await page.getByLabel('Senha', { exact: true }).fill('Mesa2026!');
  8   |     await page.getByRole('button', { name: 'Entrar', exact: true }).click();
  9   |     await expect(page.getByRole('heading', { name: 'Início' })).toBeVisible();
  10  | }
  11  | 
  12  | async function api(page: Page, url: string, body?: Record<string, unknown>) {
  13  |     return page.evaluate(async ({ url, body }) => {
  14  |         const cookie = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='));
  15  |         const response = await fetch(url, { method: body ? 'POST' : 'GET', headers: {
  16  |             Accept: 'application/json', 'Content-Type': 'application/json',
  17  |             ...(cookie ? { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice(11)) } : {}),
  18  |         }, ...(body ? { body: JSON.stringify(body) } : {}) });
  19  |         return { status: response.status, body: await response.json() };
  20  |     }, { url, body });
  21  | }
  22  | 
  23  | test('4A: sheets, private payloads, linked token, combat and reconnect with three contexts', async ({ browser, page: master }) => {
  24  |     test.setTimeout(180_000);
  25  |     const contexts = [await browser.newContext(), await browser.newContext()];
  26  |     const player = await contexts[0].newPage();
  27  |     const third = await contexts[1].newPage();
  28  |     const title = `Parte4A ${Date.now()}`;
  29  |     try {
  30  |         await signIn(master, 'mestre@freecast.test');
  31  |         await master.getByRole('link', { name: 'Nova mesa' }).first().click();
  32  |         await master.getByLabel('Nome da mesa').fill(title);
  33  |         await master.getByLabel('Sistema').fill('Sistema próprio');
  34  |         await master.getByRole('button', { name: 'Criar mesa', exact: true }).last().click();
  35  |         await expect(master.getByRole('button', { name: 'Novo personagem' })).toBeVisible();
  36  |         const roomId = new URL(master.url()).pathname.split('/').at(-1)!;
  37  |         for (const [page, email] of [[player, 'jogador@freecast.test'], [third, 'convidada@freecast.test']] as const) {
  38  |             await signIn(page, email);
  39  |             await page.goto('/mesas');
  40  |             await page.locator('.room-card').filter({ hasText: title }).getByRole('button', { name: 'Entrar na mesa' }).click();
  41  |             await expect(page.getByRole('link', { name: `Mesa: ${title}` })).toBeVisible();
  42  |         }
  43  |         const thirdTraffic: string[] = [];
  44  |         third.on('websocket', socket => socket.on('framereceived', frame => thirdTraffic.push(String(frame.payload))));
  45  |         await third.reload();
  46  |         await master.goto(`/mesas/${roomId}/mapas`);
  47  |         await openUpload(master); await master.getByLabel('Nome do recurso').fill('Retrato sintético 4A');
  48  |         await master.getByLabel('Tipo de recurso').selectOption('token');
  49  |         await master.locator('input[type=file]').setInputFiles({ name: 'portrait.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', 'base64') });
  50  |         await master.getByRole('button', { name: 'Enviar', exact: true }).click();
  51  |         await expect(master.locator('.asset-library-card').filter({ hasText: 'Retrato sintético 4A' })).toBeVisible();
  52  |         await openNewMap(master); await master.getByLabel('Nome do mapa').fill('Campo 4A');
  53  |         await master.getByRole('button', { name: 'Criar mapa', exact: true }).click();
  54  |         await expect(master.getByRole('button', { name: 'Adicionar token Retrato sintético 4A ao mapa' })).toBeVisible();
  55  |         await master.getByRole('button', { name: 'Adicionar token Retrato sintético 4A ao mapa' }).click();
  56  |         await master.locator('.map-object-list button').filter({ hasText: 'Retrato sintético 4A' }).first().click();
  57  |         await master.getByRole('button', { name: 'Novo personagem' }).click();
  58  |         await master.getByLabel('Nome do personagem').fill('Aurora 4A');
  59  |         await master.getByLabel('PV máximo').fill('20');
  60  |         await master.getByLabel('PV atual').fill('18');
  61  |         await master.getByLabel('Anotações privadas').fill('SEGREDO-PRIVADO-4A');
  62  |         await master.getByLabel('Jogador responsável').selectOption({ label: 'Theo Arantes' });
  63  |         await master.getByLabel('Retrato da biblioteca').selectOption({ label: 'Retrato sintético 4A' });
  64  |         await master.getByLabel('Nome e PV visíveis à mesa').check();
  65  |         await master.getByRole('button', { name: 'Adicionar atributo', exact: true }).click();
  66  |         await master.getByLabel('Nome do atributo').fill('Força');
  67  |         await master.getByLabel('Valor do atributo').fill('12');
  68  |         await master.getByRole('button', { name: 'Adicionar recurso', exact: true }).click();
  69  |         await master.getByLabel('Nome do recurso').fill('Mana');
  70  |         await master.getByLabel('Recurso máximo', { exact: true }).fill('5');
  71  |         await master.getByLabel('Recurso atual', { exact: true }).fill('3');
  72  |         await master.getByRole('button', { name: 'Salvar personagem' }).click();
  73  |         const hero = master.locator('.character-list article').filter({ hasText: 'Aurora 4A' });
  74  |         await expect(hero).toContainText('PV 18/20');
  75  |         await hero.getByRole('button', { name: 'Vincular token', exact: true }).click();
  76  |         await expect(hero.getByRole('button', { name: 'Desvincular token' })).toBeVisible();
  77  |         await expect(master.locator('.map-object-list')).toContainText('Aurora 4A · PV 18/20');
> 78  |         await expect(player.locator('.character-list')).toContainText('Aurora 4A');
      |                                                         ^ Error: expect(locator).toContainText(expected) failed
  79  |         await expect(third.locator('.character-list')).toContainText('PV 18/20');
  80  |         const snapshotUrl = `/mesas/${roomId}/personagens`;
  81  |         let snapshot = (await api(master, snapshotUrl)).body;
  82  |         const heroId = snapshot.characters[0].id;
  83  |         const summary = (await api(third, snapshotUrl)).body.characters[0];
  84  |         expect(summary).not.toHaveProperty('notes');
  85  |         expect(summary).not.toHaveProperty('attributes');
  86  |         expect(summary).not.toHaveProperty('resources');
  87  |         expect((await api(third, `/mesas/${roomId}/personagens/comandos`, { action: 'update', character_id: heroId, expected_revision: snapshot.characters[0].revision, hp_current: 1, idempotency_key: crypto.randomUUID() })).status).toBe(403);
  88  |         await player.getByRole('button', { name: 'Aurora 4A', exact: true }).click();
  89  |         await expect(player.getByLabel('Anotações privadas')).toHaveValue('SEGREDO-PRIVADO-4A');
  90  |         await player.getByLabel('PV atual').fill('11');
  91  |         await player.getByRole('button', { name: 'Salvar personagem' }).click();
  92  |         await expect(hero).toContainText('PV 11/20');
  93  |         await expect(third.locator('.character-list')).toContainText('PV 11/20');
  94  |         await expect(master.locator('.map-object-list')).toContainText('PV 11/20');
  95  |         for (const [name, visible] of [['Batedor 4A', true], ['NPC-OCULTO-4A', false]] as const) {
  96  |             await master.getByRole('button', { name: 'Novo personagem' }).click();
  97  |             await master.getByLabel('Nome do personagem').fill(name);
  98  |             if (visible) await master.getByLabel('Nome e PV visíveis à mesa').check();
  99  |             await master.getByRole('button', { name: 'Salvar personagem' }).click();
  100 |             await expect(master.locator('.character-list')).toContainText(name);
  101 |         }
  102 |         expect(JSON.stringify((await api(third, snapshotUrl)).body)).not.toContain('NPC-OCULTO-4A');
  103 |         expect(JSON.stringify((await api(third, `/mesas/${roomId}/eventos`)).body)).not.toContain('SEGREDO-PRIVADO-4A');
  104 |         await master.getByLabel('Personagem no combate').selectOption({ label: 'Aurora 4A' });
  105 |         await master.getByLabel('Iniciativa', { exact: true }).fill('10');
  106 |         await master.getByRole('button', { name: 'Adicionar ao combate' }).click();
  107 |         await expect(master.locator('.combat-list')).toContainText('Aurora 4A');
  108 |         await master.getByLabel('Personagem no combate').selectOption({ label: 'Batedor 4A' });
  109 |         await master.getByRole('button', { name: 'Adicionar ao combate' }).click();
  110 |         await expect(master.locator('.combat-list li')).toHaveCount(2);
  111 |         await master.getByRole('button', { name: 'Iniciar combate', exact: true }).click();
  112 |         await expect(master.locator('.combat-list li.active')).toContainText('Aurora 4A');
  113 |         snapshot = (await api(master, snapshotUrl)).body;
  114 |         const next = { action: 'next', expected_revision: snapshot.combat.revision, idempotency_key: crypto.randomUUID() };
  115 |         expect((await api(master, `/mesas/${roomId}/combate/comandos`, next)).status).toBe(200);
  116 |         expect((await api(master, `/mesas/${roomId}/combate/comandos`, next)).body.replayed).toBe(true);
  117 |         await expect(master.locator('.combat-list li.active')).toContainText('Batedor 4A');
  118 |         expect((await api(master, `/mesas/${roomId}/combate/comandos`, { ...next, idempotency_key: crypto.randomUUID() })).status).toBe(409);
  119 |         await master.getByRole('button', { name: 'Próximo turno', exact: true }).click();
  120 |         await expect(third.getByText('Combate · Rodada 2', { exact: true })).toBeVisible();
  121 |         await contexts[0].setOffline(true);
  122 |         snapshot = (await api(master, snapshotUrl)).body;
  123 |         expect((await api(master, `/mesas/${roomId}/personagens/comandos`, { action: 'update', character_id: heroId, expected_revision: snapshot.characters[0].revision, hp_current: 9, idempotency_key: crypto.randomUUID() })).status).toBe(200);
  124 |         await expect(third.locator('.character-list')).toContainText('PV 9/20');
  125 |         await contexts[0].setOffline(false);
  126 |         await expect(player.locator('.character-list')).toContainText('PV 9/20', { timeout: 20000 });
  127 |         await player.reload();
  128 |         await expect(player.locator('.character-list')).toContainText('PV 9/20');
  129 |         await master.reload();
  130 |         await expect(master.locator('.map-object-list')).toContainText('Aurora 4A · PV 9/20');
  131 |         await player.goto(master.url());
  132 |         await expect(player.locator('.map-object-list')).toContainText('Aurora 4A · PV 9/20');
  133 |         await player.getByRole('button', { name: 'Aurora 4A', exact: true }).click();
  134 |         await expect(player.getByLabel('Anotações privadas')).toBeVisible();
  135 |         snapshot = (await api(master, snapshotUrl)).body;
  136 |         expect((await api(master, `/mesas/${roomId}/personagens/comandos`, { action: 'update', character_id: heroId, expected_revision: snapshot.characters[0].revision, assigned_user_id: null, idempotency_key: crypto.randomUUID() })).status).toBe(200);
  137 |         await expect(player.locator('.character-form')).toHaveCount(0);
  138 |         expect((await api(player, snapshotUrl)).body.characters[0]).not.toHaveProperty('notes');
  139 |         expect(thirdTraffic.join('\n')).not.toContain('SEGREDO-PRIVADO-4A');
  140 |         expect(thirdTraffic.join('\n')).not.toContain('NPC-OCULTO-4A');
  141 |         snapshot = (await api(master, snapshotUrl)).body;
  142 |         // Empirical CSRF proof on an authenticated mutating 4A endpoint.
  143 |         const csrfCommand = { action: 'update', character_id: heroId, expected_revision: snapshot.characters[0].revision, hp_current: 8, idempotency_key: crypto.randomUUID() };
  144 |         for (const token of [null, 'invalid-csrf-token']) {
  145 |             const status = await master.evaluate(async ({ url, body, token }) => {
  146 |                 const response = await fetch(url, { method: 'POST', headers: {
  147 |                     Accept: 'application/json', 'Content-Type': 'application/json',
  148 |                     ...(token ? { 'X-CSRF-TOKEN': token } : {}),
  149 |                 }, body: JSON.stringify(body) });
  150 |                 return response.status;
  151 |             }, { url: `/mesas/${roomId}/personagens/comandos`, body: csrfCommand, token });
  152 |             expect(status).toBe(419);
  153 |             expect((await api(master, snapshotUrl)).body).toEqual(snapshot);
  154 |         }
  155 |         expect((await api(master, `/mesas/${roomId}/personagens/comandos`, csrfCommand)).status).toBe(200);
  156 |         snapshot = (await api(master, snapshotUrl)).body;
  157 |         expect(snapshot.characters[0].hp_current).toBe(8);
  158 |         expect((await api(master, `/mesas/${roomId}/personagens/comandos`, {
  159 |             action: 'update', character_id: heroId, expected_revision: snapshot.characters[0].revision, hp_current: 9, idempotency_key: crypto.randomUUID(),
  160 |         })).status).toBe(200);
  161 |         snapshot = (await api(master, snapshotUrl)).body;
  162 |         await master.screenshot({ path: test.info().outputPath('parte4a-personagens-combate.png') });
  163 |     } finally { await Promise.all(contexts.map(c => c.close())); }
  164 | });
  165 | 
```