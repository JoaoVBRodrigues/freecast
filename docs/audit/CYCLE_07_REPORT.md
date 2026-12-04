# Freecast · Ciclo 7 · Relatório de release

## A. Resumo

Retomada em 3/12/2026 a partir de `d8b4790`. O ciclo concentra mudanças na recuperação, portabilidade e verificação do beta privado. O ciclo anterior registrou 141 testes PHP, 11 regressões Chromium e cobertura distribuída de 46 etapas. O PostgreSQL local precisou ser iniciado antes da repetição da suíte.

**Classificação de 4/12/2026: `RC_LOCAL`.** A revisão independente conferiu a restauração, os dois fluxos Chromium de portabilidade, a aceitação integrada e as onze regressões. O piloto permanece fechado enquanto a validação HTTPS/WSS e a autorização externa estiverem pendentes.

| Checkpoint | Resultado |
|---|---|
| A · Baseline e regressão | Aprovado no ambiente de teste isolado |
| B · Recuperação | Aprovado com autorização, hash da mídia e sessão após reinício |
| C · Portabilidade | Aprovado no navegador em duas instâncias e com reatribuição por convite |
| D · Aceitação | 46 de 46 etapas aplicáveis, onze regressões e revisão independente |
| E · Preparação do piloto | Preflight, backup sintético e HTTP/WS aprovados; HTTPS/WSS pendente |
| F · Piloto externo | Pendente de autorização e sessão em dispositivos independentes |

## B. Restauração

O executor de restauração recupera o banco e a mídia em ambiente descartável. O smoke revisto registra os resultados de cada contexto. A aprovação depende de autenticação, biblioteca, ficha, mapa, vínculo, PV, imagem com hash, autorização e persistência após reinício no mesmo ensaio.

O ensaio de 3/12 conferiu 39 tabelas, 195 linhas, 30 sequências e 158 arquivos e comprovou a integridade da origem. A sessão do mestre abriu a biblioteca, a ficha, o mapa e o token e conferiu o hash da imagem servida. A recarga respondeu HTTP 200, mas a renderização excedeu o prazo no Chromium.

Em 4/12, com Apache multithread na instância descartável, o ensaio passou em 32 de 32 verificações. Conferiu três logins, PV 9/20, o token vinculado, o SHA-256 do PNG servido, a recusa anônima com HTTP 401 e a recusa de administração do observador com HTTP 403. A sessão ficou ativa após recarga e reinício. A restauração conferiu 39 tabelas, 43 linhas, 30 sequências e 158 arquivos. A origem permaneceu intacta e a cópia descartável foi removida. A reconexão deste ensaio cobriu HTTP e sessão. Evidências em `storage/app/testing/cycle7-restore-smoke-bde7e4e5691648f9938f41cc42e822b8.jsonl` e `storage/app/testing/cycle7-restored-map-bde7e4e5691648f9938f41cc42e822b8.png`.

A repetição após os patches também passou nas 32 verificações. A cópia reproduziu 39 tabelas, 43 linhas, 30 sequências e 173 arquivos privados. A origem ficou intacta e as cópias foram descartadas. Evidências em `storage/app/testing/cycle7-restore-smoke-2a3cb5b024bb4ef3a45396e0016f880b.jsonl` e `storage/app/testing/cycle7-restored-map-2a3cb5b024bb4ef3a45396e0016f880b.png`.

## C. Exportação e importação

O proprietário baixa um ZIP em **Configurações da mesa → Exportar campanha**. Em **Nova mesa → Importar campanha Freecast**, o importador escolhe o ZIP, verifica a prévia, nomeia a cópia e confirma. O relatório apresenta contagens e fichas para reatribuir.

O formato `freecast/campaign` v1 contém manifesto, dados da mesa, imagens e hashes SHA-256. O limite é 28 MiB para o ZIP, 48 MiB expandidos, 250 imagens, 20 MiB por imagem e 128 milhões de pixels somados. A confirmação exige o mesmo arquivo e uma prévia autenticada com validade de 30 minutos. A cópia ganha IDs novos e começa privada. O mesmo envio confirmado pode ser repetido com segurança durante a validade da prévia.

O pacote inclui a árvore da biblioteca, os documentos, as fichas, os NPCs, os mapas, os tokens, os desenhos, as macros compartilhadas, os recursos, as condições, as concentrações e o estado do combate. Documentos permanecem sujeitos às regras de privacidade. Concessões de handouts, grupos privados, conversas, eventos anteriores, convites, contas e vínculos de usuário ficam na instância de origem. O mestre envia novos convites e reassocia jogadores às fichas. Testes de concentração vinculados a eventos anteriores ficam fora do pacote.

A cópia portátil preserva o conteúdo da campanha. O backup integral continua sendo o procedimento para recuperar contas, credenciais da instância, históricos e permissões do servidor.

Em 4/12, o Chromium passou no download pelo proprietário e na importação por outra conta em duas sessões independentes de `freecast_test`. Confirmou o ZIP, a prévia, o relatório, a abertura de uma mesa distinta, a recusa ao proprietário original, uma ação de chat, recarga e recursos restaurados. A verificação de vínculos e privacidade envolve também os testes PHP. As capturas e o ZIP sintético ficam em `test-results/parte4d-cycle7-portability`.

Em outro ensaio, o ZIP do Chromium foi importado via HTTP no Caddy da instância `freecast_beta`. Prévia, confirmação, repetição do mesmo ID e autorização passaram. Em seguida, o Chromium abriu a segunda instância e importou o ZIP representativo gerado no run3, com SHA-256 iniciado por `89327218`, uma pasta, um documento privado, uma macro, duas fichas, um mapa e um token vinculado. A nova conta executou a macro, enviou uma mensagem e a encontrou após recarga. A atribuição da origem ficou vazia e o acesso anônimo foi recusado. Evidências em `storage/app/testing/beta-rc-infra/caddy-http-final-browser-archive-20261204-202326.log` e nas capturas do mesmo ensaio.

O fluxo de origem ampliado também passou em 1,4 minuto no candidato. O mestre compartilhou um handout na origem e baixou o ZIP. Na cópia, um convite novo admitiu o titular original como jogador sem a concessão anterior do handout. A nova proprietária atribuiu a ficha a esse jogador, que passou a poder interpretá-la. Evidências em `test-results/parte4d-cycle7-portability-run4`.

## D. Testes

A repetição do baseline passou com 149 testes PHP e 1.928 asserções, incluindo 8 testes do codec ZIP. A primeira tentativa encontrou o PostgreSQL desligado. O build de produção concluiu com o aviso histórico do Vite para o chunk acima de 500 kB.

A primeira compilação usada no Chromium carregou o endereço do Reverb de desenvolvimento. A compilação para o ambiente isolado corrige esse endereço. A repetição concorrente registrou timeout de navegação em autenticação e configurações da mesa. O executor passou a carregar o ambiente isolado também nas ações de build e nas novas suítes.

A suíte ampliada em 3/12 registrou 151 aprovações e uma falha do decodificador DD2VTT durante uma execução que levou mais de 21 minutos. A repetição direcionada de 4/12 passou com 17 testes e 270 asserções, incluindo os 11 testes do ZIP e os 6 do DD2VTT. O benchmark repetiu as contagens SQL de 4 para histórico, 6 para biblioteca e 11 para cena. [Desempenho](../testing/PERFORMANCE_REPORT.md).

A suíte completa de 4/12 passou com 152 testes e 2.035 asserções. O build isolado saiu com código zero e o Composer validou o lockfile e os requisitos da plataforma, incluindo PHP Zip.

Após instalar os patches do lockfile, a suíte completa voltou a aprovar 152 testes e 2.035 asserções. O build isolado recompilou em 48,70 segundos e passou com o mesmo aviso de tamanho do bundle. Os sete ensaios dos guards PowerShell e PHP passaram.

As onze regressões Chromium do candidato passaram em 11,3 minutos. A ação `RegressionBeta` executa `characters`, `cycle2`, `cycle3`, `cycle4`, as quatro suítes `cycle5` e as três suítes `cycle6`. Os resultados ficam em `test-results/parte4d-cycle7-regression`.

Os três testes de portabilidade ampliados passaram com 120 asserções. Também conferiram recursos, condições privadas, concentração, iniciativa e turno ativo, macro estruturada e referências de biblioteca.

A regressão do Ciclo 4C conferiu o conflito de revisão entre sessões e preservou o rascunho. Após o encerramento dos serviços de teste, o build com a configuração de desenvolvimento também passou.

## E. Cenário integrado

O roteiro executável está em `tests/Browser/beta-acceptance.spec.ts`. O relatório por etapa preserva 43–46 como `DEFERRED`. A aprovação depende de uma execução completa em uma única campanha e três sessões.

A rodada serial avançou até a etapa 37 com 36 aprovações, uma falha e 9 etapas aplicáveis pendentes. O comando de gasto devolveu o recurso em 1. A interface atualizou a ficha e voltou a exibir a opção inicial do seletor. O teste agora confere a opção pelo valor e a projeção persistida. O registro dessa rodada fica em `test-results/parte4d-cycle7-beta-run7`.

A rodada com os patches avançou até a etapa 41 com 40 aprovações, uma falha e 5 etapas aplicáveis pendentes. O cenário configurava o contador para descanso curto e executava um descanso longo. A ficha preservou o valor conforme a regra configurada. A configuração do cenário passou a usar descanso longo e a conferi-lo na recarga. O registro fica em `test-results/parte4d-cycle7-beta-run8`.

O ensaio seguinte aprovou as 41 primeiras etapas, incluindo recuperação de PV, contador e magia. A etapa 42 parou antes do comando de dano, porque o seletor exato não encontrou a caixa de ação de PV. A captura mostrou o controle na ficha e o teste passou a identificá-lo pelo papel de caixa de combinação. O registro fica em `test-results/parte4d-cycle7-beta-run9`.

A execução integrada com o candidato atualizado passou em **46 de 46 etapas aplicáveis**, com zero falhas, bloqueios ou etapas aplicáveis sem execução. As quatro etapas pós-beta permaneceram `DEFERRED`. O Chromium usou três contextos na mesma campanha, do cadastro à recusa final de comando. A execução durou 4,8 minutos. O registro por etapa, os estados observados e as capturas ficam em `test-results/parte4d-cycle7-beta-run10`.

## F. Matriz

`LIB-12` cobre a portabilidade de campanha. O pacote transporta fichas dentro da campanha. `SHEET-11` continua exigindo exportação e importação individual e impressão.

A matriz registra 79 IDs, com 5 `VERIFIED`, 52 `PARTIAL`, 6 `IMPLEMENTED_UNTESTED` e 16 `NOT_IMPLEMENTED`. `LIB-12` foi verificado no Chromium, incluindo a abertura do pacote em outra instância isolada.

## G. Infraestrutura

O banco `freecast` tem quatro migrações pendentes. A checagem foi somente leitura. A execução do Ciclo 7 usa `freecast_test` e storage próprio. O beta externo depende de autorização explícita e participantes independentes.

O snapshot beta descartável usa PostgreSQL `freecast_beta` em `127.0.0.1:5436`, outra chave de aplicação e storage próprio. O preflight foi aprovado no snapshot base e após incorporar o código candidato. As verificações negativas recusaram banco incorreto, senha ausente, schema incompleto, debug ativo, storage incorreto e conta de demonstração.

O Cloudflared disponível tem assinatura válida e suporta PIN por e-mail. A porta padrão 8082 estava ocupada e a obtenção do ZIP/checksum oficial do Caddy expirou neste host. O proxy de diagnóstico em loopback chegou a servir o cadastro em HTTPS, com navegação interrompida antes de comprovar WSS. [Documentação de Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

Na repetição, o Caddy 2.11.9 foi obtido da origem oficial. Os hashes SHA-256 e SHA-512 do pacote conferiram. O Caddy validou a configuração e escutou somente em loopback. A conexão do cliente recebeu outro certificado, emitido pelo Avast Web/Mail Shield, e falhou na validação da cadeia. A prova HTTPS/WSS permanece bloqueada no host. O primeiro processo gerou um arquivo de configuração automática do Caddy no perfil do Windows. Os ensaios seguintes desabilitaram a persistência dessa configuração. [Release oficial do Caddy](https://github.com/caddyserver/caddy/releases/tag/v2.11.9).

Em HTTP/WS no Caddy, o snapshot beta aprovou login, CSRF, convite, presença autenticada, entrega por fila e WebSocket, histórico e reconexão. O proxy devolveu HTTP 404 para `/apps` e `/apps/*`. A cópia com os patches finais passou de novo no preflight e nas oito verificações de transporte e portabilidade pelo cliente HTTP. Os serviços e o contêiner beta foram encerrados ao final. Evidências em `storage/app/testing/beta-rc-infra/candidate-final-preflight.log` e `storage/app/testing/beta-rc-infra/caddy-http-with-archive-final-20261204-151608.log`.

## H. Segurança

O export usa a política de proprietário. A importação valida entradas, formato, hashes, vínculos e imagens antes da gravação. Os arquivos são gravados com novos caminhos no storage privado. Em falha, a transação desfaz a cópia e o serviço tenta remover somente as imagens escritas por aquela importação.

Os lockfiles foram atualizados para Laravel 12.75.0, seis patches Symfony e `follow-redirects` 1.16.3. Na raiz do projeto, a auditoria oficial do Composer e a auditoria npm de dependências de execução passaram com zero avisos. A auditoria npm completa registrou três avisos moderados na cadeia de ferramentas Vue e zero altos ou críticos. A atualização major do verificador de tipos ficou fora dessa correção.

## I. Agentes

O trabalho paralelo cobre restauração operacional, cenário integrado, formato e interface de portabilidade e revisão independente de release.

A revisão defensiva estática apontou limites cumulativos de imagem, metadados DD2VTT sem a estrutura esperada e um título incompatível com PostgreSQL. Foram adicionadas validações antes da gravação e a dependência PHP Zip foi declarada no Composer.

## J. Como eu inicio o Freecast?

Para desenvolvimento, siga os terminais e portas do [README](../../README.md). Para repetir os fluxos sintéticos, use o [executor isolado](../../scripts/Run-Part4ATests.ps1). O [runbook](../deployment/BETA_RUNBOOK.md) descreve configuração, preflight, backup e encerramento do ambiente beta.

## K. Posso jogar com meus amigos?

A validação local usa contas sintéticas. A sessão externa requer uma operação separada com acompanhamento, convites individuais e acesso restrito.

## L. O que depende de mim?

Para o piloto externo, o proprietário precisa autorizar a exposição temporária, indicar os endereços participantes e combinar a sessão com dois jogadores em dispositivos independentes.
