# Auditoria de entrada

30/11/2026, Freecast. A origem observada foi `main`, commit `b8fb97a`, um commit à frente de `origin/main`. O README e dois relatórios históricos já tinham alterações locais. Os dois arquivos Projeto_VTT_Firecast estavam sem rastreamento. O ponto de recuperação contém o hash, um patch binário e cópias dos cinco arquivos locais em `%TEMP%\freecast-recovery-20261130-111049`. O desenvolvimento permaneceu na árvore atual após avaliar a separação em branch. O diretório Git é somente leitura neste ambiente.

## Base existente

O objetivo anterior era uma mesa web independente com chat persistido, mapas compartilhados e referência funcional ao Firecast. A aplicação tem Laravel 12.70.0, PHP 8.2.12, Inertia 2, Vue 3.5.44, TypeScript, Vite 7.3.7, Konva 10.9.0, Echo/Reverb 1.12.0, PostgreSQL 17 via Docker e arquivos privados em disco. O banco local documentado é `freecast` e a validação usa `freecast_test`. A fonte inclui controllers, políticas, migrações, seeders, testes e capturas da revisão anterior. Veja [arquitetura](../architecture/ARCHITECTURE.md).

| Área | Estado observado antes das correções |
|---|---|
| Contas | Cadastro, login, recuperação, perfil e sessões Laravel presentes. A página de login carregou antes das alterações. |
| Campanhas | Catálogo, criação, entrada pública/por senha e remoção de participante. O botão de convite copiava a página protegida por vínculo de membro. |
| Chat e dados | Chat público, privado, narração, formatação básica e anexos de imagens. Dados gerados no servidor, sem `kh`/`kl`. Busca, exportação e canais de grupo ausentes. |
| Biblioteca | Pastas e subpastas de imagens, upload privado e filtro. Documentos, árvore de todos os tipos e movimentação pendentes. |
| Mapas e combate | Canvas, grid, tokens, PV, iniciativa manual, régua, desenhos, névoa e importação limitada. Paredes, portais e luzes importados são dados do mestre sem comportamento de iluminação. |
| Fichas | Ficha genérica e modelo manual `dnd5` versionável via contrato JSON. Sem edição D&D 2024 explicitamente versionada, cálculos de regras ou rolagem de perícia. |
| Macros | Texto e comandos de dados em sequência com escopos pessoal e compartilhado. Variáveis e ações por ficha pendentes. |
| Tempo real | HTTP com comandos e recibos, autorização por audiência, outbox, fila, Reverb e recuperação. Recuperação inicial de eventos desde cursor zero merece medição. |

## Execução inicial e recuperação

- `npm.cmd run build` passou antes das mudanças de aplicação, incluindo `vue-tsc`. O repo possui Laravel Pint. O escopo desta rodada usa Pint nos PHP adicionados e modificados.
- O Docker Desktop estava parado. A primeira tentativa expirou durante a inicialização. A recuperação de `docker compose up -d postgres` iniciou o container existente e reabriu a porta 5434. Nenhuma migration ou seed foi aplicada em `freecast` nesta rodada.
- Servidor HTTP inicial no loopback 8015 com sessão de arquivo e cache em memória. O Playwright MCP abriu `/login`, verificou título e observou zero erros/avisos de console nessa rota. [Captura de entrada](initial-login.png).
- A indisponibilidade inicial do banco impediu a captura de uma mesa autenticada no código original. A primeira suíte PostgreSQL foi executada após o início da mudança de dados. A distinção entre as execuções está no [relatório de testes](../testing/TEST_REPORT.md).
- As capturas e resultados de outubro foram conferidos pelo Evidence Collector e servem como evidência histórica. [Resultados históricos](../../docs-implementacao/paridade-video/RESULTADOS-EXECUTADOS.md).

## Riscos de continuidade

A publicação continua dependente da operação segura das contas e mesa mencionadas no histórico. O estado atual dessas contas não foi consultado neste ciclo. A biblioteca de imagem e a ficha estruturada têm caminhos de persistência diferentes e requerem uma política coerente antes de permitir reparenting e documentos. O frontend recebe a imagem de fundo integral na névoa manual. A projeção de entidades tem testes próprios. O histórico visual de rolagem vem do replay de eventos, enquanto o endpoint paginado serve mensagens. O crescimento do replay e o carregamento inicial de recursos da biblioteca exigem perfil de desempenho.

Os principais pontos de entrada são `README.md`, `routes/web.php`, `routes/channels.php`, `database/migrations`, `tests/Feature`, `tests/Browser` e `scripts/Run-Part4ATests.ps1`. A retomada do projeto está em [PROJECT_STATE.md](../PROJECT_STATE.md).
