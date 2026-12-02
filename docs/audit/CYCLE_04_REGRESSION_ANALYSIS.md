# Freecast · Análise das regressões dos Ciclos 4 e 4B

## Baseline de 1/12/2026

O workspace partiu de `3e73cdc` com alterações locais dos Ciclos 4 e 4B. O baseline PHP passou com 119 testes e 1.309 asserções. O build com type checking passou. A execução inicial Chromium com dois workers obteve HTTP 200 ao salvar as fichas, mas os dois cenários pararam antes do drag e do descanso. O Ciclo 2 esperou a ficha aparecer no painel e o Ciclo 3 esperou o fechamento do formulário. Os traces estão em `test-results/parte4d-cycle4c-baseline`. A causa do arraste e a divergência da revisão foram analisadas nos traces do Ciclo 4B que chegaram a essas ações.

## Biblioteca · LIB-02, LIB-04 e LIB-11

O trace `cycle4b-regression-final3` registra a projeção de comandos com `folders: []` às 02:44:14.457Z. A árvore Inertia em seguida mostrou `Universo`, `História` e `Rascunhos`. O gesto nativo ocorreu às 02:44:21.740–21.916Z sem diálogo nem PATCH. O primeiro GET depois do gesto listou as pastas. O componente de comandos consultava seu próprio snapshot e retornava antes de confirmar o movimento quando uma pasta já renderizada ainda faltava naquela projeção. Não houve recusa de ACL ou de revisão nessa tentativa.

`CampaignDocuments.vue` agora busca a projeção autorizada quando falta origem ou destino. O PATCH é confirmado com a revisão da pasta e passa pela transação e pelas regras de herança existentes. O retorno HTTP esperado é 302 para a página da biblioteca. Em caso de 409 a interface reconsulta as projeções e mostra o conflito, sem repetir a mutação. O gesto usa `dataTransfer` nativo.

`cycle2.spec.ts` conserva `dragTo` e verifica o primeiro PATCH, revisão 1, o ID de História no corpo, o ID de Rascunhos na rota e o vínculo pai após recarregar. A suíte PHP cobre ciclos, recusa de revisão obsoleta e ACL herdada. Há risco de conflito legítimo se outro mestre mover a mesma pasta entre a confirmação e a gravação. Nesse caso, o usuário precisa confirmar novamente com a projeção atual.

## Descanso · SHEET-07/08 e COM-03

Em `cycle4b-regression-final2`, a ficha 25 gastou recurso com revisão 1 e retornou revisão 2. Conjurou com revisão 2 e retornou revisão 3 às 02:40:18.791Z. Os GETs seguintes já incluíam revisão 3 e espaço gasto. O descanso enviou revisão 2 às 02:40:23.311Z e recebeu HTTP 409. Em `final3` um cenário parou antes da conjuração, sem novo POST, apesar de o snapshot já mostrar o recurso consumido.

O painel anterior podia descartar a resposta aguardada pelo comando se o intervalo ou um evento disparasse outro GET. Também copiava revisão e PV para o formulário separadamente do restante da ficha. `CharacterPanel.vue` agrupa a atualização com uma requisição em andamento por painel, aguarda o snapshot da revisão confirmada e substitui o formulário inteiro apenas quando está intacto. Se um mestre alterar o estado com o formulário editado, o rascunho conserva seus campos e a revisão original. Salvar e executar comandos ficam indisponíveis até reabrir. O 409 legítimo continua no contrato e nenhuma ação foi reenviada automaticamente.

Uma repetição de concentração também encontrou HTTP 409 quando o mestre abriu a ficha logo depois da ação de outra sessão. Ao abrir a ficha, o painel passou a carregar a projeção atual e bloquear o formulário até o fim da leitura. O cenário de conflito espera o formulário estar disponível e confirma o valor editado antes de aplicar o dano remoto.

O Ciclo 3 reaprovou gasto, conjuração, descanso curto, cura por dado de vida, descanso longo, restituição e recarga. O cenário adicional exercita dano remoto enquanto o proprietário edita a ficha e verifica que os dados do rascunho e os dados salvos continuam separados.

## Recuperação de eventos · ROOM-03/05

O caminho durável continua HTTP, transação PostgreSQL, outbox, worker, Reverb, recepção e reconciliação. Antes, cada evento recebido avançava o cursor para a maior sequência observada. O mapa também aceitava envelopes de outra mesa pelo canal privado do usuário. Lacunas podiam ficar atrás do cursor, e o ID de outra mesa podia contaminar a recuperação local.

`useRoomEventRecovery` valida a mesa antes de usar o envelope, aplica sequências contíguas e recupera lacunas pela API autorizada. Uma única recuperação roda por página. Ao desmontar, o cliente cancela a requisição e remove o timer e o listener. A API desempata eventos do mesmo instante pela sequência. O mapa agrupa recargas de projeção e conserva uma atualização periódica de camadas. Eventos de condições usam detalhe no fluxo dos mestres e invalidação genérica na mesa. Eventos antigos de condições passam pela mesma projeção pública no replay e na entrega pendente.

Os intervalos e a medição estão no [relatório de desempenho](../testing/PERFORMANCE_REPORT.md). O replay não revoga dados que já foram exibidos ou gravados no cliente. O ensaio em loopback não cobre latência externa nem contenção real de múltiplos comandos.

A primeira suíte PHP após o carregamento em lote apontou cache de tokens em uma consulta direta repetida durante mudança de névoa. Consultas diretas voltaram a ler o vínculo e a máscara atuais. Somente projeções que carregaram as relações na própria leitura podem reutilizar o lote. A asserção original de `MapToolsTest` foi mantida.
