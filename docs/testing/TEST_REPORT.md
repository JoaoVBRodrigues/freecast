# Relatório de testes

## Ciclo 3

30/11/2026. O baseline de `d3b4856` passou com 87 testes e 1.038 asserções. A suíte atual passou com **117 testes e 1.273 asserções** no PostgreSQL `freecast_test`. Uma tentativa de testes unitários ocorreu durante a partida do PostgreSQL e registrou falhas de conexão. A primeira suíte completa encontrou um erro de fixture no teste de anexos. A imagem sintética passou a incluir largura e altura. [Medição de desempenho](PERFORMANCE_REPORT.md).

`Dnd2024WeaponsTest`, `Dnd2024RecoveryTest` e `Dnd2024Cycle3Test` cobrem fórmulas, armas salvas, audiência, comandos e permissões, aplicação de cartão, dano composto, reversão, consumo, recuperação e persistência. `RoomRealtimeTest` cobre cursor, ocultação de mensagens privadas, reprodução de eventos e alteração de visibilidade dos anexos. Revisões obsoletas e repetição de recibos são exercitadas em sequência. Contenção realmente simultânea segue pendente.

`npm.cmd run build -- --configLoader runner` passou com type checking. Playwright MCP fez login no ambiente isolado e preencheu o editor de armas numa ficha D&D 2024. A regressão `cycle2.spec.ts` aprovou as 36 etapas em Chromium. A primeira rodada de `cycle3.spec.ts` encontrou um nome de arma ausente no cartão e gerou um trace em `test-results/parte4d-cycle3`. O componente passou a exibir o campo persistido no evento.

O cenário do Ciclo 3 passou em 1,3 minuto com três contextos Chromium em 1366 × 850. Verificou a privacidade de cartões, dano e reversão, conjuração, consumo e recuperação de recursos, descanso curto e longo, recarga e paginação visível. Os traces das tentativas intermediárias estão em `test-results/parte4d-cycle3-verified` e `test-results/parte4d-cycle3-final`. A repetição em `test-results/parte4d-cycle3-evidence` também verificou as cores dos seletores no tema escuro e salvou as capturas abaixo. [Roteiro e cobertura](../audit/CYCLE_03_REPORT.md#d-testes-e-roteiro-de-50-etapas) · [Cartão](../audit/cycle3-cartao-critico-mestre.png) · [Ficha reaberta](../audit/cycle3-descanso-persistido.png).

O campo de texto da classe recebeu o mesmo fundo escuro após a captura. Uma checagem isolada em Chromium confirmou a cor e o fundo do campo e do seletor no CSS do build de desenvolvimento. Os serviços de navegador foram encerrados e os assets locais recompilados.

Para repetir, confira o banco e o storage com o executor e siga [Reproduzir em Windows](#reproduzir-em-windows). Execute os comandos abaixo com os serviços de validação ativos e as variáveis de teste carregadas.

```powershell
$env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle3'
$env:PLAYWRIGHT_LIST_PRINT_STEPS = '1'
npx.cmd playwright test tests/Browser/cycle2.spec.ts tests/Browser/cycle3.spec.ts
```

## Ciclo 2

O baseline do commit `2518bca` reproduziu 81 testes e 960 asserções. Após biblioteca, ficha 2024 e combate, a suíte final passou com 87 testes e 1.038 asserções. PostgreSQL `freecast_test` e disco dedicado foram conferidos pelo executor. O build com type checking passou usando `npm.cmd run build -- --configLoader runner`. Os dois scripts operacionais passaram. O benchmark reproduziu 4 consultas no histórico e 11 na cena. [Medições](PERFORMANCE_REPORT.md).

Os testes `CampaignLibraryTest` e `Dnd2024CycleTest` exercitam visibilidade herdada, busca, URL direta, compartilhamento, revogação, evento sem metadados, bloqueio de ciclo, revisão, cálculos, rolagem autorizada, imunidade, resistência, vulnerabilidade e idempotência. Exercitam também exclusão de conta dona de uma sala com documentos e reentrada de jogador que já teve acesso a handout. Os conflitos de revisão são exercitados por comandos separados. Contenção com requisições realmente simultâneas ainda precisa de ensaio próprio.

Playwright MCP executou login, criação de sala, escrita e leitura de Markdown básico em uma mesa descartável. A captura de desktop usou 1440 × 900 e a de celular, 390 × 844. [Desktop](../audit/cycle2-library-1440.png) · [Celular](../audit/cycle2-library-390.png).

O roteiro executável de aceitação está em `tests/Browser/cycle2.spec.ts`. Rode com o executor isolado, Apache, Reverb e worker. No PowerShell de validação, use `npx.cmd playwright test tests/Browser/cycle2.spec.ts`. Consulte o [relatório do ciclo](../audit/CYCLE_02_REPORT.md) para a execução mais recente.

A repetição final aprovou as 36 etapas num cenário Chromium em 2,6 minutos. Os passos 01–18 exercitaram cadastro e convites, ficha, biblioteca, pastas, arraste, handout e revogação, upload, grid e movimento sincronizado do token. Os passos 19–36 exercitaram narração, dados, perícia, macro, iniciativa, dano, atualização de PV, recarga, reconexão, acesso negado, fim de combate e histórico pela API. O histórico paginado pela interface, os demais navegadores e aparelhos externos continuam sem verificação neste ciclo.

As primeiras rodadas mostraram falhas no seletor da perícia, na interação do grid em diálogo fechado e no gesto baseado num tamanho de token fixo. O teste passou a usar rótulos explícitos, abrir as propriedades do tabuleiro e calcular o centro do token a partir da projeção autorizada. Outra rodada encontrou uma falha na tela do mestre. O chat agora assina o canal privado dos mestres e aceita eventos apenas para a mesa aberta. O resultado final está em `test-results/parte4d-cycle2-acceptance`. [Biblioteca](../audit/cycle2-acceptance-biblioteca.png) · [Mesa](../audit/cycle2-acceptance-mesa.png).

## Ciclo 1

30/11/2026. Windows 10.0.26300, i5-12450H, 12 processadores lógicos, 8 GiB, Node 22.23.2, PHP 8.2.12 com GD PNG/WebP, Laravel 12.70.0, Vue 3.5.44, PostgreSQL 17 e Reverb 1.12.0. Banco `freecast_test` e disco privado de teste aprovados pela guarda. O PostgreSQL local de desenvolvimento permaneceu sem migrations ou seed deste ciclo.

## Execução

| Verificação | Comando ou evidência |
|---|---|
| Baseline de assets e tipo | `npm.cmd run build` antes das mudanças na aplicação. Passou. O Vite avisou sobre chunk acima de 500 kB. |
| PHP, primeira regressão | `php artisan test` após a introdução do parser `kh`/`kl`. 77 testes e 884 asserções passaram. |
| PHP, regressão final | `php artisan test` após encerrar o ambiente de navegador. 81 testes e 960 asserções passaram na versão entregue. |
| Scripts operacionais | `tests/Operational/ScriptSafety.ps1` e `tests/Operational/TestActionSafety.ps1` passaram com execução PowerShell local. |
| Convites PHP | `php artisan test --filter=RoomInviteTest`. 4 testes e 76 asserções passaram. A primeira execução encontrou o manifesto Vite anterior às páginas novas. O teste de contrato HTTP foi isolado do manifesto. A validação de interface usa build e navegador. |
| Build de validação | `npm.cmd run build -- --configLoader runner` com as variáveis do executor. Passou e inclui `vue-tsc`. O carregador esbuild padrão teve erro de acesso ao diretório pai no sandbox. O chunk principal da compilação de teste mediu cerca de 599 kB minificado. |
| Playwright MCP | Login inicial em 8015 e tela de convites sem erros de console nos acessos conferidos. Na mesa de teste, mostrou `kh1` e `kl1` com os valores mantidos e recuperou os mesmos cartões e a mensagem após recarga. [Login](../audit/initial-login.png) · [Convites](../audit/recovery-invites.png) · [Dados](../audit/recovery-dice.png). |
| Playwright CLI, primeira rodada Apache | O cenário de dois convites privados e a proteção de ficha entre mapas passaram. O cenário integrado excedeu a espera ao sincronizar o movimento de token, e o de ferramentas excedeu a espera na atualização do desenho do jogador em outra sessão. Os comandos HTTP correspondentes receberam 200. Traces em `test-results/parte4d-recovery-apache`. |
| Playwright CLI, mesa privada | Passou com cadastro em três contextos, entrada por dois links, recusa antes do aceite, recusa de link consumido para outro jogador, revogação, narração e macro de quatro ações com `kh`/`kl`. Os dados permaneceram no chat após recarga. Evidência em `test-results/parte4d-recovery-final`. |
| Playwright CLI, integração | Passou com movimento sincronizado, desenho, névoa, ficha genérica, PV, início/fim de combate, privacidade, dados e macros, retomada após offline e recarga. Os ajustes de teste reabriram o inspetor após recarga e compararam o texto visível do cartão. O editor mantém a seleção do token enquanto ele permanecer disponível. [Mapa](../audit/integrated-mapa-1440.png) · [Mesa](../audit/integrated-mesa-1440.png). |
| Playwright CLI, ferramentas de mapa | Passaram os dois cenários de régua, desenho, névoa e filtragem entre mapas depois da correção no editor. A suíte final de mapa e integração registrou 3 aprovações em `test-results/parte4d-recovery-verified`. |
| Benchmark PostgreSQL | Histórico de 50 mensagens sem anexos caiu de 104 para 4 consultas. Projeção da cena com 100 tokens caiu de 209 para 11. O ensaio mede leituras sintéticas no kernel, em séries curtas. [Metodologia e timings](PERFORMANCE_REPORT.md). |

## Reproduzir em Windows

Use o [executor isolado](../../docs-implementacao/ENTREGA-4D.md#repetir-os-testes). O Apache isolado recusou acesso ao caminho de configuração no sandbox e serviu a aplicação após escalada. O PHP no loopback permitiu a inspeção inicial e a captura de convite, mas foi trocado pelo Apache após perda de assets em uma execução automatizada. Em uma sessão PowerShell descartável com execução de scripts permitida:

```powershell
. .\scripts\Use-Part4ATestEnvironment.ps1
php scripts/test-action.php assert
if ($LASTEXITCODE -ne 0) { throw 'Guarda de teste recusou o ambiente.' }
npm.cmd run build -- --configLoader runner
```

Inicie Apache, Reverb e worker com as ações `Serve`, `Reverb` e `Worker` do executor em terminais separados. Use o ambiente de validação em outro terminal para rodar:

```powershell
npx.cmd playwright test tests/Browser/room-invites.spec.ts tests/Browser/integrated.spec.ts tests/Browser/map-tools.spec.ts
```

Use o PostgreSQL e o disco de teste exclusivos. Encerre os servidores de validação antes de PHP ou do [benchmark](PERFORMANCE_REPORT.md). Recompile os assets com o ambiente de desenvolvimento para voltar à porta Reverb normal.

## Limites do roteiro de 36 passos

A suíte existente divide o roteiro em cenários. `room-invites.spec.ts` exercita três cadastros, dois convites de mesa privada, bloqueio antes do aceite e revogação. `integrated.spec.ts` usa fixtures próprias e cobre mapa, ficha genérica, token, chat, macro, persistência e combate. `map-tools.spec.ts` cobre névoa, desenho, régua e filtragem. Os testes de biblioteca aninhada e ficha manual têm registros históricos de outubro. [Evidência histórica](../../docs-implementacao/paridade-video/RESULTADOS-EXECUTADOS.md).

O roteiro integral requer documentos públicos e privados, ficha D&D 2024 e rolagem por perícia, iniciativa rolada e ação formal de dano. O fluxo do histórico de mensagens antigas após combate, o aceite concorrente de um convite, acessibilidade com leitor de tela, espectador e conexões de dispositivos externos permanecem sem verificação integral.
