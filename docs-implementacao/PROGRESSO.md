# Progresso da implementação

## Ciclo 7 · Release candidate

Entraram o ZIP de campanha pela interface, a validação do pacote antes de persistir e a recriação em mesa privada com novos IDs. A cobertura funcional de recuperação e a prontidão do beta são registradas no [relatório do Ciclo 7](../docs/audit/CYCLE_07_REPORT.md).

## Ciclo 6 · Recorte do beta privado

Concentração por dano, rituais preparados, audiências de dados, administração da mesa e prévia Markdown entraram nesta rodada. Mapas preservam DD2VTT e as ferramentas atuais. Paredes, portas, luz e visão individual seguem no pós-beta. [Resultado e evidências](../docs/audit/CYCLE_06_REPORT.md).

## Ciclo 5 · Automação, biblioteca e grupos (2/12/2026)

O recorte acrescenta dano e cura de magias salvas com concentração vinculada, iniciativa coletiva com desempate, vínculos de mapa e ficha, conversa em grupo privado e macros estruturadas v1. Resultados de testes e etapas pendentes constam no [relatório do Ciclo 5](../docs/audit/CYCLE_05_REPORT.md).

## Ciclo 4C — estabilização (1/12/2026)

Arraste e descanso voltaram a passar nas suítes dos Ciclos 2 e 3. A regressão de personagens também passou. O ciclo ajustou a reconciliação das revisões e dos eventos e a projeção de personas, condições e concentração. [Relatório, testes e limites](../docs/audit/CYCLE_04C_REPORT.md).

> Revisão por vídeo (20/10/2026): [resultados e limites](paridade-video/VALIDACAO.md). A entrega 4D abaixo é histórica e não certifica equivalência com o vídeo. A migration aditiva `2026_10_19_000002_add_character_sheet_data` foi testada apenas em `freecast_test` e permanece pendente no desenvolvimento; o código da ficha precisa dela para criar/salvar personagens nesse banco. Não foi aplicado seed no desenvolvimento nem alterada a APP_KEY. Paridade 1:1 não está concluída; recuperação das contas/mesa e limpeza seletiva continuam dependentes de confirmação/autorização do responsável.

## Parte 4D — revisão integrada e entrega (19/10/2026)

Guias atuais, comandos de início/parada, backup/restauração/atualização sem seed e matriz final: [ENTREGA-4D.md](ENTREGA-4D.md) e [README](../README.md). Uso local validado; **piloto com amigos ainda condicionado à troca das três senhas e revisão de privacidade/senha/participantes, sem confirmação do responsável**. Não se considera recuperação concluída.

### Correções e validação efetivas

- Evidence Collector orientou a auditoria e criou a prova de integridade; atingiu limite de uso durante o navegador, e o agente principal assumiu. Backend Architect corrigiu a falha concreta de imagem; Frontend Developer foi consultado sequencialmente para os problemas visuais e a corrida do tracker. Um único editor e no máximo um subagente ativo por vez. Sem REA/Context7: documentação existente e código instalado resolveram as dúvidas.
- PNG com CRC/chunks corretos mas pixels inválidos era aceito pela prévia e confirmação HTTP direta. Corrigido com decode GD PNG/WebP no servidor, na prévia e confirmação, inclusive prévias antigas. WebP inválido provocou fatal nativo no GD; o decode agora fica num PHP CLI isolado, 256 MiB/15s, sem bootstrap/banco/gravação. Falha, aviso, timeout ou decoder ausente recusam com 422 antes de criar mapa/asset/recibo. A carga no navegador é somente feedback. O Apache omitia a variável GD no ambiente filtrado pelo Symfony; o subprocesso agora recebe explicitamente PHP_INI_SCAN_DIR. Helper por processo, sem editar php.ini global ou .env.
- Removidos controles decorativos sem ação e substituída biblioteca fictícia por link real. Corrigidos contraste/tamanho/rolagem dos formulários de macro/chat e campo de opacidade, cabeçalho de personagens e ícone efetivo de anexos preservado.
- A inspeção da primeira captura integrada revelou que o combate continuava ativo: o assert anterior só confirmava rodada 2, sem conferir o encerramento. Confirmada corrida entre refresh substituído e liberação de busy com revisão antiga; atualizações do painel agora são agrupadas e aguardam a projeção mais recente. A resposta de salvamento de token também atualiza sua cópia atual quando ela foi substituída durante a requisição, sem sobrescrever revisão superior ou recriar removidos. Não se removeram conflitos 409 ou regras de autorização. A rodada final exige HTTP 200 no vínculo/encerramento e combate encerrado nas seis páginas dos três contexts.
- **Backend final completo:** `php artisan test` com helper GD — **63 testes / 597 assertions**, **34,90s**, PostgreSQL freecast_test e storage exclusivo. Rodou somente depois de fechar servidores/browser. Inclui PNG/WebP inválidos, confirmação HTTP sem UI, decoder ausente/CLI indisponível, piloto de teste recusando storage de desenvolvimento, autorização/privacidade, conflitos/idempotência, falhas/compensação, limpeza de staging e suites anteriores. Inicial da correção tinha 62/595; o resultado final acima o substitui.
- **Operacionais:** 3 mocks PowerShell existentes + 4 novos cenários PHP com bootstrap/kernel/guard falsos, **7 aprovados**. Saídas não zero em falha de ambiente, executável, bootstrap, guarda, migration e seed; nenhuma ação posterior nem acesso ao banco nos mocks. Após bootstrap, Laravel podia renderizar exceção e deixar exit zero; test-action.php agora captura Throwable e encerra explicitamente com 1. Playwright sem ambiente explícito foi recusado com exit 1 antes de criar servidor. O modo de piloto de teste fixa storage/marcador e revalida isolamento PHP; não foi publicado.
- **Playwright: 7 cenários distintos aprovados.** Integrado final **1 / 2,0 min**; rooms/maps **3 / 58,4s**; dd2vtt **1 / 51,8s**; referências visuais **1 / 7,6s**; realtime legado **1 / 1,0 min**. As regressões de salas confirmaram POST302 e entrada/403; a primeira espera de 5s era menor que POST2,263s + GET2,923s, demonstrados no trace, e agora aguarda resposta real/visibilidade sem relaxar status ou acesso negado. Ajustes do próprio roteiro corrigiram seleção após invalidação, centro de token de 8 px, nome normalizado da macro e pontos de régua alinhados à grade para evitar arredondamento de pixel. Falhas iniciais não foram contabilizadas como aprovação.
- O roteiro único passou mesa/importar/prévia/fundo200×200/grade/avisos/mapa ativo, criação/atribuição/vínculo/movimento, PV sincronizado, público/privado/dado/macro, régua/desenho/remover, ocultar/revelar, combate/rodada/encerrar, reload/offline/reconexão/reatribuição. Verifica HTTP403 e dados ocultos ausentes de snapshots/listas/eventos/frames do terceiro participante. CSRF real: comando autenticado sem token e inválido **419/419**, snapshots iguais, mesmo comando válido **200**; replay idempotente e revisão antiga **409**. Runtime validation, middleware padrão, sem exceções novas.
- Realtime legado executado sem worker externo: seu próprio worker comprovou interrupção/recuperação, além de mapas/chat/dados, privacidade, reconexão e revogação. Nenhum túnel. Três contexts no mesmo computador não substituem três dispositivos/rede externos.
- **Visual:** oito capturas sintéticas finais inspecionadas, incluindo início/mesa/mapa em **867×465** e **1440×900**, e comparações adicionais em **864×465/879×465**, dimensões reais dos originais medidas nesta rodada. A afirmação antiga de dimensões idênticas foi corrigida. Mantidas composição/paleta/densidade; sem paridade comprovada de editor/ferramentas. Links e limites em [PARIDADE.md](PARIDADE.md).
- Build oficial `vue-tsc && vite build` passou após as correções; permanece somente o aviso conhecido de bundle principal ~598 kB. Build final local restaurou assets do .env atual. `schedule:list` confirmou outbox por minuto e prune por hora; `maps:prune-import-previews` executado isoladamente retornou zero candidatos, e o backend exercitou remoção/compensação de fixtures. Scheduler consta no composer dev/piloto e no roteiro local de quatro terminais.
- Fechamento: Apache/Reverb/worker próprios encerrados por PID/comando conferidos; TCP **8014/8084/8000/8082/8091 fechado**, nenhum cloudflared ou worker PHP restante. Não se alteraram firewall, containers/processos/configurações de outros projetos, .env ou APP_KEY. Nenhuma 4E ou sistema novo foi iniciado.

### Backup e atualização autorizada do desenvolvimento

- Identidade PHP confirmou PostgreSQL `freecast` em loopback5434 e root privado efetivo. Inspecionadas as duas migrations: somente colunas/tabelas aditivas. Novo backup atual protegido fora do Git: **C:\Users\João\FreecastBackups\current-4d-20261019-124510**. Dump listado e restaurado em banco descartável depois removido; 3 usuários/36 mesas/8 migrations anteriores conferidos. **135 arquivos privados** comparados por tamanho/SHA-256; digest do dump conferido antes de migrar. Manifestos privados não são exibidos. Não é recuperação do estado anterior ao incidente 4A.
- Aplicadas individualmente e em ordem, somente se pendentes: **2026_10_19_000000_add_map_tools** e **2026_10_19_000001_add_dd2vtt_imports**. Nenhum seed, fresh, rollback ou migration adicional em freecast. Guardas iniciais de leitura de caminho/BOM do manifesto pararam antes da primeira migration; a leitura foi corrigida, e destino/backup foram revalidados. Comparação interna das linhas existentes de contas/mesas/associações permaneceu idêntica. Consulta final somente leitura confirmou ambas aplicadas.

### Incidente de execução avulsa nesta revisão

Uma tentativa de regressão fora do executor falhou ao dot-source pela ExecutionPolicy, mas prosseguiu com npx usando a configuração antiga de servidor padrão em 8000. Foi interrompida. Não houve seed/migration nessa tentativa. Auditoria posterior restaurou o backup em base descartável e comparou **27 tabelas, nas colunas originais**: somente migrations **8→10** (autorizado) e sessões **21→23** diferiram. Todas as sessões eram anônimas (`user_id` nulo), antes e depois; nenhum login autenticado de desenvolvimento. Contas/senhas, mesas, associações e demais registros ficaram iguais. Os 135 arquivos privados foram novamente conferidos e permaneceram iguais. As duas sessões anônimas não foram removidas automaticamente. Portanto não se declara desenvolvimento absolutamente intocado.

Prevenção adicional: removido webServer automático do Playwright; exige FREECAST_TEST_RUNTIME=1, DB_DATABASE=freecast_test e URL explícita antes de carregar testes. Todas as chamadas posteriores usaram processo PowerShell com ExecutionPolicy Bypass e falha propagada, sem fallback para .env de desenvolvimento. Relato preservado para não repetir a lacuna operacional.

### Revisão final e conclusão

Reality Checker realizou revisão somente leitura do pedido, código, testes, registros Playwright e capturas finais. Considerou atendidos os critérios técnicos 4D no escopo, sem novo bloqueio concreto; não reexecutou suítes nem acessou o backup privado. **Parte 4D concluída para uso local. Piloto público ainda não liberado até as ações e confirmação manual abaixo.** Não foram iniciados novos sistemas.

### Condições restantes

- Usuário deve trocar as três senhas e confirmar a revisão da mesa, conforme [OPERACAO-4A.md](OPERACAO-4A.md). Não houve confirmação nem restauração automática; valores anteriores desconhecidos continuam irrecuperáveis sem backup anterior.
- Piloto público completo e três dispositivos físicos continuam pendentes; o procedimento existente não foi exposto nesta rodada.
- Paredes/portais/luzes importados continuam apenas armazenados para mestre, sem iluminação/LOS/colisão/portas funcionais. Névoa não protege pixels do fundo já baixado. Voz, Lua, marketplace e dados 3D fora do escopo.

## Histórico das rodadas anteriores

Os resultados, limites e pendências abaixo descrevem a respectiva rodada, não substituem o estado atual acima. Migrations então pendentes e decoder ausente foram tratados na 4D.

## Parte 4C — importação dd2vtt (19/10/2026)

- Implementada somente 4C, usando o perfil Backend Architect e um único responsável editando. Continuidade, operação 4A, contratos de mapas/biblioteca/névoa/sync e `docs-firecast/fase2/02-importador-uvtt.md` consultados antes da implementação. Sem REA/Context7: a documentação original e fontes primárias do formato resolveram as dúvidas. Nenhuma 4D iniciada.
- Fluxo proprietário/mestre em **Mapas e biblioteca → Importar dd2vtt**: arquivo local, validação servidor, prévia com imagem/dimensões/grade/contagens/avisos, cancelamento ou confirmação explícita, novo mapa e abertura. Não substitui mapa nem define mapa ativo. Fichas/tokens/combate existentes são preservados. Guia e fixture própria: [IMPORTACAO-DD2VTT.md](IMPORTACAO-DD2VTT.md), [minimo.dd2vtt](../tests/Fixtures/dd2vtt/minimo.dd2vtt).
- Subconjunto legado `format` 0.2/0.3 com PNG/WebP embutido, polilinhas/portais/luzes limitados e transformação única `(ponto − origem) × pixels_por_célula`. Regras do original, fontes primárias e decisões próprias estão separadas no guia/DECISOES. Não há promessa de compatibilidade completa ou paridade com Firecast.
- Prévia privada vinculada ao autor/mesa/imagem verificada, expiração 30 minutos e permissão atual revalidada na confirmação sob lock. `RoomSyncService` reutiliza transação, recibos e outbox; ID da prévia é chave idempotente. Reenvio não duplica mapa/asset/evento; nova seleção permite nova importação. Geometria normalizada fica somente para mestre, oculta no modelo e filtrada em HTTP/props/snapshots/eventos. Duplicação preserva os dados.
- Fundo fica no disco privado, autorizado aos membros. Novo mapa tem névoa manual **habilitada e totalmente coberta**, sem revelação por paredes. Paredes/portais/luzes são dados inspecionáveis do mestre e **não têm renderização funcional**, iluminação dinâmica, LOS, colisão ou porta interativa. Limites da névoa 4B continuam válidos, inclusive acesso aos pixels do fundo.
- Staging privado é copiado para path novo da operação. Compensação remove somente arquivos alocados pela chamada e sem asset commitado; falha posterior ao commit preserva fundo e permite replay. Limpeza agendada `maps:prune-import-previews` recupera staging expirado ou residual confirmado, sem apagar biblioteca/recibos. Sem GD disponível, servidor valida Base64/MIME/dimensões/container, sem alegar decode integral; interface exige carregamento bem-sucedido da imagem.
- Limites: JSON 29 MiB/profundidade 32, imagem 20 MiB, 200–8000 px por eixo e até 16 milhões de pixels, célula 8–256, até 1.000 paredes/1.000 portais/1.000 luzes e 20.000 pontos. Detalhes e avisos no guia e [contrato 4C](CONTRATO-PARTE-4C.yaml). Apache isolado fixa upload29M/POST32M; php.ini global não foi alterado.
- **Backend inicial:** `php artisan test` — **56 testes / 537 assertions**, PostgreSQL `freecast_test`. **Focal final:** `php artisan test --filter Dd2vttImportTest` — **6 testes / 134 assertions**. Inclui coordenadas conhecidas independentes, opcionais, profundidade/versão/tipos/números não finitos, Base64/tamanho/CRC/truncamento/imagem/dimensões/pontos, cancelamento, autorização/outra mesa/autor, expiração, reatribuição de papel, replay/reimportação, privacidade, duplicação, falhas de disco/banco e preservação de arquivo em falha simulada posterior à execução durável. Prune de prévias expiradas/staging confirmado também passou; a simulação de pós-commit é um teste controlado, não uma falha real provocada no banco de desenvolvimento.
- **Playwright:** **5 cenários distintos aprovados**: 4C (**47,8s na rodada final**); characters/maps (**2 testes, 1,8 min**); régua/desenhos/névoa e caso cross-map (**2 testes, 2,0 min**). Mestre e dois jogadores em contexts independentes. 4C verifica UI/cancelar/confirmar, HTTP **419 sem token / 419 inválido sem mapa novo / 200 válido**, idempotência, nova importação, reload, fundo autorizado **200 e 200 × 200 decodificado no navegador**, pixel colorido no canvas sob a máscara inalterada e geometria ausente dos jogadores/eventos. Regressões cobriram fichas/PV/vínculo/combate, reconexão/reatribuição e filtragem por névoa entre mapas. Não se repetiu o realtime legado completo, pois o núcleo de eventos não mudou e esses cenários exercitam as projeções/sincronização relevantes.
- Capturas próprias Playwright Test em **867 × 465**, inspecionadas: [prévia](../capturas/parte4c-previa.png) e [mestre com fundo carregado](../capturas/parte4c-mestre.png). Primeira captura do mapa era precoce; acrescentada espera verificável de imagem/pixel e repetido **somente 4C** para substituí-la. Capturas históricas versionadas foram preservadas. A prévia mostra imagem/dimensões/contagens; avisos e confirmação ficam abaixo do recorte.
- Build oficial `vue-tsc && vite build` aprovado; aviso existente de bundle principal >500 kB permanece. A primeira tentativa em sandbox não permitiu ao esbuild ler ancestrais, e Apache não resolveu o caminho curto; execuções autorizadas fora desse limite passaram. A primeira tentativa browser foi disparada antes do Apache disponível e falhou por conexão; rodadas finais passaram, sem enfraquecer assertions/CSRF. **3 cenários mock PowerShell** de falhas/preparação também aprovados.
- Preparação/migrations/seed de fixtures e uploads ficaram exclusivamente em PostgreSQL **freecast_test** e `storage/app/testing/browser-4a-private`, com staging dentro desse storage e guardas no mesmo processo PHP. PHPUnit foi executado com serviços browser encerrados; nenhum seed/migration em `freecast`. Processos próprios Apache/Reverb/worker encerrados; netstat confirmou **8014/8084 sem listeners**, e assets locais normais foram restaurados por build oficial. Sem túnel público ou mudança de firewall.
- **Pendentes em desenvolvimento**, confirmadas por conexão `pgsql`, `SELECT current_database() = freecast` e consulta somente leitura à tabela migrations: **`2026_10_19_000000_add_map_tools` (4B)** e **`2026_10_19_000001_add_dd2vtt_imports` (4C)**. Para usar 4B/4C nesse ambiente, aplique as migrations pendentes quando decidir atualizá-lo; não execute seed para uso real.
- `.env`, APP_KEY, contas/senhas/sessões, privacidade/participantes da mesa do incidente, arquivos privados de desenvolvimento e configurações de outros projetos não foram alterados. Não houve nova recuperação/backup/restauração. A recuperação das contas/mesa continua **pendente de confirmação manual**, conforme [OPERACAO-4A.md](OPERACAO-4A.md). Esta entrega encerra 4C e para antes da 4D.

## Parte 4B — régua, desenhos e névoa manual (18–19/10/2026)

- Perfil **Frontend Developer** carregado de `.codex/agents/frontend-developer.toml`, com um único editor por vez. Backend Architect consultado sequencialmente para autorização, persistência e sincronização. O agente de implementação atingiu seu limite de uso no fechamento; a sessão principal assumiu somente as verificações finais, encerramento e documentação, sem iniciar outro agente. Leitura de docs-firecast/03 e 06: regras completas do original não estavam comprovadas; a implementação usa decisões próprias, descritas em [DECISOES.md](DECISOES.md). Sem nova engenharia reversa e sem necessidade de Context7.
- Régua local euclidiana em células/unidade, encaixe opcional, escala/unidade configuráveis pelo mestre, Escape/troca de ferramenta para cancelar. Reutiliza `mapCoordinates.ts`; zoom/pan e escala não movem tokens. Composable e componentes próprios evitam concentrar ferramentas no editor.
- Linha, retângulo, elipse e livre persistentes/sincronizados; seleção no canvas ou lista; remoção pelo autor ou mestre. Paleta/espessuras limitadas, 256 pontos, 500 desenhos/mapa e 32 KiB/comando. Servidor valida geometria, normaliza números e não aceita SVG/HTML/scripts.
- Névoa compartilhada por células fixas de 64 unidades, ativar/desativar, revelar/ocultar retângulos, revelar/ocultar tudo com confirmação. Mestre vê cobertura violeta translúcida; jogador recebe máscara opaca. Regra dos tokens pelo centro; desenhos exigem caixa inteira revelada. Ficha de qualquer token coberto em qualquer mapa fica ausente inclusive do atribuído; combate/retrato/edição e projeções de outros mapas respeitam a mesma regra. Cobrir novamente remove estado atual, sem promessa de apagar conhecimento anterior, pixels do fundo baixado ou templates públicos da biblioteca.
- Contratos reutilizados: lock/transação da mesa, revisão, idempotência e outbox. Eventos de objeto/ferramenta são invalidações sem IDs/geometria; histórico/outbox antigos de objetos são normalizados. Previews sob névoa só ao mestre, com autorização serializada. Mudanças privadas acordam projeção pública por invalidação vazia. Editor e conversa atualizam fichas/combate quando **outro mapa** muda ou é removido. Corrigida recuperação que convertia cursor de audiência ausente em `NaN`; Editor também recupera na conexão do Echo.
- Isolamento preservado: guardas existentes no mesmo PHP, `freecast_test`, storage de teste e `APP_ENV=validation` com middleware CSRF normal. Nenhum seed/migration em `freecast`, nenhuma alteração de `.env`/APP_KEY, contas/senhas/sessões/privacidade/participantes de desenvolvimento, storage privado antigo, firewall ou processos de outros projetos. Não houve túnel nem repetição da recuperação operacional. A revisão manual das contas/mesa do incidente continua pendente do responsável, conforme [OPERACAO-4A.md](OPERACAO-4A.md).
- Migration aditiva **`2026_10_19_000000_add_map_tools` aplicada somente em `freecast_test`; pendente em desenvolvimento**. Cria desenhos e campos de escala/máscara, sem modificar tabelas anteriores de personagens/combate. Duplicar conserva ferramentas; redimensionar zera a máscara para não reinterpretar índices.
- Backend inicial completo: **50 testes / 410 assertions aprovadas**. Mocks PowerShell: **3 cenários aprovados**, sem escrita no desenvolvimento. Build oficial `vue-tsc && vite build` aprovado, com aviso já conhecido de bundle principal ~598 kB. Vite/Apache precisaram execução autorizada fora do sandbox por resolução do caminho, mantendo apenas loopback.
- Playwright 4B: **1 cenário aprovado (1,5 min)**, mestre e dois jogadores. Mouse real mediu 3 × 4 células = 5, repetiu com zoom e pan efetivo, escala de 2 resultou 10 metros e token ficou inalterado. Criou quatro tipos pela UI, persistiu/recarregou/sincronizou/removou desenho próprio, negou exclusão alheia 403. Testou névoa por região/tudo, confirmação cancelada, reload/offline/reconexão, ausência de entidades/fichas/combate/retratos em payload/listas, purga ao cobrir novamente, replay e conflito 409. Comando autenticado de névoa sem token e com token inválido: **419/419 e mapa idêntico**; o mesmo payload com token válido: **200**.
- Regressões: **characters.spec.ts + maps.spec.ts — 2 aprovadas (2,0 min)**, incluindo PV/vínculo/combate/reatribuição, privacidade, CSRF 4A, movimento autorizado e câmera local. Focal entre mapas: **1 aprovado (51,2 s)**; enquanto jogadores mantêm A aberto, cobrir representação vinculada em B remove nome/PV da ficha em A, mantém o nome base do token A, fecha editor e filtra combate; desativar ou remover B restaura a projeção.
- Tentativas corrigidas: helper Inertia inicialmente omitira versão e recebeu 409; régua concluída era cancelada ao sair do canvas e agora só gesto em curso é cancelado; recuperação/reload expôs o cursor `NaN` corrigido acima. Nas regressões, a lista nova reutilizava classe de tokens e foi separada; zoom foi validado pela fórmula exata da roda, substituindo o limiar absoluto dependente da altura antiga. Focal de remoção de mapa usou DELETE cru e seguiu redirect como DELETE (405); corrigiu-se o helper para o contrato Inertia/303. Nenhum middleware/permissão/conflito foi relaxado para aprovar.
- Evidências próprias em 867 × 465: [mestre e cobertura](../capturas/parte4b-mestre.png), [jogador sem entidades cobertas](../capturas/parte4b-jogador-coberto.png), conferidas visualmente. Capturas históricas preservadas; testes 4B/regressões usam diretórios próprios ignorados, com cópias finais em `capturas/`.
- Fechamento em 19/10: realtime legado aprovado, confirmado pelo resultado final `passed` e captura no diretório isolado `test-results/parte4a`, sem processo de teste/worker restante. Total de **5 cenários browser aprovados** (4B, entre mapas, personagens, mapas e realtime). Depois de encerrar os serviços, a revalidação backend afetada (`MapToolsTest|RoomRealtimeTest`) passou **10 testes / 165 assertions**, incluindo duplicação/redimensionamento, projeções e invalidação pública vazia sem divulgar eventos privados. Build local oficial restaurado e aprovado; permanece somente o aviso de bundle >500 kB. Apache/Reverb próprios encerrados e portas **8014/8084 confirmadas fechadas**. Consulta somente leitura em `freecast` confirmou a migration 4B pendente; nenhuma migration/seed foi executada nessa base nesta rodada. Parte 4B concluída; 4C não iniciada.

### Teste visual e retomada

Para repetir em isolamento, use `Run-Part4ATests.ps1` com `Prepare`, `Build`, `Serve`, `Reverb` e `Worker` em terminais descartáveis. `Browser4B` executa as ferramentas e o cenário entre mapas; `Regression4B` executa personagens/mapas. Antes de `Realtime`, encerre o worker externo: esse teste administra seu próprio worker. Feche servidores/browser antes de PHPUnit. Todas as ações preservam as guardas operacionais.

Para testar manualmente no desenvolvimento, a migration acima ainda precisa ser aplicada **por decisão do responsável**, antes de abrir mapas com o código novo. Não foi aplicada nesta rodada. O comando aditivo específico é `php artisan migrate --path=database/migrations/2026_10_19_000000_add_map_tools.php`; não execute seed demonstrativo para preparar dados pessoais. Mantenha exposição pública desligada e as ações de recuperação pendentes.

1. Abra/crie mapa e selecione **Régua**; arraste 3 células para o lado e 4 para baixo: 5 células. Em **Escala e névoa manual**, salve a unidade/escala, repita após zoom/Espaço+arraste e use Escape.
2. Selecione **Linha**, **Retângulo**, **Elipse** ou **Livre**, escolha cor/traço e arraste. Recarregue; selecione no canvas ou lista **Desenhos** e remova. Jogador só remove os próprios atualmente visíveis.
3. Como mestre, ative névoa, use **Revelar região**/**Ocultar região** e confira um jogador. **Revelar tudo**/**Ocultar tudo** pedem confirmação. Recarregue/reconecte; token coberto não aparece na lista nem no payload. Uma representação coberta em outro mapa também retira a ficha/PV do mapa aberto.

Parte 4C/dd2vtt, iluminação, visão dinâmica e entrega de imagens em blocos permanecem fora desta rodada. Não houve validação em três dispositivos físicos nem certificação de configuração futura de produção.

## Correção operacional e validação 4A — 18/10/2026

Detalhes, limites de recuperação e procedimento manual: [OPERACAO-4A.md](OPERACAO-4A.md).

- Backup verificável do **estado atual após incidente**, fora do Git: `C:\Users\João\FreecastBackups\current-4a-20261018-211809`; dump listado e restaurado em banco descartável depois removido, 135 arquivos privados conferidos por tamanho/SHA-256, ACL de arquivos/diretórios restrita ao usuário/SYSTEM. Manifestos privados não exibem hashes neste relatório. Nenhum backup anterior encontrado **somente no diretório conhecido**; não foi feita busca indiscriminada por outros backups. Não recupera valores anteriores ao incidente.
- Consulta de desenvolvimento confirmou as três contas e mesa ID 1 pública/sem senha, owner e dois players. Após o backup foram invalidadas somente **91 sessões dessas contas → zero**, em transação administrativa; remember_tokens já eram zero. Senhas, propriedades da mesa e associações não foram corrigidas automaticamente. Recuperação continua **pendente de confirmação do responsável**.
- Prevenção: códigos nativos explícitos e falhas de PowerShell filhos propagadas; ambiente/banco/storage verificados antes da primeira escrita e no mesmo PHP de migration/seed; guarda no boot antecede RefreshDatabase e sessões HTTP. `TestFixtureSeeder` separado recusa banco incorreto; seed demonstrativo reexecutado preserva contas/mesa/associações existentes. Não foi executado seed em `freecast` nesta rodada.
- PHPUnit: **47 testes / 306 assertions aprovadas**, PostgreSQL `freecast_test`, incluindo mocks de recusa sem escrita no desenvolvimento e comparação integral das tabelas afetadas ao reexecutar demo seed no teste. Mocks PowerShell: **3 cenários aprovados**, verificando falha de ambiente, preflight nativo e preparação nativa com ExitCode não zero no filho e nenhuma chamada posterior.
- Build oficial isolado aprovado (`vue-tsc && vite build`), com aviso conhecido de bundle >500 kB. Primeira execução sandbox negou leitura esbuild; código de falha propagou ao chamador e execução autorizada fora sandbox passou. Apache também exigiu execução fora sandbox por acesso ao caminho curto, mantendo listener somente loopback.
- Browser: **3 regressões rooms/maps aprovadas**; **4A aprovada (1 teste, 1,1 min)** com mestre/dois jogadores, UI, vínculo, PV, combate, privacidade HTTP/frames, replay/409, reload, reconexão e reatribuição. Runtime `APP_ENV=validation`, guard PHP e middleware CSRF padrão, sem exceções novas: POST autenticado sem token e com token inválido deu **419/419**, snapshot completo ficou idêntico após cada recusa; **o mesmo payload** com sessão/token válidos deu **200** e atualizou PV. Isso comprova CSRF ativo nessa configuração isolada; não certifica configuração futura de produção.
- Tentativa browser inicial passou a prova CSRF, mas as duas mutações extras antes de abrir o editor do jogador causaram conflito de revisão no draft. A prova foi movida para o fim, mantendo exigências 419/419/200 e todos os asserts originais; a rodada final 4A passou. Nenhuma proteção de conflito foi removida.
- Realtime legado relevante: **1 teste aprovado (1,3 min)** com três contexts, mapa/chat/rolagem, privado/oculto, reconexão, parada/reinício do worker e revogação de sessão de canal/download/histórico. Sem túnel; HTTP/WS loopback 8014/8084. Primeira tentativa falhou ao ler body HTTP depois de fechar deliberadamente página no listener do próprio teste; corrigido para aguardar todas as leituras antes da checagem negativa de privacidade/fechamento. Nenhuma leitura falha é ignorada e os asserts originais permanecem. O worker externo foi encerrado antes do legado para não mascarar o teste de reinício do seu worker próprio.
- Encerramento: processos próprios finalizados, tentativa TCP confirmou **8014/8084 fechadas**, nenhum processo cloudflared ativo. Build oficial local normal reexecutado e aprovado para restaurar assets com o `.env` atual. O `.env` continua ignorado e não houve ação que o escrevesse; não havia checksum anterior desta rodada para alegar comparação criptográfica histórica. Capturas anteriores preservadas; [captura operacional 4A](../capturas/parte4a-validacao-operacional.png) salva separadamente. Dump protegido comparado ao original restaurado, com hashes iguais sem impressão, e temporários próprios no container removidos.

Não houve túnel público, mudanças de firewall ou implementação 4B. Ações manuais: trocar as três senhas em `/profile` e decidir privacidade/senha/participantes da mesa, conforme roteiro seguro. Não marcar contas/mesa como recuperadas antes dessa confirmação.

**Retomada:** a correção e a validação técnica 4A estão concluídas; há base técnica para começar 4B em trabalho separado. A recuperação operacional das contas/mesa ainda depende das ações e da confirmação do responsável; não liberar piloto público antes dessa revisão. Esta rodada para antes de implementar 4B.

## Parte 4A — personagens, recursos e combate (18/10/2026)

- CRUD de personagens com retrato da biblioteca privada, anotações, atributos textuais, recursos configuráveis e PV. Limites: `0 <= atual <= máximo <= 1.000.000`. Sem fórmulas, scripts ou fichas originais.
- Proprietário/mestre cria/remove/atribui/publica e escolhe retrato. Jogador atribuído edita nome, notas, atributos, recursos e PV. Outros membros só recebem resumo nome/PV/retrato permitido dos públicos; fichas privadas são omitidas de HTTP/snapshots. Retratos têm endpoint privado com autorização atual; exclusão de imagem referenciada é bloqueada.
- Tokens vinculados usam nome e barra de PV derivados da ficha autorizada, no canvas e na lista. Revisões da ficha e do token protegem vínculo/desvínculo. Duplicação conserva vínculo sem copiar nome privado para o nome base. Remover ficha desvincula tokens e remove atores do combate.
- Tracker do mestre: iniciar/encerrar, adicionar/remover personagem com token vinculado opcional, editar iniciativa, ordenar, destacar ator, avançar turno/rodada. Empate usa ordem de inclusão. Componente modular CharacterPanel integrado à conversa e ao mapa.
- RoomSyncService reutilizado: lock da mesa, transação, recibos idempotentes, revisões e outbox. Eventos `characters.changed` são invalidações sem conteúdo/IDs de ficha; snapshot usa autorização atual. Recibos só contêm IDs/revisões. Reconexão recupera eventos e busca estado atual; reatribuição fecha editor sem autorização.
- Migration aditiva `2026_10_18_000000_create_characters_and_combat` aplicada. `.env`, APP_KEY e arquivos privados existentes não foram editados. Não houve migrate:fresh em desenvolvimento nem exposição pública. Scripts do piloto foram preservados.
- Backend final: `php artisan test` — **43 testes, 289 assertions**, PostgreSQL **freecast_test**; inclui HTTP/Inertia de tokens, privacidade/downloads, outra mesa, PV/recursos inválidos, reatribuição, replay, conflito, empate/rodada/remoção e lista vazia.
- `npm run build` oficial (`vue-tsc && vite build`) passou, sem erro de @types/node ou dependências novas. Permanece aviso Vite de bundle principal >500 kB. Assets locais restaurados ao final com `.env` atual.
- Playwright rooms/maps: **3 testes aprovados**. `characters.spec.ts`: **1 teste aprovado, 58,6s**, mestre + dois jogadores em contexts independentes. Testou formulário completo, atribuição/retrato/vínculo, PV via Reverb, projeção de mapa de dois clientes, conteúdo privado ausente de HTTP/frames, edição negada, combate, reenvio idempotente/409, reload, offline/reconexão e perda de acesso a editor aberto por reatribuição.
- Tentativa inicial com PHP embutido apresentou resets de assets e foi interrompida. Rodada final usou Apache próprio em **127.0.0.1:8014**, Reverb **127.0.0.1:8084** e worker próprios. Primeira rodada Apache falhou por seletor incorreto de teste `.asset-card`; corrigido para `.asset-library-card`. Somente 4A foi reexecutada após as três regressões passarem.
- Antes de uploads, PHPUnit usou `storage/app/testing/phpunit-private`, com guarda em Tests/TestCase. Servidor/Playwright verificaram conexão real **freecast_test** e `storage/app/testing/browser-4a-private` por assert-test-environment.php. Nenhum upload desta rodada foi ao storage de desenvolvimento; nenhum arquivo antigo foi apagado em massa. Captura anterior realtime-map-three-contexts.png foi restaurada do HEAD após limpeza automática de outputDir; executor agora usa `test-results/parte4a`.
- Playwright MCP foi usado para navegar, inspecionar e capturar [parte4a-personagens-combate.png](../capturas/parte4a-personagens-combate.png), conferida em **867 × 465**. Mostra recursos sintéticos do fixture, com posição/tamanho do token ajustados somente nele para legibilidade. REA e Context7 não foram utilizados: documentação existente bastou e não houve dúvida de API que exigisse consulta.
- Processos de teste próprios encerrados; conexão TCP confirmou **8014/8084 fechadas**. Backend final executado depois de encerrar browser/processos, pois compartilha freecast_test com o browser.

### Incidente operacional desta rodada

Uma tentativa inicial de dot-source foi bloqueada pela ExecutionPolicy, mas o shell prosseguiu com `php artisan migrate --force` e `php artisan db:seed --force` no desenvolvimento **freecast**. A migration foi aditiva. O seed **redefiniu as senhas** de `mestre@freecast.test`, `jogador@freecast.test` e `convidada@freecast.test` para `Mesa2026!`, e os nomes para Nara Vale, Theo Arantes e Lia Monte. Também atualizou a mesa sintética A Cripta das Marés (sistema/descrição, pública, senha de mesa nula), associações dos três usuários, favoritos/visita previstos pelo seed e mensagens sintéticas ausentes. Os valores/hashes anteriores não foram guardados nesta rodada e não podem ser restaurados sem backup. Não se afirma que os dados de desenvolvimento ficaram intactos. **Troque as senhas dessas contas antes do piloto; não execute o seed para uso real.**

O executor corrigido usa `powershell.exe -NoProfile -ExecutionPolicy Bypass -File`, `$ErrorActionPreference = 'Stop'` e assert PHP obrigatório de banco/storage antes das ações. Preparações posteriores e todos os uploads/browser usaram ambiente isolado. Arquivos de desenvolvimento foram preservados.

### Abrir e testar manualmente

No modo local normal, aplique `php artisan migrate --force` somente se a migration estiver pendente (já aplicada neste workspace). Inicie aplicação, Reverb e worker pelo fluxo existente. Abra mesa como proprietário/mestre e role Combate até **Personagens → Novo personagem**. Informe máximo antes do PV atual, escolha jogador/retrato e marque publicação somente para compartilhar nome/PV. O jogador atribuído abre a ficha pelo nome. Retratos são enviados pela biblioteca existente; remova a referência antes de excluir imagem usada.

Para vincular: abra mapa, adicione/selecione um token em **Itens no mapa**, role inspector até Personagens e use **Vincular token**. O botão permite desvincular. Atribuição de movimento do token permanece independente da atribuição da ficha. Para combate: selecione personagens/iniciativa, adicione, inicie e avance turnos; a conversa mantém o mesmo tracker sem sair do chat.

Para repetir testes isolados (feche outros testes usando freecast_test), na raiz:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/Run-Part4ATests.ps1 -Action Prepare
powershell.exe -NoProfile -ExecutionPolicy Bypass -File scripts/Run-Part4ATests.ps1 -Action Build
```

Abra três terminais com o mesmo comando, usando `-Action Serve`, `-Action Reverb`, `-Action Worker`. Serve gera config Apache exclusiva em storage/app/testing/apache-4a, requer XAMPP em C:/xampp e caminho curto ASCII. Em outro terminal, execute `-Action Browser` (4A + salas/mapas) ou `-Action Browser4A`. Cada ação verifica banco/storage. Encerre esses terminais por Ctrl+C, confira 8014/8084 fechadas e rode `npm.cmd run build` em terminal normal para restaurar assets locais. Prepare semeia apenas freecast_test; não use essa base para dados reais. Execute `php artisan test` separadamente com browser/servidores encerrados.

Limites: runtime browser usou APP_ENV=testing, que pode dispensar CSRF no Laravel; esta rodada valida autorização/funcionalidade/realtime, **não certifica CSRF em produção**. Realtime legado completo/public pilot não foi repetido; não houve teste com três dispositivos físicos. Régua/desenho/névoa/dd2vtt (4B) não foram iniciados. Retomada: backup/troca das senhas demonstrativas e piloto manual autorizado, depois planejar 4B.

## Parte 1/4 — base jogável

- [x] Scaffold Laravel 12 com Vue 3, Inertia, TypeScript e autenticação por sessão.
- [x] Perfil básico de jogador e autorização de leitura por associação à mesa.
- [x] Criar, descobrir, entrar e sair de mesas; papéis owner/master/player.
- [x] Favoritas e histórico recentes persistidos por usuário.
- [x] Início em cartões, navegação compacta e aba de mesa.
- [x] Mesa densa em três colunas com biblioteca, macros, combate, conversa e participantes.
- [x] Painéis de mesa e preferências de exibição persistidos por usuário/mesa.
- [x] Reverb/Echo, fila no banco e canais privados autorizados.
- [x] Seeder opcional com três contas e uma mesa sintética.
- [x] Playwright Test configurado e fluxos de login, criação/entrada e acesso negado especificados.
- [x] Testes Laravel: `php artisan test` — 29 testes, 81 assertions aprovadas.
- [x] Build: `npm run build` — `vue-tsc` e Vite concluídos.
- [x] Playwright: login, criação/entrada em mesa, negação de acesso indevido e entrega de mensagem em tempo real por Reverb/Echo entre duas sessões — 2 testes aprovados.
- [x] Capturas do início e mesa verificadas em 867 × 465 e comparadas visualmente com as referências.
- [x] `composer dev` iniciado e verificado no Windows; processo Pail foi removido do atalho por depender de `pcntl`, e Vite está fixado em IPv4/porta 5173.
- [x] PostgreSQL validado para as Partes 1 e 2; detalhes e resultados reais registrados em “Validação PostgreSQL” abaixo.

Na Parte 1, o histórico de conversa e os controles laterais foram o recorte inicial; editor de fichas, execução de macros, rolagem estruturada e gerenciamento de combate continuam fora do escopo.

## Ciclo 4 — Condições, concentração e personas

- [x] Backup PostgreSQL criado antes das migrations: `C:\Users\João\FreecastBackups\copilot-cycle4-20261130-223751\freecast.dump`.
- [x] Migrations aditivas `2026_11_30_000200_add_character_conditions_and_concentration` e `2026_11_30_000300_add_active_personas_and_chat_types` aplicadas em `freecast`.
- [x] PHP completo passou com 119 testes e 1309 asserções no PostgreSQL `freecast_test`.
- [x] Testes focados passaram para condições, concentração, replay, personagens ativos e NPC/persona no chat.
- [x] `npm.cmd run build` passou com type checking. Permanece aviso não bloqueante de chunk acima de 500 kB.
- [ ] Playwright isolado em 8014/8084 executou `characters.spec.ts` e `cycle3.spec.ts`; 2 testes falharam porque a UI não reapresentou personagens. Essa falha não é aprovada e fica como próxima investigação crítica.
## Ciclo 4B — recuperação parcial

- [x] `CharacterPanel` passou a descartar respostas antigas por geração e atualizar a revisão/PV da ficha aberta sem substituir campos não salvos.
- [x] Editor de mapa recarrega camadas periodicamente como fallback de eventos perdidos.
- [x] Sala reconcilia eventos periodicamente sem incluir dados privados.
- [x] `characters.spec.ts` passou em três contexts isolados em 1,5 minuto.
- [ ] `cycle2.spec.ts` falha no arraste `Rascunhos` → `História`; o trace não confirmou o PATCH da pasta.
- [ ] `cycle3.spec.ts` falha no descanso por revisão/conflito da ficha.
- [x] PHPUnit completo passou com 119 testes e 1309 asserções.
- [x] Build passou com type checking.
- [ ] Não foram concluídos efeitos de magia, turnos coletivos, grupos privados, biblioteca unificada, mapas avançados e roteiro completo de 50 etapas nesta sessão.

## Parte 2/4 — biblioteca de imagens e editor de mapas

- [x] Biblioteca da mesa com pastas, upload de imagens privadas, validação e downloads autorizados.
- [x] CRUD de mapas: criar, renomear, duplicar, excluir e abrir; grade vazia ou fundo, dimensões e aparência da grade persistidos.
- [x] Editor Konva com zoom ancorado no cursor, pan por Espaço, enquadramento, seleção, arraste, redimensionamento, rotação e edição de tokens.
- [x] Camadas de fundo, objetos, tokens e mestre com visibilidade, bloqueio e ordem visual persistidos.
- [x] Atribuição de token a jogador; jogadores só movimentam tokens visíveis, desbloqueados e atribuídos a eles.
- [x] Preferências de câmera e encaixe salvas localmente por usuário/mapa; estado compartilhado persistido no banco.
- [x] Testes Laravel: `php artisan test` — 33 testes, 151 assertions aprovadas; inclui dados ocultos e negação de downloads privados.
- [x] Build: `npm run build` — `vue-tsc` e Vite concluídos.
- [x] Playwright Test: `npm run test:e2e` — 3 testes aprovados. O fluxo de mapa cria a mesa e o mapa, envia fundo e três tokens sintéticos, testa zoom/pan/arraste com encaixe, permissões do jogador e persistência após recarga.
- [x] Captura Playwright MCP do canvas em 867 × 465 salva em `capturas/editor-mapa.png`; verifica a implementação nova, não paridade com o editor original.
- [x] PostgreSQL validado nesta etapa; testes backend e navegador agora usam bases PostgreSQL distintas, sem tocar no arquivo SQLite.

Esta etapa termina antes da Parte 3. A edição é persistente, mas ainda não sincroniza alterações simultâneas entre navegadores; visão dinâmica, áudio, plugins Lua e importador UVTT permanecem fora do escopo.

## Validação PostgreSQL — Partes 1 e 2

- [x] `where.exe php` e `php --ini` confirmaram o PHP CLI ativo em `C:\xampp\php\php.exe` e o arquivo `C:\xampp\php\php.ini`. Após backup em `C:\xampp\php\php.ini.freecast-postgres-20261016204746.bak`, foram habilitadas somente as entradas `pdo_pgsql` e `pgsql`; `php -m` confirmou ambas carregadas.
- [x] Reconfirmada a porta 5434 livre. `docker compose up -d postgres` iniciou somente `freecast-postgres-1` (`postgres:17-alpine`), saudável em `127.0.0.1:5434`; containers de outros projetos não foram alterados.
- [x] O `.env` existente foi ajustado apenas para a conexão PostgreSQL do Freecast; a `APP_KEY` e demais configurações foram preservadas. `.env` permanece ignorado pelo Git e o segredo do banco não foi registrado nos documentos.
- [x] `php artisan config:clear`, `php artisan migrate --database=pgsql --force` e `php artisan db:seed --database=pgsql --force` concluíram na base de desenvolvimento vazia `freecast`. Todas as seis migrations estão aplicadas; o seed idempotente mantém as três contas sintéticas.
- [x] A base SQLite `database/database.sqlite` foi preservada (290816 bytes; sem transferência de dados). Nenhum dado SQLite foi migrado automaticamente.
- [x] Criada a base exclusiva `freecast_test`. `phpunit.xml` aponta explicitamente para `pgsql`/`freecast_test`, e `PostgresTestDatabaseTest` falha se a suíte tentar usar outra conexão/base.
- [x] `php artisan test` — 34 testes, 153 assertions aprovadas no PostgreSQL isolado.
- [x] `npm run test:e2e` — 3 testes aprovados contra a aplicação conectada ao PostgreSQL: login, criação/entrada em mesa, negação de acesso, upload privado, mapa, três tokens, atribuição, movimentação e persistência após reload. As contagens posteriores no PostgreSQL de desenvolvimento confirmaram os dados sintéticos criados pelo navegador.
- [x] `composer dev` iniciou web, fila, Vite e Reverb; `/login` respondeu HTTP 200, Reverb escutou em 8080 e o teste de navegador confirmou a entrega de mensagem da mesa em tempo real. O canvas não sincroniza edições simultâneas; isso permanece na Parte 3.
- [x] O arquivo de log existente foi preservado; suas mensagens SQLite terminam antes da troca para PostgreSQL e do início dos serviços corrigidos. Não há erros novos registrados após a inicialização PostgreSQL.

**Pendência:** a troca de `.env` para PostgreSQL não transfere dados da base SQLite. Se houver conteúdo local que precise ser mantido, planejar uma transferência explícita antes de descartá-lo. A base PostgreSQL está pronta para iniciar a Parte 3.

## Parte 3/4 — sincronização, conversa, dados e macros

- [x] Presença por mesa e seleção de mapa ativo pelo mestre; membros e dados enviados conforme a audiência autorizada.
- [x] Movimento otimista de tokens com previews transitórios e posição final persistida, revisão para conflitos e recibos idempotentes.
- [x] Eventos duráveis em outbox PostgreSQL, entrega por worker após commit, tentativas e comando agendado para reenfileirar eventos pendentes.
- [x] Recuperação de eventos do histórico após entrada/reconexão do Echo; o cliente reconcilia por audiência e deduplica por `eventId`.
- [x] Histórico paginado, mensagens públicas/narração/privadas e anexos autorizados da biblioteca. Mensagens privadas são encaminhadas aos canais individuais de autor/destinatário, não ao canal público da sala.
- [x] Formatação limitada a negrito, itálico, sublinhado e quebras de linha; HTML fornecido pelo usuário é escapado antes da renderização.
- [x] `/r` com d4, d6, d8, d10, d12, d20, d100, modificadores aditivos/subtrativos e constantes; resultado e componentes são sorteados uma vez, persistidos e idempotentes.
- [x] Macros pessoais por mesa, pessoais globais e compartilhadas da mesa; resolução por nome respeita precedência, enquanto o botão executa o item selecionado. Edição de macro compartilhada restrita a proprietário/mestre; jogadores podem executar macro compartilhada.
- [x] Revogação remove a associação, encerra conexões Reverb do usuário e nega novamente canais, histórico e downloads privados.
- [x] Migration aditiva `2026_10_17_000000_create_room_sync_tables` aplicada no PostgreSQL de desenvolvimento; `php artisan migrate:status --database=pgsql` confirma as sete migrations como `Ran`. Não foi usado `migrate:fresh`.
- [x] Testes backend: `php artisan test` — 40 testes, 199 assertions aprovadas na base PostgreSQL exclusiva `freecast_test`.
- [x] Build: `npm run build` — `vue-tsc` e Vite concluídos.
- [x] Revalidação Playwright concluída via Quick Tunnel com Apache, Caddy e Reverb próprio em 8082: `rooms.spec.ts` + `maps.spec.ts` passaram (3 testes) e `realtime.spec.ts` passou (1 teste), em três contexts independentes.
- [x] O login final não recebeu HTTP 419; HTTPS/WSS, cookie `Secure` host-only, XSRF, ausência de conteúdo misto e conexão ao hostname público foram verificados. A causa do 419 histórico continua sem confirmação por A/B do cookie legado.
- [x] Teste de texto rico confirmou tags permitidas e que conteúdo HTML arbitrário aparece como texto, sem criar elemento executável.
- [x] Captura Playwright MCP [mapa-tempo-real-parte3.png](../capturas/mapa-tempo-real-parte3.png) conferida em 867 × 465 com dados sintéticos próprios. Não comprova paridade visual do editor original.
- [x] Captura Playwright MCP [chat-formatacao-parte3.png](../capturas/chat-formatacao-parte3.png) inspecionada em viewport 867 × 466; formatação permitida aparece e HTML é texto escapado.

### Piloto em três computadores pela LAN — roteiro não executado

O roteiro abaixo continua disponível para uma futura validação de LAN. As tentativas iniciais contra o Reverb em 8081 e o posterior HTTP 419 foram superadas na validação automatizada pública via Quick Tunnel, descrita na seção seguinte; nenhuma delas foi um teste com três computadores físicos. Para testar na mesma rede:

1. No computador servidor, obtenha o IPv4 privado da interface usada pelos três computadores e use-o como `<IP-LAN>`. Mantenha PostgreSQL publicado somente em `127.0.0.1:5434`.
2. Configure o Apache com o `DocumentRoot` deste projeto em `public` e listener `0.0.0.0:8000`. Não use `php artisan serve` para este piloto.
3. Confirme primeiro que TCP 8082 está livre no servidor. No `.env`, mantenha `BROADCAST_CONNECTION=reverb`, `QUEUE_CONNECTION=database`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8082`, `REVERB_SCHEME=http`, `REVERB_SERVER_HOST=0.0.0.0` e `REVERB_SERVER_PORT=8082`. Defina `APP_URL=http://<IP-LAN>:8000`, `VITE_REVERB_HOST=<IP-LAN>`, `VITE_REVERB_PORT=8082` e `VITE_REVERB_SCHEME=http`. Preserve a `APP_KEY`, não exponha credenciais e use `APP_DEBUG=false` na rede. Não tente liberar 8081 enquanto o container preexistente o ocupar.
4. Rode `npm run build` depois de alterar as variáveis `VITE_*`; confirme que `public/hot` não está apontando clientes para o servidor Vite de desenvolvimento.
5. Inicie os processos no computador servidor: `docker compose up -d postgres`, Apache, `php artisan reverb:start --host=0.0.0.0 --port=8082`, `php artisan queue:work --tries=5 --timeout=20 --sleep=1` e `php artisan schedule:work`.
6. Libere TCP 8000 (HTTP) e TCP 8082 (WebSocket) somente no perfil de rede privada do Windows Firewall. Não exponha a porta 5434 aos computadores clientes.
7. No mestre e nos dois jogadores, abra `http://<IP-LAN>:8000` — nunca `localhost`. O navegador conectará ao Reverb por `ws://<IP-LAN>:8082` (o Echo acrescenta o caminho/protocolo Reverb); em HTTPS, configure TLS e use WSS.
8. Entre com três contas sintéticas, entre na mesma mesa, abra o mapa ativo, atribua um token a um jogador, troque mensagens/rolagens e desconecte/reconecte um cliente. Confirme no servidor HTTP e WebSocket a entrega e recuperação, sem compartilhar URLs locais ou credenciais.

**Pendências:** a causa do HTTP 419 histórico segue sem A/B controlado do cookie legado; a validação física em três computadores externos ainda não foi realizada. Visão dinâmica, áudio e plugins continuam fora desta etapa; naquela rodada, a Parte 4 ainda não havia começado; ver estado atual acima.

## Preparacao do piloto publico temporario

- [x] `scripts/Start-Pilot.ps1`, `scripts/Stop-Pilot.ps1`, `scripts/Caddyfile.Pilot` e `PILOTO-INTERNET.md` adicionados sem alterar `.env` ou a configuracao global do XAMPP. Cloudflared 2026.10.1 (assinatura Authenticode Cloudflare valida) e Caddy 2.11.7 (checksum oficial validado) estao em `%LOCALAPPDATA%\Freecast\pilot\tools`.
- [x] Caddy validado com `PILOT_HOST` sintetico. Apache 2.4.58/PHP 8.2.12 iniciou com configuracao isolada e document root `public`; caminhos curtos 8.3 corrigiram a incompatibilidade do perfil Windows acentuado.
- [x] Quick Tunnel capturou hostname temporario sem reiniciar o tunel; Caddy ficou em `127.0.0.1:8091`, Laravel/Apache em `127.0.0.1:8000`, Reverb em `127.0.0.1:8082`. O navegador alcançou HTTPS e WSS sob o mesmo host; PostgreSQL permaneceu em `127.0.0.1:5434`.
- [x] `APP_DEBUG=false`, cookie exclusivo seguro, APP_KEY preservada e credenciais Reverb server-only passaram o preflight no `freecast_test`. O `.env` permaneceu inalterado; contas E2E usaram senhas aleatorias apenas no processo.
- [x] Conexoes do piloto para PostgreSQL, sessoes, cache e fila agora sao fixadas em `pgsql`; host/porta/usuario/senha sao herdados do `.env` somente pelos processos do Freecast. O preflight valida loopback `127.0.0.1:5434`, credenciais e conexoes persistentes antes de iniciar o tunnel.
- [x] Diagnostico corrigido: logs de uma rodada anterior mostraram sessoes tentando SQLite com o nome `freecast_test`; outra rodada registrou autenticacao PostgreSQL sem senha no Apache. A configuracao explicita dos processos e o preflight mais estrito eliminaram esses erros na rodada final.
- [x] `php artisan test` — 40 testes/199 assertions aprovadas. `phpunit.xml` aponta para `freecast_test`/PostgreSQL; o teste `PostgresTestDatabaseTest` passou. Consulta posterior confirmou sete migrations em cada base; `freecast` permaneceu com tres usuarios e 36 mesas. Nenhuma migration foi rodada em `freecast`.
- [x] Playwright atraves de um Quick Tunnel publico: `rooms.spec.ts` + `maps.spec.ts` — 3 passaram (1,4 min); `realtime.spec.ts` — 1 passou (1,2 min). Os tres contexts independentes validaram HTTPS/WSS no mesmo host, cookie `Secure`/host-only/`SameSite=Lax`, XSRF correspondente, ausencia de HTTP misto e nenhum 419.
- [x] O teste de mapas validou upload do fundo e tres tokens sinteticos, permissao, arraste/zoom/pan, posicoes persistidas apos reload e screenshot do canvas em viewport 867 × 465. O teste realtime verificou movimento recebido pelos tres participantes, chats simultaneos sem duplicacao, resultado unico de dado, mensagem privada e token oculto ausentes do terceiro context/trafego, reconexao, recuperacao apos reinicio do worker e revogacao de canal/midia.
- [x] `npm run build`, validacao Caddy, PHP lint e parse dos scripts PowerShell passaram. O build emite apenas o aviso ja existente de bundle JS maior que 500 kB. Uma chamada isolada de `tsc` para os testes nao foi validada por falta de `@types/node`; nenhuma dependencia foi adicionada.
- Nota de preservacao: os testes browser enviaram imagens sinteticas ao storage privado; depois, PHPUnit reinicializou os metadados de `freecast_test`. Os arquivos do storage compartilhado foram mantidos para evitar remover conteudo preexistente; alguns arquivos de teste podem permanecer sem metadados.
- [ ] Teste com tres computadores/rede externos continua pendente. Nenhuma porta foi aberta no roteador/firewall. Para o modo real, altere as senhas das contas demonstrativas; o preflight recusa as senhas conhecidas. Naquela rodada, a Parte 4 ainda não havia começado; ver estado atual acima.
