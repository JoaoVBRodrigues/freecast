# Freecast · Relatório do Ciclo 2

## A. Resumo executivo

30/11/2026. O ciclo partiu de `2518bca`, com árvore de imagens, fichas manuais e combate com iniciativa e ajuste de PV manuais. O baseline reproduziu **81 testes PHP e 960 asserções**. A pilha Laravel, Vue, Konva, PostgreSQL e Reverb foi preservada.

O ciclo acrescentou documentos editáveis, movimentos com revisão, privacidade herdada, handouts seletivos, modelo D&D 2024, rolagens autoritativas pela ficha, iniciativa individual e ações de PV. O funcionamento em produção e a equivalência integral com o Firecast ainda exigem trabalho.

## B. Comparativo funcional

| Módulo | Antes | Agora | Evidência | Pendência |
|---|---|---|---|---|
| Biblioteca | Imagens | Imagens e documentos na mesma árvore | CampaignLibraryTest e MCP | Vínculos de mapas, fichas e outros tipos |
| Pastas | Criar e renomear | Mover pela configuração ou por arraste, recalcular o ramo e recusar ciclo | CampaignLibraryTest | Ordenação e concorrência simultânea |
| Documentos | Ausentes | Criar, editar, mover, excluir e ler Markdown básico | PHPUnit e MCP | Anexos adicionais e editor avançado |
| Handouts | Ausentes | Compartilhar com jogadores escolhidos e recolher | CampaignLibraryTest | Grupos e interface de auditoria |
| ACL herdada | Aplicada na criação de pastas/imagens | Recalculada para pastas e documentos, com projeção filtrada | CampaignLibraryTest | Mudança de ACL de imagem com referências anteriores |
| Ficha D&D 2024 | Ficha básica e `dnd5` manual | `dnd5e-2024` com cálculos explícitos | Dnd2024CycleTest | Ataques de arma, descansos e automação de magias |
| Rolagens pela ficha | Ausentes | Atributo, perícia, resistência, iniciativa e ataque mágico | Dnd2024CycleTest | Rolagens por arma, dano, cura e dados de vida |
| Combate | Iniciativa manual | Iniciativa individual pela ficha e comandos de PV | Dnd2024CycleTest | Coletiva, desempate editável e turno anterior |
| Dano e cura | Ajuste direto de PV | Resistência, imunidade, vulnerabilidade, PV temporários e cura | Dnd2024CycleTest | Condições, efeitos combinados e reversão |
| Chat narrativo | Narração e mensagens | Cartão da ficha inclui finalidade, personagem e modificadores | Teste de audiência em PHP | Persona, conversa privada em grupo e publicação configurável |
| NPCs | Personagens genéricos | Cadastro por personagem | Módulo existente | Alternar persona e falar como NPC |
| Macros | Texto e dados por etapas | Fluxo anterior preservado | Regressão PHP | Parâmetros e ações de ficha |
| Mapas | Konva, grid, token e importação | Token reflete os PV da ação de combate | Projeções existentes e roteiro do ciclo | Ferramentas avançadas |
| Névoa | Manual e com projeção de entidades | Mesmo modelo de visibilidade | Regressão PHP | Confidencialidade dos pixels da imagem de fundo |
| Iluminação | Geometria importada | Geometria privada continua disponível ao mestre | Regressão de importação em PHP | Luz, portas, paredes e linha de visão |
| Multiplayer | Reverb, outbox e recuperação | Invalidação de biblioteca sem corpo, título ou ID de documento | PHPUnit e MCP | Validação prolongada e sob carga |
| Segurança | Autorização por mesa e recurso | Escape de Markdown, revisão, herança e concessão auditada | Testes por papel e scripts operacionais | Concorrência real e piloto externo |
| Performance | Otimizações do Ciclo 1 | Contagens anteriores reproduzidas | Benchmark 38 asserções | Bundle acima de 500 kB e benchmark de ACL profunda |
| Hospedagem | Guia e piloto local | Guia inclui nova migration e validação isolada | [Guia](../deployment/DEPLOYMENT_GUIDE.md) | Piloto externo e produção |

## C. Matriz e D. Roteiro de aceitação

A [matriz existente](../FEATURE_MATRIX.md) mantém 79 IDs. A distribuição atual é 1 VERIFIED, 52 PARTIAL, 7 IMPLEMENTED_UNTESTED e 19 NOT_IMPLEMENTED. BROKEN, BLOCKED, DEFERRED, NOT_APPLICABLE e UI_ONLY têm zero registros entre os 79 IDs. Os estados descrevem cada requisito inteiro.

O fluxo único em `tests/Browser/cycle2.spec.ts` terminou com **36 aprovadas, zero reprovadas e zero sem execução**. É um cenário Chromium com três contextos independentes, um personagem D&D 2024 e um token vinculado na mesa de teste. O passo de histórico usa a API autenticada. A paginação do histórico pela interface segue fora dessa verificação. [Relatório de testes](../testing/TEST_REPORT.md) · [Biblioteca](cycle2-acceptance-biblioteca.png) · [Mesa](cycle2-acceptance-mesa.png).

## E. Agentes e F. Ferramentas

Backend Architect preparou modelos, migration e contrato de permissões. Frontend Developer preparou os tipos e o renderizador de conteúdo. As sessões desses agentes e de Game Designer foram interrompidas pelo limite de uso. A sessão principal integrou a biblioteca, verificou o SRD e implementou a ficha, o combate e os testes.

Reality Checker revisou código, testes e capturas. A revisão identificou uma possível corrida no teste entre atribuir e vincular o token e um conflito potencial na cascata de exclusão de conta com documentos. O teste de navegador agora aguarda a atribuição. A migration e o teste de exclusão foram ajustados e verificados em PostgreSQL. A revisão não certificou produção.

Foram usados Playwright MCP e CLI, Context7, documentação oficial do SRD, PHPUnit, PowerShell, Vite, Apache local, PostgreSQL e Reverb. A skill Reverse Engineer Anything foi localizada na instalação local. O código disponível e os testes cobriram os fluxos implementados, dispensando a execução da skill. As dependências existentes foram suficientes.

## G. Testes

Consulte os [comandos e resultados](../testing/TEST_REPORT.md) e o [benchmark](../testing/PERFORMANCE_REPORT.md). O ambiente de validação isolou banco, disco e serviços. As ações de concessão, revogação, atualização e PV foram testadas também como jogadores. A validação de concorrência simultânea, os demais navegadores e aparelhos externos seguem pendentes.

## H. Uso e I. Possibilidade de substituir o Firecast

| Pergunta | Resposta | Como usar ou limite |
|---|---|---|
| Criar campanhas? | SIM | **Nova mesa**, com opção de senha. |
| Convidar amigos? | SIM | **Convidar jogadores**, um link de 24 horas por pessoa. A instância precisa estar acessível. |
| Jogar pela internet? | NÃO VERIFICADO | A validação foi em loopback. |
| Criar pastas e subpastas? | SIM | **Mapas e biblioteca** → **Organizar pastas**. |
| Escrever documentos? | SIM | Use **Novo documento** e selecione sua pasta. |
| Esconder documentos? | SIM | Use **Somente mestre** no documento ou em uma pasta ancestral. |
| Compartilhar handouts? | SIM | Abra **Compartilhar handout**, marque os jogadores e salve. Desmarque para recolher. |
| Usar ficha D&D 2024? | PARCIAL | Escolha **D&D 2024** em **Novo personagem**. Há campos e cálculos iniciais. |
| Rolar diretamente pela ficha? | SIM | Reabra a ficha salva e selecione a ação, perícia e modo em **Rolar pela ficha**. O cartão chega ao autor e aos mestres. |
| Usar magias e recursos? | PARCIAL | Registro de magia e espaços, CD e ataque mágico. Gastos e descansos automáticos pendentes. |
| Criar macros? | SIM | Preencha o nome, o escopo e as etapas no painel de macros. |
| Combate automatizado? | PARCIAL | Adicione o participante, inicie combate e role sua iniciativa. Aplique dano ou cura no painel de regras da ficha. |
| Usar mapas? | SIM | Abra uma cena em **Mapas e biblioteca**, configure grid e vincule tokens. |
| Usar névoa? | SIM | O mestre tem revelação manual. A imagem de fundo pode permanecer acessível. |
| Usar iluminação dinâmica? | NÃO | Existe armazenamento de geometria importada. |
| Interpretar NPCs? | PARCIAL | Narração permite interpretar por texto. Persona própria segue pendente. |
| Salvar e recuperar campanhas? | PARCIAL | Estado persistente e backup operacional. Exportação autocontida da campanha pendente. |
| Criar sistemas personalizados? | PARCIAL | É possível usar fichas básicas e atributos manuais. Editor de sistemas pendente. |

## J. Pendências e K. Execução

- **Crítico.** Completar ações da ficha e combate D&D 2024, conforme SHEET-07, SHEET-08 e COM-03. Preservar as fichas antigas e os controles de autorização.
- **Alta.** LIB-03/04/05, ROOM-04, CHAT-03/05 e DICE-05. Avançar em árvore unificada, ACL de imagens, personagens ativos e audiências de chat.
- **Média.** MAP-07/08/15, UI-03, desempenho do bundle, piloto externo com HTTPS/WSS e restauração de campanha.
- **Baixa.** Áudio, sistemas autorais com editor, widgets e colaboração social.

Use PHP 8.2 com PDO PostgreSQL e GD, Node 22, Composer e Docker. O [README](../../README.md) fornece os comandos de PostgreSQL, HTTP, Reverb, worker, scheduler e backup. O endereço normal é `http://127.0.0.1:8000`. Os testes usam `freecast_test` e as portas 8014 e 8084. A migration aditiva de biblioteca foi aplicada na validação. Use os procedimentos de backup e migração do [estado do projeto](../PROJECT_STATE.md) para uma instância existente.

## L. Prompt de continuação

> Leia AGENTS.md, PROJECT_STATE.md, FEATURE_MATRIX.md e o relatório do Ciclo 2. Continue SHEET-07/08 e COM-03 no modelo dnd5e-2024, começando por ataques de arma e consumo de recursos. Use o SRD 5.2.1, a autorização de RoomCharacterData e RoomSyncService. Valide com PHPUnit no PostgreSQL isolado e Playwright em três contextos. Preserve fichas antigas e o isolamento dos cartões privados.
