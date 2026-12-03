# Arquitetura do Freecast

## ADR-001 · Evoluir a base Laravel/Vue

**Decisão adotada em 30/11/2026.** Manter Laravel/PHP, Inertia/Vue/TypeScript, Konva, PostgreSQL e Reverb. A aplicação já possui controle de campanha, sincronização com recibos, armazenamento privado, ferramentas de mapa, fichas e testes multiusuário. Sua principal dívida está na cobertura funcional da biblioteca, das fichas e das campanhas. Uma migração de frontend/API exigiria reproduzir esses fluxos, o estado persistido, o isolamento por papel e as rotinas operacionais.

A especificação cita React, Fastify e Socket.IO como opções. Vue e Laravel fornecem os componentes e a API de domínio existentes. Reverb mantém o transporte de notificações já usado com Echo. PostgreSQL mantém os dados de jogo, JSON de ficha e transações. Use migrations aditivas com verificação de compatibilidade de dados para cada fatia.

## Fluxos e limites

- **Sessão e conta.** As rotas autenticadas usam sessão Laravel e CSRF. O controller e a política verificam vínculo e papel no servidor. O layout Inertia renderiza as páginas de catálogo, sala e mapa.
- **Estado durável.** PostgreSQL mantém salas, membros, histórico, personagens, combate, objetos de mapa, fila, sequências e recibos. O disco privado serve mídia por rota autorizada. Acesso ao arquivo verifica peça e sala.
- **Comandos e projeção.** `RoomSyncService` combina chave idempotente, transação, evento persistido e audiência. `RoomOutboxDispatcher`, fila e Reverb sinalizam os clientes. O endpoint de eventos retoma o cursor com autorização. As projeções de `MapVisibility` e `RoomCharacterData` filtram entidades. A névoa básica é visual para o arquivo de fundo já servido.
- **Convites.** Escolha desta rodada de link por pessoa, uso único e vigência fixa de 24 horas. O gerente cria/revoga. O aceite exige sessão e confirmação, associa jogador numa transação e preserva o papel de membros existentes. A tabela guarda digest, validade, criador, uso e revogação. O token completo é exibido na criação. Links devem circular apenas entre os convidados.
- **Dados e macros.** `DiceExpression` valida a expressão antes de gerar cada termo com `random_int`. O resultado e componentes são persistidos e aparecem no chat. Macros usam mensagens e rolagens limitadas pelo mesmo domínio. Expansões estruturadas devem revalidar acesso a cada entidade e exigir limites de execução.

## Alternativas examinadas

A análise usou os repositórios públicos. Implantação, benchmark e revisão integral de segurança dessas alternativas permanecem fora da evidência deste ciclo.

| Alternativa | Comparação |
|---|---|
| CozyVTT | Web self-host com mapas, luz, névoa, fichas e chat anunciados. A licença AGPL-3.0 traz obrigações de oferta de código aplicáveis a versões modificadas acessíveis pela rede. A existência dos recursos pode orientar a análise de produto. A migração da campanha e do contrato de ACL não foi demonstrada. [CozyVTT](https://github.com/CheekyChinchilla/CozyVTT) |
| Tableloom | VTT web MIT com convites, cenas e módulos de regras. O README foca outros sistemas no início. A migração de fichas existentes e biblioteca não foi demonstrada. [Tableloom](https://github.com/daeken/Tableloom) |
| MapTool | Aplicação Java instalável com ferramentas táticas. O requisito de acesso pelo navegador favorece a base Freecast. [MapTool](https://github.com/RPTools/maptool) |

A implementação permanece própria. Nenhum código desses projetos entrou nesta rodada. A [matriz funcional](../FEATURE_MATRIX.md) rastreia os requisitos que decidirão refatorações posteriores.

## Gramática de dados

```ebnf
expressao = [ sinal ], termo, { sinal, termo } ;
sinal     = "+" | "-" ;
termo     = inteiro | quantidade, "d", faces, [ manter, quantidade ] ;
manter    = "kh" | "kl" ;
faces     = "4" | "6" | "8" | "10" | "12" | "20" | "100" ;
```

O parser normaliza caixa e espaços. Uma quantidade tem até três dígitos e um inteiro tem até seis. Cada termo de dados exige quantidade positiva. O valor de manutenção fica entre 1 e a quantidade do termo. O limite da expressão é de 120 caracteres normalizados, 20 tokens e 100 dados totais. O resultado de cada dado e o subconjunto mantido são armazenados. A soma do termo aplica seu sinal e só então integra o total.

## Biblioteca e permissões

A árvore existente `room_asset_folders` passou a armazenar documentos e imagens. Mapas e personagens conservam seus modelos. A pasta tem política própria opcional e um indicador de privacidade efetiva. O indicador é verdadeiro se a pasta, ou algum ancestral, for privado. Pastas antigas com política própria desconhecida mantêm sua restrição histórica. Movimentos são serializados pelo bloqueio da linha da mesa, conferem a revisão, rejeitam ciclos e recalculam o indicador em todo o ramo. Uma mudança que alteraria a privacidade efetiva de imagens existentes é rejeitada até que as referências históricas do chat também possam ser reprojetadas.

Documentos têm revisão, autor e corpo textual. A leitura usa a mesma consulta autorizada na listagem e na URL direta. A busca filtra títulos do conjunto autorizado. O corpo é carregado ao abrir o documento e a interface renderiza apenas a formatação reconhecida por componentes Vue. Imagens incorporadas são limitadas à projeção de recursos acessíveis da biblioteca.

O compartilhamento é uma exceção explícita por documento e por vínculo de membro. Um handout privado pode ser revelado sem incluir a pasta privada ou os documentos irmãos. Revogação e concessão registram os responsáveis. Eventos entregam apenas o aviso genérico de mudança. O cliente descarta o documento em exibição antes de buscar a projeção atualizada. A remoção de um membro quebra o vínculo com seus compartilhamentos anteriores.

## Fichas e combate

O discriminador `sheet_data.template` passou a aceitar `dnd5e-2024` com configuração em `rules_2024`. Os dados de fichas básicas e do modelo `dnd5` permanecem válidos. A projeção privada apresenta os valores calculados a quem pode editar. O backend usa atributos e proficiências salvos para rolagens e registra o ajuste manual explicitamente. Os cartões vão para o autor autorizado e os mestres. Uma rolagem iniciada por mestre fica restrita aos mestres.

Dano, cura e PV temporários usam o mesmo comando idempotente e a revisão da ficha. O dano do tipo escolhido consulta uma defesa cadastrada na ficha, aplica seu multiplicador, consome PV temporários e então reduz os PV. A trilha detalhada é exclusiva dos mestres. Os eventos públicos invalidam ficha, token e combate sem divulgar os valores privados. Iniciativa individual pelo rastreador usa o modificador calculado ou manual da ficha 2024.

Freecast adapta regras do *System Reference Document 5.2.1* (SRD 5.2.1) de Wizards of the Coast LLC, sob CC BY 4.0. Os rótulos foram adaptados ao português e as fórmulas implementadas em PHP. [SRD 5.2.1](https://www.dndbeyond.com/srd) · [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).

Armas e dados de vida ampliam `rules_2024` com listas opcionais e normalização na projeção de fichas antigas. O servidor calcula ataque e dano a partir da versão salva. Ao aplicar dano de um cartão, o comando usa o evento durável da mesma mesa e recusa repetir o cartão no mesmo alvo. Partes do mesmo tipo são agregadas antes da defesa. A reversão exige mestre e uma ação de PV na revisão atual. O evento de reversão registra a ação original e cria uma nova revisão.

Descansos, consumo de recurso e conjuração salvam ficha, PV e contadores na mesma transação que registra o recibo. O detalhe fica no fluxo dos mestres. O autor recebe o resumo na resposta e os demais recebem uma invalidação sem dados privados. Uma política governa a tabela de espaços inteira. O motor não acompanha passagem do tempo nem efeitos de magia.

O chat começa com até 50 mensagens visíveis. A página anterior usa um cursor exclusivo e busca um registro adicional para detectar o fim. Na recuperação, o cliente ignora mensagens cobertas pela janela inicial e mantém a recuperação de cartões de dados. O histórico e os eventos HTTP projetam anexos em lote segundo a visibilidade atual. A política da biblioteca para transições de privacidade de imagens e o tratamento de sessões que já receberam um anexo ainda exigem revisão.

## Contratos adicionados no Ciclo 5

- **Ficha e efeitos.** `spells[].effect` é opcional e usa versão `1`. O comando valida o efeito salvo e registra a conjuração com audiência de mestre e autor. Aplicações passam pelo serviço de PV, com revisão do alvo, recibo do comando e vínculo entre a conjuração e o alvo no evento de auditoria. A concentração conserva referência interna à conjuração, e a projeção autorizada omite essa referência.
- **Combate.** A ordem persistida é ajustável dentro de um empate. O avanço expira condições por rodada. A navegação para trás altera a posição do turno.
- **Biblioteca.** Vínculos independentes apontam para registros existentes. Tanto a leitura do vínculo quanto a abertura de seu destino conferem sala, árvore e acesso atual ao original.
- **Grupos privados.** O histórico consulta participação atual e o marcador da entrada no grupo. Eventos pessoais carregam apenas invalidação. Mensagens, resultados de dado e referências de mídia seguem pela projeção HTTP de integrantes atuais.
- **Macros.** `room_macros.definition` guarda a definição v1 opcional. A execução do texto legado e da definição estruturada usa a mesma rota e o mesmo serviço de recibos. A macro inteira é atômica. O teste de ficha usa a ficha autorizada no servidor e publica o cartão para autor e mestres. As ações v1 se limitam a texto, rolagem e teste de ficha.

## Reconciliação no Ciclo 4C

Sala e mapa compartilham um consumidor de eventos. O cursor pertence à mesa e à audiência. Eventos contíguos são aplicados no recebimento, e lacunas disparam replay HTTP em uma única requisição em andamento. A API preserva a sequência para eventos do mesmo instante. O mapa agrupa os campos que exigem reload enquanto uma visita Inertia está em andamento.

O painel de ficha conserva o snapshot, a revisão confirmada e o rascunho local. A substituição do rascunho é integral quando ele está intacto. A sessão precisa reconciliar a revisão confirmada antes da próxima mutação. No conflito, preserva a edição local e exige nova decisão do usuário. Condições e concentração são carregadas em lote e filtradas antes da resposta. A audiência pública recebe a invalidação genérica da ficha. O compositor recebe a própria persona ativa em uma projeção de IDs e nomes autorizados.

## Autoridade e regras no Ciclo 6

- **Concentração.** A fila no JSON existente guarda a CD e o comando de cada dano. A resolução consome a primeira solicitação. O mestre pode intervir com registro privado das solicitações canceladas. A reversão de PV remove a solicitação correspondente. A projeção dos editores expõe quantidade e próxima CD.
- **Audiência.** Eventos duráveis com conteúdo restrito acordam a projeção HTTP sem transportar o dado reservado no WebSocket. O servidor verifica a permissão atual e o vínculo das rolagens pessoais. O recibo confirma a rolagem restrita sem resultado.
- **Sala e mapa.** O proprietário controla configurações, papéis e banimentos com revisão de mesa. O cliente reconcilia o acesso ao ver a invalidação ou reconectar. Coordenadas transitórias restritas ficam no cliente que arrasta. Depois de salvar, o movimento é projetado para os mestres autorizados. A névoa manual filtra entidades enquanto a imagem de fundo continua disponível para quem pode abrir o mapa.
