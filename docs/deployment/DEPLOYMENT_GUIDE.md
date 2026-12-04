# Opções de hospedagem

## Ciclo 7 · Recuperação e portabilidade

A portabilidade precisa das extensões PHP Zip, Fileinfo e GD com suporte aos formatos usados na biblioteca. Configure `upload_max_filesize` de pelo menos 29 MiB e `post_max_size` de pelo menos 32 MiB para receber um pacote de até 28 MiB. Mantenha a pasta privada isolada por instância e inclua banco e mídias no backup integral.

O [runbook do beta](BETA_RUNBOOK.md) descreve o preflight, a execução temporária e a recuperação. A [interface de exportação e importação](../audit/CYCLE_07_REPORT.md#c-exportação-e-importação) serve à portabilidade entre instâncias.

## Ciclo 6 · Preparação e opções

O beta Windows usa um checkout dedicado, PostgreSQL freecast_beta em 127.0.0.1:5436, volume do projeto Compose freecast-beta e storage do checkout separado. Start-Pilot.ps1 executa o preflight antes de iniciar o túnel e só publica mediante seleção explícita e autorização por emails individuais. A CLI verifica chave, configuração, schema, banco efetivo e storage. O proxy encaminha o handshake em /app e bloqueia /apps, a API de publicação do Reverb. O restante do Laravel usa o document root public. PostgreSQL, publicador Reverb, worker e scheduler permanecem internos. [Runbook](BETA_RUNBOOK.md) · [Checklist](BETA_CHECKLIST.md).

| Opção | Custos e capacidade | Uso no Freecast |
|---|---|---|
| PC do mestre, local | O custo incremental depende de energia, internet, CPU, memória e espaço já disponíveis no PC. O processo depende de o PC permanecer ligado. | Desenvolvimento e ensaio no navegador. PostgreSQL e mídia persistentes na máquina. A sessão externa exige um ponto de acesso aprovado. |
| PC do mestre com Quick Tunnel | Túnel temporário sem conta ou domínio e sem garantia de disponibilidade. Limite de 200 requisições simultâneas em trânsito. O hostname muda a cada sessão. | Menor preparação para sessão curta. O script exige PIN por email e usa o PC para PostgreSQL, mídia, Reverb e fila. Teste WSS e faça cópia externa após a sessão. [Cloudflare](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/). |
| Render Free | Web Service gratuito fica ocioso após 15 minutos sem tráfego, inclusive WebSocket. PostgreSQL gratuito tem 1 GB e expira em 30 dias. Disco local efêmero e serviço de worker separado sem instância gratuita. | Prévia com dados descartáveis, com adaptações de mídia e operação da fila. Para campanhas, calcule custos de persistência, banco e worker pagos. [Render Free](https://render.com/docs/free) · [Workers](https://render.com/docs/background-workers). |
| VPS econômica | O CX23 dispõe de 2 vCPU, 4 GB de RAM e 40 GB NVMe. A tabela oficial europeia após o ajuste de junho de 2026 indica € 5,49/mês, sem tributos ou IPv4. Preço, região, disponibilidade, domínio e cópias alteram o total. | Ponto de partida para cotar uma instância estável. Linux com PHP-FPM, PostgreSQL, Reverb, worker e scheduler supervisionados. Proxy HTTPS encaminha /app e deixa banco e publicador internos. Backup de banco e mídia precisa de destino externo e ensaio de recuperação. [Recursos](https://www.hetzner.com/cloud/cost-optimized/) · [Tabela de ajuste](https://docs.hetzner.com/general/infrastructure-and-availability/price-adjustment/). |

Para o primeiro ensaio, a opção preparada é o PC do mestre com o launcher protegido. Para fixar hostname e operar campanhas recorrentes, compare uma VPS com um túnel autenticado de hostname estável. A escolha exige autorização de publicação e, se aplicável, de contratação. A composição versionada suporta PostgreSQL em loopback. A configuração Linux de PHP-FPM, supervisor e proxy depende do host escolhido.

O preflight CLI foi exercitado localmente com PostgreSQL efêmero em loopback. Uma base vazia foi recusada e a mesma base passou após aplicar as migrations. A configuração Caddy passou no validador e o cloudflared local anunciou suporte à opção de emails. HTTPS/WSS reais, PIN, dispositivos externos, abertura da campanha restaurada pela interface e operação de produção ainda precisam de validação.

## Ciclo 5 · Preparação do beta privado

Esta revisão acrescenta as migrations `2026_12_02_000100_create_room_library_references`, `2026_12_02_000200_create_private_chat_groups` e `2026_12_02_000300_add_definition_to_room_macros`. A validação usa `freecast_test`. Para preparar uma instância de beta, use banco, chave, storage e credenciais próprios. Confirme o dump e a cópia de mídia por restauração, aplique as migrations na instância de beta sem seed e compile os assets com o endereço WSS dessa instância. Configure o worker da fila, os limites de upload, o scheduler, os URLs HTTPS e origens permitidas do Reverb.

O script `scripts/Test-Cycle5Restore.ps1 -ServicesStopped` ensaia a cópia de PostgreSQL e mídia sintética após encerrar Apache, Reverb, worker e navegador isolados. Usa o contêiner local de PostgreSQL, restaura em uma base nova e confere conteúdo e sequências. Compara por SHA-256 os arquivos dos dois discos temporários. A saída contém contagens e resultados de integridade. Use o procedimento de backup do ambiente escolhido para uma campanha real. [Guia operacional](../../docs-implementacao/ENTREGA-4D.md#backup-restauração-e-atualização-sem-seed).

Em 2/12/2026, o ensaio comparou 38 tabelas, 1.481 linhas, 30 sequências e 150 arquivos privados. As impressões digitais do banco e os SHA-256 dos arquivos coincidiram. A base `freecast_test` e o disco de origem foram conferidos após a cópia. O destino, o dump e os dois diretórios temporários foram removidos. A verificação de abertura da mesa restaurada pela interface fica para uma instância de teste própria.

O piloto começa por convites individuais de curta duração. Verifique login, WebSocket, recuperação após desconexão e revogação de acesso em dispositivos independentes e HTTPS/WSS. Registre disponibilidade, configuração de rollback e recuperação antes de convidar uma campanha real. [Roteiro do piloto](../../docs-implementacao/PILOTO-INTERNET.md).

| Cenário | Configuração | Limite operacional |
|---|---|---|
| Desenvolvimento local | PHP/Node no Windows, PostgreSQL 17 em Docker, Reverb, fila e scheduler. Use os comandos do [README](../../README.md). | Loopback, ambiente persistente local. Validação em `freecast_test` segue o roteiro da [entrega 4D](../../docs-implementacao/ENTREGA-4D.md#repetir-os-testes). |
| Jogo privado e temporário | PC do mestre com piloto já documentado e túnel HTTPS. Primeiro resolver a revisão de contas e privacidade registrada em [Operação 4A](../../docs-implementacao/OPERACAO-4A.md). | Cloudflare Quick Tunnel tem limite de 200 requisições em voo e é destinado a teste. Exige o PC conectado. O piloto e o WebSocket remoto precisam ser validados com dispositivos próprios. [Quick Tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/do-more-with-tunnels/trycloudflare/). |
| Instância estável | VPS Linux com proxy HTTPS/WebSocket, PHP-FPM, PostgreSQL, Reverb, worker e scheduler sob supervisor. Volumes persistentes para mídia e banco, cópias externas com restauração testada. | Custos dependem de memória, disco, região e tráfego. A página oficial da Hetzner informa que as franquias de tráfego variam por localização. Dimensionar após medição de carga e cotar antes de contratar. [Hetzner Cloud](https://www.hetzner.com/cloud/). |

Para manter esta arquitetura, uma hospedagem de arquivos estáticos precisa de um backend separado. A composição atual fornece o PostgreSQL. A transferência dos arquivos privados para um bucket é evolução separada e depende de revisar ACL, URLs e custo de retenção. O Freecast mantém os recursos de jogo disponíveis por autorização de campanha.

No Ciclo 2, a atualização de uma instância existente requer a migration aditiva `2026_11_30_000100_add_campaign_library` e a migração de convites do Ciclo 1 se ainda estiver pendente. Confira `php artisan migrate:status` depois de verificar backup e restauração de PostgreSQL e mídia privada. O procedimento de Docker para o banco, Reverb, worker e scheduler permanece no [README](../../README.md). O Apache usado nesta validação ouviu apenas em loopback. Dispositivos externos e infraestrutura de produção seguem pendentes.

O Ciclo 3 usa os campos JSON e as tabelas de eventos e recibos existentes. Para atualizar uma instância na revisão do Ciclo 2, compile os assets para o host Reverb configurado e recarregue os processos de aplicação e fila. Em validação local, use `freecast_test`, storage exclusivo e os comandos do [relatório de testes](../testing/TEST_REPORT.md). A validação externa e a restauração de uma campanha real nesta revisão permanecem pendentes.

O Ciclo 4C depende das migrations aditivas de condições/concentração e personas do Ciclo 4. `migrate:status` mostrou todas aplicadas no desenvolvimento durante esta rodada. O teste foi executado em loopback. Essa validação deixa pendentes HTTPS/Reverb externo, restauração de banco e mídia e monitoramento de uma campanha real. [Relatório do Ciclo 4C](../audit/CYCLE_04C_REPORT.md).
