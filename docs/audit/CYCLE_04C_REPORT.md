# Freecast · Relatório do Ciclo 4C

## A. Recuperação das regressões

Em 1/12/2026, o workspace estava em `3e73cdc` com alterações locais dos Ciclos 4 e 4B. O baseline reproduziu 119 testes e 1.309 asserções, além de build aprovado. Em Chromium, uma nova rodada com dois workers parou na projeção inicial de personagens em ambos os cenários. Os traces históricos dos pontos mais avançados permitiram identificar as duas regressões prioritárias.

| Sintoma | Causa comprovada | Correção e evidência |
|---|---|---|
| Rascunhos não entrava em História | A árvore já mostrava as pastas, mas a projeção de comandos ainda não as tinha. O gesto não produziu PATCH. | A biblioteca reconcilia origem e destino antes da confirmação. `cycle2.spec.ts` observa PATCH 302 com revisão 1, verifica o pai no servidor e reabre a árvore após recarga. |
| Descanso retornou 409 após conjuração | O snapshot já tinha revisão 3, mas o comando usou revisão 2. O painel podia descartar a resposta aguardada e misturar campos de versões distintas. | Atualização compartilhada por painel, confirmação da revisão e rascunho separado. `cycle3.spec.ts` reaprovou recursos, espaços, descanso curto, longo e recarga. |

[Traces, cronologia e riscos](CYCLE_04_REGRESSION_ANALYSIS.md) · [Biblioteca após o movimento](cycle4c-biblioteca.png).

## B. Auditoria de sincronização

| Caminho | Ciclo 4B | Ciclo 4C |
|---|---|---|
| Ficha e combate | `/personagens` a cada 1,5 s e GETs em sobreposição | Fallback a cada 5 s com aba visível. Uma atualização em andamento por painel. Rascunho editado conserva a revisão de origem. |
| Eventos | Sala a cada 1,5 s. Maior sequência recebida avançava o cursor. | Sala e mapa a cada 8 s com aba visível. Reverb aplica sequências contíguas. Lacunas solicitam replay HTTP autorizado. |
| Camadas do mapa | Recargas a cada 1,5 s e a cada evento | Fallback a cada 12 s. Invalidações durante um reload são agrupadas por campo. |
| Privacidade | Projeções restritas por papel, com detalhes de condições públicas no fluxo histórico | Eventos de condições detalhados para mestres. A mesa recebe invalidação e consulta projeção atual. O cliente verifica o ID da mesa antes de usar o envelope. |

Os timers são removidos na desmontagem e as requisições Axios de ficha e replay são canceladas. O cliente solicita replay ao montar, reconectar ou voltar à aba visível. Condições, concentração e tokens vinculados são carregados em lote na leitura. A exposição prévia de dados a um cliente continua irreversível. [Desempenho](../testing/PERFORMANCE_REPORT.md).

## C. Comparativo de testes

| Verificação | Ciclo 4B histórico | Ciclo 4C |
|---|---|---|
| PHPUnit e asserções | 119 / 1.309 | 121 / 1.337 |
| Build e type checking | PASS | PASS |
| `characters.spec.ts` | PASS | PASS, 1,2 min no build final |
| `cycle2.spec.ts` | FAIL | PASS, 36 etapas, 2,2 min na repetição final |
| `cycle3.spec.ts` | FAIL | PASS, 1,5 min no build final |
| Condições, concentração e NPCs | Cobertura PHP focada | PASS, `cycle4.spec.ts` em três contextos, 1,8 min |

As três regressões e o cenário adicional passaram no build final em Chromium com um worker, Apache/Reverb em loopback e `freecast_test`. O Ciclo 2 passou na execução separada após o teste aguardar a liberação do formulário. O [relatório de testes](../testing/TEST_REPORT.md) registra as execuções e evidências.

## D. Evolução da matriz

Os 79 IDs foram preservados. ROOM-04 passou a VERIFIED após seleção persistente, autoria, recarga e negativa de autorização em três sessões. CHAT-02/03, SHEET-08, COM-03 e LIB-04 ganharam evidência sem mudança de estado. [Matriz](../FEATURE_MATRIX.md).

| Estado | Entrada | Ciclo 4C |
|---|---:|---:|
| VERIFIED | 2 | 3 |
| PARTIAL | 54 | 53 |
| IMPLEMENTED_UNTESTED | 6 | 6 |
| NOT_IMPLEMENTED | 17 | 17 |
| BROKEN | 0 | 0 |
| BLOCKED | 0 | 0 |
| DEFERRED | 0 | 0 |
| NOT_APPLICABLE | 0 | 0 |
| UI_ONLY | 0 | 0 |

## E. Funcionalidades

| Módulo | Entrada | Ciclo 4C | Evidência | Pendência |
|---|---|---|---|---|
| Biblioteca | Imagens, documentos e handouts | Documentos, pastas e handouts reaprovados | Ciclo 2 | Organização de fichas e mapas |
| Drag and drop | Sem PATCH no primeiro gesto | Movimento, revisão, vínculo e recarga | Ciclo 2 e CampaignLibraryTest | Contenção real de dois mestres |
| Descansos | Revisão obsoleta no curto | Gasto, cura, curto e longo | Ciclo 3 | Regras adicionais por classe |
| Fichas | Atualização incompleta do formulário | Rascunho preservado em conflito e reabertura atualizada | Ciclo 4 e characters.spec | Auditoria responsiva |
| Realtime | Polling curto e cursor pela maior sequência | Reparo de lacunas, ordem e isolamento | Reconexão Chromium e RoomRealtimeTest | Carga e latência externas |
| Condições | Cobertura PHP | Registro, visibilidade e expiração por rodada | Ciclo 4 em três sessões | Aplicar efeitos mecânicos |
| Concentração | Cobertura PHP | Estado, teste autoritativo e ação do mestre | Ciclo 4 em três sessões | Integração automática com efeitos |
| NPCs | Marcação e autoria em PHP | Cadastro, fala, pensamento e remoção com histórico | Ciclo 4 e PersonaChatTest | Retrato dedicado e elenco |
| Personagem ativo | Persistência no backend | Seleção, recarga, revogação e projeção por usuário | Ciclo 4 e PersonaChatTest | Escolha de audiência |
| Chat | Narração, ação e pensamento em implementação | Narração, ação, pensamento, fala por persona e privado individual | Ciclos 2–4 | Grupos e audiências configuráveis |
| Magias | Conjuração e espaços | Comandos reaprovados | Ciclo 3 | Efeitos reutilizáveis |
| Iniciativa | Cálculo individual | Individual reaprovada e expiração na rodada | Ciclos 2 e 4 | Coletiva, desempate e turno anterior |
| Grupos | Privado individual | Privado individual reaprovado | Ciclo 3 | Grupos privados |
| Macros | Texto e rolagens | Macro textual reaprovada | Ciclo 2 | Ações tipadas |
| Mapas | Grid, névoa, tokens e vínculo | Vínculo de ficha e projeção em lote | Ciclo 2 e characters.spec | Paredes, portas, visão |
| Iluminação | Geometria importada | Geometria disponível no modelo | Evidência histórica | Renderização dinâmica |
| Hospedagem | Procedimento local e guia | Ambiente isolado em loopback | Guardas operacionais e Chromium | Piloto online |
| Backup | Procedimento existente | `migrate:status` conferido e banco real preservado | Consulta de status | Restauração de campanha no ciclo atual |

## F. Agentes e ferramentas

- O agente de biblioteca rastreou o primeiro gesto sem PATCH, ajustou a projeção e acrescentou verificações no teste. O agente de ficha rastreou a sequência de revisões e implementou a reconciliação com rascunho separado.
- O Evidence Collector preparou o cenário de três sessões. O limite de execução encerrou essas três sessões de agentes. A sessão principal preservou as contribuições e executou os fluxos de integração.
- O Reality Checker leu código e traces e revisou as correções. A revisão identificou a lacuna de cursor, envelopes de outras mesas, a ordenação no mesmo segundo, consultas por ficha/token e dados históricos de condição. A integração tratou os pontos identificados.
- Context7 apoiou a consulta aos contratos Vue, Laravel e Playwright. Playwright MCP abriu a mesa isolada, selecionou D&D 2024 e encontrou o controle de NPC. O CLI executou os cenários. A skill Reverse Engineer Anything foi localizada e dispensada para a depuração de código-fonte local. Nenhuma dependência foi acrescentada.

## G. Checkpoints

| Checkpoint | Estado | Evidência ou pendência |
|---|---|---|
| A · Estabilização | Aprovado | Arraste, descanso, reabertura da ficha, replay, mapa, PHPUnit, build e type checking |
| B · Ciclo 4 consolidado | Aprovado no escopo exercitado | Condições, concentração, personas, mensagens e privacidade em três sessões |
| C · Automação | Parcial | Expiração de condição por rodada validada. Efeitos de magia e turnos adicionais pendentes. |
| D · Roleplay | Parcial | Personas, tipos de mensagem e privado individual. Grupos e audiência configurável pendentes. |
| E · Organização | Parcial | Biblioteca, ACL e handouts existentes. Vínculos e macros tipadas pendentes. |
| F · Mapas avançados | Não iniciado nesta rodada | Paredes, portas, luz e visão pendentes. |
| G · Beta | Parcial | Medições locais e build. Restauração, piloto externo e concorrência plena pendentes. |

## H. Roteiro de aceitação

A cobertura atual soma 43 PASS, 7 BLOCKED, zero FAIL e zero NOT_RUN, distribuídos entre os cenários executados nesta rodada. Os números não representam um cenário único. As dez etapas antes classificadas NOT_RUN foram observadas na repetição das regressões. [Condições do mestre](cycle4c-condicoes-mestre.png) · [Concentração](cycle4c-concentracao-ativa.png) · [Pensamento do NPC na reconexão](cycle4c-pensamento-npc-reconectado.png).

| Etapas | Estado | Execução atual |
|---|---|---|
| 01–09 | PASS | Contas, mesa, convites, ficha, atribuição, arma, recurso e magia em `cycle3.spec.ts`. |
| 10–15 | PASS | Ativação, fala, ação, pensamento, criação e interpretação do NPC em `cycle4.spec.ts`. |
| 16–17, 19–21 | PASS | Documento, pasta, handout e revogação em `cycle2.spec.ts`. |
| 18 | BLOCKED | Organização de fichas e mapas dentro da árvore. |
| 22 | BLOCKED | Grupo privado. |
| 23–26 | PASS | Mensagem privada, dado público, dado restrito e audiência em `cycle3.spec.ts`. |
| 27–30 | PASS | Mapa, token, vínculo e iniciativa em `cycle2.spec.ts`. |
| 31–34, 36–37, 40–42 | PASS | Armas, dano, PV, conjuração, recursos, descanso e reversão em `cycle3.spec.ts`. |
| 35, 38 | PASS | Condições e concentração em `cycle4.spec.ts`. |
| 39 | BLOCKED | Macro estruturada. |
| 43–46 | BLOCKED | Paredes, portas, luz e visão individual. |
| 47–50 | PASS | Recarga, reconexão, histórico e recusa de ação em `cycle2.spec.ts`, `cycle3.spec.ts` e `cycle4.spec.ts`. |

## I. Como utilizar

- Na biblioteca, arraste **Rascunhos** para **História** e confirme. Se outro mestre alterar a pasta, confira a árvore recarregada antes de repetir.
- Na ficha D&D 2024, salve a configuração e reabra para usar **Dados de vida, descansos e recursos**. Se a ficha mudar durante uma edição, confira suas alterações antes de reabrir.
- Em **Condições e concentração**, aplique uma condição, selecione a audiência quando for mestre e informe a duração em rodadas. Registre a fonte da concentração e solicite o teste pela ficha. O mestre pode manter ou encerrar a concentração.
- Use **Interpretar** no personagem autorizado e confira a persona no compositor. O mestre pode interpretar NPCs. Selecione **Ação**, **Pensamento** ou **Narração** para registrar o tipo. Escolha **Sem persona** no compositor para narrar pela própria conta.

## J. Prontidão

| Pergunta | Resultado |
|---|---|
| Estabilidade do Ciclo 3 recuperada? | SIM para os cenários exercitados em loopback |
| As três suítes anteriores passaram? | SIM |
| Condições funcionam? | SIM para registro, remoção, expiração e audiência. Efeitos mecânicos seguem pendentes. |
| Concentração funciona? | SIM para registro, teste e intervenção do mestre. |
| NPCs funcionam? | SIM para autoria pelo mestre e persistência do cartão. |
| Descansos e biblioteca funcionam? | SIM nos fluxos de aceitação |
| Magias têm efeitos? | NÃO |
| Macros avançadas funcionam? | NÃO para ações tipadas. Macros textuais foram reaprovadas. |
| Mapas avançados funcionam? | NÃO para paredes, portas, luz e visão dinâmica. |
| É possível jogar pela internet? | NÃO VERIFICADO |
| É possível restaurar campanhas? | NÃO VERIFICADO nesta rodada |

## K. Próxima sessão

> Leia PROJECT_STATE, FEATURE_MATRIX, ROADMAP, este relatório e a análise das regressões. Comece por `app/Support/Dnd2024Recovery.php`, `app/Services/Dnd2024Actions.php`, `app/Services/CharacterConditionActions.php`, `app/Services/RoomCharacterData.php` e `resources/js/Components/Dnd2024Recovery.vue`. Retome SHEET-07/08 e COM-01/03 com uma primitiva de efeito de magia reutilizável. Delegue motor, interface e QA em arquivos separados. Consulte Context7 para as APIs em uso. Garanta que efeitos com alvo, expiração e reversão conservem revisão, audiência e idempotência. Valide em `freecast_test` e em três contextos Chromium, incluindo recusa de lançamento sem autorização e recarga. Reexecute `characters.spec.ts`, `cycle2.spec.ts`, `cycle3.spec.ts` e `cycle4.spec.ts`. O piloto público e a restauração permanecem como etapas próprias de validação.
