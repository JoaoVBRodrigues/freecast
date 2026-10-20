# Registro das execuções — 20/10/2026

**Transcrição resumida das saídas reais retornadas pelas ferramentas de execução nesta sessão.** Não é um relatório JSON gerado retrospectivamente pelo Playwright. Os caminhos abaixo conservam artefatos nativos; `.last-run.json` descreve apenas a sua respectiva invocação, não todos os cenários desta revisão. Números totais foram obtidos pelos resultados individuais, não pelo último arquivo JSON.

| Invocação / saída efetiva | Saída do processo | Artefatos locais preservados |
|---|---|---|
| `php artisan test`, após helper GD, antes dos servidores: `Tests: 69 passed (870 assertions)`, `Duration: 26.43s` | 0 | Fonte dos testes em `tests/Feature`; guardas em PHPUnit/PHP; execução retornada ao agente nesta sessão |
| Prepare: `Isolation verified in PHP: PostgreSQL freecast_test, exclusive test storage, validation runtime`, `Nothing to migrate`, `Seeding database` | 0 | Seeder exclusivo de teste; não executado em desenvolvimento |
| Build restrito recusou leitura ancestral esbuild; Build autorizado: `✓ built in 11.59s`, bundle `598.41 kB` | 1, depois 0 | `public/build` ignorado; build deve ser restaurado para o ambiente local ao final |
| RegressionVideo inicial: `ok 1 character-sheet (21.8s)`, `ok 2 characters (1.1m)`, `ok 3 dd2vtt (50.4s)`, integrado falhou régua; rodada interrompida | 1 | `test-results/paridade-video-regression/`; captura/trace da falha e capturas de ficha/4A/4C |
| Rodada focal: integrado falhou espera canvas após importação; `ok 2 map-tools (1.6m)`, `ok 3 cross-map (55.2s)`, `ok 4 maps (36.8s)`, `ok 5 rooms/login (6.8s)`, `ok 6 rooms/create/join (15.9s)`. Final: `1 failed`, `5 passed (4.5m)` | 1 | `test-results/paridade-video-focused/`; não sobrescrito pela reexecução seguinte |
| Reexecução somente integrado após resposta de confirmação explícita/espera de navegação: `ok 1 ... (2.0m)`, `1 passed (2.0m)` | 0 | `test-results/paridade-video-integrated-final/`; screenshots mestre/jogadores, sala/mapa |
| Realtime, com worker externo encerrado: `ok 1 ... (1.0m)`, `1 passed (1.1m)` | 0 | `test-results/paridade-video-realtime/`; `realtime-map-three-contexts.png`; próprio teste gerencia worker |
| BrowserVideo inicial: catálogo falhou leitura de página antecipada; `ok 2 ... presence and private structured sheet ... (37.9s)`; final `1 failed`, `1 passed (1.3m)` | 1 | `test-results/paridade-video/`; trace/capturas de falha catálogo e capturas finais da sala/mapa |
| Catálogo reexecutado após aguardar URL `page=2`: `ok 1 ... (37.9s)`, `1 passed (40.3s)` | 0 | `test-results/paridade-video-catalog-final/`; `final-catalogo-{1920,867}.png` |
| Árvore/biblioteca: `ok 1 ... (29.9s)`, `1 passed (33.8s)` | 0 | `test-results/paridade-video-tree/`; `final-arvore-1920.png` |
| Rechecagem focal do catálogo incluindo a classe histórica exata `.health-bars`: `ok 1 ... (34.3s)`, `1 passed (35.7s)` | 0 | `test-results/paridade-video-catalog-bars-final/`; stdout nativo salvo em `storage/app/testing/paridade-video/catalog-bars-final.log` |

Os wrappers focais ficam em `storage/app/testing/video-{phpunit,regression,integrated,realtime,catalog,tree}.ps1`, ignorados, sempre `-NoProfile -ExecutionPolicy Bypass -File`, `$ErrorActionPreference='Stop'`, ambiente isolado e verificação explícita de código de saída. Scripts rastreados `Run-Part4ATests.ps1 -Action BrowserVideo/RegressionVideo/RealtimeVideo` reproduzem os respectivos grupos. RealtimeVideo deve ser executado com worker externo encerrado; as outras regressões usam o worker do runner.

**Contagem distinta:** dez regressões (1 ficha, 1 personagens, 1 importação, 2 ferramentas, 1 mapas, 2 salas, 1 integrado, 1 realtime) e três cenários novos (catálogo, presença/documento privado, árvore/cancelamento): **13 cenários browser aprovados em invocações separadas**. Não somar tentativas falhas, smoke anterior ou repetições como novos cenários.

Nenhuma captura sozinha comprova persistência, autorização ou ausência de tráfego privado. Essas conclusões vêm dos asserts efetivamente executados nos arquivos de teste. Capturas do Freecast usam fixtures sintéticos; quadros pessoais do vídeo permanecem no storage local ignorado.

A primeira tentativa de capturar stderr+stdout em pipeline PowerShell interrompeu o wrapper por `NativeCommandError` ao tratar o warning NO_COLOR/FORCE_COLOR como erro. Não foi contada como resultado de teste. Confirmou-se ausência de worker Playwright remanescente; o wrapper passou a registrar somente stdout, mantendo stderr e propagação explícita do código nativo. A rechecagem focal acima passou e o log nativo permaneceu salvo. Nenhum runner rastreado foi enfraquecido.
