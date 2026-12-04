# Relatório de testes

## Ciclo 7 · Validação do release

A repetição do baseline PHP em `freecast_test` registrou 149 testes e 1.928 asserções. Isso inclui os 8 testes unitários do codec ZIP. A primeira tentativa foi descartada por indisponibilidade inicial do PostgreSQL. Evidências de recuperação, portabilidade e aceitação integral estão no [relatório do Ciclo 7](../audit/CYCLE_07_REPORT.md).

Em 4/12, a suíte PHP completa passou com 152 testes e 2.035 asserções. O ensaio de restauração passou em 32 verificações no Chromium, incluindo autorização de mídia, três logins e persistência após reiniciar a instância descartável.

`BrowserArchive` passou em 38,7 segundos no mesmo ambiente isolado. A prova cobre download e importação pela interface, duas contas independentes, mesa nova, recusa ao titular original, persistência do chat e recursos da cópia.

O candidato com os patches reaprovou a suíte inteira de 152 testes e 2.035 asserções e as 46 etapas aplicáveis do cenário integrado Chromium. O registro integrado usa três sessões e identifica quatro etapas pós-beta adiadas. [Aceitação](BETA_ACCEPTANCE.md).

O ZIP representativo passou no Chromium em `freecast_test` e na instância isolada `freecast_beta` via Caddy HTTP em loopback. O conjunto comprovou pasta, documento com concessão restrita, macro, ficha, token, recarga e reatribuição por novo convite. [Evidências](../audit/CYCLE_07_REPORT.md#c-exportação-e-importação).

As onze regressões históricas do Chromium passaram em 11,3 minutos com `RegressionBeta`. As evidências ficam em `test-results/parte4d-cycle7-regression`.

## Ciclo 6 · Consolidação para o beta privado

O baseline de `23e81b8` reproduziu 133 testes PHP e 1.668 asserções. A checagem de schema consultou o desenvolvimento em modo leitura. As três migrations do Ciclo 5 estavam pendentes ali e presentes em `freecast_test`. O banco real ficou fora dos testes.

Os testes focados passaram com 9 testes e 219 asserções para ritual, concentração e audiências. A correção defensiva de previews e recibos passou com 10 testes e 299 asserções para mapa, sala e rolagens. A antiga asserção de broadcast de preview reservado foi substituída pela verificação de ausência, com o preview público ainda exercitado. A revisão independente e as evidências ficam no [relatório do ciclo](../audit/CYCLE_06_REPORT.md).

O Playwright MCP abriu a página de login em loopback. Use `Run-Part4ATests.ps1 -Action Prepare`, `Serve`, `Reverb` e `Worker` para preparar as dependências do Chromium. Execute os cenários em terminal separado configurado por `Use-Part4ATestEnvironment.ps1`.

O Chromium executou os 11 cenários com dois workers e passou todos em 11,1 minutos. O resultado cobre as oito regressões e os cenários de Markdown, rolagens por audiência e administração da mesa. As evidências estão em `test-results/parte4d-cycle6`. A fila e o ritual foram exercitados dentro do cenário de efeitos do Ciclo 5, em três sessões.

A suíte final passou com **141 testes e 1.891 asserções** após desligar Apache, Reverb e worker de teste. O build final passou. A verificação operacional aprovou seis recusas do launcher de beta e sete cenários de falha simulada dos scripts isolados. [Resultado de restauração](../audit/CYCLE_06_REPORT.md#f-segurança).

~~~powershell
$env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle6'
npx.cmd playwright test tests/Browser/characters.spec.ts tests/Browser/cycle2.spec.ts tests/Browser/cycle3.spec.ts tests/Browser/cycle4.spec.ts tests/Browser/cycle5.spec.ts tests/Browser/cycle5-library.spec.ts tests/Browser/cycle5-groups.spec.ts tests/Browser/cycle5-macros.spec.ts tests/Browser/cycle6-library-markdown.spec.ts tests/Browser/cycle6-roll-audiences.spec.ts tests/Browser/cycle6-room-administration.spec.ts --workers=1
~~~

O [roteiro de aceitação do beta](BETA_ACCEPTANCE.md) conserva 46 etapas aplicáveis e a numeração original. Paredes, portas, luz e visão individual estão adiadas.

## Ciclo 5 · Efeitos, combate, biblioteca e grupos

O baseline em `105bfdc` passou com 121 testes PHP e 1.337 asserções. Os testes focados de magias, iniciativa coletiva e referências da biblioteca passaram com 147 asserções em sete cenários. A primeira rodada Chromium aprovou os 36 passos de `cycle2.spec.ts`, os fluxos de `cycle3.spec.ts` e `cycle4.spec.ts` e a aplicação de magia com concorrência em `cycle5.spec.ts`. `characters.spec.ts` parou durante a transição de login. O primeiro teste da biblioteca parou no seletor da ficha. Os traces ficaram em `test-results/parte4d-cycle5`. [Relatório do ciclo](../audit/CYCLE_05_REPORT.md).

Em `test-results/parte4d-cycle5-etapas`, as etapas 18 e 22 passaram. O trace de `characters.spec.ts` registrou POST `200` do vínculo e um salto de mais de duas horas entre requisições da projeção, antes de interromper o teste. A repetição em `test-results/parte4d-cycle5-entrega` aprovou as quatro regressões, incluindo personagens, tokens vinculados e reconexão. Os scripts operacionais com mocks passaram e o build validou Vue e TypeScript. O Vite manteve o aviso de bundle principal acima de 500 kB.

O cenário da etapa 39 parou no primeiro teste ao procurar o nome com espaços. O trace mostrou que a macro já estava visível com o nome normalizado pela regra legada. A repetição em `test-results/parte4d-cycle5-macro` aprovou edição, execução autorizada, audiência dos cartões e persistência após recarga. [Cartão tipado](../audit/cycle5-macro-ficha.png).

A suíte PHP completa passou com **133 testes e 1.668 asserções** após encerrar o navegador e os servidores de teste. O ensaio de restauração sintético foi executado entre a validação Chromium e a suíte PHP. As migrations do Ciclo 5 foram usadas na base isolada e o build foi recompilado para a configuração normal. [Ensaio de restauração](../deployment/DEPLOYMENT_GUIDE.md#ciclo-5--preparação-do-beta-privado).

Após preparar `freecast_test` com o executor isolado, compile para o runtime de validação em loopback e mantenha Apache, Reverb e o worker em terminais separados. Com o mesmo ambiente no terminal do Playwright, execute:

```powershell
$env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle5'
npx.cmd playwright test tests/Browser/characters.spec.ts tests/Browser/cycle2.spec.ts tests/Browser/cycle3.spec.ts tests/Browser/cycle4.spec.ts tests/Browser/cycle5.spec.ts tests/Browser/cycle5-library.spec.ts tests/Browser/cycle5-groups.spec.ts tests/Browser/cycle5-macros.spec.ts --workers=1
```

Encerre os serviços de navegador antes do ensaio de restauração e da suíte PHP. [Procedimento](../deployment/DEPLOYMENT_GUIDE.md).

## Ciclo 4C — arraste, descanso, replay e personas

O baseline em `3e73cdc` com alterações locais reproduziu 119 testes e 1.309 asserções. O build passou. Em Chromium, a primeira reprodução com dois workers terminou com dois timeouts na atualização da ficha. A análise usou os traces do Ciclo 4B que chegaram ao arraste e ao descanso. [Causas e prevenção](../audit/CYCLE_04_REGRESSION_ANALYSIS.md).

A regressão com um worker aprovou `characters.spec.ts`, `cycle2.spec.ts` e `cycle3.spec.ts` em 4,5 min. O Ciclo 2 validou o primeiro PATCH e a árvore após recarga. O Ciclo 3 validou revisão, gasto e recuperação de recursos e espaços. Uma repetição de `characters.spec.ts` aprovou a projeção atual de tokens vinculados, privacidade e reconexão.

`cycle4.spec.ts` exercitou três sessões em 1366 × 850. A primeira rodada encontrou um seletor ambíguo entre a opção de condição e o cartão aplicado. O seletor passou a mirar o cartão. A rodada seguinte aprovou condições, concentração, autoria por NPC, ação/pensamento, reconexão e conflito real de rascunho. [Relatório e capturas](../audit/CYCLE_04C_REPORT.md).

A repetição de 1,8 minuto em `test-results/parte4d-cycle4c-complete` incluiu revogação da persona por reatribuição, remoção do NPC com autoria histórica preservada e coleta de chamadas ociosas. As tentativas anteriores preservam traces de conflito ao abrir uma ficha e de seletores do teste. Os scripts `ScriptSafety.ps1` e `TestActionSafety.ps1` passaram. A consulta `migrate:status` mostrou as migrations do Ciclo 4 aplicadas no ambiente de desenvolvimento.

A suíte PHP final passou com 121 testes e 1.337 asserções. Após uma primeira falha em `MapToolsTest`, a consulta direta de visibilidade voltou a ler o estado atual da névoa. O benchmark isolado passou com 38 asserções. [Resultados e metodologia](PERFORMANCE_REPORT.md).

No build final, a rodada em `test-results/parte4d-cycle4c-final` aprovou `characters.spec.ts`, `cycle3.spec.ts` e `cycle4.spec.ts`. No Ciclo 2, o preenchimento automatizado do dano ocorreu antes de o formulário sair do bloqueio de abertura. Foi enviado o valor inicial 1. A verificação agora aguarda o botão habilitado e exige que o corpo HTTP contenha 5, além de conservar as asserções de 13 PV na ficha e no token. O trace preserva a falha intermediária.

A execução separada em `test-results/parte4d-cycle4c-final-cycle2`, com os mesmos assets, aprovou as 36 etapas em 2,2 min. [Biblioteca após mover a pasta](../audit/cycle4c-biblioteca.png).

Para repetir em um terminal configurado pelo executor isolado, use o Playwright com um worker.

```powershell
$env:FREECAST_TEST_OUTPUT_DIR = 'test-results/parte4d-cycle4c'
npx.cmd playwright test tests/Browser/characters.spec.ts tests/Browser/cycle2.spec.ts tests/Browser/cycle3.spec.ts tests/Browser/cycle4.spec.ts --workers=1
```

## Ciclo 4 — sessão de continuidade

30/11/2026 a 01/12/2026. Foram adicionadas migrations aditivas para condições/concentração e personagens ativos/NPC/personas de chat. Um backup PostgreSQL foi criado antes das migrations no banco `freecast`. A suíte PHP completa passou com **119 testes e 1309 asserções** no PostgreSQL `freecast_test`. Os novos testes cobrem aplicação, remoção e expiração de condições, visibilidade mestre, concentração, replay, personagem ativo e autoria de NPC por jogador autorizado.

`npm.cmd run build` passou com type checking. A compilação manteve o aviso de chunk principal maior que 500 kB.

No ambiente browser isolado, Apache respondeu em `127.0.0.1:8014` e Reverb em `127.0.0.1:8084`. A preparação criou dados sintéticos em `freecast_test`. Playwright executou `characters.spec.ts` e `cycle3.spec.ts`: **0 passaram e 2 falharam** ao não reapresentar personagens visíveis nas listas de personagens após criação/vinculação. PHP confirmou os dados e autorizações; a causa da projeção/browser permanece em investigação nesta sessão. Não há aprovação browser nova para condições, concentração ou personas até que esses cenários sejam corrigidos e repetidos.

## Ciclo 4B — recuperação de personagens

- `characters.spec.ts`: **1 teste aprovado** em três contexts. Criou, atribuiu, vinculou e atualizou personagens; verificou PV no mapa, privacidade, reatribuição, reconexão e revisão.
- PHP completo: **119 testes e 1309 asserções aprovadas**.
- `npm.cmd run build`: aprovado com type checking.
- `cycle2.spec.ts`: falhou no movimento da pasta `Rascunhos` para `História`; nenhum PATCH de pasta apareceu no trace reproduzido.
- `cycle3.spec.ts`: falhou no fluxo de descanso por revisão do personagem. A resposta chegou com a ficha em revisão conflitante; o cenário não foi reaprovado.
- 8014/8084 não têm listeners ativos após a rodada. O PostgreSQL/migrations de desenvolvimento permanecem preservados.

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
