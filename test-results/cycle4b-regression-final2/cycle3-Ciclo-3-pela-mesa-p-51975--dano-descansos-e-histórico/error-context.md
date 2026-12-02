# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: cycle3.spec.ts >> Ciclo 3 pela mesa privada: armas, dano, descansos e histórico
- Location: tests\Browser\cycle3.spec.ts:35:1

# Error details

```
Error: {
    "message": "A ficha foi alterada. Reabra antes de salvar."
}

expect(received).toBeTruthy()

Received: false
```

# Page snapshot

```yaml
- generic [ref=f2e4]:
  - complementary "Navegação principal" [ref=f2e5]:
    - link "Freecast, início" [ref=f2e6] [cursor=pointer]:
      - /url: /
    - navigation [ref=f2e9]:
      - link "Início" [ref=f2e10] [cursor=pointer]:
        - /url: /
      - link "Mesas online" [ref=f2e14] [cursor=pointer]:
        - /url: /mesas
      - link "Minhas mesas" [ref=f2e17] [cursor=pointer]:
        - /url: /mesas?section=minhas
      - link "Favoritas" [ref=f2e20] [cursor=pointer]:
        - /url: /mesas?section=favoritas
      - link "Perfil" [ref=f2e23] [cursor=pointer]:
        - /url: /profile
    - link "Perfil de Mestre do Ciclo 3" [ref=f2e27] [cursor=pointer]:
      - /url: /profile
      - text: M
  - generic [ref=f2e28]:
    - navigation "Abas abertas" [ref=f2e29]:
      - link "Início" [ref=f2e30] [cursor=pointer]:
        - /url: /
      - 'link "Mesa: Mesa da Fortaleza 1796092759232" [ref=f2e35] [cursor=pointer]':
        - /url: /mesas/20
        - generic [aria-hidden] [ref=f2e38]: ×
      - link "Criar mesa" [ref=f2e39] [cursor=pointer]:
        - /url: /mesas/nova
      - generic [ref=f2e41]:
        - generic [ref=f2e42]: Mestre do Ciclo 3
        - button "Exibir painéis" [ref=f2e44] [cursor=pointer]:
          - generic [ref=f2e47]: Painéis
        - link "Mapas e biblioteca" [ref=f2e50] [cursor=pointer]:
          - /url: /mesas/20/mapas
          - generic [ref=f2e55]: Mapas
        - link "Explorar mesas" [ref=f2e56] [cursor=pointer]:
          - /url: /mesas
        - link "Preferências" [ref=f2e62] [cursor=pointer]:
          - /url: /profile
        - button "Sair da conta" [ref=f2e66] [cursor=pointer]
    - main [ref=f2e70]:
      - generic [ref=f2e72]:
        - complementary [ref=f2e73]:
          - generic [ref=f2e74]:
            - generic [ref=f2e75]:
              - heading "Biblioteca" [level=2] [ref=f2e76]
              - link "Abrir biblioteca de imagens" [ref=f2e79] [cursor=pointer]:
                - /url: /mesas/20/mapas
                - generic [ref=f2e80]: +
            - generic [ref=f2e81]:
              - link "Mapas e imagens da mesa" [ref=f2e82] [cursor=pointer]:
                - /url: /mesas/20/mapas
              - paragraph [ref=f2e85]: Envie imagens e organize mapas na biblioteca.
          - generic [ref=f2e86]:
            - heading "Macros" [level=2] [ref=f2e88]
            - generic [ref=f2e92]:
              - textbox "Nome da nova macro" [ref=f2e93]:
                - /placeholder: Nome
              - textbox "Ações da nova macro" [ref=f2e94]:
                - /placeholder: Mensagem ou /r por linha
              - combobox "Escopo da nova macro" [ref=f2e95]:
                - option "Pessoal nesta mesa" [selected]
                - option "Pessoal global"
                - option "Compartilhada da mesa"
              - button "Criar macro" [ref=f2e96] [cursor=pointer]
          - region "Personagens e combate" [ref=f2e101]:
            - generic [ref=f2e102]:
              - strong [ref=f2e103]: Personagens
              - button "Novo personagem" [ref=f2e104]
            - generic [ref=f2e105]:
              - article [ref=f2e106]:
                - button "Sentinela" [ref=f2e107]
                - generic [ref=f2e108]: PV 10/24
                - meter "PV de Sentinela" [ref=f2e109]
                - button "Interpretar" [ref=f2e110]
              - article [ref=f2e111]:
                - button "Guardião" [active] [ref=f2e112]
                - generic [ref=f2e113]: PV 30/30
                - meter "PV de Guardião" [ref=f2e114]
                - button "Interpretar" [ref=f2e115]
            - separator [ref=f2e116]
            - generic [ref=f2e117]:
              - strong [ref=f2e118]: Combate · Rodada 0
              - generic [ref=f2e119]: Encerrado
            - list
            - generic [ref=f2e120]:
              - combobox "Personagem no combate" [ref=f2e121]:
                - option "Escolha personagem" [selected]
                - option "Sentinela"
                - option "Guardião"
              - spinbutton "Iniciativa" [ref=f2e122]: "0"
              - button "Adicionar ao combate" [disabled] [ref=f2e123]
              - button "Iniciar combate" [ref=f2e124]
              - button "Próximo turno" [disabled] [ref=f2e125]
        - region "Conversa da mesa" [ref=f2e126]:
          - heading "Conversa" [level=2] [ref=f2e128]
          - generic [ref=f2e131]:
            - generic [ref=f2e132]: Hoje
            - article [ref=f2e134]:
              - generic [ref=f2e135]: R
              - generic [ref=f2e136]:
                - generic [ref=f2e137]:
                  - strong [ref=f2e138]: Rosa do Ciclo 3
                  - time [ref=f2e139]: 23:39
                - paragraph [ref=f2e140]:
                  - strong [ref=f2e141]: Sentinela · Ataque com arma · Lâmina de treino
                - paragraph [ref=f2e142]:
                  - strong [ref=f2e143]: /r 2d20kh1+5 = 17
                - generic [ref=f2e144]: Ficha +5
                - generic [ref=f2e145]: "2d20: 11, 12 · Mantidos: 12 (+12)"
                - generic [ref=f2e146]: constante 5 (+5)
            - article [ref=f2e147]:
              - generic [ref=f2e148]: R
              - generic [ref=f2e149]:
                - generic [ref=f2e150]:
                  - strong [ref=f2e151]: Rosa do Ciclo 3
                  - time [ref=f2e152]: 23:39
                - paragraph [ref=f2e153]:
                  - strong [ref=f2e154]: Sentinela · Dano de arma · Lâmina de treino
                - paragraph [ref=f2e155]:
                  - strong [ref=f2e156]: /r 1d4+3 = 4
                - generic [ref=f2e157]: Ficha +3
                - generic [ref=f2e158]: "1d4: 1 (+1)"
                - generic [ref=f2e159]: constante 3 (+3)
                - generic [ref=f2e160]: Dano Cortante
                - button "Aplicar dano do cartão" [ref=f2e161]
            - article [ref=f2e162]:
              - generic [ref=f2e163]: R
              - generic [ref=f2e164]:
                - generic [ref=f2e165]:
                  - strong [ref=f2e166]: Rosa do Ciclo 3
                  - time [ref=f2e167]: 23:39
                - paragraph [ref=f2e168]:
                  - strong [ref=f2e169]: Sentinela · Dano crítico · Lâmina de treino
                - paragraph [ref=f2e170]:
                  - strong [ref=f2e171]: /r 2d4+3 = 9
                - generic [ref=f2e172]: Ficha +3
                - generic [ref=f2e173]: "2d4: 4, 2 (+6)"
                - generic [ref=f2e174]: constante 3 (+3)
                - generic [ref=f2e175]: Dano Cortante · Crítico
                - button "Aplicar dano do cartão" [ref=f2e176]
          - generic [ref=f2e177]:
            - generic [ref=f2e179]:
              - generic [ref=f2e180]: Tipo da mensagem
              - combobox "Tipo da mensagem" [ref=f2e181]:
                - option "Pública" [selected]
                - option "Narração"
                - option "Ação"
                - option "Pensamento"
                - option "Privada"
            - textbox "Digite uma mensagem" [ref=f2e182]:
              - /placeholder: Digite uma mensagem...
            - generic [ref=f2e183]:
              - generic [ref=f2e184]:
                - button "Negrito" [ref=f2e185] [cursor=pointer]:
                  - strong [ref=f2e186]: B
                - button "Itálico" [ref=f2e187] [cursor=pointer]: I
                - button "Sublinhado" [ref=f2e188] [cursor=pointer]: U
                - button "Inserir rolagem" [ref=f2e190] [cursor=pointer]
              - button "Enviar mensagem" [disabled] [ref=f2e194]
            - status [ref=f2e198]: "Guardião: 21/30 PV."
        - complementary [ref=f2e199]:
          - heading "Participantes 3" [level=2] [ref=f2e201]:
            - text: Participantes
            - generic [ref=f2e207]: "3"
          - generic [ref=f2e208]: Mestre
          - article [ref=f2e211]:
            - generic [ref=f2e212]: M
            - generic [ref=f2e213]:
              - strong [ref=f2e214]: Mestre do Ciclo 3
              - generic [ref=f2e215]: Proprietário · Mestre
              - generic [ref=f2e218]: Membro cadastrado
          - generic [ref=f2e219]: Jogadores
          - article [ref=f2e222]:
            - generic [ref=f2e223]: R
            - generic [ref=f2e224]:
              - strong [ref=f2e225]: Rosa do Ciclo 3
              - generic [ref=f2e226]: Jogador
              - generic [ref=f2e227]: Membro cadastrado
          - article [ref=f2e228]:
            - generic [ref=f2e229]: I
            - generic [ref=f2e230]:
              - strong [ref=f2e231]: Ivo do Ciclo 3
              - generic [ref=f2e232]: Jogador
              - generic [ref=f2e233]: Membro cadastrado
          - link "Convidar jogadores" [ref=f2e234] [cursor=pointer]:
            - /url: /mesas/20/convites
          - generic [ref=f2e240]: Apenas participantes veem esta mesa.
```

# Test source

```ts
  1   | import { expect, test, type Page } from '@playwright/test';
  2   | 
  3   | const password = 'Ciclo3Freecast2026!';
  4   | const wait = { timeout: 20_000 };
  5   | const button = (page: Page, name: string) => page.getByRole('button', { name, exact: true });
  6   | const field = (page: Page, label: string) => page.getByLabel(label, { exact: true });
  7   | const character = (page: Page, id: number) => page.locator(`[data-character-id="${id}"]`);
  8   | 
  9   | async function register(page: Page, email: string, name: string) {
  10  |     await field(page, 'Nome de jogador').fill(name);
  11  |     await field(page, 'E-mail').fill(email);
  12  |     await field(page, 'Senha').fill(password);
  13  |     await field(page, 'Confirmar senha').fill(password);
  14  |     await button(page, 'Criar conta').click();
  15  | }
  16  | 
  17  | async function command(page: Page, action: () => Promise<unknown>, suffix = '/personagens/comandos') {
  18  |     const [response] = await Promise.all([
  19  |         page.waitForResponse(response => response.request().method() === 'POST' && new URL(response.url()).pathname.endsWith(suffix)),
  20  |         action(),
  21  |     ]);
> 22  |     expect(response.ok(), await response.text()).toBeTruthy();
      |                                                  ^ Error: {
  23  |     return response.json();
  24  | }
  25  | 
  26  | async function openNewCharacter(page: Page, name: string, maximum: number, current: number) {
  27  |     await button(page, 'Novo personagem').click();
  28  |     await field(page, 'Modelo da ficha').selectOption('dnd5e-2024');
  29  |     await field(page, 'Nome do personagem').fill(name);
  30  |     await field(page, 'PV máximo').fill(String(maximum));
  31  |     await field(page, 'PV atual').fill(String(current));
  32  |     await field(page, 'Nome e PV visíveis à mesa').check();
  33  | }
  34  | 
  35  | test('Ciclo 3 pela mesa privada: armas, dano, descansos e histórico', async ({ browser, browserName, page: master }) => {
  36  |     test.skip(browserName !== 'chromium', 'Aceitação do Ciclo 3 em Chromium');
  37  |     test.setTimeout(240_000);
  38  |     const suffix = String(Date.now());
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
```