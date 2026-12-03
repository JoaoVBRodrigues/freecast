# Decisões de implementação

## Ciclo 6 · Concentração, audiência e operação

- A fila de concentração usa o estado JSON existente. Cada solicitação se vincula ao comando de dano, e a revisão e o recibo da ficha governam a resolução e reversão.
- Eventos restritos são recuperados pela projeção HTTP autorizada. A configuração de papéis reavalia a permissão das abas abertas.
- O beta tem banco, credenciais, storage e configuração próprios. O mapa conserva ferramentas existentes e metadados DD2VTT, com visão dinâmica no pós-beta.

## Ciclo 5 · Efeitos, referências e grupos

- O efeito de uma magia fica na ficha salva e segue uma estrutura versionada. A aplicação pelo mestre usa os serviços de dados, PV e revisão já empregados pelo combate.
- A biblioteca guarda referências a mapas e fichas existentes. A política do destino permanece necessária para resolver a referência.
- A entrada em grupo define a primeira mensagem que o integrante pode ler. Após saída e nova inclusão, começa uma nova janela. O replay leva uma solicitação de atualização e o HTTP verifica a janela e a participação atual.

## Ciclo 4C — projeções e revisão

O drop busca a projeção de comandos quando ela ainda não contém a pasta renderizada. A decisão é validada novamente pelo PATCH existente. A ficha separa a revisão do rascunho da revisão confirmada no servidor. Sala e mapa recuperam lacunas sem avançar o cursor de outra audiência ou mesa. [Análise das regressões](../docs/audit/CYCLE_04_REGRESSION_ANALYSIS.md).

> Revisão por vídeo (20/10/2026): [resultados e limites](paridade-video/VALIDACAO.md). A entrega 4D abaixo é histórica e não certifica equivalência com o vídeo. A migration aditiva `2026_10_19_000002_add_character_sheet_data` foi testada apenas em `freecast_test` e permanece pendente no desenvolvimento; o código da ficha precisa dela para criar/salvar personagens nesse banco. Não foi aplicado seed no desenvolvimento nem alterada a APP_KEY. Paridade 1:1 não está concluída; recuperação das contas/mesa e limpeza seletiva continuam dependentes de confirmação/autorização do responsável.

## Revisão integrada 4D — estado atual

A validação HTTP comprovou aceitação de PNG com CRC correto e pixels inválidos. Prévia e confirmação agora exigem decode real GD PNG/WebP, inclusive para prévias legadas. O decode usa subprocesso PHP CLI sem bootstrap/banco/escrita, 256 MiB/15s, e recusa falha/timeout/decoder ausente sem fallback. Um WebP inválido provocou fatal nativo no GD; o isolamento contém essa falha. Em Apache, Symfony filtrava PHP_INI_SCAN_DIR herdado; o decoder o transmite explicitamente ao filho. O helper por processo não edita php.ini global. Detalhes em IMPORTACAO-DD2VTT.md.

Foram corrigidos controles decorativos da mesa, substituindo acesso à biblioteca por link real e removendo ações sem comportamento. Permanecem identidade, painéis e funcionalidades anteriores. Campos de chat/macros e opacidade do mapa receberam fundo/contraste consistentes e limites de tamanho/rolagem. O painel de fichas coalesce invalidações e aguarda a projeção mais recente antes de liberar o próximo comando, corrigindo revisão antiga após resposta substituída. O mapa aplica revisão/posição confirmadas também à cópia atual de um token substituído durante o request, sem recriar removidos nem sobrescrever revisão superior. O teste exige vínculo e encerramento HTTP 200 e combate encerrado nas seis páginas. Servidor mantém 409 e recibos idempotentes.

As duas migrations autorizadas 4B/4C foram aplicadas em freecast após backup atual verificado e identificação do destino, sem seed ou mudança de contas/mesas/associações. Falhas após bootstrap PHP têm saída explícita não zero; Playwright exige ambiente isolado e não inicia servidor padrão de desenvolvimento. Guias e limites: [ENTREGA-4D.md](ENTREGA-4D.md).

As seções seguintes preservam decisões e estado histórico de cada rodada. Menções a migrations pendentes, ausência de GD e fases futuras refletem aquele momento e foram superadas pela 4D quando indicado acima.

## Parte 4B — ferramentas próprias de mapa

Os registros `docs-firecast/03` e `06` identificam régua, desenho e névoa no pacote Scene 3, sem validar as regras completas dessas ferramentas. As regras seguintes são decisões próprias do Freecast; não comprovam paridade com Firecast. Foi aplicado o perfil Frontend Developer e consultado Backend Architect para as necessidades concretas de autorização, persistência e sincronização. Não foi necessário REA nem Context7.

- Régua local euclidiana: `hypot(dx,dy) / cell_size`, multiplicada pela escala persistida do mapa (padrão 1,5 m/célula). Usa `mapCoordinates.ts`, o mesmo encaixe opcional e câmera local dos tokens. Arrastar mede; Escape/troca cancela. Mudar zoom, pan ou escala não altera a geometria mundial nem move tokens. A medida não é transmitida nem persistida.
- Desenhos públicos: linha, retângulo, elipse e livre em coordenadas mundiais, seis cores e espessuras 2/4/8/12, máximo 256 pontos, 500 desenhos/mapa e comando HTTP de 32 KiB. Retângulo/elipse/linha exigem dois pontos; livre exige de 2 a 256. Servidor normaliza números e recusa pontos fora do mapa. Não existe HTML/SVG/script ou edição de geometria nesta etapa. Autor pode remover o próprio desenho atualmente visível; mestre remove todos. Lista oferece seleção por teclado além do canvas.
- Névoa manual: máscara de células fixas de 64 unidades mundiais, independente da grade visual. Mapas até 8000 × 8000 têm no máximo 125 × 125 = 15.625 células. Armazena apenas índices revelados, gerados pelo servidor. Região revela/oculta todas as células interceptadas pelo retângulo. Fora do mapa é coberto. Ativação preserva a máscara anterior; primeira ativação começa totalmente coberta. Revelar/ocultar tudo exige confirmação no cliente e `confirmed=true` no servidor. Redimensionar mapa zera a máscara para não reinterpretar índices com outra quantidade de colunas; duplicar conserva máscara, escala e desenhos.
- Objetos: além das regras existentes de camada/recurso/visibilidade, o **centro não rotacionado** `(x + width/2, y + height/2)` precisa estar numa célula revelada para jogador receber o objeto. Objetos grandes ou rotacionados podem cruzar uma área coberta mesmo quando o centro está revelado; essa regra simples não é recorte de pixels nem linha de visão. Movimento de jogador revalida origem e destino com o estado atual dentro do lock da mesa, antes de retornar conflitos que poderiam expor dados. Mestre distingue a cobertura por sobreposição violeta translúcida; jogador recebe máscara opaca.
- Desenhos: exige-se revelação da **caixa inteira**, incluindo metade da espessura, antes de enviar sua geometria a jogadores; qualquer célula coberta remove o desenho inteiro da projeção. É mais conservador que a regra de centro dos tokens e evita enviar pontos em áreas cobertas.
- Fichas/PV/retratos: qualquer token vinculado coberto em qualquer mapa com névoa ativa oculta a ficha de todos os jogadores, inclusive atribuído, e impede edição/download. Sem token coberto permanecem as regras da 4A. Combate filtra por ficha e token opcional visível; ativo oculto vira nulo. Não há novos desenhos secretos nem ACL paralela.
- Névoa protege instâncias e projeções de ficha/combate; **não protege os pixels do fundo completo já baixado nem recursos públicos da biblioteca**, inclusive templates/retratos publicados como recurso. Cobrir novamente remove o estado atualmente autorizado da UI/snapshots; não apaga conhecimento, imagens ou coordenadas anteriormente recebidos.
- Escritas usam `RoomSyncService`, lock da mesa, revisões, recibos idempotentes e outbox existentes. Desenhos/escala/névoa incrementam revisão do mapa. Remoção também verifica revisão do desenho. Revisão obsoleta retorna 409 e exige refazer com estado atualizado. Nenhuma última escrita silenciosa.
- Eventos de objetos e ferramentas são `map.contents.changed`, `entityId/entityRevision=null`, payload somente `map_id`. Eventos antigos de objeto são normalizados ao recuperar histórico e transmitir outbox, sem migration destrutiva. Mudanças de objeto/camada exclusivas do mestre também emitem `characters.changed` vazio para acordar projeções públicas cuja autorização global possa mudar, sem identificar a entidade privada. Previews com névoa ativa vão somente ao mestre; sem névoa continuam respeitando ocultação/camada/recurso. Preview serializa sua autorização com alterações da névoa. Clientes invalidam seleções/prévias e buscam projeções atuais, incluindo ficha/combate **mesmo quando o evento pertence a outro mapa**; remover mapa coberto também atualiza as fichas. Reconexão reutiliza recuperação existente, preservando cursor zero/anterior para audiências ausentes em vez de produzir `NaN`.

Migration aditiva `2026_10_19_000000_add_map_tools` somente no PostgreSQL isolado de validação; **pendente no desenvolvimento** nesta entrega. `.env`, APP_KEY, contas, sessões e decisões manuais sobre a mesa do incidente não foram alterados. Sem túnel público e sem importador dd2vtt (4C).

## Contenção e validação operacional 4A — 18/10/2026

O [registro operacional](OPERACAO-4A.md) distingue o incidente anterior, o backup do estado atual e recuperação ainda pendente. Esta rodada não altera regras de personagens/combate, não inicia 4B e mantém a exposição pública desligada. As 91 sessões das três contas afetadas foram invalidadas após backup verificável; senhas e configuração da mesa dependem do responsável.

Fixtures de teste ficam em `TestFixtureSeeder`, com recusa PHP antes da primeira escrita. O seed demonstrativo normal só cria registros ausentes e não repara relações de mesa já existente. A identidade efetiva do PostgreSQL é consultada por `SELECT current_database()` e o storage deve corresponder exatamente a um dos diretórios exclusivos permitidos. A guarda roda no boot do runtime de testes/validação, antes dos traits de migração e da sessão HTTP; o executor de preparação mantém guarda e ações no mesmo processo PHP. Scripts também verificam códigos nativos e propagam erros dos filhos; não se depende apenas de ErrorActionPreference.

Browser usa ambiente `validation`, distinto de `testing`, para manter CSRF normal. A verificação empírica exige requisição autenticada sem token/inválida 419 sem mutação e mesmo comando com token correto 200. Não se alterou middleware nem adicionou exceção. As regras da 4A continuam decisões próprias do Freecast; não houve nova investigação do Firecast nem alegação de equivalência.

## Parte 4A — regras independentes e limites

As evidências originais em docs-firecast/03 e 06 confirmam superfícies de fichas/barras e guard de mestre no script de ativação de ator, sem comprovar ACL de servidor, PV, empates ou persistência. As regras abaixo são **decisões próprias do Freecast**, sem alegação de equivalência. Não houve nova engenharia reversa.

- Uma ficha pertence à mesa. Mestre/proprietário administra; atribuído edita nome/notas/atributos/recursos/PV. Atribuição, retrato, publicação, criação/remoção/vínculo são do mestre. Sem publicação por padrão. Outros membros veem apenas nome/PV/revisão/can_edit/retrato autorizado dos públicos, sem notas, atributos, recursos nem atribuição. Privados não aparecem.
- PV e recursos são inteiros entre zero e um milhão, atual não supera máximo; máximo zero só admite atual zero. Atributos são pares nome/valor textuais, até 40; recursos nome/atual/máximo até 20. Nenhuma expressão é executada.
- Retrato é asset da mesma mesa, escolhido pelo mestre. Endpoint dedicado permite mestre/atribuído ler o retrato da ficha, inclusive asset exclusivo do mestre; isso é compartilhamento específico do retrato, não ampliação do endpoint geral da biblioteca. Outros membros só recebem retrato público de ficha pública. Autorização atual é repetida em cada download; no-store. Imagem referenciada tem exclusão bloqueada.
- Token pode vincular uma ficha, e ficha pode ter múltiplos tokens. Nome/PV autorizados derivam da ficha, sem copiar valores para o token. Quem não vê a ficha recebe nome base do token e nenhum ID/PV da ficha. Movimento continua pela atribuição própria do token. Duplicação conserva vínculo; exclusão de ficha o remove e incrementa revisão de tokens. Combate só devolve token_id a gestores, e apenas se ainda vinculado corretamente na mesma mesa.
- Um tracker por mesa, participantes únicos por personagem, token vinculado opcional. Iniciativa decrescente; empate por ordem de inclusão persistida. Alterar iniciativa preserva identidade do ativo. Iniciar com atores define rodada 1 e primeiro da ordem; iniciar vazio deixa rodada 0/ativo nulo. Adicionar primeiro ator ao combate vazio ativo inicia rodada 1. Próximo sem combate/atores retorna 422. Encerrar mantém lista e zera rodada/ativo.
- Próximo percorre ordem e incrementa rodada ao retornar ao primeiro. Remover ativo escolhe próximo sobrevivente na ordem anterior; se houver volta ao início, incrementa rodada. Remover último deixa rodada 0/ativo nulo e combate pode receber novos atores. Excluir ficha usa a mesma remoção. Jogador só recebe participantes de fichas visíveis e ativo nulo quando não visível.
- Comandos exigem idempotency_key; mutações existentes exigem expected_revision (vínculo exige também token_revision). Lock da mesa serializa, revisão obsoleta retorna 409 e não sobrescreve. Mesmo comando/chave reenvia recibo; chave com dados diferentes retorna 409. Comandos de combate/ficha persistem transação, recibo e outbox. Eventos são invalidações vazias para a mesa, sem segredos históricos a revogar. Snapshot usa autorização atual; cliente descarta respostas antigas fora de ordem e fecha draft quando perde edição. Revisão do draft não avança silenciosamente: conflito pede reabrir antes de salvar.
- Contrato verificável: [CONTRATO-PARTE-4A.yaml](CONTRATO-PARTE-4A.yaml), endpoints versionados como contrato 1.0.0/schemaVersion de evento 1. Banco/storage e processos de teste têm guardas explícitas; não se mistura PHPUnit simultâneo com browser na mesma freecast_test.

O incidente de seed no desenvolvimento está descrito integralmente em PROGRESSO.md. Não há promessa de compatibilidade com fichas, regras ou scripts originais. 4B fica fora desta entrega.

## Versões fixadas

As versões diretas foram resolvidas e gravadas nos lockfiles gerados; patches futuros só devem mudar junto com compatibilidade e testes.

| Componente | Versão |
|---|---|
| PHP disponível | 8.2.12 |
| Laravel Framework | 12.70.0 |
| Inertia Laravel | 2.0.28 |
| Laravel Breeze | 2.4.2 |
| Vue | 3.5.44 |
| Inertia Vue | 2.3.29 |
| TypeScript | 5.9.3 |
| Node.js / npm | 22.23.2 / 10.9.2 |
| Vite | 7.3.7 |
| Laravel Reverb | 1.12.0 |
| Laravel Echo / Echo Vue | 2.6.1 / 2.6.1 |
| Playwright Test | 1.64.1 |
| PostgreSQL | 17 (imagem `postgres:17-alpine`, validada em `127.0.0.1:5434`) |
| Fontsource Roboto / Lato / Inconsolata | 5.3.0 / 5.3.0 / 5.3.0 |
| Lucide Vue | `@lucide/vue` 1.58.0 |
| Vue Konva | `vue-konva` 4.0.1 / Konva 10.9.0 |

Context7 confirma que Laravel 12 aceita PHP 8.2 e oferece o starter kit Vue/Inertia com TypeScript; o adaptador Inertia 2.0.28 foi resolvido com Laravel 12.62.0 e a atualização compatível corrigiu a base para 12.70.0. O scaffold foi executado com PHP 8.2.12, e `composer.lock` e `package-lock.json` preservam as versões instaladas. Docker Engine 29.2.1 e PostgreSQL 17 foram validados; o único serviço do Compose iniciado foi o PostgreSQL deste projeto, na porta 5434.

## Fronteiras

- Monólito Laravel/Inertia/Vue; um PostgreSQL como estado compartilhado, filas no banco e armazenamento local privado.
- Reverb transmite mensagens apenas no canal privado `rooms.{id}`; a policy do canal consulta associação persistida. HTTP continua sendo a escrita durável.
- Owner cria a mesa; owner e master estão autorizados a administrar a mesa; jogadores entram e podem sair. Conteúdo e mensagens exigem associação, mesmo que a mesa apareça publicamente no catálogo.
- Senhas de mesas restritas são armazenadas com hash. O catálogo não enumera mesas privadas.
- PostgreSQL é o banco de desenvolvimento ativo. A base SQLite anterior permanece em `database/database.sqlite` sem migração ou alteração dos dados.
- Não há Redis/SSR/microserviços, execução de scripts/plugins legados, engine de dados ou editor de fichas nas Partes 1 e 2.
- O atalho `composer dev` omite o tail interativo do Pail: o PHP Windows instalado não oferece `pcntl`. Os logs permanecem em `storage/logs/laravel.log`, e o processo web/Vite/fila/Reverb é iniciado normalmente.
- `composer dev` fixa o Vite em `127.0.0.1:5173` para não mudar silenciosamente de porta se `localhost` resolver para IPv6; o endpoint Echo local usa `REVERB_HOST=127.0.0.1`.
- A Parte 1 não incluía upload nem editor de mapas; a Parte 2 adiciona esses recursos sem mudar o limite arquitetural do monólito, storage privado, fila no banco ou dependência de PostgreSQL para estado compartilhado.

## Mapas e biblioteca — Parte 2

- Mapas, pastas, recursos, camadas e objetos pertencem à mesa e são persistidos no banco. Imagens usam o disco privado `local`, com upload limitado a 20 MB e dimensões máximas de 8192 × 8192; o download sempre passa por autorização HTTP.
- Camadas, objetos invisíveis e assets exclusivos do mestre não são serializados para jogadores. Jogadores recebem apenas camadas públicas visíveis e só podem alterar `x/y` de tokens visíveis, desbloqueados e atribuídos à própria conta; mestres controlam todos.
- Câmera e opção de encaixe são preferências locais no `localStorage`, indexadas por usuário/mapa. Dimensões, grade, camadas, ordem e propriedades/posições dos tokens são compartilhadas no banco.
- `mapCoordinates.ts` concentra conversões tela/mundo, zoom ancorado e encaixe. O `dragBoundFunc` do Konva recebe/devolve coordenadas absolutas do canvas; o editor converte para coordenadas de mundo antes de aplicar snap/limites e persiste a posição local do nó.
- `vue-konva` 4.0.1 e Konva 10.9.0 foram escolhidos para Vue 3 após confirmação no Context7; as versões ficam travadas em `package-lock.json`. O editor original não foi validado visualmente; canvas e interações desta etapa são decisões próprias, sem alegação de paridade comprovada.

## Fontes, ícones e paleta

Roboto, Lato e Inconsolata são dependências npm Fontsource 5.3.0; o registro npm declara SIL OFL 1.1 para as três. Nenhum TTF do aplicativo original foi copiado. Ícones vêm do pacote `@lucide/vue` (ISC). Ilustrações dos cartões são gradientes e formas CSS originais.

Tokens de cor em `resources/css/app.css`: acento `#EB3449`, fundos `#212121`, `#272727`, `#333333`, superfície `#363B45` e texto do chat `#B9BABC`.

## Validação PostgreSQL — host Windows

- `where.exe php` identificou `C:\xampp\php\php.exe`; `php --ini` confirmou `C:\xampp\php\php.ini` como configuração efetivamente carregada. `pdo_pgsql` e `pgsql` estavam comentadas nesse arquivo, embora as DLLs existissem.
- Foi feito backup em `C:\xampp\php\php.ini.freecast-postgres-20261016204746.bak`; somente `;extension=pdo_pgsql` e `;extension=pgsql` foram habilitadas. `php -m` confirmou os dois módulos carregados.
- `docker compose up -d postgres` iniciou apenas `freecast-postgres-1`, imagem `postgres:17-alpine`, saudável e publicada em `127.0.0.1:5434`. A porta 5434 foi conferida livre antes da inicialização; nenhum container de outro projeto foi parado ou alterado.
- O `.env` existente foi ajustado somente nas variáveis da conexão PostgreSQL (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `POSTGRES_HOST_PORT`). A `APP_KEY` foi preservada, o segredo local não foi impresso nem registrado e o arquivo continua ignorado pelo Git. Não foi substituído pelo `.env.example`.
- A base de desenvolvimento `freecast` estava vazia. `php artisan config:clear`, `php artisan migrate --database=pgsql --force` e `php artisan db:seed --database=pgsql --force` aplicaram as seis migrations e as três contas sintéticas. Uma segunda execução do seed confirmou idempotência.
- `database/database.sqlite` permaneceu intacto; os dados não foram copiados. A conexão PostgreSQL não importa automaticamente o conteúdo anterior.
- Foi criada uma base isolada `freecast_test`. Como `phpunit.xml` declara explicitamente `DB_CONNECTION=pgsql`, `DB_DATABASE=freecast_test`, host e porta, a suíte não usa SQLite silenciosamente. `PostgresTestDatabaseTest` verifica a conexão efetiva e o nome da base. `.env.testing` não é necessário nesta configuração.
- Resultados executados: `php artisan test` — 34 testes/153 assertions aprovadas; `npm run test:e2e` — 3 testes aprovados. A aplicação conectada ao PostgreSQL foi validada com login, criação/entrada em mesa, autorização, upload privado, mapa, tokens, atribuição e persistência após reload. O browser também confirmou uma mensagem da mesa via Reverb.
- `composer dev` iniciou HTTP, fila, Vite e Reverb; `/login` respondeu HTTP 200, e Reverb iniciou em `0.0.0.0:8080`. A suíte usa fila síncrona nos testes; esta validação confirma inicialização do worker, não processamento de tarefas assíncronas de aplicação.
- O `storage/logs/laravel.log` preexistente foi mantido. As mensagens SQLite nele terminam antes da troca de conexão e do início do stack PostgreSQL; não há erros posteriores à inicialização. Nos testes Playwright, a espera pelo heading após login foi ampliada para 15 segundos devido à latência medida do POST/redirecionamento no host Windows; a mesma condição de sucesso continua sendo verificada.

Comandos para iniciar no host já configurado: `docker compose up -d postgres` e `composer dev`. A base está pronta para a Parte 3; transferência de eventuais dados SQLite continua sendo uma operação separada e pendente.

## Sincronização, conversa, dados e macros — Parte 3

- A fonte da verdade continua sendo PostgreSQL. Comandos duráveis usam `RoomSyncService`: autorização e bloqueio transacional da mesa, recibo por ator/operação/chave idempotente, hash do conteúdo, sequência por audiência, `commandId`/`eventId` e revisão esperada para alterações concorrentes. Repetição idêntica devolve o recibo; a mesma chave com conteúdo diferente conflita.
- Eventos e atualizações de domínio são gravados na transação. `RoomOutboxDispatcher` enfileira `DeliverRoomEvent` após o commit; o job marca publicação somente depois de transmitir. `rooms:dispatch-outbox` recupera eventos não publicados e o scheduler tenta reenfileirá-los uma vez por minuto. O banco e os eventos duráveis permitem recuperar após reinício; a fila WebSocket não é o histórico.
- A audiência fica no servidor: `room` para eventos públicos, `masters` para mestres/proprietário e `user:{id}` para eventos individuais. Conteúdo exclusivo do mestre não aparece nos props, snapshots ou eventos enviados a jogadores. Mensagens privadas só geram eventos para autor e destinatário. Presença usa canal autorizado da mesa e não é histórico durável.
- O movimento final é uma escrita HTTP durável; previews de posição são eventos transitórios autorizados e limitados pela rota. Revisões detectam conflito e o cliente reconcilia estado. Ao conectar/reconectar, `echo().connector.onConnectionChange()` aciona retomada HTTP paginada; a entrada no canal também solicita recuperação. O conjunto de `eventId` evita aplicar duas vezes eventos recebidos por HTTP e WebSocket.
- A revogação remove a associação e chama o endpoint de encerramento de conexões de usuário do Reverb. Canais, histórico, eventos e mídia revalidam associação/autorização em cada solicitação; o teste browser observou fechamento da conexão e HTTP 403 para arquivo/eventos após a remoção.
- Mensagens aceitam apenas texto limitado a 2.000 caracteres, narração, público, privado e até quatro anexos autorizados. A apresentação implementa negrito (`**...**`), itálico (`*...*`), sublinhado (`__...__`) e quebras de linha. HTML original é escapado antes da conversão desses três marcadores em tags permitidas; não há `v-html` sobre entrada não escapada, HTML arbitrário ou scripts.
- `/r` é interpretado por parser próprio, sem `eval`; suporta d4/d6/d8/d10/d12/d20/d100, somas, subtrações e constantes dentro de limites de entrada/quantidade. O servidor sorteia, persiste expressão/componentes/total e transmite o mesmo resultado sob a chave idempotente.
- Macros usam os três escopos `personal_room`, `personal_global` e `shared_room`. Por nome, a precedência é pessoal da mesa → pessoal global → compartilhada. O botão executa o ID selecionado e não resolve o nome novamente. Decisão própria: apenas proprietário/mestre cria/edita/exclui macros compartilhadas; jogador pode executá-las. Corpos aceitam comandos simples de mensagem e `/r`, com limites de expansão; Lua e scripts arbitrários permanecem proibidos.
- A configuração do aplicativo e o payload Reverb são distintos: no servidor, `REVERB_HOST` aponta para o Reverb local; no navegador, `VITE_REVERB_HOST` deve apontar para o IP alcançável pelo cliente. Reverb escuta em `REVERB_SERVER_HOST`/`REVERB_SERVER_PORT`. A variável `VITE_*` exige rebuild dos assets. Não usar `localhost` em navegadores remotos.
- Histórico das tentativas locais: o container preexistente `ttrpg-social-reverb-1` publica TCP 8081 e permaneceu intacto. O Freecast passou a usar 8082; `/up` respondeu HTTP 200 e um fluxo manual de login/upload respondeu 302. As primeiras tentativas automatizadas em 8082 ainda tiveram HTTP 419, antes das correções finais do ambiente dos processos e do helper CSRF. A validação final via Quick Tunnel está registrada abaixo; isso não comprova piloto físico em LAN.
- Context7 consultado para Laravel Reverb e Laravel Echo. A documentação consultada de Reverb descreve `POST /apps/{appId}/users/{userId}/terminate_connections`; o resultado é de documentação corrente, sem pin para 1.12.0, e foi cruzado com a rota da instalação `laravel/reverb` e o método instalado do Pusher PHP SDK. Para Echo foi consultado o ramo 2.x, compatível com os pacotes instalados 2.6.1; `onConnectionChange` e a desconexão de listener foram confirmados também nos tipos locais. A referência Laravel retornada pelo Context7 não era específica para Laravel 12; uso de transação/`afterCommit` foi conferido no código e validado pelos testes com Laravel 12.70.0.
- Resultados locais anteriores: `php artisan test` passou 40 testes/199 assertions e `npm run build` passou. Os primeiros browser tests foram anteriores à confirmação do conflito na porta 8081; as tentativas seguintes em 8082 registraram o HTTP 419 descrito acima. Foram substituídos pela validação final via Quick Tunnel, detalhada na seção abaixo.
- Capturas Playwright MCP: `capturas/mapa-tempo-real-parte3.png` em 867 × 465 contém mapa e tokens sintéticos próprios; `capturas/chat-formatacao-parte3.png` em 867 × 466 mostra formatação segura no chat. As imagens validam a implementação, não servem como evidência de paridade do editor original.

### Preparação de piloto LAN

Usar um servidor HTTP real (Apache/Nginx ou equivalente), não `php artisan serve`. No servidor, configurar o document root para `public`, listener HTTP em `0.0.0.0:8000`, `APP_URL=http://<IP-LAN>:8000`, `APP_DEBUG=false`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8082`, `REVERB_SERVER_HOST=0.0.0.0`, `REVERB_SERVER_PORT=8082`, `VITE_REVERB_HOST=<IP-LAN>`, `VITE_REVERB_PORT=8082` e esquema `http`; preservar `APP_KEY` e demais segredos. Confirmar que 8082 está livre antes de usar; neste ambiente 8081 está ocupado pelo container preexistente `ttrpg-social-reverb-1`, que não deve ser parado nem modificado. Rodar `npm run build` após alterar `VITE_*`. Iniciar PostgreSQL do projeto, Apache, `php artisan reverb:start --host=0.0.0.0 --port=8082`, `php artisan queue:work --tries=5 --timeout=20 --sleep=1` e `php artisan schedule:work`. Abrir no firewall privado apenas TCP 8000/8082; manter 5434 local. Mestre e jogadores acessam `http://<IP-LAN>:8000` e WebSocket `ws://<IP-LAN>:8082` (Echo monta o path do protocolo); nunca usar `localhost` nos clientes remotos. Em HTTPS, fornecer certificados e mudar para HTTPS/WSS. Três computadores físicos e firewall continuam sem validação.

### Piloto temporario por Cloudflare Quick Tunnel

- O Quick Tunnel encaminha somente para Caddy em `127.0.0.1:8091`. Caddy encaminha `/app/*` ao Reverb em `127.0.0.1:8082` e as demais rotas ao Apache isolado em `127.0.0.1:8000`, com document root `public`. PostgreSQL continua apenas em `127.0.0.1:5434`; Vite, phpMyAdmin e endpoints internos do Reverb nao sao expostos. A porta 8090 ja era usada por outro projeto, portanto foi escolhida 8091; o Reverb proprio permanece na 8082 e o container de outro projeto em 8081 nao foi alterado.
- `Caddyfile.Pilot` confia nos cabecalhos encaminhados apenas de loopback. Cloudflare define `X-Forwarded-Proto` com o esquema externo e Caddy preserva esses valores por sua configuracao de trusted proxies; Laravel aceita forwarded host/proto somente de `127.0.0.1`/`::1`. O host Caddy e a allowlist do Reverb sao limitados ao hostname aleatorio da inicializacao. Context7 consultado para Caddy `reverse_proxy`/trusted proxies e cabecalhos Cloudflare; Laravel 12.70.0 foi verificado tambem no codigo instalado.
- O hostname e capturado uma vez dos logs do cloudflared antes de configurar Caddy, APP_URL, allowlist do Reverb e assets. Paginas usam HTTPS e o Echo usa WSS no mesmo host/porta publica 443; comunicacao de publicacao Laravel-Reverb permanece HTTP em loopback.
- A sessao do piloto usa `freecast_pilot_session`, host-only, `Secure`, `HttpOnly` e `SameSite=Lax`. A chave APP_KEY original e preservada e injetada apenas nos processos; a chave publica Reverb vai em `VITE_REVERB_APP_KEY`, nunca o segredo Reverb. `REVERB_APP_ID`, `REVERB_APP_KEY` e `REVERB_APP_SECRET` sao passados aos processos PHP do piloto e exigidos pelo preflight; os valores nao sao registrados nem enviados ao bundle.
- Apache e iniciado com configuracao isolada em `%LOCALAPPDATA%\Freecast\pilot\apache`, sem incluir a configuracao global do XAMPP. O caminho do workspace contem caractere acentuado; a configuracao Apache e ASCII, portanto usa caminhos Windows curtos (8.3) para document root, PID e log. Se o volume nao oferecer caminho curto ASCII, a inicializacao falha sem iniciar o Apache. O processo de parada confere PID, horario, executavel e marcador exclusivo do Apache Freecast antes de agir.
- A configuracao do piloto e aplicada somente ao ambiente dos processos filhos. `.env` nao e alterado, cache de configuracao anterior e restaurado apenas se nao houver substituicao posterior, e `Stop-Pilot.ps1` recompila assets com as variaveis locais atuais. O script nao fecha o PostgreSQL do projeto nem outros containers.
- A porta 8081 e de `ttrpg-social-reverb-1`, e 8090 e de outro projeto; ambas permaneceram intactas. A verificacao do `docker compose up -d postgres` confirmou o banco Freecast saudavel em 5434 e os dados/migrations presentes nas bases `freecast` e `freecast_test`.
- As primeiras rodadas funcionais identificaram incompatibilidade de caminho Apache com o perfil Windows acentuado (corrigida com caminhos 8.3), credenciais Reverb ausentes nos processos Apache/worker, conexoes de sessao apontando para SQLite e, depois, tentativa PostgreSQL sem senha no runtime Apache. A inicializacao agora passa explicitamente a configuracao PostgreSQL de `.env` aos processos filhos, fixa sessao/cache/fila em `pgsql` e valida host `127.0.0.1`, porta 5434, banco, usuario/senha e conexoes efetivas no preflight. `DB_URL` e limpo para impedir override herdado. Nenhuma senha e gravada em arquivo ou `VITE_*`.
- O helper Playwright de CSRF inicialmente esperava o nome local padrao `freecast-session`, embora o piloto usasse `freecast_pilot_session`; a falha era do diagnostico, nao um 419 do login. O helper agora escolhe o nome exclusivo do piloto e continua validando Secure, host-only, SameSite, cookie XSRF e igualdade do header sem registrar valores. A rodada publica final passou com status de login 302, sem 419 e sem diagnostico de falha. A causa do 419 historico ainda nao foi comprovada por A/B controlado do cookie legado.
- Validacao final: `php artisan test` passou 40 testes/199 assertions no `freecast_test`; Playwright publico passou os tres testes de salas/mapas e o teste de tres contexts realtime. Os cenarios confirmaram HTTPS/WSS mesmo host, uploads/mapa/tokens apos reload, autorizacao, chat simultaneo, resultado de dado uniforme, mensagem privada ausente do terceiro context/trafego, reconexao, worker e revogacao. Detalhes e limitacoes fisicas estao em `PROGRESSO.md` e `PILOTO-INTERNET.md`; isto nao e piloto concluido em tres computadores externos.
- A inicializacao x64 verificou cloudflared 2026.10.1 por Authenticode Cloudflare, Inc. e Caddy 2.11.7 pelo checksum oficial SHA-512. Os arquivos oficiais ficam em `%LOCALAPPDATA%\Freecast\pilot\tools`; logs e manifesto de processos nao guardam senhas.
- A base de desenvolvimento `freecast` nao e migrada nem reiniciada. `-UseTestDatabase` seleciona apenas `freecast_test`; testes publicos usam contas sinteticas com senhas aleatorias injetadas no processo. O preflight rejeita senhas demonstrativas padrao e `APP_DEBUG=true`.
- A inicializacao x64 verificou cloudflared 2026.10.1 por Authenticode Cloudflare, Inc. e Caddy 2.11.7 pelo checksum oficial SHA-512. Os arquivos oficiais ficam em `%LOCALAPPDATA%\Freecast\pilot\tools`; logs e manifesto de processos nao guardam senhas.
- A base de desenvolvimento `freecast` nao e migrada nem reiniciada. `-UseTestDatabase` seleciona apenas `freecast_test`; testes publicos usam contas sinteticas com senhas aleatorias injetadas no processo. O preflight rejeita senhas demonstrativas padrao e `APP_DEBUG=true`.

## Parte 4C — contrato legado dd2vtt e consistência

A investigação original `docs-firecast/fase2/02-importador-uvtt.md` foi consultada antes da implementação. As regras confirmadas do importador 1.2 não demonstram validação transacional, ACL de servidor, versão ou conversão por origem/PPG. O Freecast não replica suas falhas/efeitos parciais; implementa um fluxo próprio de prévia, confirmação e mapa novo. Não foi necessário REA nem Context7. O perfil Backend Architect foi usado, com um único responsável editando e sem outros subagentes simultâneos.

O [guia dd2vtt](IMPORTACAO-DD2VTT.md) registra campos, limites, fontes primárias e decisões independentes. O contrato verificável está em [CONTRATO-PARTE-4C.yaml](CONTRATO-PARTE-4C.yaml). Aceita somente o subconjunto legado 0.2/0.3, PNG/WebP embutido e geometria limitada; não aceita UVTT v2 nem promete compatibilidade completa. A convenção `(ponto − map_origin) × pixels_per_grid` é centralizada no servidor; distância só multiplica PPG. Não se copia o deslocamento −0,5 das luzes observado no importador original.

Prévia pertence ao autor/mesa e expira em 30 minutos. Imagem usa staging privado/digest; só dados normalizados são persistidos. Confirmação revalida permissão sob lock da mesa e usa o ID da prévia como chave em RoomSyncService. Repetir retorna o recibo; nova prévia permite nova importação deliberada. Título é vinculado, com sufixo em colisão. Nenhum mapa ativo, token, personagem ou combate existente é alterado.

O mapa começa com névoa manual totalmente coberta e fundo no disco privado autorizado aos membros. Paredes/polilinhas/portais/luzes ficam em `import_data`, oculto por padrão no modelo e só explicitamente projetado para proprietário/mestre. Dados não aparecem para jogadores em HTTP/snapshots/eventos; o evento de criação contém apenas mapa/título. Duplicação conserva dados estruturados, máscara e referência do fundo. Não há iluminação/colisão/porta/LOS funcional nesta etapa.

Filesystem não participa do rollback SQL. Cada confirmação copia staging para um path novo, guarda os caminhos alocados pela chamada e compensa somente arquivos sem asset commitado. Inclusive em falha depois do commit, o fundo persistido é preservado; replay não relê staging. Limpeza pós-commit falha sem desfazer a importação e é repetida pelo comando agendado `maps:prune-import-previews`. Esse comando também remove prévias expiradas, sob lock da mesa, e valida o path gerado; nunca apaga biblioteca preexistente. Não é garantia contra falha física permanente do disco; corrigir o disco precede repetir limpeza.

Sem GD disponível, servidor valida Base64/MIME/dimensões e container (CRC/chunks PNG ou RIFF/chunks WebP), sem afirmar decode completo do bitmap. Interface bloqueia confirmação até carregamento da imagem e mostra erro de exibição. Limite de área de 16 milhões de pixels é adicional ao teto 8000 por eixo, e é uma decisão própria. Somente o Apache isolado recebeu limites explícitos upload 29M/POST32M, sem mudar php.ini global.

## Ciclo 4 — condições, concentração e personas

- Foi criada uma migration aditiva separada para condições/concentração e outra para personagem ativo/NPC/persona de chat. As migrations foram aplicadas no PostgreSQL `freecast` somente após backup verificável em `C:\Users\João\FreecastBackups\copilot-cycle4-20261130-223751\freecast.dump`.
- Condições nativas seguem os nomes D&D 2024 aplicáveis; condições personalizadas usam chave `custom-*` e nome livre limitado. Cada registro guarda origem, alvo por chave da ficha, intensidade, duração/rodada de expiração, visibilidade, efeitos estruturados, autor e revisão.
- Concentração usa uma única linha ativa por ficha. Trocar concentração substitui a anterior. Teste usa Constituição de `Dnd2024::derive`, bônus manual limitado e `1d20` pelo motor autoritativo existente. Mestre pode manter/encerrar. O servidor não declara efeitos mágicos individuais além das primitivas persistidas.
- Personagem ativo é persistido por matrícula em `room_memberships.active_character_id`. A seleção de jogador só aceita personagem atribuído ao usuário; NPC só pode ser interpretado pelo mestre.
- Mensagens suportam `public`, `narration`, `private`, `action` e `thought`. Quando `persona_character_id` é informado, servidor valida sala, atribuição e papel antes de persistir o nome. Histórico retorna persona somente conforme a mensagem existente; a UI não usa identidade apenas para segurança.
- PHP passou com 119 testes e 1309 asserções. O build passou. Playwright isolado encontrou duas falhas ao reapresentar personagens na UI; não foi declarado aprovação browser do Ciclo 4.
- Ciclo 4B recuperou `characters.spec.ts`: a causa browser ficou na atualização local/reapresentação, não na projeção HTTP. Foram corrigidas respostas concorrentes, recarga periódica da lista/camadas e revisão da ficha aberta.
- `cycle2.spec.ts` e `cycle3.spec.ts` não passaram integralmente nesta rodada: o primeiro não confirmou o PATCH de mover Rascunhos para História; o segundo não confirmou o descanso por revisão. São pendências críticas, não falhas ocultas ou aprovações.

Migrations `2026_10_19_000000_add_map_tools` (4B) e `2026_10_19_000001_add_dd2vtt_imports` (4C) foram confirmadas **pendentes em freecast por SELECT somente leitura**. Aplicadas somente em freecast_test. `.env`, APP_KEY, contas, senhas, sessões, privacidade da mesa do incidente e arquivos/configurações de outros projetos não foram alterados. Sem novo seed em desenvolvimento, backup/restauração, túnel ou 4D; a confirmação manual de recuperação continua pendente.
