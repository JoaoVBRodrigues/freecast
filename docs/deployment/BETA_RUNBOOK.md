# Operação do beta privado

## Ambientes

| Ambiente | Aplicação | PostgreSQL | Arquivos privados |
|---|---|---|---|
| Desenvolvimento | README, HTTP 8000, Reverb 8082 | Compose de desenvolvimento, 5434, freecast | storage/app/private |
| Testes | Run-Part4ATests.ps1, HTTP 8014, Reverb 8084 | 5434, freecast_test | storage/app/testing/browser-4a-private |
| Beta Windows | Checkout próprio, HTTP 8000, Reverb 8082, proxy local 8091 | Compose freecast-beta, 5436, freecast_beta | storage/app/beta-private do checkout beta |

Use o [README de desenvolvimento](../../README.md) e o [executor de teste](../../scripts/Run-Part4ATests.ps1) para os dois primeiros ambientes. O preflight de beta usa o PostgreSQL e o diretório distintos. A porta HTTP do beta coincide com a de desenvolvimento. Encerre a aplicação local de desenvolvimento antes de iniciar o beta.

## Preparar o checkout beta

1. Prepare um checkout dedicado da revisão que passou nos testes. Crie um novo .env a partir do modelo nesse checkout. Use PowerShell, PHP 8.2 com GD PNG/WebP e PDO PostgreSQL, XAMPP para HTTP no Windows, Composer, Node.js 22 com npm e Docker Compose. Instale com composer install e npm ci.
2. Configure a base nova com as chaves abaixo. Crie o diretório storage/app/beta-private e dê acesso de leitura e gravação apenas à conta de serviço e ao operador. Use senha própria para o PostgreSQL, credenciais próprias para Reverb e gere a APP_KEY uma vez no checkout novo. Guarde a chave com o backup e preserve-a nas atualizações. O email de cada conta corresponde a um participante autorizado.

~~~dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5436
POSTGRES_HOST_PORT=5436
DB_DATABASE=freecast_beta
DB_USERNAME=freecast_beta
SESSION_DRIVER=database
SESSION_CONNECTION=pgsql
SESSION_COOKIE=freecast_pilot_session
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=freecast-beta
REVERB_HOST=127.0.0.1
REVERB_PORT=8082
REVERB_SCHEME=http
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8082
REVERB_ALLOWED_ORIGINS=127.0.0.1
FREECAST_PRIVATE_ROOT=C:/caminho-do-checkout-beta/storage/app/beta-private
~~~

Preencha DB_PASSWORD, REVERB_APP_KEY e REVERB_APP_SECRET no arquivo privado. Para uso local em HTTP, mantenha SESSION_SECURE_COOKIE=false. O launcher configura cookie seguro, origem e URL HTTPS/WSS nos processos do piloto. Mantenha DB_URL vazio e o arquivo .env fora do Git.

3. Na raiz do checkout beta, use um terminal sem variáveis de outro ambiente e inicie o serviço isolado. Em base nova, aplique as migrations. Em base existente, faça e verifique o backup antes de migrar. A instalação dispensa seed.

~~~powershell
. .\scripts\Use-FreecastPhp.ps1
docker compose --project-name freecast-beta --env-file .env up -d --wait postgres
if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL do beta não iniciou.' }
docker compose --project-name freecast-beta --env-file .env port postgres 5432
# Confira 127.0.0.1:5436.
php artisan migrate:status
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'As migrations do beta falharam.' }
.\scripts\Start-Pilot.ps1 -PreflightOnly
~~~

O preflight verifica configuração de produção, chave, schema, conexão efetiva, origens Reverb, isolamento do diretório privado, cookies e contas de demonstração. Essa opção lê o PostgreSQL configurado. A validação usa um nome HTTPS reservado e termina antes de baixar ferramentas ou iniciar um listener de aplicação. Para um teste local de interface, use no checkout beta os quatro terminais do README e confirme os valores do .env desse checkout. O build usa npm.cmd run build -- --configLoader runner. Finalize os terminais com Ctrl+C.

## Piloto na internet

O início externo requer autorização específica para disponibilizar a revisão e o banco beta a uma lista de endereços individuais durante a sessão combinada. Corra primeiro o [checklist do piloto](BETA_CHECKLIST.md). Após receber essa autorização, no checkout beta, substitua os endereços de exemplo pelos autorizados.

~~~powershell
.\scripts\Start-Pilot.ps1 -AllowPublicTunnel -AllowedEmail 'mestre@example.test','jogador1@example.test','jogador2@example.test'
~~~

O script repete o preflight, confere o bind do PostgreSQL do projeto beta, exige suporte do cloudflared à autenticação por email, mantém os serviços locais em loopback e valida GET /up por meio do Caddy local. O hostname impresso fica sujeito ao teste com navegador externo e PIN de email. Envie a URL apenas aos endereços autorizados. O mestre cria uma mesa privada e gera um link de convite por jogador. [Quick Tunnel e autenticação por email](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

O launcher verifica a assinatura do Cloudflared e o checksum oficial do arquivo do Caddy ao provisionar. Também guarda a impressão digital do executável extraído e confere a cópia instalada antes de executar. Quando um cache antigo não tiver essa impressão digital, mova o executável antigo para fora da pasta de ferramentas do piloto para provisionar uma cópia verificada.

Use .\scripts\Stop-Pilot.ps1 no checkout que iniciou o piloto para parar os processos registrados, invalidar o hostname e recompilar os assets locais. O PostgreSQL continua ativo. Caso deseje parar o banco depois de fazer backup, use docker compose --project-name freecast-beta --env-file .env stop postgres. O volume permanece no Docker.

## Backup e recuperação

Pare as escritas da aplicação, do worker e do scheduler. Use pg_dump -Fc no contêiner PostgreSQL do beta e copie o resultado por docker compose cp para um diretório novo com permissões restritas. Copie storage/app/beta-private, registre hashes SHA-256 e proteja a configuração e a APP_KEY do mesmo snapshot. Valide o dump e a mídia em uma instância descartável, com pg_restore --exit-on-error e o app apontado para banco e storage restaurados. Abra a campanha, verifique mídia e autorização, e compare contagens e hashes. Os procedimentos do Ciclo 5 cobrem um ensaio separado com dados sintéticos. [Procedimento detalhado e ensaio](DEPLOYMENT_GUIDE.md).

O ensaio sintético opcional abre uma cópia da fixture Parte4A. Execute primeiro `characters.spec.ts` no ambiente isolado e encerre Chromium, Apache, Reverb e worker. Mantenha o build disponível. O comando recusa conexões ativas à origem, restaura em uma base UUID e usa uma cópia do disco privado. O servidor do smoke escuta apenas em `127.0.0.1:8016`.

~~~powershell
.\scripts\Test-Cycle5Restore.ps1 -ServicesStopped -FunctionalSmoke
~~~

Em 3/12/2026, as duas primeiras execuções abriram a mesa e o mapa, encontraram o token vinculado e verificaram o hash SHA-256 do PNG servido. A verificação funcional completa, incluindo recarga e autorização, segue pendente.

| Janela aproximada em São Paulo | Resultado do smoke |
|---|---|
| 09h27–09h28 | Parou na etapa agrupada de autorização e recarga, após abrir o mapa e verificar o PNG. |
| 09h29–09h30 | Parou no login do observador, após abrir o mapa e verificar o PNG. |
| 09h31–09h32 | Parou no login e na navegação do mestre. |

As três tentativas restauraram a base e o disco na cópia descartável antes de iniciar o navegador. O listener e os diretórios temporários foram encerrados e removidos. O log de etapas fica em `storage/app/testing/cycle6-restore-smoke-sanitized.txt`.

## Guia rápido do mestre

1. Entre no Freecast do beta e crie uma mesa privada. Gere um convite de uso único em **Convidar jogadores** para cada pessoa autorizada.
2. Abra **Configurações da mesa** para editar a campanha e revisar papéis. Revogue o acesso no mesmo painel. Use o banimento para impedir uma nova entrada, inclusive por convite.
3. Abra **Mapas e biblioteca** para vincular fichas, organizar pastas e compartilhar handouts. A névoa manual oculta entidades. Guarde detalhes secretos em tokens e camadas restritos, pois os jogadores podem carregar o fundo integral.

## Guia rápido do jogador

1. Abra o endereço do piloto, conclua a autenticação por e-mail e entre com sua conta do Freecast. Aceite seu próprio link de convite.
2. Na mesa, abra o personagem atribuído e escolha a persona ativa ao interpretar. Para rolar no chat, escreva `/r 1d20+2`, escolha a audiência exibida no compositor e envie.
3. Em **Grupos privados**, abra um grupo ao qual você pertence. Em combate, siga a ordem do rastreador. Ao receber dano concentrando-se, confira a quantidade e solicite o próximo teste na ficha.

## Logs, health e rollback

O launcher grava PID e logs em %LOCALAPPDATA%/Freecast/pilot. Guarde o stdout e stderr por serviço, o resultado do preflight e a revisão publicada. Para investigar falha, confira o status do PostgreSQL no Compose, Laravel e worker, o pedido GET /up e a conexão WSS no navegador. Trate /up como prova de resposta HTTP. Teste uma mutação de chat em dois dispositivos para confirmar a fila e a entrega Reverb.

Se a inicialização falhar, o launcher tenta encerrar os processos registrados na tentativa. Em sessão ativa com problema de isolamento ou indisponibilidade, pare o piloto e preserve os logs em local restrito. Faça rollback do código e dos assets para última revisão verificada. Se houver divergência de schema, teste primeiro a revisão anterior sobre uma cópia ou restaure o snapshot em uma instância separada. Preserve o volume e os arquivos da sessão até concluir a recuperação.
