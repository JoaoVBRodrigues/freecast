# Freecast · Relatório do Ciclo 5

## A. Resumo executivo

Em 2/12/2026, o Ciclo 5 partiu de `105bfdc`. O baseline local passou com 121 testes PHP e 1.337 asserções. A rodada ampliou a ficha D&D 2024, o rastreador de combate, a biblioteca, o chat privado e as macros. Preservou os contratos das fichas anteriores e acrescentou três migrations aditivas para referências, grupos e definições de macro.

## B. Evolução da matriz

| Estado | Ciclo 4C | Ciclo 5 |
|---|---:|---:|
| VERIFIED | 3 | 3 |
| PARTIAL | 53 | 53 |
| IMPLEMENTED_UNTESTED | 6 | 6 |
| NOT_IMPLEMENTED | 17 | 17 |
| Total | 79 | 79 |

Nenhum dos 79 IDs mudou para VERIFIED. SHEET-07/08, COM-01/03, LIB-01/03/05/06 e CHAT-05/06 ganharam cobertura em recortes. O requisito complementar de macros estruturadas e Lua passou a PARTIAL com a definição v1. Os critérios integrais continuam registrados na [matriz](../FEATURE_MATRIX.md).

## C. Testes

O histórico do Ciclo 4C registra quatro cenários Chromium aprovados e 43 de 50 etapas consolidadas. A execução do Ciclo 5 usa PostgreSQL `freecast_test`, Apache em `127.0.0.1:8014`, Reverb em `127.0.0.1:8084` e storage exclusivo. O cenário de magia aprovou cura em três sessões, recarga, disputa de revisão com uma resposta `200` e uma `409`, iniciativa coletiva, desempate e turno anterior. [Cartão de magia](cycle5-cartao-de-magia.png) · [Relatório de testes](../testing/TEST_REPORT.md).

| Verificação | Baseline ou histórico do Ciclo 4C | Ciclo 5 |
|---|---|---|
| Suíte PHP | 121 testes e 1.337 asserções | 133 testes e 1.668 asserções |
| Regressões Chromium | 4 cenários | 4 regressões e 4 cenários novos aprovados em rodadas separadas |
| Roteiro original | 36 etapas | 36 etapas no `cycle2.spec.ts` |
| Roteiro avançado consolidado | 43 de 50 | 46 de 50 |
| Build | PASS | PASS em Vue, TypeScript e Vite, com aviso de chunk acima de 500 kB |

## D. Sete etapas antes bloqueadas

| Etapa | Funcionalidade | Resultado | Evidência |
|---|---|---|---|
| 18 | Vínculos de mapas e fichas | PASS | Três sessões em `cycle5-library.spec.ts`, acesso do responsável, ausência para observador, abertura de mapa e ficha após recarga. [Captura](cycle5-ficha-vinculada.png). |
| 22 | Grupos privados | PASS | `cycle5-groups.spec.ts` cobre chat, rolagem, audiência, revogação, recarga e nova entrada em três sessões. [Captura](cycle5-grupo-rolagem.png). |
| 39 | Macros estruturadas | PASS | `cycle5-macros.spec.ts` criou, reordenou, editou e executou macro com ficha autorizada. Os resultados e os passos persistiram após recarga. [Captura](cycle5-macro-ficha.png). |
| 43 | Paredes | BLOCKED | A importação de geometria existe. O editor de paredes segue pendente. |
| 44 | Portas | BLOCKED | Interação e sincronização de abertura seguem pendentes. |
| 45 | Fontes de luz | BLOCKED | Iluminação e oclusão seguem pendentes. |
| 46 | Visão individual | BLOCKED | Projeção de visibilidade por observador segue pendente. |

## E. Funcionalidades e limites

| Recurso | Resultado implementado |
|---|---|
| Efeitos e magias · SHEET-07/08 | Efeito v1 opcional com dano ou cura, dados autorizados, conjuração com slot ou truque, alvo e teste de resistência para metade do dano. |
| Concentração e condições · COM-03 | Um efeito pode iniciar concentração. O dano registra uma CD pendente. Quando há vários danos antes de resolver o teste, a maior CD é conservada. O fim da concentração bloqueia aplicações futuras daquele cartão. Condições por rodada usam o mecanismo existente. |
| Iniciativa e turnos · COM-01 | Fichas D&D 2024 e NPCs elegíveis podem rolar em grupo. O mestre pode ajustar empate e voltar até o primeiro turno. Expirações já executadas permanecem. |
| Biblioteca · LIB-01/03/05/06 | Vínculos persistentes, busca, ordenação, movimento e remoção. O acesso cruza pasta, visibilidade do vínculo e autorização atual do original. |
| Grupos e audiências · CHAT-05/06 | Mensagens, dados e anexos de biblioteca usam leitura HTTP por participação vigente, com janela desde a inclusão. A audiência configurável do compositor geral está pendente. |
| Macros · §5.2 | Editor para mensagem, rolagem e teste de ficha. A definição v1 usa personagem autorizado, seleção na execução, revisão e transação. Os demais tipos de ação e Lua seguem pendentes. |
| Mapas avançados | Geometria interativa, iluminação e visão seguem pendentes. |
| Performance e concorrência | Benchmark local com biblioteca de 1.000 imagens, cena de 100 tokens e histórico de 10.000 mensagens. [Medições](../testing/PERFORMANCE_REPORT.md). |
| Backup e restauração | Ensaio sintético restaurou 38 tabelas com 1.481 linhas e 30 sequências, com correspondência de conteúdo, e 150 arquivos por caminho, tamanho e SHA-256. A origem foi conferida novamente e as cópias descartáveis foram removidas. |
| Hospedagem | Validação em loopback. Piloto HTTPS/WSS e dispositivos externos pendentes. |

Efeitos de ataque, duração, condições aplicadas por magia e remoção automática de efeitos sustentados requerem uma nova fatia. O texto da duração é informativo. O servidor registra resultado e revisão da aplicação de PV e permite reverter a última alteração conforme a regra existente.

## F. Agentes e ferramentas

- **Iniciativa.** Backend, rastreador, revisão e testes focados de iniciativa, empates e turno anterior.
- **Efeitos e QA.** Editor de efeitos e cenário Playwright para conjuração, audiência e respostas concorrentes.
- **Biblioteca e restauração.** Vínculos, projeção autorizada, testes e script de ensaio de restauração.
- **Grupos.** Migration, endpoints, painel, leitura revogável e testes de histórico e anexos.
- **Macros.** Backend de execução e editor produzidos em paralelo. A coordenação retomou o diff e a validação após os agentes atingirem o limite de uso.

O Reality Checker conferiu logs e fluxos de autorização. A revisão levou a preservar a privacidade da origem após uma intervenção, a manter a CD pendente sob cálculo do servidor e a restaurá-la ao reverter dano. Context7 foi consultado para validação Laravel. Playwright MCP abriu o login real em loopback e a CLI executou os cenários isolados. Para as regras de concentração e resistência, a referência usada foi o SRD publicado sob CC BY 4.0. Nenhuma dependência nova. [D&D SRD](https://www.dndbeyond.com/srd).

As APIs públicas de macros do Firecast oferecem mensagens, dados e seleção de personagem. No Freecast, elas correspondem aos passos de mensagem, rolagem e seleção de ficha autorizada. Condicionais, leitura genérica de campos, mutações e execução Lua precisam de contratos próprios. O repositório e a documentação pública serviram de referência funcional. [Firecast SDK de macros](https://firecast.app/sdk3/BibliotecaparaMacrosemLua.html) · [Repositório Firecast](https://github.com/rrpgfirecast/firecast).

## G. Roteiro de aceitação

O roteiro original de 36 etapas passou em `cycle2.spec.ts`. A consolidação abaixo usa os mesmos números do roteiro avançado do Ciclo 3 e incorpora as etapas 18, 22 e 39 verificadas nesta revisão. [Mapeamento anterior](CYCLE_03_REPORT.md#d-testes-e-roteiro-de-50-etapas).

| Etapas do roteiro avançado | Resultado | Evidência principal |
|---|---|---|
| 01–17, 19–21, 23–38, 40–42, 47–50 | PASS | Cenários `cycle2`, `cycle3`, `cycle4` e `cycle5` exercitam mesa, ficha, chat, combate, biblioteca, reconexão, paginação e autorização. |
| 18, 22, 39 | PASS | Cenários dedicados de vínculos, grupos e macro em três sessões. |
| 43–46 | BLOCKED | Paredes, portas, luz e visão individual seguem pendentes. |

São 46 etapas consolidadas em múltiplos cenários. O cenário avançado único de 50 etapas permanece NOT_RUN. Os primeiros traces registram timeouts de login e criação, seletores de `select`, uma migration de macro pendente no runtime e uma interrupção de mais de duas horas entre requisições do cenário de personagens. As evidências das execuções ficam em `test-results/parte4d-cycle5*`.

## H. Como utilizar

1. Na ficha D&D 2024, abra **Magias**, configure o **Tipo de efeito** e seus dados, confirme a edição e salve a ficha. Em **Dados de vida, descansos e recursos**, selecione a magia e conjure. O mestre abre **Aplicar efeito da magia** no cartão e escolhe o alvo.
2. Adicione as fichas ao combate, use **Rolar iniciativa coletiva** e ajuste os empates no rastreador. Use os controles do turno para navegar entre participantes.
3. Em **Mapas e biblioteca**, selecione a pasta e use a opção de novo vínculo para escolher mapa ou ficha. Um vínculo também pode ser ordenado, movido ou removido.
4. No chat, abra **Grupos privados**, crie um grupo e inclua seus integrantes. Escolha o grupo para conversar ou rolar dados. A leitura começa na inclusão mais recente de cada membro.
5. Em **Macros**, selecione **Estruturada**, dê um nome, escolha o escopo e adicione os passos. Para executar um teste de ficha, selecione o personagem no diálogo. Mensagens e rolagens simples chegam à mesa. O cartão de ficha segue para o autor e os mestres.

## I. Prontidão para beta

| Pergunta | Resultado |
|---|---|
| Interpretar NPCs? | SIM. Autoria pelo mestre e recarga exercitadas no Ciclo 4C e em regressão. |
| Usar fichas D&D 2024? | SIM. Criação e edição exercitadas. |
| Conjurar magias com efeitos? | PARCIAL. Dano, cura e um teste de resistência opcional. |
| Realizar combate? | SIM para o rastreador, PV, condições e ordem editável. |
| Criar grupos privados? | SIM. Mensagens, dados e revogação verificados em três sessões. |
| Organizar mapas e fichas? | SIM para vínculos na árvore com acesso conforme o original. |
| Criar macros avançadas? | PARCIAL. Definições v1 com passos declarativos e teste de ficha. |
| Usar paredes, portas, iluminação e visão individual? | NÃO para os quatro recursos interativos. |
| Jogar pela internet? | NÃO VERIFICADO. A execução foi local. |
| Restaurar uma campanha? | PARCIAL. Dump e mídia sintética restaurados e conferidos. A recuperação de uma campanha real pela interface segue sem validação. |
| Usar sistemas personalizados? | PARCIAL. Sala com sistema próprio e ficha básica já existem. Editor de sistemas e regras segue pendente. |

## J. Próximas tarefas

1. **MAP-07/08/09/15.** Implementar edição de segmentos e portas em `Maps/Editor.vue`, `MapToolsController.php` e `MapVisibility.php`. Depois, acrescentar fontes de luz e duas perspectivas de visão independentes. Validar as etapas 43–46 com três contextos.
2. **CHAT-05/06, LIB-11, SHEET-07/08, COM-03.** Ampliar seleção de audiência e efeitos sustentados. Exercitar revogação em HTTP e replay, expiração, desfazimento e concorrência.
3. **DICE-01, SHEET-07, COM-03 e §5.** Ampliar `StructuredMacro.php`, `RoomRealtimeController.php` e o editor da mesa com ações tipadas adicionais. Validar revisão de ficha, confirmação e idempotência antes de permitir consumo de recursos.
4. **LIB-12, ROOM-03/05/09 e §9.** Verificar restauração funcional em instância própria, repetir os testes em HTTPS/WSS e executar o roteiro integral.

## K. Prompt de continuação

> Retome pelos contratos do Ciclo 5 e pelo roteiro em ROADMAP. Avance pelas etapas 43–46 a partir da geometria importada e do editor Konva. Delegue projeção, editor e QA em arquivos independentes. Valide coordenadas de mundo, revisão, recarga e ausência de geometria privada em HTTP ou WebSocket. Reexecute as quatro regressões e os cenários novos. Use banco e storage exclusivos de teste.
