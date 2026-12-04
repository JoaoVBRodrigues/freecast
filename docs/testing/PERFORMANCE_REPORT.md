# Desempenho do backend

## Ciclo 7 · Release

Em 4/12/2026, o benchmark final em `freecast_test` passou com 38 asserções, um aquecimento e três amostras por leitura. Usou PHP 8.2.12 e PostgreSQL 17.11 com os serviços de navegador e a compilação encerrados.

| Leitura | SQL | Bytes | p50 | p95 |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 | 18.560 | 22,33 ms | 27,70 ms |
| 50 mensagens no meio do histórico | 4 | 18.557 | 19,87 ms | 20,84 ms |
| Biblioteca com 1.000 imagens | 6 | 161.350 | 131,47 ms | 175,60 ms |
| Cena com 100 tokens e 1.000 imagens | 11 | 192.828 | 143,40 ms | 493,83 ms |

As consultas repetiram o Ciclo 6. O p95 observado baixou nas duas leituras de chat e subiu na biblioteca e na cena. A primeira medição do Ciclo 7, feita durante a compilação, registrou p95 de 180,52, 88,31, 557,30 e 632,09 ms, respectivamente. A variação e a amostra curta limitam a interpretação. O bundle principal de teste ficou em 599,11 kB minificados e 194,99 kB com gzip. O aviso do Vite para chunks acima de 500 kB permanece. [Relatório do Ciclo 7](../audit/CYCLE_07_REPORT.md).

No ensaio ocioso de 12 segundos do Chromium, as três sessões fizeram 1, 1 e 2 chamadas de eventos e duas chamadas de fichas por sessão. A medição usa a regressão do Ciclo 4C com o candidato atualizado.

## Ciclo 6 · Leituras e concorrência

O benchmark em `freecast_test` passou com 38 asserções, um aquecimento e três amostras por caminho. Usou PHP 8.2.12 e PostgreSQL 17.11, com os serviços e o build encerrados.

| Leitura | SQL | Bytes | p50 | p95 |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 | 18.657 | 37,35 ms | 38,48 ms |
| 50 mensagens no meio do histórico | 4 | 18.632 | 37,41 ms | 44,49 ms |
| Biblioteca com 1.000 imagens | 6 | 162.434 | 136,97 ms | 138,83 ms |
| Cena com 100 tokens e 1.000 imagens | 11 | 194.380 | 282,83 ms | 434,22 ms |

As contagens SQL repetiram as do Ciclo 5. O p95 ficou acima da repetição mais rápida do Ciclo 5 nos quatro caminhos. As amostras têm apenas três medições por caminho. O bundle principal terminou em 598,95 kB minificados e 194,95 kB com gzip. O chunk da mesa terminou em 42,83 kB minificados. Carga prolongada e latência externa seguem sem medição.

O Chromium reaprovou a disputa de dois comandos de cura sobre a mesma revisão. Uma sessão recebeu `200` e a outra `409`. A ficha avançou uma única revisão e a alteração chegou ao observador. Em 12 segundos ociosos, as três sessões fizeram entre uma e duas chamadas de eventos e entre duas e três chamadas de personagens por sessão. [Evidências](../audit/CYCLE_06_REPORT.md).

## Ciclo 5 · Leituras sintéticas

Em `freecast_test`, PHP 8.2.12 e PostgreSQL 17.11, o benchmark passou com 38 asserções. Usou um aquecimento e três amostras por caminho. A biblioteca atual tem suporte a vínculos. Esta massa mede 1.000 imagens e nenhum vínculo.

| Leitura | SQL | Bytes | p50 | p95 |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 | 18.609 | 37,26 ms | 42,50 ms |
| 50 mensagens no meio do histórico | 4 | 18.607 | 27,92 ms | 36,49 ms |
| Biblioteca com 1.000 imagens | 6 | 161.345 | 279,48 ms | 428,49 ms |
| Cena com 100 tokens e 1.000 imagens | 11 | 192.821 | 986,47 ms | 1.847,70 ms |

As contagens SQL repetiram as do Ciclo 4C. Uma segunda série no fim da rodada, com serviços de navegador e build encerrados, passou com 38 asserções e mostrou menor latência na biblioteca e na cena que a primeira série. A variação entre as duas amostras limita conclusões de desempenho. O benchmark mede o kernel local. Carga prolongada e latência externa seguem sem medição.

| Leitura na repetição | SQL | Bytes | p50 | p95 |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 | 18.607 | 22,69 ms | 24,21 ms |
| 50 mensagens no meio do histórico | 4 | 18.582 | 20,32 ms | 21,40 ms |
| Biblioteca com 1.000 imagens | 6 | 162.427 | 112,73 ms | 119,07 ms |
| Cena com 100 tokens e 1.000 imagens | 11 | 194.373 | 221,66 ms | 280,12 ms |

O bundle principal ficou acima de 500 kB e gerou aviso do Vite.

| Chunk minificado | Ciclo 4C | Ciclo 5 |
|---|---:|---:|
| Principal | 598,75 kB | 598,78 kB |
| Mesa | 23,73 kB | 40,62 kB |
| Biblioteca e mapas | — | 41,17 kB |
| Mapa | 44,02 kB | 44,02 kB |
| Ficha | 68,47 kB | 72,97 kB |

O chunk da mesa inclui o compositor de grupos, os controles de macro e os cartões de magia. A auditoria de carregamento sob rede externa segue pendente.

### Disputa de revisão

O cenário `cycle5.spec.ts` fez dois POSTs concorrentes, com chaves distintas e a mesma revisão de uma ficha de 9 PV. Usou duas sessões autenticadas do mestre. Uma requisição retornou `200`, a outra `409`. O alvo recebeu uma cura e avançou uma revisão. Um observador recebeu a projeção atualizada. Esse caso mede consistência da mutação, sem medir throughput.

O benchmark usa dados sintéticos para medir três caminhos de leitura do produto pelo kernel HTTP do Laravel. A preparação cria 10.000 mensagens de dois autores, 1.000 registros de imagens e uma cena de 4.096 × 4.096 unidades com 100 tokens. A consulta é executada como jogador da mesa, com metade dos tokens atribuída a essa conta. O PostgreSQL de teste e o storage dedicado são verificados antes da primeira escrita. A transação desfaz os registros ao encerrar.

Para reproduzir com o banco isolado já migrado, encerre os serviços de navegador que usam `freecast_test` e execute na raiz:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Performance/RoomBenchmarkTest.php
```

O padrão são cinco aquecimentos e 30 amostras sequenciais. Para uma rodada curta, defina `FREECAST_BENCH_WARMUP` entre 0 e 20 e `FREECAST_BENCH_SAMPLES` entre 3 e 100. O percentil seleciona a amostra de posição `ceil(n × percentil)` após ordenar as durações. O cronômetro inclui o kernel, consultas e serialização. A verificação de status e contagens do JSON ocorre após cada medida. Uma leitura anterior ao aquecimento conta consultas e bytes descomprimidos sem instrumentar a janela de tempo.

## Rodada exploratória de 30/11/2026

Windows 10.0.26300 em um Intel Core i5-12450H com 12 processadores lógicos e 8 GiB de RAM, PHP 8.2.12 e PostgreSQL 17.11 local em Docker. A execução longa foi interrompida quando o terminal suspendeu o processo PHP. As rodadas curtas usam `FREECAST_BENCH_WARMUP=1` e `FREECAST_BENCH_SAMPLES=3`, com serviços de navegador ativos em parte da medição. Nessa amostra, p95 equivale ao máximo e serve como observação inicial. A contagem SQL é a comparação mais direta entre as versões nessas circunstâncias.

| Cenário | p50 | p95 | Máximo | Bytes | Consultas |
|---|---:|---:|---:|---:|---:|
| Página recente de 50 mensagens, antes da otimização de chat | 1.045,27 ms | 1.281,05 ms | 1.281,05 ms | 16.309 | 104 |
| Página no meio do histórico, antes da otimização de chat | — | — | — | 16.308 | 104 |
| Página recente de 50 mensagens, após otimização de chat | 19,06 ms | 20,49 ms | 20,49 ms | 16.184 | 4 |
| Página no meio do histórico, após otimização de chat | 19,39 ms | 20,08 ms | 20,08 ms | 16.183 | 4 |
| Biblioteca com metadados de 1.000 imagens, na rodada de referência do mapa | 96,67 ms | 106,45 ms | 106,45 ms | 164.545 | 6 |
| Cena com 100 tokens e 1.000 metadados, antes da otimização de mapa | 836,99 ms | 933,92 ms | 933,92 ms | 197.128 | 209 |
| Página recente de 50 mensagens, após as duas mudanças | 30,48 ms | 39,46 ms | 39,46 ms | 16.484 | 4 |
| Página no meio do histórico, após as duas mudanças | 23,11 ms | 26,06 ms | 26,06 ms | 16.483 | 4 |
| Biblioteca com metadados de 1.000 imagens, após as duas mudanças | 92,78 ms | 97,98 ms | 97,98 ms | 164.548 | 6 |
| Cena com 100 tokens e 1.000 metadados, após otimização de mapa | 146,60 ms | 154,07 ms | 154,07 ms | 196.931 | 11 |

O histórico de mensagens sem anexos agora evita a consulta de autorização e a busca de recursos para a lista vazia. A cena carrega as relações de mapa e camada em lotes antes de filtrar os tokens. A fixture usa chaves primárias novas a cada rodada, o que explica pequenas diferenças nos tamanhos de resposta. A página intermediária inicial produziu só a contagem SQL e o tamanho da resposta antes de o processo ser suspenso. As duas execuções curtas completas terminaram com 38 asserções aprovadas cada.

O teste roda em processo local com PostgreSQL em loopback. As dimensões pertencem à cena e as imagens são apenas metadados. Transferência e decodificação de imagem em alta resolução, renderização do canvas, FPS, WebSocket, anexos no chat, névoa, concorrência e sessões prolongadas permanecem por medir. O ensaio é descritivo e não certifica uma meta de desempenho em produção.

## Repetição no Ciclo 2

Mesmo hardware e metodologia curta, com PostgreSQL 17.11 e três amostras por caminho após um aquecimento. O cenário usa 10.000 mensagens, 1.000 imagens e 100 tokens sintéticos. A suíte produziu 38 asserções aprovadas. O p95 representa o máximo nesta amostra.

| Leitura | Consultas | p50 | p95 | Bytes |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 | 28,55 ms | 29,89 ms | 16.416 |
| 50 mensagens no meio do histórico | 4 | 22,58 ms | 30,34 ms | 16.407 |
| Biblioteca com 1.000 imagens | 6 | 109,15 ms | 112,16 ms | 162.413 |
| Cena com 100 tokens e 1.000 imagens | 11 | 130,53 ms | 138,32 ms | 194.358 |

O bundle principal passou de 598,72 para 598,75 kB minificados na primeira compilação do ciclo. A página de biblioteca e o painel de ficha são carregados em chunks próprios. O aviso do Vite para chunks acima de 500 kB permanece. Faltam medições dedicadas a muitos documentos com ACL, árvore profunda e sessões prolongadas.

## Repetição no Ciclo 3

O benchmark executou com PHP 8.2.12, PostgreSQL 17.11, um aquecimento e três amostras por caminho. Os serviços de navegador estavam desligados. O ensaio passou com 38 asserções.

| Leitura | Consultas C2 → C3 | p50 C2 → C3 | p95 C2 → C3 | Bytes no C3 |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 → 4 | 28,55 → 37,85 ms | 29,89 → 48,70 ms | 16.459 |
| 50 mensagens no meio do histórico | 4 → 4 | 22,58 → 23,07 ms | 30,34 → 39,66 ms | 16.458 |
| Biblioteca com 1.000 imagens | 6 → 6 | 109,15 → 101,89 ms | 112,16 → 103,35 ms | 164.557 |
| Cena com 100 tokens e 1.000 imagens | 11 → 11 | 130,53 → 145,65 ms | 138,32 → 159,65 ms | 196.992 |

A busca de um registro adicional para detectar o fim manteve a contagem SQL. Com anexos, a API concentra as consultas de mídia numa projeção por página ou lote de eventos. O benchmark de chat acima usa mensagens sem anexos. Uma medição preliminar com sessões e cache em banco usou 7/6/8/13 consultas em vez de 4/4/6/11. A tabela usa a mesma configuração PHPUnit que o benchmark anterior. As três amostras permitem observar a alta nas latências de página recente e cena. Uma série maior é necessária para estabelecer se a alta é reproduzível.

| Chunk | Baseline | Ciclo 3 | Gzip no Ciclo 3 |
|---|---:|---:|---:|
| Principal | 598,75 kB | 598,75 kB | 194,88 kB |
| Mesa | 20,20 kB | 22,82 kB | 8,07 kB |
| Painel da ficha | 40,80 kB | 59,57 kB | 16,91 kB |

O aviso do Vite sobre o chunk principal acima de 500 kB permanece. O painel incorpora os formulários de armas e descansos. Permanecem por medir anexos no chat, custo de comandos simultâneos, latência WebSocket, renderização e sessões longas.

## Ciclo 4C · Reconciliação

Antes da correção, a ficha e o replay da sala usavam intervalos visíveis de 1,5 s. Os três contextos do trace de baseline do Ciclo 3 iniciaram 16–17 GETs para `/personagens` e `/eventos` por contexto nos últimos 12 s registrados. Apenas 0–2 respostas HTTP 200 terminaram nessa janela. O baseline concorria com o outro cenário e parou esperando uma atualização, portanto as duas rodadas têm cargas diferentes.

Em uma janela de 12 s sem ações com os três contextos da mesa do Ciclo 4, o mestre iniciou 2 GETs de eventos e 3 de ficha. A proprietária iniciou 1 e 2. O observador iniciou 1 e 3. Isso corresponde a 15–25 chamadas por minuto por contexto nessa amostra curta. A ficha usa fallback de 5 s, o replay 8 s e as camadas do mapa 12 s. Eventos do Reverb e reconexão podem solicitar atualizações adicionais. O servidor carrega condições, concentração e tokens vinculados em lote.

Na repetição que incluiu reatribuição da ficha e remoção do NPC, cada contexto iniciou dois GETs de eventos e dois de fichas em 12 s. O total foi de quatro requisições por contexto, equivalente a 20 por minuto nessa janela.

| Chunk minificado | Entrada do Ciclo 4C | Ciclo 4C |
|---|---:|---:|
| Principal | 598,75 kB | 598,75 kB |
| Mesa | 23,75 kB | 23,73 kB |
| Mapa | 44,32 kB | 44,02 kB |
| Ficha | 65,55 kB | 68,47 kB |

A amostra em ociosidade conta início de requisições e não mede latência WebSocket, sobreposição de carga ou desempenho externo. Os números de payload e SQL para o benchmark sintético têm metodologia separada.

### Kernel HTTP e PostgreSQL

O benchmark de kernel em Windows, PHP 8.2.12 e PostgreSQL 17.11 passou com 38 asserções. A série mantém um aquecimento e três amostras por caminho, com serviços de navegador desligados.

| Leitura | Consultas C3 → C4C | p50 C3 → C4C | p95 C3 → C4C | Bytes no C4C |
|---|---:|---:|---:|---:|
| 50 mensagens recentes | 4 → 4 | 37,85 → 27,40 ms | 48,70 → 41,71 ms | 18.928 |
| 50 mensagens no meio do histórico | 4 → 4 | 23,07 → 40,00 ms | 39,66 → 61,17 ms | 18.907 |
| Biblioteca com 1.000 imagens | 6 → 6 | 101,89 → 107,69 ms | 103,35 → 109,78 ms | 162.423 |
| Cena com 100 tokens e 1.000 imagens | 11 → 11 | 145,65 → 180,56 ms | 159,65 → 196,00 ms | 194.368 |

O histórico inclui metadados de autoria por persona, inclusive nos registros com valores nulos. Os cenários intermediário e de mapa tiveram latências maiores nesta amostra curta. A cena sintética não mede 100 fichas vinculadas e a série não estabelece uma regressão reproduzível sob carga.
