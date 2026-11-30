# Revisão por vídeo — evidências e limites (20/10/2026)

## Atualização operacional posterior — revisão manual local

Após a validação abaixo, o responsável autorizou explicitamente somente `2026_10_19_000002_add_character_sheet_data` no desenvolvimento. O helper PHP existente `inspect-dev-root.php`, carregado com `Use-FreecastPhp.ps1`, confirmou driver PostgreSQL, banco efetivo `freecast`, host `127.0.0.1:5434` e storage `storage/app/private`. Antes da alteração havia dez migrations registradas e não existia `sheet_data`. O arquivo real foi revisado: `up()` apenas acrescenta a coluna JSONB com padrão `{}`.

Backup atualizado **anterior a essa migration**, posterior ao incidente antigo: `C:\Users\João\FreecastBackups\current-video-sheet-20261020-102827`. ACL sem herança, somente usuário atual/SYSTEM. Dump custom listado, checksum comparado entre container e cópia, restauração com `--exit-on-error --no-owner` numa nova base descartável e contagens de usuários/mesas/migrations/personagens conferidas com a origem. Os 135 arquivos privados copiados coincidiram por tamanho/SHA-256. Manifestos e registro de integridade permanecem no diretório protegido, sem exposição de hashes. A base descartável e o dump temporário do container foram removidos após sucesso; o backup foi preservado. Não é recuperação de valores anteriores ao incidente.

A primeira releitura do backup pelo processo restrito foi recusada pela ACL e interrompeu antes da migration. A execução com acesso autorizado ao diretório protegido reconferiu o checksum e chamou `migrate` **somente com o path desse arquivo**. Aplicação concluída; nova consulta PHP confirmou registro no lote **6**, onze migrations registradas e presença da coluna. Nenhuma outra migration, seed, teste ou fixture foi executado em `freecast`; não houve limpeza de dados, restauração do desenvolvimento, geração de chave nem edição de `.env`. Comparação interna de checksum confirmou `.env` igual antes/depois; arquivos privados foram preservados.

Configuração mantida: PostgreSQL `127.0.0.1:5434`, broadcast Reverb `127.0.0.1:8082` HTTP e cliente Vite 8082. O listener configurado do Reverb continua `0.0.0.0:8082`; não foi alterado. Para revisão em loopback use o comando do README com `--host=127.0.0.1`. Nenhum servidor da aplicação foi iniciado: portas **8000/8082/8014/8084/8091 fechadas** e ausência de processos próprios PHP/Apache/piloto confirmadas ao terminar. PostgreSQL permaneceu disponível; nenhum túnel foi publicado. A pendência de schema descrita no relatório histórico abaixo está resolvida; recuperação das contas/mesa continua não confirmada. Não há impedimento de schema conhecido para abrir e testar a ficha após iniciar os serviços manualmente; não foi realizada nova validação funcional nesta preparação.

## Registro histórico da validação anterior à aplicação no desenvolvimento

A implementação evoluiu; **a correspondência 1:1 continua incompleta**. O fechamento da Parte 4D documenta o escopo anterior. Não certifica os estados do vídeo nem a disponibilidade do novo schema no desenvolvimento.

## Método e preservação

O Evidence Collector leu o perfil instalado e comparou os quadros locais em 01:19, 01:28, 02:08, 03:28 e 03:33 com capturas Chromium do Freecast. Área útil nativa: recorte `(0,29,1920,990)`, sem moldura Windows/taskbar. Capturas próprias: 1920×990 e 867×465. Antes/depois usam essas mesmas dimensões, fixtures sintéticos e a implementação anterior compilada como baseline. Quantidade e conteúdo dos mapas diferem nas capturas porque os testes criaram novos mapas; isso não é uma diferença visual atribuída ao produto original.

Vídeo, quatro prints e quadros brutos contêm conteúdo pessoal; permanecem locais/ignorados, nunca incorporados à interface ou a fixtures públicas. Não foi copiado o castelo, dragões, mapa ou ícones nativos sem licença comprovada. Lucide, Fontsource e CSS próprios estão identificados na [matriz](MATRIZ.md). O áudio não foi interpretado. A inspeção REA estática do pacote da ficha, registrada no [inventário](INVENTARIO.md), não é teste da GUI ou das regras do Firecast.

Todos os testes usaram PostgreSQL efetivo **freecast_test**, guardas PHP e storage exclusivo: PHPUnit `storage/app/testing/phpunit-private`; navegador `storage/app/testing/browser-4a-private`. Primeiro rodou toda a suíte PHP com os serviços browser desligados; depois, preparação/build/Apache/Reverb/worker por processos próprios. Apache em **127.0.0.1:8014**, Reverb em **127.0.0.1:8084**, ambiente `validation`. CSRF foi comprovado por respostas 419 a alterações autenticadas sem token/inválido, comparação do estado sem alteração e sucesso da mesma operação com token válido. Não se inferiu CSRF pelo nome do ambiente.

Nenhum túnel, seed/fresh/reset/migration no desenvolvimento, troca de senha, limpeza de dados ou mudança de `.env`/APP_KEY foi executado nesta revisão. A migration **2026_10_19_000002_add_character_sheet_data** foi exercitada somente no banco de teste; permanece pendente no desenvolvimento. O código da ficha depende dela para criar/salvar personagens nesse banco. Revisar backup e autorizar a aplicação antes do uso desse código com dados reais; não executar seed.

## Resultados efetivamente executados

- `php artisan test`, com helper GD por processo: **69 testes / 870 assertions**, 26,43 s. Inclui catálogo, documentos tipados/limites, autorização/revisões, importação/decodificação, fog e segurança operacional.
- Build oficial `vue-tsc && vite build`: passou. O esbuild primeiro recusou leitura do caminho ancestral no sandbox; a execução autorizada passou. Permanece aviso existente de bundle principal ~598 kB.
- `character-sheet.spec.ts`: passou, 21,8 s nesta rodada. Sete abas, persistência/reload, modelo explícito preservando ficha genérica, escape de texto, teclado e diálogo em 867×465. Não contar a execução anterior de 23,4 s como cenário adicional.
- `characters.spec.ts`: passou, 1,1 min. Três contexts, recursos/PV, retrato/token/combate, dados privados ausentes de HTTP/frames, edição negada, replay/409, CSRF, reload/offline e reatribuição.
- `dd2vtt.spec.ts`: passou, 50,4 s. Prévia/cancelamento/erros, confirmação com CSRF negativo/positivo, imagem real, reload, privacidade e geometria original não alterada.
- `map-tools.spec.ts`: dois cenários passaram, 1,6 min e 55,2 s. Régua por gestos com zoom/pan/escala, quatro desenhos, ACL/remoção, máscara/reconexão e purga de nome/PV entre mapas.
- `maps.spec.ts`: passou, 36,8 s. Upload privado, fundo, três tokens, atribuição, arraste/zoom/pan/encaixe e persistência.
- `rooms.spec.ts`: dois cenários passaram, 6,8 s e 15,9 s. Login, criação/entrada, mensagem recebida e acesso externo negado.
- `integrated.spec.ts`: passou na reexecução final, **2,0 min**. Importação, ficha/PV/token, chat público/privado, dado, macro, régua/desenho/névoa, combate, reload/offline/reatribuição numa sessão integrada.
- `realtime.spec.ts`: passou, **1,0 min (1,1 min total)**. Três contexts, movimentos/chat/dado sem duplicação, privados/ocultos, reconexão, worker parado/reiniciado, entrega pendente e revogação de acesso/mídia. O worker externo foi encerrado antes; o próprio cenário gerenciou seu worker, evitando invalidar a prova de indisponibilidade.

Isso corresponde a **dez cenários browser distintos de regressão**, sem somar repetições. Os três cenários novos em `parity-video.spec.ts` também passaram: catálogo **37,9 s** (40,3 s total); presença/ficha privada **37,9 s**; árvore/cancelamento **29,9 s** (33,8 s total). **Treze cenários browser distintos**, em invocações separadas, com saídas/artefatos indexados em [RESULTADOS-EXECUTADOS.md](RESULTADOS-EXECUTADOS.md). Não há JSON único que consolide retrospectivamente todas as invocações.

O catálogo novo exercitou dois proprietários, 13 mesas públicas de um deles mais uma privada, proprietário forjado ignorado, Minhas/Participo distintos, totais/páginas/busca do servidor, privada ausente do catálogo/destaque público, acesso externo 403 e mesa só com mestre sem mensagens/barras fictícias. O teste de presença observou 3 conectados → 2 ao sair da página → 3 ao retornar; os três membros permaneceram cadastrados. Recarregar, offline/reconexão e reatribuição conservaram a audiência atual: terceiro sem documento/nota/atributos/recursos em HTTP/tráfego capturado, jogador editando a ficha detalhada com reload, editor fechado após perder atribuição. Nenhum `pageerror` foi observado nesses dois cenários. Os HTTP 419/403 esperados são recusas testadas, não alegação de console sem respostas de erro.

A árvore foi expandida/recolhida por teclado, recebeu pastas pai/filho e upload pela UI, filtrou recursos por pasta e persistiu após reload. Escape cancelou Novo mapa sem criar registro. Screenshot final: [árvore](evidencias/final-arvore-1920.png).

Rechecagem final do catálogo após acrescentar a classe histórica `.health-bars` ao assert de ausência: **1 passou, 34,3 s (35,7 s total)**. Stdout nativo preservado no arquivo local ignorado `storage/app/testing/paridade-video/catalog-bars-final.log`; não é um cenário adicional.

## Falhas encontradas e correções do roteiro

As mudanças para diálogos exigiram abrir Novo mapa/Enviar imagem/Importar .dd2vtt, propriedades e opções antes dos campos. Os testes conservaram as operações de UI e suas verificações, sem substituí-las por chamadas HTTP para aprovação. O painel Opções aberto sobrepunha o segmento usado pelo roteiro antigo da régua; o gesto agora seleciona a ferramenta e recolhe o painel antes de arrastar. Os comandos de névoa/remoção abrem suas opções explicitamente.

O primeiro catálogo leu o estado antes de a navegação Inertia terminar; aguardar a URL de página 2 corrigiu o roteiro e a reexecução passou. O estado atual é consultado por nova resposta Inertia do servidor, pois o atributo HTML inicial `data-page` não é um snapshot atualizado de todas as navegações.

A primeira rodada integrada falhou sem medição nesse estado. Uma reexecução falhou na espera de cinco segundos depois da confirmação dd2vtt: o trace registrou POST de confirmação 200 (~2,8 s) e navegação ainda pendente. O roteiro passou a aguardar explicitamente a resposta 200 e o canvas em até quinze segundos, mantendo o resultado exigido. A execução focal final passou. Esses resultados distinguem adaptação de roteiro e tempo de navegação de uma falha comprovada de persistência do produto.

O login não depende mais de a mesa demonstrativa estar entre os três cartões recentes, pois visitas legítimas alteram essa lista; continua exigindo cartão autorizado e demais verificações. Evidências de falha/traces ficam em diretórios ignorados `test-results/paridade-video*`, preservando as capturas históricas rastreadas na raiz de test-results.

## Comparação visual conferida

As composições [catálogo](evidencias/comparacao-catalogo-1920.png), [sala](evidencias/comparacao-sala-1920.png) e [biblioteca](evidencias/comparacao-biblioteca-1920.png) mostram antes/depois próprios, lado a lado. Versões reduzidas: [catálogo 867](evidencias/comparacao-catalogo-867.png), [sala 867](evidencias/comparacao-sala-867.png), [biblioteca 867](evidencias/comparacao-biblioteca-867.png). Foram abertas para inspeção, assim como as capturas de ficha e mapa; gerar PNG isoladamente não foi tratado como validação funcional.

O baseline de catálogo mostra Online e o posterior mostra Minhas mesas, seção que antes não existia; essa composição ilustra a mudança funcional, não um diff de pixels do mesmo estado. A captura final [Minhas com paginação 1920](evidencias/final-catalogo-1920.png) mostra três colunas com dados sintéticos; [867](evidencias/final-catalogo-867.png) mostra a adaptação. Sala final com presença real: [1920](evidencias/final-sala-1920.png). Os timestamps referenciam quadros privados locais; não se redistribuiu conversa/nomes/arte original na documentação rastreada.

Comparações referência/Freecast, cada lado com **1920×990 sem escala**, foram geradas e inspecionadas localmente em `storage/app/testing/paridade-video/comparacao-privada-{catalogo,sala,ficha,mapa,propriedades}.png`. Incluem os quadros originais pessoais e por isso **não são rastreadas nem redistribuídas**. Os recortes `referencia-util-{01-19,01-28,02-08,03-28,03-33}.png` usam o mesmo retângulo útil. As capturas públicas próprias usam dados e arte diferentes; a comparação sustenta somente as diferenças estruturais descritas.

| Referência do vídeo | Resultado observado no Freecast | Limite de equivalência |
|---|---|---|
| 01:19, catálogo | Minhas/Participo explícitos, cartões/rail/fontes redistribuídos, busca/paginação reais | Categorias, menus e ações de avaliação originais não estão completos; conteúdo dinâmico é sintético |
| 01:28, sala | Rail ~80 px; conversa antes ~452 px, depois ~862 px; participantes antes ~762 px, depois ~458 px, em 1920×990 | Adaptação pedida para ampliar chat; vídeo tem conversa ~675 px e participantes ~728 px. Não são proporções idênticas |
| 02:08, ficha | Sete abas reais, documento persistido, molduras CSS e dados sintéticos | Modal em vez de aba; distribuição/altura dos campos e molduras divergem; não executa motor Lua/regras, descansos/XML ou catálogo de magias |
| 03:28, mapa | Ferramentas verticais, canvas existente, inspector recolhível | Ícones, ordem/quantidade de ferramentas, gestos/opções diferem; mapa demonstrativo original não foi copiado |
| 03:33, propriedades | Modal com Layout e Imagem de fundo | Cerca de 620×350 px contra ~510×660 no quadro; sem terceira aba, hexágonos, diagonais originais, OK/Cancelar transacional. Alterações são salvas por controle |

Login possui alternativa CSS própria; plugins/Gold/conferência, sistema nativo de perfil/preferências, XML/NDB, automações de ficha, iluminação/portas/colisão e context menus originais continuam lacunas. Não se oferecem botões que simulem capacidades ausentes. Não foi definida nota percentual ou critério de prontidão para produção.

## Roteiro curto de revisão manual

1. Depois de revisar backup/aplicar a migration autorizada, abra a aplicação local conforme README, sem seed. Use Minhas mesas para propriedade; Participo para associação a outra pessoa. Online é catálogo público, não contagem de presença.
2. Crie mesa sintética própria, abra outra conta em context separado e confira membros/presença. Fechar a página desconecta, mas não remove a associação.
3. Em Novo personagem escolha D&D 5e explicitamente. Percorra abas, salve e recarregue. Só mestre e jogador atribuído editam os dados completos. Reatribua com o editor do jogador aberto para conferir fechamento.
4. Em Mapas e biblioteca abra Novo mapa/Enviar imagem/Importar .dd2vtt. No mapa, use Propriedades do tabuleiro e Opções; recolha Opções antes de medir/desenhar. Abra o inspector pelo botão Propriedades e itens do mapa quando recolhido.
5. Revise as diferenças acima com os timestamps. Recuperação das três contas/mesa e limpeza de dados demonstrativos **continuam dependentes do responsável**; consulte [DADOS-REAIS.md](DADOS-REAIS.md) e [OPERACAO-4A.md](../OPERACAO-4A.md). Nada foi excluído nesta rodada.

Reprodução automatizada: com as portas livres, `Run-Part4ATests.ps1 -Action Prepare/Build`, depois Serve/Reverb/Worker em terminais separados. `BrowserVideo` executa os cenários novos; `RegressionVideo` executa nove regressões sem realtime. **Encerre o worker externo antes de `-Action RealtimeVideo`:** esse cenário inicia e para o seu worker. Nunca executar PHPUnit enquanto servidores/browser compartilham freecast_test. Use `powershell.exe -NoProfile -ExecutionPolicy Bypass -File` e confira a saída de cada ação.

## Encerramento da validação

Apache, Reverb e worker próprios foram encerrados pelos terminais registrados. A inspeção CIM posterior não encontrou serviços PHP/Apache próprios correspondentes e as portas TCP **8014/8084 estavam fechadas**. Não foi parado Docker ou serviço de outro projeto. Banco/editor liberados para o agente principal; não houve nova execução de PHPUnit depois dos testes browser. Nenhuma confirmação manual de recuperação/limpeza de dados foi presumida.

O agente principal restaurou o **build local normal** em 20/10/2026: `npm.cmd run build` passou (`vue-tsc` e Vite, 12,77 s na etapa Vite; bundle 598,41 kB, aviso >500 kB mantido). A verificação do bundle confirmou porta cliente **8082**, sem configuração cliente **8084**, e ausência de `public/hot`. Sondagem TCP posterior confirmou **8014, 8084, 8000 e 8091 fechadas**. `.env` e APP_KEY não foram editados. A [revisão final Reality Checker](REVISAO-FINAL.md) conferiu fontes, asserts e artefatos preservados, sem reexecutar suítes ou aplicar migration: rodada funcional validada com fidelidade parcial, sem certificação 1:1 ou de produção.
