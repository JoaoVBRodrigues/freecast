# Matriz de correspondência — revisão em andamento

Classes e método em [INVENTARIO.md](INVENTARIO.md). O estado abaixo é o diagnóstico inicial; resultados executados devem ser acrescentados com referência ao teste/captura, sem transformar plano em validação.

| Referência | Observado / requerido | Freecast inicial | Prioridade / aceite |
|---|---|---|---|
| 01:19, Minhas | Seção própria; usuário exige propriedade autenticada | Ausente, filtragem Vue incompleta | P0: servidor usa usuário da sessão, dois proprietários e owner_id forjado testados |
| 00:56, Online | Grade do catálogo | Mistura público com privadas de membros | P0: somente públicas no catálogo; privadas só nas seções autorizadas |
| 01:06–01:18 | Recentes/Favoritas, busca/páginas | Filtragem parcial local | P0: filtro/busca/contagem/paginação no servidor |
| 01:28, participantes | Lista e identificação do mestre | Memberships reais, barras/status visuais fixos | P0: nenhum recurso inventado; membro separado de presença Echo; reconexão sem duplicação |
| Dados demonstrativos | Usuário pede origem e proposta seletiva | Seed persistiu contas, sala, mensagens e vínculos | P0: inventário de IDs/dependências, nenhuma exclusão sem autorização |
| 00:50–01:24 | Cartões compactos, três colunas no desktop | Cards altos e duas colunas | P1: comparar antes/depois 1920×990 e867×465, sem altura excessiva |
| 00:46, 01:28 | Rail, abas, acento e cabeçalhos densos | Faixa própria e abas limitadas | P1: compactar, preservar foco e nomes acessíveis; declarar moldura/ícones alternativos |
| 01:28 | Biblioteca/conversa/participantes | Chat comprimido, tracker estreito | P1: biblioteca utilizável, chat ampliado conforme solicitação; sem alegar medidas idênticas |
| 01:51, 02:46 | Diretórios expansíveis e itens | Bibliotecas/mapas/personagens separados | P1: navegação em árvore funcional, esconder/abrir grupos, sem perder contexto |
| 03:55–04:18 | Novo item em modal por tipo | Formulários distribuídos | P1: modal acessível; criar/cancelar funcionais e erros visíveis |
| 02:08–02:45 | Ficha com sete abas e campos | Editor genérico com notas/atributos/PV | P1: ficha funcional persistida/validada, ACL e concorrência preservadas; tabs reais, não imagem |
| 02:20–02:26 | Equipamentos e defesa | Sem estrutura própria | P1: listas editáveis e persistidas, limites e remoção explícitos |
| 02:27–02:34 | Magias e modal de informação | Ausente | P1: lista por nível, totais/gastos, modal funcional; sem catálogo de conteúdo proprietário |
| 02:35–02:39 | Contadores configuráveis | Recursos simples já persistidos | P1: ampliar controles autorizados; sem barras fixas de participantes |
| 02:40 | Anotações | Campo existente | P1: manter edição/persistência e escape de HTML |
| 02:42 | XML/descansos visíveis | Sem XML NDB | P2/N: import/export original não acionado, schema não comprovado; documentar lacuna, não simular compatibilidade |
| 03:00–03:32 | Mapa em aba, ferramentas verticais | Konva funcional com controles horizontais | P1: rearranjar UI sem perder seleção/zoom/pan/régua/desenho/névoa/realtime |
| 03:33–03:42 | Propriedades em modal com abas | Inspector e formulários dispersos | P1: modal para propriedades existentes; não oferecer controles sem implementação |
| 03:24–03:32 | Régua em metros | Euclidiana própria já implementada | P1: conferir projeção/escala; não afirmar fórmula simplificada/hex do original |
| 03:11–03:15 | Desenho e opções | Quatro desenhos persistidos | P1: preservar gestos/ACL; confirmar equivalência apenas dos fluxos exercitados |
| 03:16–03:23 | Menus/ícones de ferramentas | Algumas capacidades diferentes | P2/N: não deduzir iluminação/colisão/portas pelos ícones |
| 00:26–00:45 | Configuração, plugins, conta, conferência | Configuração parcial, stack própria | P2/N: estados inventariados; serviços comerciais/voz/plugins sem equivalência implementada |
| 00:00–00:11 | Login ilustrado | Login próprio | P2: assets originais sem licença comprovada; diferença explícita, não copiar fundo completo |

## Assets e proveniência

| Recurso | Origem / localização | Condição / decisão |
|---|---|---|
| Vídeo e quatro prints | `referencias/firecast/`, fornecidos pelo usuário | Referência de análise local; não são licença para redistribuir conteúdo pessoal ou obras de terceiros |
| Fundo ilustrado de login | Visível no vídeo/print e artefatos Firecast | Autoria/licença de reutilização não comprovadas; não integrar ao Freecast |
| Molduras/dragões da ficha | `resource.zip!/complementosPadroes/DnD5_SDK3.rpk!/frames/` | Assets de distribuição sem autorização de reutilização confirmada; alternativa CSS/SVG própria, diferença visual declarada |
| Ícones nativos | Vídeo e recursos do Firecast | Não reutilizados sem licença; Lucide do projeto é alternativa identificada, não correspondência exata |
| Lucide | Dependência existente `@lucide/vue` 1.58, licença ISC do pacote | Reutilizar os ícones instalados, sem alegar serem originais |
| Fontes | Pacotes `@fontsource/lato`, `@fontsource/roboto`, `@fontsource/inconsolata` existentes; `node_modules/@fontsource/{lato,roboto,inconsolata}/LICENSE` | SIL Open Font License 1.1 dos pacotes; não extraídas do executável. Tokens investigados em `docs-firecast/fase2/04-fontes-e-temas.md` |
| Mapas/retratos de validação | Fixtures sintéticos do Freecast | Usados para testes/capturas; não copiar mapa/personagens/conversa do vídeo |
| Moldura Windows/taskbar/browser | Sistema hospedeiro | Excluídas da área comparada; não criar bitmap funcional falso |

Não há pontuação de paridade ou percentual de fidelidade estimado. Enquanto houver linhas P1/P2/N abertas, não se declara “1:1 concluído”.

## Revalidação integrada — 20/10/2026

**F, executado:** catálogo/propriedade/owner_id forjado/busca/paginação/privacidade com dois proprietários; mesa só com mestre sem registros fictícios; presença Echo real e membro persistido separados; três contexts com documento privado, CSRF negativo/positivo, edição/reload, reconexão e reatribuição; árvore pai/filho, filtro de upload, teclado e cancelamento. Regressões existentes de personagem/token/PV/combate, mapa, importação, régua/desenho/névoa e realtime anterior também passaram. Total **13 cenários browser distintos**, suíte PHP **69/870** e build oficial. Evidências/resultados: [VALIDACAO.md](VALIDACAO.md) e [RESULTADOS-EXECUTADOS.md](RESULTADOS-EXECUTADOS.md).

Isso fecha os aceites funcionais exercitados de catálogo, dados reais e persistência/autorização das novas abas; não fecha a correspondência visual original. As larguras da sala foram adaptadas ao pedido de ampliar chat, a ficha continua modal e com métricas/arte próprias, os modais de biblioteca/propriedades não reproduzem todos os menus/abas/OK/Cancelar. Plugins, serviços de conta/conferência, XML/NDB/descansos e capacidades de mapa não implementadas continuam **N/lacunas**, conforme inventário. Nenhuma identidade visual 1:1 ou equivalência de motor original foi certificada.

## Resultado focal de interface — 20/10/2026

**F:** `character-sheet.spec.ts` passou em loopback protegido (1 teste, 23,4 s). As sete abas editam o contrato persistido e foram percorridas; reload confirmou campos de identidade, características, equipamento e moedas, magia e espaços, contadores/metadados e anotações. Defesa foi preenchida e salva; o smoke não confere individualmente todos os campos após reload. Texto HTML permaneceu texto. Testou também o modelo explícito em ficha básica preservada e teclado/limites do diálogo em 867×465. Esse smoke usa um mestre; privacidade/realtime/reconexão de três usuários ainda dependem da validação integrada.

Referências de comparação: **02:08** → [Atributos 1920×990](evidencias/depois-ficha-atributos-1920.png); **02:13** → [Características](evidencias/depois-ficha-caracteristicas-1920.png); **02:20** → [Equipamentos](evidencias/depois-ficha-equipamentos-1920.png); **02:27/02:32** → [Magias](evidencias/depois-ficha-magias-1920.png) e [informações](evidencias/depois-ficha-magia-info-1920.png); **02:35** → [Contadores](evidencias/depois-ficha-contadores-1920.png). Conteúdo próprio sintético; não são imagens do Firecast. Ficha abre em modal mantendo mesa ao fundo, enquanto o vídeo usa aba. Molduras/ilustrações, distribuição de alguns campos, altura/quantidade dos itens e ações de rolagem/descanso/XML continuam diferentes. Em Outros os limites são explícitos, sem botões que simulem funcionalidades ausentes.

Login **00:00** → [1920×990](evidencias/depois-login-1920.png) e [867×465](evidencias/depois-login-867.png). Marca magenta/formulário escuro agora lado a lado; o fundo em gradientes CSS e ícone Lucide substituem recursos originais sem licença comprovada. Não há paridade de arte, serviços de conta ou moldura nativa.
