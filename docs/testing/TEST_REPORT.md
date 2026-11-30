# Relatório de testes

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
