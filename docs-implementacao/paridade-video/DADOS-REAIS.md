# Catálogo, membros e dados demonstrativos

Checkpoint de implementação backend em 19/10/2026. Evidência do Freecast e de consultas locais; não descreve comportamento comprovado do Firecast.

## Correções e contrato Inertia

`RoomCatalog` aplica autorização, busca, contagens e paginação antes da serialização. `GET /mesas?section=…&q=…&page=…` aceita as seções abaixo; `owner_id` do cliente não participa da identidade ou das URLs de paginação.

| Seção | Origem e audiência |
|---|---|
| `online` | Somente `is_public = true`. Nome legado do catálogo; não prova que o mestre esteja conectado. |
| `minhas` | `owner_id` igual ao usuário autenticado, incluindo privadas próprias. |
| `participo` | Associação atual e proprietário diferente do usuário autenticado. |
| `recentes` | Visita persistida do usuário, por `seen_at` decrescente; somente públicas, próprias ou com associação atual. |
| `favoritas` | Favorito persistido do usuário; mesma audiência das recentes. |

Busca literal, sem distinguir maiúsculas/minúsculas, em título/sistema, limitada a 100 caracteres. `%` e `_` não viram curingas. Paginação de 12 resultados com ordem estável por ID decrescente; recentes ordenam primeiro pela visita. Seção/página inválidas são rejeitadas pela validação Laravel.

Props de `Rooms/Index`: `rooms` continua array de cartões; `section`; `filters: {section,q}`; `counts: {online,recentes,favoritas,minhas,participo}` com os totais autorizados **após a mesma busca**; `pagination: {current_page,last_page,per_page,total,from,to,links}`. `links` contém `{url,label,active,page}` do paginator Laravel. Contagem não é tamanho da página nem estimativa de presença. A página inicial reutiliza a audiência e recebe `counts` globais, mantendo até três cartões por seção.

Cada cartão recebe `member_count` de `withCount('members')`, ou seja, quantidade de associações cadastradas, incluindo proprietário. Não é quantidade de conexões, jogadores ativos ou PV. As relações pessoais carregadas para o cartão são restritas ao usuário autenticado.

## Participantes e apresentação a corrigir na interface

`RoomController::show` constrói `members` de `room_memberships` com `users.id/name`, sem participantes substitutos. Uma mesa com somente proprietário produz exatamente um membro e nenhuma mensagem inicial. Nomes Theo Arantes e Lia Monte vêm de dados persistidos pelos seeders demonstrativos, não de um fallback da lista. `DatabaseSeeder` já usa `firstOrCreate` e não altera relações de uma mesa existente; `TestFixtureSeeder` é exclusivo do banco de teste protegido. Nenhum deles foi executado em desenvolvimento nesta revisão.

`Rooms/Show.vue` inicia `onlineMembers = []`, preenchido por presença Echo (`here/joining/leaving`). O observador de conexão não apagava a lista ao desconectar: a interface precisa limpar o estado conhecido e aguardar nova confirmação de presença, preservando a lista de membros cadastrados. As três barras `<span>` de `.health-bars` no participante eram decoração fixa, sem recurso real; devem ser removidas. Iniciais dos nomes são monogramas derivados do cadastro, não retratos. O ponto verde fixo em `RoomCard.vue` e no destaque da Home também não é telemetria de presença; deve perder essa semântica visual. Esses ajustes pertencem ao bloco frontend subsequente.

## Inventário somente leitura para eventual limpeza seletiva

Consulta executada por `psql -X --set=ON_ERROR_STOP=1`, destino confirmado `current_database() = freecast`, dentro de `BEGIN TRANSACTION READ ONLY … COMMIT`. Não foram consultados/exibidos hashes ou segredos; nenhum registro foi alterado. Estado observado em 19/10/2026, sujeito a mudanças posteriores:

| Registro | IDs e estado observado |
|---|---|
| Conta mestre | usuário 1, nome atual **Mestre**, `mestre@freecast.test` |
| Conta jogador | usuário 2, Theo Arantes, `jogador@freecast.test` |
| Conta convidada | usuário 3, Lia Monte, `convidada@freecast.test` |
| Mesa do seed | mesa 1, proprietário 1, A Cripta das Marés, pública, sem senha configurada |
| Associações nessa mesa | membership 1: usuário 1/owner; 2: usuário 2/player; 3: usuário 3/player |
| Mensagens coincidentes com os dois textos exatos do seed | mensagens 1 e 2, mesa 1, autores 1 e 2 respectivamente |
| Favorito da mesa 1 | favorito 1, usuário 2 |
| Visitas da mesa 1 | visita 1/usuário 2; visita 84/usuário 1 |
| Preferência da mesa 1 | preferência 83/usuário 1 |

Coincidir com o seed não significa que todo conteúdo dessas contas possa ser apagado. As três contas são proprietárias de **37 mesas** no total. A mesa 1 contém **1 mapa, 1 personagem, 3 eventos, 3 recibos e 1 rolagem**, além das duas mensagens; possui zero assets/pastas/combates/macros/prévias. Há **15 tokens atribuídos aos usuários 2/3** no conjunto das mesas, e zero personagens atribuídos a eles. Nada disso foi removido ou tratado automaticamente como descartável.

Dependências verificadas no catálogo de FKs: excluir usuário pode apagar suas mesas, associações, favoritos/visitas/preferências, mensagens de autoria, assets enviados, mapas criados, recibos, macros, rolagens, desenhos e prévias; destinatários de mensagens e atribuições de personagens/tokens podem ficar nulos. Excluir mesa pode apagar em cascata suas relações e os filhos de mapas. Eventos e JSONs históricos também exigem revisão semântica: a exclusão pontual de mensagem não remove automaticamente conteúdo que possa estar em eventos/recibos. Sessões e arquivos privados precisam de revisão específica; excluir metadata não é autorização para apagar arquivos.

Proposta revisável, **não executada e sem SQL de exclusão**:

1. Confirmar quais registros individuais acima o responsável deseja conservar. Contas, 37 mesas e arquivos privados ficam preservados; domínio/nome não são critério de exclusão.
2. Se a intenção for tirar Theo/Lia somente da mesa 1, revisar as memberships **2 e 3**, incluindo atribuições dessa mesa, e usar a operação normal de revogação para encerrar conexões. Isso exige autorização específica e não exclui as contas ou demais mesas.
3. Se a intenção for remover o exemplo de conversa, revisar mensagens **1 e 2** pelo texto completo localmente, e inventariar os eventos/recibos ligados antes de propor qualquer remoção. Não apagar todos os eventos/rolagens apenas por serem dessa mesa.
4. Favorito **1** e visita **1** coincidem com os inserts do seed; visitas/preferência posteriores podem ser de uso real. Confirmar cada ID, sem remover o histórico completo.
5. Antes de executar futura limpeza autorizada: novo backup verificável banco/storage, reconsulta somente leitura dos IDs/donos/dependências e revisão de um plano transacional delimitado. Revisar também privacidade/senha da mesa pelo roteiro operacional; isso continua manual e não foi marcado como recuperado.

## Verificação backend executada

`php artisan test --filter='RoomCatalogTest|RoomAuthorizationTest'`: **7 testes aprovados / 207 assertions**, PostgreSQL `freecast_test` e storage PHPUnit isolado sob as guardas existentes. Portas de validação 8014/8084 estavam fechadas antes da suíte. Abrange dois proprietários, `owner_id` arbitrário, privadas em Online, privadas acessíveis nas listas pessoais, referências pessoais obsoletas sem associação, busca literal, paginação/contagem servidor, ordem real de visitas e mesa somente com proprietário. Uma primeira rodada falhou apenas pelo nome de rota incorreto no novo teste (`home`); corrigido para `dashboard` e repetido. Não foi executado browser neste checkpoint backend.
