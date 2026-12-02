# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: cycle2.spec.ts >> 36 etapas da mesa privada com biblioteca, D&D 2024 e combate
- Location: tests\Browser\cycle2.spec.ts:25:1

# Error details

```
Error: expect(received).toBe(expected) // Object.is equality

Expected: true
Received: false

Call Log:
- Timeout 20000ms exceeded while waiting on the predicate
```

# Page snapshot

```yaml
- generic [ref=f3e4]:
  - complementary "Navegação principal" [ref=f3e5]:
    - link "Freecast, início" [ref=f3e6] [cursor=pointer]:
      - /url: /
    - navigation [ref=f3e9]:
      - link "Início" [ref=f3e10] [cursor=pointer]:
        - /url: /
      - link "Mesas online" [ref=f3e14] [cursor=pointer]:
        - /url: /mesas
      - link "Minhas mesas" [ref=f3e17] [cursor=pointer]:
        - /url: /mesas?section=minhas
      - link "Favoritas" [ref=f3e20] [cursor=pointer]:
        - /url: /mesas?section=favoritas
      - link "Perfil" [ref=f3e23] [cursor=pointer]:
        - /url: /profile
    - link "Perfil de Mestre do Ciclo" [ref=f3e27] [cursor=pointer]:
      - /url: /profile
      - text: M
  - generic [ref=f3e28]:
    - navigation "Abas abertas" [ref=f3e29]:
      - link "Início" [ref=f3e30] [cursor=pointer]:
        - /url: /
      - 'link "Mesa: Rota de Sal 1796092692831" [ref=f3e35] [cursor=pointer]':
        - /url: /mesas/19
        - generic [aria-hidden] [ref=f3e38]: ×
      - link "Criar mesa" [ref=f3e39] [cursor=pointer]:
        - /url: /mesas/nova
      - generic [ref=f3e41]:
        - generic [ref=f3e42]: Mestre do Ciclo
        - link "Explorar mesas" [ref=f3e43] [cursor=pointer]:
          - /url: /mesas
        - link "Preferências" [ref=f3e49] [cursor=pointer]:
          - /url: /profile
        - button "Sair da conta" [ref=f3e53] [cursor=pointer]
    - main [ref=f3e57]:
      - generic [ref=f3e58]:
        - generic [ref=f3e59]:
          - generic [ref=f3e60]:
            - link "Voltar à conversa" [ref=f3e61] [cursor=pointer]:
              - /url: /mesas/19
            - heading "Mapas e biblioteca" [level=1] [ref=f3e64]
            - paragraph [ref=f3e67]: Rota de Sal 1796092692831 · mapas, fundos e tokens da mesa
          - link "Conversa" [ref=f3e68] [cursor=pointer]:
            - /url: /mesas/19
        - navigation "Criar e importar recursos" [ref=f3e69]:
          - button "Novo mapa" [ref=f3e70] [cursor=pointer]
          - button "Enviar imagem" [ref=f3e72] [cursor=pointer]
          - button "Importar .dd2vtt" [ref=f3e77] [cursor=pointer]
        - generic [ref=f3e78]:
          - generic [ref=f3e79]:
            - heading "Mapas" [level=2] [ref=f3e80]
            - generic [ref=f3e81]: 0 mapa(s)
          - generic [ref=f3e82]: Ainda não há mapas nesta mesa.
        - generic [ref=f3e83]:
          - generic [ref=f3e84]:
            - heading "Biblioteca de recursos" [level=2] [ref=f3e85]
            - generic [ref=f3e86]: 0 imagem(ns)
          - group [ref=f3e87]:
            - generic "Organizar pastas" [ref=f3e88] [cursor=pointer]
            - generic [ref=f3e91]:
              - textbox "Nome da pasta" [ref=f3e92]
              - combobox "Pasta superior" [ref=f3e93]:
                - option "Raiz" [selected]
                - option "História"
                - option "Rascunhos"
                - option "Segredos"
                - option "Universo"
              - generic [ref=f3e94]:
                - checkbox "Exclusiva do mestre" [ref=f3e95]
                - text: Exclusiva do mestre
              - button "Criar pasta" [ref=f3e96] [cursor=pointer]
          - generic [ref=f3e97]:
            - complementary "Pastas da biblioteca" [ref=f3e98]:
              - button "Todas as imagens" [pressed] [ref=f3e99] [cursor=pointer]
              - button "Sem pasta" [ref=f3e100] [cursor=pointer]
              - list [ref=f3e101]:
                - listitem [ref=f3e102]:
                  - group [ref=f3e103]:
                    - button "Universo" [ref=f3e105] [cursor=pointer]
                    - list [ref=f3e108]:
                      - listitem [ref=f3e109]:
                        - group [ref=f3e110]:
                          - button "História" [ref=f3e112] [cursor=pointer]
                      - listitem [ref=f3e115]:
                        - group [ref=f3e116]:
                          - button "Rascunhos" [active] [ref=f3e118] [cursor=pointer]
                      - listitem [ref=f3e121]:
                        - group [ref=f3e122]:
                          - button "Segredos Mestre" [ref=f3e124] [cursor=pointer]:
                            - text: Segredos
                            - generic [ref=f3e127]: Mestre
            - generic [ref=f3e128]: Envie imagens próprias para usar nos mapas.
          - region "Documentos da biblioteca" [ref=f3e129]:
            - generic [ref=f3e130]:
              - heading "Documentos" [level=3] [ref=f3e131]
              - button "Novo documento" [ref=f3e132] [cursor=pointer]
            - generic [ref=f3e133]:
              - text: Buscar documentos
              - searchbox "Buscar documentos" [ref=f3e134]
            - paragraph [ref=f3e135]: Nenhum documento nesta seleção.
          - list [ref=f3e136]:
            - listitem [ref=f3e137]:
              - generic [ref=f3e138]:
                - textbox "Renomear pasta História" [ref=f3e139]: História
                - button "Renomear" [ref=f3e140] [cursor=pointer]
              - button "Excluir pasta História" [ref=f3e141] [cursor=pointer]
            - listitem [ref=f3e145]:
              - generic [ref=f3e146]:
                - textbox "Renomear pasta Rascunhos" [ref=f3e147]: Rascunhos
                - button "Renomear" [ref=f3e148] [cursor=pointer]
              - button "Excluir pasta Rascunhos" [ref=f3e149] [cursor=pointer]
            - listitem [ref=f3e153]:
              - generic [ref=f3e154]:
                - textbox "Renomear pasta Segredos" [ref=f3e155]: Segredos
                - button "Renomear" [ref=f3e156] [cursor=pointer]
              - generic [ref=f3e157]: Mestre
              - button "Excluir pasta Segredos" [ref=f3e158] [cursor=pointer]
            - listitem [ref=f3e162]:
              - generic [ref=f3e163]:
                - textbox "Renomear pasta Universo" [ref=f3e164]: Universo
                - button "Renomear" [ref=f3e165] [cursor=pointer]
              - button "Excluir pasta Universo" [ref=f3e166] [cursor=pointer]
```

# Test source

```ts
  10  |     await page.getByLabel('Senha', { exact: true }).fill(password);
  11  |     await page.getByLabel('Confirmar senha').fill(password);
  12  |     await page.getByRole('button', { name: 'Criar conta', exact: true }).click();
  13  | }
  14  | 
  15  | function afterMutation(page: Page, suffix: string, action: () => Promise<unknown>, method = 'POST') {
  16  |     return Promise.all([
  17  |         page.waitForResponse(response => response.request().method() === method && new URL(response.url()).pathname.endsWith(suffix)),
  18  |         action(),
  19  |     ]).then(([response]) => response);
  20  | }
  21  | 
  22  | const button = (page: Page, name: string) => page.getByRole('button', { name, exact: true });
  23  | const wait = { timeout: 20_000 };
  24  | 
  25  | test('36 etapas da mesa privada com biblioteca, D&D 2024 e combate', async ({ browser, page: master }) => {
  26  |     test.setTimeout(420_000);
  27  |     const suffix = String(Date.now());
  28  |     const roomName = `Rota de Sal ${suffix}`;
  29  |     const players = await Promise.all([browser.newContext(), browser.newContext()]);
  30  |     const [a, b] = await Promise.all(players.map(context => context.newPage()));
  31  |     const chats = [master, a, b];
  32  |     for (const page of chats) page.setDefaultTimeout(25_000);
  33  |     const names = ['Lia do Ciclo', 'Teo do Ciclo'];
  34  |     let roomPath = '';
  35  |     let publicDocument = '';
  36  |     let privateDocument = '';
  37  |     let characterId = 0;
  38  |     let mapPath = '';
  39  |     let tokenSelector = '';
  40  | 
  41  |     try {
  42  |         await test.step('01–04 e 16. Cadastro, campanha privada, convites e três contextos', async () => {
  43  |             await master.goto('/register');
  44  |             await register(master, `mestre-${suffix}@freecast.test`, 'Mestre do Ciclo');
  45  |             await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
  46  |             await master.goto('/mesas/nova');
  47  |             await master.getByLabel('Nome da mesa').fill(roomName);
  48  |             await master.getByRole('radio', { name: 'Com senha' }).check();
  49  |             await master.getByLabel('Senha da mesa').fill(password);
  50  |             await button(master, 'Criar mesa').click();
  51  |             await expect(button(master, 'Novo personagem')).toBeVisible(wait);
  52  |             roomPath = new URL(master.url()).pathname;
  53  |             await master.getByRole('link', { name: 'Convidar jogadores' }).click();
  54  |             for (const [index, page] of [a, b].entries()) {
  55  |                 const invite = await afterMutation(master, '/convites', () => button(master, 'Criar convite').click());
  56  |                 expect(invite.status()).toBe(201);
  57  |                 const { id } = await invite.json();
  58  |                 await page.goto(await master.getByLabel(`Link do convite ${id}`, { exact: true }).inputValue());
  59  |                 await expect(page).toHaveURL(/\/login$/);
  60  |                 await page.getByRole('link', { name: 'Criar conta' }).click();
  61  |                 await register(page, `jogador-${index}-${suffix}@freecast.test`, names[index]);
  62  |                 await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
  63  |                 await button(page, 'Aceitar convite').click();
  64  |                 await expect(page.getByRole('link', { name: `Mesa: ${roomName}` })).toBeVisible(wait);
  65  |             }
  66  |             await master.goto(roomPath);
  67  |         });
  68  | 
  69  |         await test.step('05–06. Personagem e ficha D&D 2024 criada pela interface', async () => {
  70  |             await button(master, 'Novo personagem').click();
  71  |             await master.getByLabel('Modelo da ficha').selectOption('dnd5e-2024');
  72  |             await master.getByLabel('Nome do personagem').fill('Navegadora');
  73  |             await master.getByLabel('Nível', { exact: true }).fill('5');
  74  |             await master.getByLabel('Inteligência', { exact: true }).fill('16');
  75  |             await master.getByText('Proficiências e especializações', { exact: true }).click();
  76  |             await master.getByLabel('Arcanismo', { exact: true }).selectOption('expertise');
  77  |             await master.getByLabel('PV máximo', { exact: true }).fill('20');
  78  |             await master.getByLabel('PV atual', { exact: true }).fill('18');
  79  |             await master.getByLabel('Jogador responsável').selectOption({ label: names[0] });
  80  |             await master.getByLabel('Nome e PV visíveis à mesa').check();
  81  |             const response = await afterMutation(master, '/personagens/comandos', () => button(master, 'Salvar personagem').click());
  82  |             expect(response.status()).toBe(200);
  83  |             characterId = (await response.json()).characterId;
  84  |             await expect(master.locator(`[data-character-id="${characterId}"]`)).toContainText('18/20', wait);
  85  |         });
  86  | 
  87  |         await test.step('07–11. Pastas, documentos, herança, handout e revogação em tempo real', async () => {
  88  |             const library = `${roomPath}/mapas`;
  89  |             await Promise.all(chats.map(page => page.goto(library)));
  90  |             await expect(button(master, 'Novo documento')).toBeVisible(wait);
  91  |             await master.getByText('Organizar pastas', { exact: true }).click();
  92  |             const makeFolder = async (name: string, parent?: string, locked = false) => {
  93  |                 await master.getByLabel('Nome da pasta', { exact: true }).fill(name);
  94  |                 if (parent) await master.getByLabel('Pasta superior').selectOption({ label: parent });
  95  |                 if (locked) await master.locator('.folder-create-form').getByRole('checkbox').check();
  96  |                 await button(master, 'Criar pasta').click();
  97  |                 await expect(master.getByRole('complementary', { name: 'Pastas da biblioteca' }).getByRole('button', { name: new RegExp(name) })).toBeVisible(wait);
  98  |             };
  99  |             await makeFolder('Universo');
  100 |             await makeFolder('História', 'Universo');
  101 |             await makeFolder('Segredos', 'Universo', true);
  102 |             await makeFolder('Rascunhos', 'Universo');
  103 |             const tree = master.getByRole('complementary', { name: 'Pastas da biblioteca' });
  104 |             master.once('dialog', dialog => dialog.accept());
  105 |             await tree.getByRole('button', { name: 'Rascunhos', exact: true }).dragTo(tree.getByRole('button', { name: 'História', exact: true }));
  106 |             await expect.poll(async () => {
  107 |                 const response = await master.request.get(`${roomPath}/biblioteca/projecao`);
  108 |                 const { folders } = await response.json() as { folders: Array<{ id: number; name: string; parent_id: number | null }> };
  109 |                 return folders.some(folder => folder.name === 'Rascunhos' && folder.parent_id === folders.find(item => item.name === 'História')?.id);
> 110 |             }, wait).toBe(true);
      |                      ^ Error: expect(received).toBe(expected) // Object.is equality
  111 |             const makeDocument = async (title: string, body: string, folder: string) => {
  112 |                 await button(master, 'Novo documento').click();
  113 |                 await master.getByLabel('Título do documento').fill(title);
  114 |                 await master.getByLabel('Conteúdo do documento').fill(body);
  115 |                 await master.getByLabel('Pasta do documento').selectOption({ label: folder });
  116 |                 const result = await afterMutation(master, '/biblioteca/documentos', () => button(master, 'Salvar documento').click());
  117 |                 expect(result.status()).toBe(200);
  118 |                 await expect(master.getByRole('dialog').getByText(body, { exact: true })).toBeVisible(wait);
  119 |                 return `${roomPath}/biblioteca/documentos/${(await result.json()).document_id}`;
  120 |             };
  121 |             publicDocument = await makeDocument('Atlas do estuário', 'A rota segue o rio.', 'Universo / História');
  122 |             await button(master, 'Fechar Atlas do estuário').click();
  123 |             privateDocument = await makeDocument('Rota secreta', 'O cais escondido fica ao norte.', 'Universo / Segredos');
  124 |             for (const player of [a, b]) {
  125 |                 await expect(button(player, 'Atlas do estuário')).toBeVisible(wait);
  126 |                 expect((await player.request.get(privateDocument)).status()).toBe(404);
  127 |                 await expect(button(player, 'Rota secreta')).toHaveCount(0);
  128 |             }
  129 |             await button(master, 'Compartilhar handout').click();
  130 |             await master.getByLabel(names[0], { exact: true }).check();
  131 |             await button(master, 'Salvar compartilhamento').click();
  132 |             await button(a, 'Rota secreta').click(wait);
  133 |             await expect(a.getByText('O cais escondido fica ao norte.', { exact: true })).toBeVisible(wait);
  134 |             expect((await b.request.get(privateDocument)).status()).toBe(404);
  135 |             await button(master, 'Compartilhar handout').click();
  136 |             await master.getByLabel(names[0], { exact: true }).uncheck();
  137 |             await button(master, 'Salvar compartilhamento').click();
  138 |             await expect(a.getByRole('dialog')).not.toBeVisible(wait);
  139 |             expect((await a.request.get(privateDocument)).status()).toBe(404);
  140 |             await a.reload();
  141 |             await expect(button(a, 'Atlas do estuário')).toBeVisible(wait);
  142 |             await expect(button(a, 'Rota secreta')).toHaveCount(0);
  143 |             await button(master, 'Fechar Rota secreta').click();
  144 |             await button(master, 'Atlas do estuário').click();
  145 |             await button(master, 'Editar documento').click();
  146 |             await master.getByLabel('Pasta do documento').selectOption({ label: 'Universo / Segredos' });
  147 |             await button(master, 'Salvar documento').click();
  148 |             await expect(a.getByRole('button', { name: 'Atlas do estuário', exact: true })).toHaveCount(0, wait);
  149 |             expect((await a.request.get(publicDocument)).status()).toBe(404);
  150 |             await button(master, 'Fechar Atlas do estuário').click();
  151 |             await master.screenshot({ path: test.info().outputPath('biblioteca.png'), fullPage: true });
  152 |         });
  153 | 
  154 |         await test.step('12–15, 17–18. Upload, grid, token vinculado e movimento sincronizado', async () => {
  155 |             await openUpload(master);
  156 |             await master.getByLabel('Nome do recurso').fill('Token da navegadora');
  157 |             await master.getByLabel('Tipo de recurso').selectOption('token');
  158 |             await master.locator('input[type=file]').setInputFiles({
  159 |                 name: 'token.png', mimeType: 'image/png',
  160 |                 buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', 'base64'),
  161 |             });
  162 |             await button(master, 'Enviar').click();
  163 |             await expect(master.locator('.asset-library-card').getByText('Token da navegadora')).toBeVisible(wait);
  164 |             await openImport(master);
  165 |             await master.getByLabel('Arquivo dd2vtt', { exact: true }).setInputFiles(path.resolve('tests/Fixtures/dd2vtt/geometria.dd2vtt'));
  166 |             await button(master, 'Validar e preparar prévia').click();
  167 |             await button(master, 'Confirmar importação e abrir novo mapa').click();
  168 |             await expect(master.locator('.map-editor-page')).toBeVisible(wait);
  169 |             mapPath = new URL(master.url()).pathname;
  170 |             await openMapInspector(master);
  171 |             await button(master, 'Propriedades do tabuleiro').click();
  172 |             const grid = master.getByLabel('Tamanho da célula do mapa');
  173 |             await expect(grid).toBeVisible(wait);
  174 |             await expect(grid).toHaveValue('50', wait);
  175 |             const editor = master.locator('.map-editor-page');
  176 |             const revision = Number(await editor.getAttribute('data-map-revision'));
  177 |             expect((await afterMutation(master, mapPath, () => grid.press('ArrowUp'), 'PATCH')).status()).toBe(303);
  178 |             await expect(editor).toHaveAttribute('data-map-revision', String(revision + 1), wait);
  179 |             await expect(grid).toHaveValue('51', wait);
  180 |             expect((await afterMutation(master, mapPath, () => grid.press('ArrowDown'), 'PATCH')).status()).toBe(303);
  181 |             await expect(editor).toHaveAttribute('data-map-revision', String(revision + 2), wait);
  182 |             await expect(grid).toHaveValue('50', wait);
  183 |             await button(master, 'Fechar Propriedades do tabuleiro').click();
  184 |             await ensureMapOptions(master);
  185 |             master.once('dialog', dialog => dialog.accept());
  186 |             await button(master, 'Revelar tudo').click();
  187 |             await button(master, 'Adicionar token Token da navegadora ao mapa').click();
  188 |             const token = master.locator('.map-object-list button').filter({ hasText: 'Token da navegadora' });
  189 |             const id = await token.getAttribute('data-testid');
  190 |             tokenSelector = id ?? '';
  191 |             await token.click();
  192 |             const playerPicker = master.getByLabel('Jogador autorizado a mover o token');
  193 |             const playerId = await playerPicker.getByRole('option', { name: names[0], exact: true }).getAttribute('value');
  194 |             const tokenId = tokenSelector.replace('map-object-select-', '');
  195 |             expect((await afterMutation(master, `/objetos/${tokenId}`, () => playerPicker.selectOption({ label: names[0] }), 'PATCH')).ok()).toBeTruthy();
  196 |             await expect(playerPicker).toHaveValue(playerId ?? '', wait);
  197 |             const linked = await afterMutation(master, '/personagens/comandos', () => master.locator(`[data-character-id="${characterId}"]`).getByRole('button', { name: 'Vincular token' }).click());
  198 |             expect(linked.ok()).toBeTruthy();
  199 |             await expect(master.getByTestId(tokenSelector)).toContainText('PV 18/20', wait);
  200 |             await Promise.all([a, b].map(page => page.goto(mapPath)));
  201 |             await a.setViewportSize({ width: 1440, height: 900 });
  202 |             await openMapInspector(a);
  203 |             await a.getByTestId(tokenSelector).click();
  204 |             await expect(a.getByText('Você pode mover este token.')).toBeVisible(wait);
  205 |             const canvas = a.locator('.map-canvas-host');
  206 |             await canvas.scrollIntoViewIfNeeded();
  207 |             const rect = (await canvas.boundingBox())!;
  208 |             const map = a.locator('.map-editor-page');
  209 |             const x = Number(await map.getAttribute('data-camera-x'));
  210 |             const y = Number(await map.getAttribute('data-camera-y'));
```