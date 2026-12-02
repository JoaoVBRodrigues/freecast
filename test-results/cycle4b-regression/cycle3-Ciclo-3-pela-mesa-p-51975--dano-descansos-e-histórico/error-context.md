# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: cycle3.spec.ts >> Ciclo 3 pela mesa privada: armas, dano, descansos e histórico
- Location: tests\Browser\cycle3.spec.ts:35:1

# Error details

```
Error: expect(locator).toContainText(expected) failed

Locator: locator('.chat-message-roll').filter({ hasText: '/r 2d20kh1+5 =' })
Expected substring: "Lâmina de treino"
Timeout: 20000ms
Error: element(s) not found

Call log:
  - Expect "toContainText" locator('.chat-message-roll').filter({ hasText: '/r 2d20kh1+5 =' }) with timeout 20000ms
  - waiting for locator('.chat-message-roll').filter({ hasText: '/r 2d20kh1+5 =' })

```

```yaml
- complementary "Navegação principal":
  - link "Freecast, início":
    - /url: /
  - navigation:
    - link "Início":
      - /url: /
    - link "Mesas online":
      - /url: /mesas
    - link "Minhas mesas":
      - /url: /mesas?section=minhas
    - link "Favoritas":
      - /url: /mesas?section=favoritas
    - link "Perfil":
      - /url: /profile
  - link "Perfil de Rosa do Ciclo 3":
    - /url: /profile
    - text: R
- navigation "Abas abertas":
  - link "Início":
    - /url: /
  - 'link "Mesa: Mesa da Fortaleza 1796091642810"':
    - /url: /mesas/14
  - link "Criar mesa":
    - /url: /mesas/nova
  - text: Rosa do Ciclo 3
  - button "Exibir painéis": Painéis
  - button "Sair da mesa"
  - link "Mapas e biblioteca":
    - /url: /mesas/14/mapas
    - text: Mapas
  - link "Explorar mesas":
    - /url: /mesas
  - link "Preferências":
    - /url: /profile
  - button "Sair da conta"
- main:
  - complementary:
    - heading "Biblioteca" [level=2]
    - link "Abrir biblioteca de imagens":
      - /url: /mesas/14/mapas
      - text: +
    - link "Mapas e imagens da mesa":
      - /url: /mesas/14/mapas
    - paragraph: Envie imagens e organize mapas na biblioteca.
    - heading "Macros" [level=2]
    - textbox "Nome da nova macro":
      - /placeholder: Nome
    - textbox "Ações da nova macro":
      - /placeholder: Mensagem ou /r por linha
    - combobox "Escopo da nova macro":
      - option "Pessoal nesta mesa" [selected]
      - option "Pessoal global"
    - button "Criar macro"
    - region "Personagens e combate":
      - strong: Personagens
      - article:
        - button "Sentinela"
        - text: PV 10/24
        - meter "PV de Sentinela"
        - button "Interpretar"
      - article:
        - button "Guardião"
        - text: PV 30/30
        - meter "PV de Guardião"
        - button "Interpretar"
      - separator
      - strong: Combate · Rodada 0
      - text: Encerrado
      - list
  - region "Conversa da mesa":
    - heading "Conversa" [level=2]
    - text: Hoje A conversa da mesa começa aqui. Tipo da mensagem
    - combobox "Tipo da mensagem":
      - option "Pública" [selected]
      - option "Narração"
      - option "Ação"
      - option "Pensamento"
      - option "Privada"
    - textbox "Digite uma mensagem":
      - /placeholder: Digite uma mensagem...
    - button "Negrito":
      - strong: B
    - button "Itálico": I
    - button "Sublinhado": U
    - button "Inserir rolagem"
    - button "Enviar mensagem" [disabled]
  - complementary:
    - heading "Participantes 2" [level=2]
    - text: Mestre
    - article:
      - text: M
      - strong: Mestre do Ciclo 3
      - text: Proprietário · Mestre Membro cadastrado
    - text: Jogadores
    - article:
      - text: R
      - strong: Rosa do Ciclo 3
      - text: Jogador Membro cadastrado
    - text: Apenas participantes veem esta mesa.
```

# Test source

```ts
  39  |     const roomName = `Mesa da Fortaleza ${suffix}`;
  40  |     const names = ['Rosa do Ciclo 3', 'Ivo do Ciclo 3'];
  41  |     const [playerContext, observerContext] = await Promise.all([browser.newContext(), browser.newContext()]);
  42  |     const [player, observer] = await Promise.all([playerContext.newPage(), observerContext.newPage()]);
  43  |     const pages = [master, player, observer];
  44  |     for (const page of pages) {
  45  |         page.setDefaultTimeout(25_000);
  46  |         await page.setViewportSize({ width: 1366, height: 850 });
  47  |     }
  48  |     let roomPath = '';
  49  |     let attackerId = 0;
  50  |     let targetId = 0;
  51  |     let criticalTotal = 0;
  52  |     const privateText = `Recado de teste reservado ${suffix}`;
  53  |     const card = (page: Page, expression: string) => page.locator('.chat-message-roll').filter({ hasText: `/r ${expression} =` });
  54  | 
  55  |     try {
  56  |         await test.step('Mesa protegida com mestre e dois jogadores em sessões independentes', async () => {
  57  |             await master.goto('/register');
  58  |             await register(master, `mestre-c3-${suffix}@freecast.test`, 'Mestre do Ciclo 3');
  59  |             await expect(master.getByRole('heading', { name: 'Início' })).toBeVisible(wait);
  60  |             await master.goto('/mesas/nova');
  61  |             await field(master, 'Nome da mesa').fill(roomName);
  62  |             await master.getByRole('radio', { name: 'Com senha' }).check();
  63  |             await field(master, 'Senha da mesa').fill(password);
  64  |             await button(master, 'Criar mesa').click();
  65  |             await expect(button(master, 'Novo personagem')).toBeVisible(wait);
  66  |             roomPath = new URL(master.url()).pathname;
  67  |             await master.getByRole('link', { name: 'Convidar jogadores' }).click();
  68  | 
  69  |             for (const [index, page] of [player, observer].entries()) {
  70  |                 const { id } = await command(master, () => button(master, 'Criar convite').click(), '/convites');
  71  |                 await page.goto(await field(master, `Link do convite ${id}`).inputValue());
  72  |                 await expect(page).toHaveURL(/\/login$/);
  73  |                 await page.getByRole('link', { name: 'Criar conta' }).click();
  74  |                 await register(page, `jogador-c3-${index}-${suffix}@freecast.test`, names[index]);
  75  |                 await expect(page.getByRole('heading', { name: `Convite para ${roomName}` })).toBeVisible(wait);
  76  |                 await button(page, 'Aceitar convite').click();
  77  |                 await expect(page.getByRole('link', { name: `Mesa: ${roomName}` })).toBeVisible(wait);
  78  |             }
  79  |             await master.goto(roomPath);
  80  |         });
  81  | 
  82  |         await test.step('Arma, dados de vida, magia e recurso salvos na ficha D&D 2024', async () => {
  83  |             await openNewCharacter(master, 'Sentinela', 24, 10);
  84  |             await field(master, 'Nível').fill('3');
  85  |             await field(master, 'Força').fill('16');
  86  |             await field(master, 'Constituição').fill('14');
  87  |             await master.getByText('Armas e ataques', { exact: true }).click();
  88  |             await button(master, 'Adicionar arma').click();
  89  |             await field(master, 'Nome da arma').fill('Lâmina de treino');
  90  |             await field(master, 'Dados de dano').fill('1d4');
  91  |             await field(master, 'Tipo de dano da arma').selectOption('slashing');
  92  |             await field(master, 'Proficiente com a arma').check();
  93  |             await master.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
  94  |             await button(master, 'Adicionar dado de vida').click();
  95  |             await field(master, 'Classe do dado de vida').fill('Guerreiro');
  96  |             await field(master, 'Total de dados de vida').fill('3');
  97  |             await master.getByRole('tab', { name: 'Contadores' }).click();
  98  |             await button(master, 'Adicionar recurso').click();
  99  |             await field(master, 'Nome do recurso').fill('Fôlego');
  100 |             await field(master, 'Recurso máximo').fill('2');
  101 |             await field(master, 'Recurso atual').fill('2');
  102 |             await field(master, 'Descanso do contador').selectOption('short');
  103 |             await field(master, 'Reposição do contador').selectOption('full');
  104 |             await master.getByRole('tab', { name: 'Magias' }).click();
  105 |             await button(master, 'Configurar espaços nível 1').click();
  106 |             await field(master, 'Espaços totais nível 1').fill('2');
  107 |             await button(master, 'Nova magia 1').click();
  108 |             await field(master, 'Nome da magia').fill('Sinal da sentinela');
  109 |             await field(master, 'Preparada').check();
  110 |             await button(master, 'Concluir edição da magia').click();
  111 |             await master.getByLabel('Jogador responsável').selectOption({ label: names[0] });
  112 |             ({ characterId: attackerId } = await command(master, () => button(master, 'Salvar personagem').click()));
  113 |             await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
  114 | 
  115 |             await openNewCharacter(master, 'Guardião', 30, 30);
  116 |             ({ characterId: targetId } = await command(master, () => button(master, 'Salvar personagem').click()));
  117 |             await expect(button(master, 'Fechar ficha')).toHaveCount(0, wait);
  118 |             for (const page of pages) {
  119 |                 await expect(character(page, attackerId)).toContainText('PV 10/24', wait);
  120 |                 await expect(character(page, targetId)).toContainText('PV 30/30', wait);
  121 |             }
  122 |         });
  123 | 
  124 |         await test.step('Jogador rola arma salva. Apenas autor e mestre recebem os cartões', async () => {
  125 |             await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
  126 |             await player.getByText('Armas e ataques', { exact: true }).click();
  127 |             await expect(field(player, 'Nome da arma')).toHaveValue('Lâmina de treino');
  128 |             await expect(button(player, 'Reverter última alteração de PV')).toHaveCount(0);
  129 |             const attack = await command(player, () => button(player, 'Rolar ataque com vantagem').click());
  130 |             expect(attack.result.expression).toBe('2d20kh1+5');
  131 |             const damage = await command(player, () => button(player, 'Rolar dano da arma').click());
  132 |             expect(damage.result.expression).toBe('1d4+3');
  133 |             const critical = await command(player, () => button(player, 'Rolar dano crítico').click());
  134 |             expect(critical.result.expression).toBe('2d4+3');
  135 |             criticalTotal = critical.result.total;
  136 |             await expect(player.getByRole('status').filter({ hasText: 'Rolagem publicada para você e para o mestre.' })).toBeVisible(wait);
  137 |             await button(player, 'Fechar ficha').click();
  138 |             for (const page of [player, master]) {
> 139 |                 await expect(card(page, attack.result.expression)).toContainText('Lâmina de treino', wait);
      |                                                                    ^ Error: expect(locator).toContainText(expected) failed
  140 |                 await expect(card(page, attack.result.expression)).toContainText('Mantidos:', wait);
  141 |                 await expect(card(page, damage.result.expression)).toContainText('Lâmina de treino', wait);
  142 |                 await expect(card(page, critical.result.expression)).toContainText('Lâmina de treino', wait);
  143 |             }
  144 |             await expect(button(player, 'Aplicar dano do cartão')).toHaveCount(0);
  145 |             await expect(observer.locator('.chat-message-roll')).toHaveCount(0);
  146 |             const token = (await player.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN');
  147 |             expect(token).toBeDefined();
  148 |             const denied = await player.request.post(`${roomPath}/personagens/comandos`, {
  149 |                 headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token!.value) },
  150 |                 data: { action: 'undo-health', character_id: attackerId, expected_revision: 1, idempotency_key: globalThis.crypto.randomUUID() },
  151 |             });
  152 |             expect(denied.status()).toBe(403);
  153 |             const image = test.info().outputPath('cartao-critico-mestre.png');
  154 |             await card(master, '2d4+3').screenshot({ path: image });
  155 |             await test.info().attach('cartao-critico-mestre', { path: image, contentType: 'image/png' });
  156 |         });
  157 | 
  158 |         await test.step('Mestre aplica dano do cartão ao alvo e reverte a alteração de PV', async () => {
  159 |             await card(master, '2d4+3').getByRole('button', { name: 'Aplicar dano do cartão', exact: true }).click();
  160 |             const dialog = master.getByRole('dialog', { name: 'Aplicar dano da rolagem' });
  161 |             await expect(dialog.getByLabel('Alvo do dano')).toHaveCSS('background-color', 'rgb(36, 36, 36)');
  162 |             await dialog.getByLabel('Alvo do dano').selectOption(String(targetId));
  163 |             const applied = await command(master, () => dialog.getByRole('button', { name: 'Aplicar dano', exact: true }).click());
  164 |             expect(applied.summary.hp).toBe(30 - criticalTotal);
  165 |             for (const page of pages) await expect(character(page, targetId)).toContainText(`PV ${30 - criticalTotal}/30`, wait);
  166 |             await expect(observer.locator('.chat-message-roll')).toHaveCount(0);
  167 | 
  168 |             await character(master, targetId).getByRole('button', { name: 'Guardião' }).click();
  169 |             const reverted = await command(master, () => button(master, 'Reverter última alteração de PV').click());
  170 |             expect(reverted.summary.hp).toBe(30);
  171 |             await expect(field(master, 'PV atual')).toHaveValue('30', wait);
  172 |             await button(master, 'Fechar ficha').click();
  173 |             for (const page of pages) await expect(character(page, targetId)).toContainText('PV 30/30', wait);
  174 |         });
  175 | 
  176 |         await test.step('Descansos recuperam PV e atualizam dados de vida com persistência', async () => {
  177 |             await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
  178 |             await player.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
  179 |             await expect(field(player, 'Classe do dado de vida')).toHaveValue('Guerreiro');
  180 |             await expect(field(player, 'Recurso para gastar')).toHaveCSS('color', 'rgb(238, 238, 238)');
  181 |             await expect(field(player, 'Recurso para gastar')).toHaveCSS('background-color', 'rgb(36, 36, 36)');
  182 |             await field(player, 'Recurso para gastar').selectOption('0');
  183 |             const spend = await command(player, () => button(player, 'Gastar recurso').click());
  184 |             expect(spend.summary.resource_after).toBe(1);
  185 |             await expect(player.getByRole('status').filter({ hasText: 'Fôlego: 2 → 1.' })).toBeVisible(wait);
  186 |             await field(player, 'Magia para conjurar').selectOption('0');
  187 |             await field(player, 'Espaço para gastar').selectOption('1');
  188 |             const cast = await command(player, () => button(player, 'Conjurar magia salva').click());
  189 |             expect(cast.summary.spell_name).toBe('Sinal da sentinela');
  190 |             expect(cast.summary.slot_level).toBe(1);
  191 |             await expect(player.getByRole('status').filter({ hasText: 'Sinal da sentinela conjurada' })).toBeVisible(wait);
  192 |             await field(player, 'Dados a gastar no descanso').fill('1');
  193 |             player.once('dialog', dialog => dialog.accept());
  194 |             const short = await command(player, () => button(player, 'Fazer descanso curto').click());
  195 |             expect(short.summary.hp_before).toBe(10);
  196 |             expect(short.summary.hit_dice_healing).toHaveLength(1);
  197 |             const recovered = short.summary.hit_dice_healing[0].roll.total + 2;
  198 |             expect(short.summary.hp_after).toBe(10 + recovered);
  199 |             expect(short.summary.resources_restored).toEqual([expect.objectContaining({ resource_name: 'Fôlego', resource_after: 2 })]);
  200 |             await expect(field(player, 'Dados de vida gastos')).toHaveValue('1', wait);
  201 |             await expect(character(observer, attackerId)).toContainText(`PV ${10 + recovered}/24`, wait);
  202 | 
  203 |             player.once('dialog', dialog => dialog.accept());
  204 |             const long = await command(player, () => button(player, 'Fazer descanso longo').click());
  205 |             expect(long.summary.hp_after).toBe(24);
  206 |             expect(long.summary.hit_dice_restored).toBe(1);
  207 |             expect(long.summary.spell_slots_restored).toBe(1);
  208 |             await expect(field(player, 'Dados de vida gastos')).toHaveValue('0', wait);
  209 |             await player.reload();
  210 |             await expect(character(player, attackerId)).toContainText('PV 24/24', wait);
  211 |             await character(player, attackerId).getByRole('button', { name: 'Sentinela' }).click();
  212 |             await player.getByText('Dados de vida, descansos e recursos', { exact: true }).click();
  213 |             await expect(field(player, 'Dados de vida gastos')).toHaveValue('0');
  214 |             const image = test.info().outputPath('descanso-persistido.png');
  215 |             await player.getByText('Dados de vida, descansos e recursos', { exact: true }).locator('..').screenshot({ path: image });
  216 |             await test.info().attach('descanso-persistido', { path: image, contentType: 'image/png' });
  217 |             await button(player, 'Fechar ficha').click();
  218 |         });
  219 | 
  220 |         await test.step('A conversa pagina mensagens anteriores sem expor conteúdo privado', async () => {
  221 |             await field(master, 'Digite uma mensagem').fill('/r 1d20+50');
  222 |             await command(master, () => button(master, 'Enviar mensagem').click(), '/mensagens');
  223 |             for (const page of pages) await expect(card(page, '1d20+50')).toHaveCount(1, wait);
  224 |             await field(master, 'Tipo da mensagem').selectOption('private');
  225 |             await field(master, 'Destinatário da mensagem privada').selectOption({ label: names[0] });
  226 |             await field(master, 'Digite uma mensagem').fill(privateText);
  227 |             await command(master, () => button(master, 'Enviar mensagem').click(), '/mensagens');
  228 |             await expect(player.getByText(privateText, { exact: true })).toBeVisible(wait);
  229 | 
  230 |             // Fill one page through the authenticated browser endpoint without adding UI click delays.
  231 |             await master.evaluate(async ({ roomPath, suffix }) => {
  232 |                 const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='));
  233 |                 if (!token) throw new Error('O navegador não tem o token XSRF da sessão.');
  234 |                 for (let index = 1; index <= 52; index++) {
  235 |                     const result = await fetch(`${roomPath}/mensagens`, {
  236 |                         method: 'POST',
  237 |                         headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token.slice('XSRF-TOKEN='.length)) },
  238 |                         body: JSON.stringify({ body: `Registro ${suffix} · ${index}`, message_type: 'public', idempotency_key: crypto.randomUUID() }),
  239 |                     });
```