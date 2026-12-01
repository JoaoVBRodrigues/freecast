# Freecast · Relatório do Ciclo 3

## A. Resumo executivo

Rodada de 30/11/2026 a partir de `d3b4856`, com 87 testes PHP e 1.038 asserções reproduzidos no baseline. A fatia amplia a ficha D&D 2024 e o combate com armas, dados de vida, descansos, contadores, consumo inicial de espaços de magia e reversão de PV. A conversa carrega páginas anteriores pela interface. Laravel, Vue, Konva, PostgreSQL e Reverb continuam na arquitetura.

O replay de eventos inseria mensagens antigas antes do clique de paginação. A janela inicial agora delimita o que o replay insere e o servidor informa quando o cursor acaba. O histórico e a recuperação HTTP omitem anexos que ficaram restritos ou foram excluídos. Condições, concentração, efeitos de magia, personas e iluminação dinâmica ainda exigem implementação.

## B. Evolução dos 79 requisitos

Os 79 IDs e seus critérios foram preservados. [Matriz](../FEATURE_MATRIX.md).

| Estado | Ciclo 2 | Ciclo 3 | Diferença |
|---|---:|---:|---:|
| VERIFIED | 1 | 2 | +1 |
| PARTIAL | 52 | 52 | 0 |
| IMPLEMENTED_UNTESTED | 7 | 6 | −1 |
| NOT_IMPLEMENTED | 19 | 19 | 0 |
| BROKEN | 0 | 0 | 0 |
| BLOCKED | 0 | 0 | 0 |
| DEFERRED | 0 | 0 | 0 |
| NOT_APPLICABLE | 0 | 0 | 0 |
| UI_ONLY | 0 | 0 | 0 |

CHAT-01 passou a VERIFIED. Em Chromium, os jogadores carregaram páginas anteriores sem duplicação. Em PHP, o cursor terminou na última página, um participante de outra mesa recebeu 403 e as leituras omitiram conteúdo fora do escopo. CHAT-07 continua PARTIAL porque busca e exportação seguem pendentes.

## C. Comparativo de módulos

| Módulo | Antes | Agora e evidência | Pendência |
|---|---|---|---|
| Ficha D&D 2024 | Perícias e atributos autoritativos | Ações adicionais usam a revisão salva. `Dnd2024Cycle3Test` | Automação de classe |
| Armas | Cadastro manual | Ataque, vantagem/desvantagem, ajuste, crítico e dano adicional. `Dnd2024WeaponsTest` | Propriedades e maestria como efeitos |
| Magias | Espaços manuais | Conjuração de truques e magias preparadas com espaço, inclusive nível superior. `Dnd2024RecoveryTest` | Cartão de conjuração, rituais, efeitos e concentração |
| Recursos | Contadores manuais | Gasto e reposição configurável. `Dnd2024Cycle3Test` | Regras por classe e barras adicionais no mapa |
| Descansos | Registro manual | Dados de vida por classe, descanso curto e longo. `Dnd2024RecoveryTest` | Relógio, interrupção e mais de uma tabela de espaços |
| Combate | Iniciativa individual e PV | Dano de cartão, dano composto e reversão restrita. `Dnd2024Cycle3Test` | Iniciativa coletiva, turno anterior e desempate |
| Condições | Sem ações próprias | Pendentes | Aplicar, expirar, remover e auditar |
| NPCs | Cadastro por personagem | Pendentes como persona | Seleção e autoria |
| Chat narrativo | Narração e privado individual | Paginação funcional, com ACL em `RoomRealtimeTest` | Fala/ação/pensamento por personagem, filtros e exportação |
| Grupos | Privado individual | Canal de grupo pendente | Gestão de membros e replay |
| Dados secretos | Rolagens de ficha restritas | Ataque e dano mantêm autor e mestres. `Dnd2024Cycle3Test` | Escolha de audiência |
| Biblioteca | Imagens, documentos e handouts | Anexos antigos reprojetados na leitura HTTP. `RoomRealtimeTest` | Vínculos de fichas e mapas, transições de ACL em sessões abertas |
| Macros | Texto e rolagens | Cobertura existente em `RoomRealtimeTest` | Parâmetros e ações estruturadas |
| Mapas | Grid, tokens e névoa manual | PV continuam na projeção de tokens vinculados | Editor de paredes, portas e perspectiva individual |
| Iluminação | Geometria importada | Sem renderização dinâmica | Fontes de luz e oclusão |
| Portas | Sem ferramenta interativa | Pendente | Abrir, fechar e persistir estado |
| Visão | Névoa manual | Projeção existente | Linha de visão individual |
| Interface | Ficha por abas | Formulários de arma/descanso e seletor de alvo. Chromium verificou o contraste dos seletores no tema escuro. | Revisão responsiva e leitor de tela |
| Performance | 4/4/6/11 consultas | 4/4/6/11 no mesmo método | Anexos, concorrência e WebSocket |
| Hospedagem | Guia de piloto | Validação isolada em loopback | Ensaio externo e supervisão de produção |
| Backup | Procedimentos existentes | Regras usam dados JSON já incluídos no PostgreSQL | Repetir restauração e implementar exportação por campanha |

## D. Testes e roteiro de 50 etapas

PHPUnit aprovou 117 testes e 1.273 asserções no PostgreSQL `freecast_test`. A primeira rodada com o banco pronto encontrou uma fixture de imagem sem dimensões. A correção incluiu largura e altura. Build Vite e type checking passaram. [Comandos e evidências](../testing/TEST_REPORT.md).

As 36 etapas do Ciclo 2 passaram novamente em Chromium em 1,8 minuto. O cenário começou em 867 × 465 e exercitou o mapa em 1440 × 900. O roteiro adicional em `tests/Browser/cycle3.spec.ts` passou em 1,3 minuto com três contextos Chromium independentes em 1366 × 850. As rodadas iniciais encontraram a omissão do nome da arma no cartão, nomes de seletores que incluíam as opções e perda de seleção durante a atualização da ficha. A interface passou a exibir o nome salvo, rotular os seletores e aguardar a nova revisão antes de permitir a próxima seleção. [Cartão crítico](cycle3-cartao-critico-mestre.png) · [Descanso após recarga](cycle3-descanso-persistido.png).

O cenário novo aprovou 25 etapas do roteiro-alvo. As 15 etapas BLOCKED dependem de recursos ainda pendentes. As 10 NOT_RUN foram exercitadas na regressão anterior e não entram na contagem do cenário novo. A rodada final teve zero FAIL. Concorrência real de comandos, outros navegadores e dispositivos externos ficaram fora da execução.

| Etapas do roteiro de 50 | Estado | Evidência ou dependência |
|---|---|---|
| 01–04 · Contas, mesa e convites | PASS | Cadastro do mestre e de dois jogadores, mesa com senha e aceite em três contextos no cenário novo. |
| 05–09 · Ficha, atribuição, arma, recurso e magia | PASS | Editor D&D 2024 salvou arma, recurso, dados de vida e magia preparada com espaço na ficha atribuída. |
| 10–15 · Personagem ativo, fala, ação, pensamento e NPC | BLOCKED | Faltam seleção de persona e tipos de chat. |
| 16–17 · Documento e pasta | NOT_RUN | Exercitados na regressão do Ciclo 2. |
| 18 · Ficha e mapa na biblioteca | BLOCKED | Faltam os vínculos desses elementos com a árvore. |
| 19–21 · Compartilhar, recolher e verificar handout | NOT_RUN | Exercitados na regressão do Ciclo 2 com jogadores autorizados e observadores. |
| 22 · Grupo privado | BLOCKED | Falta a audiência por grupo persistido. |
| 23–24 · Mensagem privada e dado público | PASS | A rolagem pública aparece nos três contextos. O recado fica visível ao destinatário e continua ausente para o observador após clicar no histórico. |
| 25–26 · Rolagem secreta e audiência | PASS | Ataque e dano de ficha chegam ao autor e mestre, com ausência no terceiro contexto. |
| 27–30 · Mapa, token, ficha vinculada e iniciativa | NOT_RUN | Exercitados na regressão do Ciclo 2. |
| 31–34 · Ataque, dano, aplicação e PV | PASS | Ataque com vantagem e dano normal/crítico. O mestre aplica o crítico e os três contextos observam os PV. |
| 35 · Condição | BLOCKED | Falta comando de condição. |
| 36–37 · Conjuração e recurso | PASS | O jogador consome um espaço de nível 1 e gasta um ponto de Fôlego pela ficha. |
| 38–39 · Concentração e macro estruturada | BLOCKED | Faltam o estado de concentração e a macro de ações tipadas. |
| 40–41 · Descanso e recuperação | PASS | O jogador gasta dado de vida e confirma cura no curto, com reposição de Fôlego. O longo recupera PV, dado e espaço de magia. |
| 42 · Reversão | PASS | O mestre reverte o dano do cartão e os três contextos voltam aos PV anteriores. |
| 43–46 · Parede, porta, luz e visão individual | BLOCKED | Faltam edição e projeção dinâmica. |
| 47 · Recarregar | PASS | O cenário revisita a ficha após recarregar e confere novamente o histórico dos dois jogadores. |
| 48 · Reconectar jogador | NOT_RUN | Exercitado na regressão do Ciclo 2. |
| 49 · Paginar pela interface | PASS | Após 52 mensagens públicas, o botão revela as anteriores sem duplicação e desaparece no fim das páginas. |
| 50 · Bloquear ação não autorizada | PASS | O jogador recebe HTTP 403 ao tentar reverter PV com sua própria sessão. |

## E. Performance

O benchmark mantém quatro consultas em cada página de histórico, seis na biblioteca e 11 na cena. No ensaio curto, a página recente passou de 28,55 para 37,85 ms de p50. O chunk principal ficou em 598,75 kB minificados. O chunk do painel da ficha passou de 40,80 para 59,57 kB. [Metodologia, p95 e limites](../testing/PERFORMANCE_REPORT.md).

## F. Ferramentas e agentes

- O agente de regras de armas produziu cálculo, validação e testes de arma, além dos testes HTTP integrados.
- O agente de descansos produziu o resolvedor de descanso, conjuração, recursos e seus testes.
- O agente de interface produziu o editor de armas e a base do cenário Chromium. A sessão principal integrou comandos, editor de descanso, cards, paginação, regressões e documentação. Uma interrupção de turno encerrou a delegação do teste de histórico. A sessão principal concluiu o teste em `RoomRealtimeTest`.
- Context7 foi usado para consultar Laravel e Vue. As fórmulas usam o SRD 5.2.1, com rótulos adaptados ao português. [SRD](https://www.dndbeyond.com/srd) · [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).
- Playwright MCP fez login no servidor isolado e preencheu um rascunho de arma numa ficha D&D 2024. O Playwright CLI executou os cenários. Reverse Engineer Anything foi dispensado porque a tarefa evolui o código-fonte do Freecast. As dependências existentes atenderam à fatia.

## G. Como utilizar

1. Crie ou abra uma ficha **D&D 2024**. Em **Armas e ataques**, informe nome, dados de dano, tipo e proficiência. Salve a ficha e reabra para usar os botões de ataque normal, com vantagem, com desvantagem e personalizado. Use os botões separados de dano, crítico e adicional.
2. Nas abas **Contadores** e **Magias**, configure recursos, políticas de reposição, magias preparadas e espaços. Cadastre dados de vida por classe em **Dados de vida, descansos e recursos**. Salve, reabra e use os comandos da seção para gastar recursos, conjurar ou descansar. Para descanso curto, informe quantos dados gastar de cada classe.
3. Como mestre, use **Aplicar dano do cartão**, escolha o alvo e confirme. Para informar dano manual com mais de um tipo, use **Adicionar parte de dano** na ficha. **Reverter última alteração de PV** opera sobre a ação de PV da revisão atual e também restaura os PV temporários anteriores.
4. No início da conversa, use **Carregar mensagens anteriores** enquanto houver páginas disponíveis.

## H. Posso utilizar o Freecast em uma campanha real?

| Pergunta | Resultado | Alcance |
|---|---|---|
| Criar campanha? | SIM | Mesa pública ou com senha. |
| Convidar jogadores? | SIM | Convite de uso único e revogável. |
| Interpretar por texto? | SIM | Conversa, narração e privado pessoa a pessoa. |
| Interpretar NPCs? | PARCIAL | O mestre pode narrar e cadastrar fichas. A autoria por NPC segue pendente. |
| Utilizar documentos privados? | SIM | Notas do mestre e handouts seletivos. |
| Organizar mapas e fichas em pastas? | NÃO | A árvore organiza imagens e documentos. |
| Utilizar D&D 2024? | PARCIAL | Ficha, rolagens, combate e recuperação com automação de regras selecionadas. |
| Atacar pela ficha? | SIM | Use uma arma configurada e salva. |
| Utilizar magias? | PARCIAL | Cadastre e conjure pela ficha. Aplique os efeitos na mesa. |
| Consumir recursos? | SIM | Contadores salvos com custo definido pelo jogador. |
| Realizar descansos? | SIM | Selecione curto ou longo. O mestre arbitra duração e interrupção. |
| Utilizar condições? | NÃO | Controle automatizado pendente. |
| Utilizar combate? | PARCIAL | Iniciativa individual, avanço, PV e dano. |
| Criar macros avançadas? | PARCIAL | Texto e dados em sequência. Sem parâmetros e ações tipadas. |
| Realizar rolagens secretas? | PARCIAL | A ficha entrega ao autor e mestres. Audiência configurável está pendente. |
| Utilizar conversas privadas em grupo? | NÃO | Há privado individual. |
| Utilizar névoa? | SIM | Névoa manual. |
| Utilizar iluminação dinâmica? | NÃO | Geometria importada é disponível ao mestre. |
| Utilizar paredes e portas? | NÃO | Edição funcional e visibilidade dinâmica pendentes. |
| Jogar pela internet? | NÃO VERIFICADO | A rodada usou loopback. |
| Exportar e restaurar campanhas? | PARCIAL | Backup operacional documentado. Exportação por campanha e nova restauração pendentes. |
| Utilizar sistemas personalizados? | PARCIAL | Ficha básica genérica. Editor e motor de sistema autoral pendentes. |

## I. Problemas e pendências

- **Bloqueios do beta externo.** Falta ensaio em dispositivos externos com HTTPS, Reverb, restauração de banco e mídia e retomada após falha.
- **Alta prioridade.** Condições, concentração e turnos em SHEET-07/08 e COM-01/03. Persona, NPC, tipos de mensagem e audiências em ROOM-04, CHAT-02/03/05 e DICE-05.
- **Média prioridade.** Vínculos na biblioteca e ACL para anexos já entregues em LIB-08/11, macros estruturadas da §5.2 da matriz e cena com portas, luz e visão em MAP-07/08/09.
- **Baixa prioridade.** Editor de sistema autoral, voz e dados 3D após validação da campanha privada.

## J. Próxima sessão

> Leia PROJECT_STATE, FEATURE_MATRIX, ROADMAP e este relatório. Retome SHEET-07/08 e COM-01/03 com condições e concentração. Use o serviço de comandos e eventos, a revisão da ficha e as projeções de `RoomCharacterData`. Trabalhe com um agente de regras e um agente de interface em arquivos diferentes. Confirme o comportamento das APIs com Context7 e rode PHPUnit em `freecast_test`. Com Playwright, exercite aplicar, recarregar, expirar e remover uma condição com mestre, proprietário e observador. Comprove que o observador recebe somente a projeção autorizada. Reexecute os cenários dos Ciclos 2 e 3. Leve as lacunas de rede, concorrência e restauração para a validação do beta.
