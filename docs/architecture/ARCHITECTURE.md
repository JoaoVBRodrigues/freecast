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
