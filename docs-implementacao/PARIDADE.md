# Paridade visual e funcional

## Ciclo 6

O beta usa os controles atuais de mapa e névoa manual. O mestre vê o aviso sobre a imagem de fundo integral. A ficha mostra a quantidade de testes de concentração pendentes. O compositor oferece audiência para rolagens e a biblioteca oferece prévia de documento. [Roteiro aplicável](../docs/testing/BETA_ACCEPTANCE.md).

## Ciclo 5

Os controles de conjuração aparecem na ficha D&D 2024 e no cartão de magia do chat. O rastreador oferece iniciativa coletiva e ajuste de empates. **Mapas e biblioteca** inclui vínculos a mapas e fichas. O chat oferece um painel para grupos privados. O painel **Macros** permite organizar passos sem código. A comparação funcional e os limites de cobertura constam no [relatório do Ciclo 5](../docs/audit/CYCLE_05_REPORT.md).

## Ciclo 4C

O fluxo de arraste mantém o gesto nativo e confirma a alteração no servidor. A ficha usa o snapshot confirmado do comando e preserva o formulário em conflito. O compositor apresenta a persona ativa após a seleção. A evidência funcional é produzida com três contextos Chromium e está indexada no [relatório do Ciclo 4C](../docs/audit/CYCLE_04C_REPORT.md). A auditoria visual em outros navegadores e aparelhos segue pendente.

> Revisão por vídeo (20/10/2026): [resultados e limites](paridade-video/VALIDACAO.md). A entrega 4D abaixo é histórica e não certifica equivalência com o vídeo. A migration aditiva `2026_10_19_000002_add_character_sheet_data` foi testada apenas em `freecast_test` e permanece pendente no desenvolvimento; o código da ficha precisa dela para criar/salvar personagens nesse banco. Não foi aplicado seed no desenvolvimento nem alterada a APP_KEY. Paridade 1:1 não está concluída; recuperação das contas/mesa e limpeza seletiva continuam dependentes de confirmação/autorização do responsável.

## Parte 4D — inspeção integrada e acabamento

Capturas Playwright finais próprias, inspecionadas com conteúdo sintético:

| Tela | 867 × 465 | 1440 × 900 |
|---|---|---|
| Início | [compacto](../capturas/parte4d-inicio-867.png) | [desktop](../capturas/parte4d-inicio-1440.png) |
| Mesa/conversa | [compacta](../capturas/parte4d-mesa-867.png) | [desktop](../capturas/parte4d-mesa-1440.png) |
| Mapa | [compacto](../capturas/parte4d-mapa-867.png) | [desktop](../capturas/parte4d-mapa-1440.png) |

A leitura dos metadados dos arquivos originais corrigiu uma afirmação anterior: a referência do início tem **864 × 465** e a da mesa **879 × 465**, não 867 × 465. Foram feitas também capturas equivalentes de [início em 864 × 465](../capturas/parte4d-inicio-referencia-864.png) e [mesa em 879 × 465](../capturas/parte4d-mesa-referencia-879.png), comparadas visualmente com `referencias-visuais/1827783f-fd46-4fda-bd14-1cc4679c7dbb.png` e `591b091d-4b35-4424-aedc-aba2c335ec3e.png`.

Mantêm-se navegação estreita, faixa/linha de acento, destaque e quatro ações saturadas no início; abas e três colunas densas na mesa. As diferenças de conteúdo, ícones, ilustrações CSS, tipografia distribuída e proporções não são ocultadas: é composição própria, sem alegação de igualdade por pixel ou equivalência de todos os controles. A moldura nativa e assets proprietários não foram reproduzidos.

A inspeção encontrou campos brancos com texto claro e controles sem ação. Foram corrigidos contraste/dimensões/rolagem dos formulários de chat/macros e campo numérico do mapa, ajustado o cabeçalho de personagens, usado link real para biblioteca e retiradas affordances decorativas. Em 867 × 465 os painéis densos continuam roláveis para alcançar combate e propriedades; não se exige mostrar todos os campos simultaneamente.

A primeira rodada integrada tinha assert de encerramento insuficiente: a captura desktop revelou combate ainda em andamento. A corrida de refresh/revisão do painel foi corrigida e a rodada final exige HTTP 200 ao encerrar, estado `active=false`, rodada zero e UI encerrada nas seis páginas dos três contexts. Outra corrida aplicava o recibo de token a uma cópia já substituída; agora a cópia atual recebe a revisão confirmada sem sobrescrever revisão mais nova. Vínculo também exige HTTP 200 no teste.

Mapa, régua/desenhos/névoa, personagens e importador são avaliados por consistência, legibilidade e uso funcional. Não existe referência original validada dessas áreas; não se declara paridade comprovada com Firecast. Resultados e limites de rede estão em [PROGRESSO.md](PROGRESSO.md).

## Histórico visual das rodadas anteriores

As referências e resultados abaixo preservam a respectiva rodada; a correção das dimensões acima substitui a afirmação antiga de viewport idêntico.

## Parte 4B — ferramentas de mapa próprias

As capturas Playwright [mestre](../capturas/parte4b-mestre.png) e [jogador coberto](../capturas/parte4b-jogador-coberto.png), em **867 × 465**, mostram dados sintéticos próprios, ferramentas separadas, quatro desenhos, cobertura violeta do mestre e máscara opaca do jogador sem entidades cobertas na lista. Foram acompanhadas de assertions de geometria mundial, régua 3 × 4 = 5, zoom/pan, escala, persistência, sincronização e ausência das projeções não autorizadas no servidor.

A apresentação mantém faixa superior, abas, densidade/paleta/tipografia e conversa acessível. Os controles compactos da régua/desenhos ficam acima do canvas; escala e névoa são expansíveis; a lista de desenhos integra o inspector. As imagens registram a implementação Freecast, **não uma comparação visual ou funcional comprovada com o editor Firecast**, cujas ferramentas não foram validadas integralmente na investigação existente. Régua euclidiana, máscara fixa de 64 unidades, visibilidade por centro dos tokens e caixa inteira de desenhos são decisões novas. Limites e resultados reais estão em [DECISOES.md](DECISOES.md) e [PROGRESSO.md](PROGRESSO.md). Capturas anteriores foram preservadas.

## Validação operacional da 4A — 18/10/2026

A rodada operacional não alterou a interface nem implementou 4B. A captura [4A operacional](../capturas/parte4a-validacao-operacional.png) registra o fixture sintético da validação de personagens/combate com CSRF ativo em loopback; a captura anterior foi preservada. É evidência da implementação própria, sem comparação nova com Firecast. Resultados funcionais, tentativas e limites de recuperação estão em [PROGRESSO.md](PROGRESSO.md) e [OPERACAO-4A.md](OPERACAO-4A.md).

## Parte 4A — personagens e tracker independentes

- [Captura MCP 867 × 465](../capturas/parte4a-personagens-combate.png) mostra inspector com personagens, barras de PV e tracker, além do nome/PV derivado do token no canvas. Dados, nomes e retrato quadrado são sintéticos; posição/tamanho do token foi ajustado no fixture de teste para a captura.
- CharacterPanel modular aparece no painel de Combate da conversa e no inspector do mapa; mantém paleta, tipografia, densidade, navegação e acesso ao chat. Formulário de ficha inclui atribuição, retrato, publicação, notas privadas, atributos e recursos; jogador sem edição recebe resumo autorizado.
- Playwright com mestre e dois jogadores confirmou formulários, vínculo, PV ao vivo, tracker/rodada, privacidade de payloads, conflito, replay, reload/reconexão e fechamento de ficha após perda de autorização. Resultado real e limites do ambiente estão em PROGRESSO.md.
- A documentação original só comprova superfície visual e guard de mestre no script distribuído. PV, ACL, recursos configuráveis, vínculo, desempate e remoção são decisões próprias. A captura não compara fichas/tracker original nem prova equivalência de controles/comportamento. REA não foi necessário. 4B não foi iniciada.

## Referências alvo

- Início em viewport 867 × 465: navegação estreita, título sob linha de acento, destaque de mesa e quatro ações saturadas; recentes, favoritas e minhas em cartões.
- Mesa em viewport 867 × 465: abas no topo e três colunas densas para biblioteca/macros/combate, conversa e participantes.
- Tokens CSS iniciais iguais aos registrados em `docs-firecast/fase2/04-fontes-e-temas.md`.
- Famílias tipográficas distribuídas por pacotes Fontsource, não extraídas da aplicação original.

## Estado

Capturas reais do Playwright MCP foram feitas em 867 × 465 após seed e login:

- [Início](capturas/inicio.png) comparado com a tela de início em `referencias-visuais/1827783f-fd46-4fda-bd14-1cc4679c7dbb.png`.
- [Mesa](capturas/mesa.png) comparada com a tela de mesa em `referencias-visuais/591b091d-4b35-4424-aedc-aba2c335ec3e.png`.

A composição mantém navegação lateral estreita, destaque e ações no início, e três colunas de mesa com biblioteca/macros/combate, conversa e participantes. O seed, a paleta e a hierarquia foram conferidos no navegador; a tela da mesa não gerou erros no console após fixar o host local do Reverb. Ilustrações são novas formas CSS; ícones são Lucide; conteúdo do seed é sintético. O viewport alvo era 867 × 465; na 4D os metadados originais foram medidos e capturas equivalentes adicionais foram feitas, conforme a correção acima.

Validação visual e funcional concluída: Playwright MCP capturou ambas as telas; os testes browser passaram incluindo mensagem em tempo real entre duas sessões. A paridade é visual/estrutural, não reprodução de conteúdo ou assets proprietários.

## Diferenças e limites assumidos

- Não se reproduz a moldura nativa do Windows; há uma faixa superior funcional dentro da página.
- A Parte 1 não implementa editor/execução de macros, parser de rolagem, upload, fichas nem regras de turno. Os controles correspondentes são apresentação inicial.
- O indicador de conectividade e as barras visuais de participantes não prometem telemetria nem valores de personagem.

## Ciclo 4 — condições, concentração e personas

- Os controles de condição/concentração e os tipos ação/pensamento foram implementados como interfaces próprias em Vue. Não há captura ou design original válido para comparar esses controles.
- A implementação PHP foi validada com 119 testes e 1309 asserções. As suítes `characters.spec.ts` e `cycle3.spec.ts` falharam em 2 cenários de reapresentação da lista de personagens no browser; não há evidência visual de aprovação do Ciclo 4.
- As capturas falhadas em `test-results/cycle4-browser` registram a tela sem personagens visíveis e devem ser tratadas como diagnóstico, não como paridade ou sucesso.
- Ciclo 4B: `characters.spec.ts` passou em três contexts, mas `cycle2.spec.ts` e `cycle3.spec.ts` continuam falhando em pasta móvel e revisão de descanso. Capturas dessas falhas são diagnóstico, não aprovação visual.

## Parte 2 — biblioteca e editor de mapas

- A captura [Editor de mapas](capturas/editor-mapa.png) foi feita com Playwright MCP em viewport 867 × 465 usando fundo e tokens sintéticos próprios. Ela registra a aparência funcional implementada e não é uma comparação visual com o editor original.
- A documentação de investigação não validou visualmente o editor original. Por isso, zoom ancorado no cursor, pan por Espaço, controles de camada e o painel de propriedades são decisões novas, sem alegação de paridade comprovada.
- A interface mantém os tokens de cor, tipografia, densidade e hierarquia da Parte 1 e conserva o acesso à conversa da mesa por uma aba.
- O teste browser confirma upload do fundo, colocação e movimentação de três tokens, zoom/pan, encaixe, autorização, dados ocultos e recuperação após recarga. Não verifica sincronização entre navegadores, que pertence à Parte 3.

## Parte 3 — mesa multiusuário

- A captura [Mapa em tempo real](../capturas/mapa-tempo-real-parte3.png) foi feita por Playwright MCP em 867 × 465 com mapa/tokens sintéticos. Confere visualmente a tela e a composição existente do editor; não há captura validada do editor original para comparação e não se declara paridade nessa área.
- A captura [Chat formatado](../capturas/chat-formatacao-parte3.png) foi feita por Playwright MCP em 867 × 466; texto rico usa apenas os formatos independentes documentados e conteúdo HTML arbitrário aparece escapado. Não é comparação com um fluxo visual original.
- A apresentação mantém a faixa superior da aplicação, as abas, as três colunas, densidade, paleta, tipografia e acesso à conversa. O chat agora renderiza somente os marcadores próprios de negrito, itálico e sublinhado; HTML fornecido como texto permanece escapado.
- As tentativas anteriores registraram 419 e conflito de porta; foram corrigidas antes da rodada final. A validação Playwright via Quick Tunnel passou com três contexts independentes e Reverb do Freecast em 8082, conforme os resultados em `PROGRESSO.md`. A causa original do 419 não foi comprovada por A/B do cookie legado.
- O teste captura o canvas e verifica coordenadas/resultados por seletores do mapa em viewport 867 × 465; a geometria do editor é funcional da implementação própria. Não se afirma equivalência de controles, proporções internas ou comportamento ao editor original.
- Ainda não foi realizado piloto com três computadores físicos na LAN. As instruções de portas e endereços em `PROGRESSO.md` são um roteiro operacional a validar, não uma validação de rede concluída.
- A mudança de porta do Reverb não alterou a interface; as capturas continuam servindo apenas como evidência visual da implementação própria, sem alegação de paridade com o editor original.

## Preparacao do piloto publico temporario

- A preparacao nao altera os componentes visuais do Freecast; mantem a apresentacao existente e muda apenas a forma de servir paginas/assets e estabelecer o WebSocket.
- A rodada final via Quick Tunnel passou nos testes de salas/mapas e realtime em viewport 867 × 465. O navegador confirmou HTTPS/WSS no mesmo hostname, cookie `Secure`/host-only, ausencia de recursos HTTP mistos e os fluxos funcionais descritos em `PROGRESSO.md`.
- A captura [realtime-map-three-contexts.png](../test-results/realtime-map-three-contexts.png) documenta o canvas proprio com recursos sinteticos. Ela nao e comparacao visual com o Firecast nem comprovacao de paridade com o editor original, que nao foi validado visualmente.
- Os navegadores eram tres contexts independentes executados neste computador atraves do hostname publico. Isso valida o tunnel e o fluxo de rede externo ao loopback da aplicacao, mas nao substitui o teste com tres computadores/dispositivos fisicos.

## Parte 4C — importação dd2vtt

A prévia e o resumo de dados importados são interface própria do Freecast. As capturas [prévia](../capturas/parte4c-previa.png) e [mapa do mestre](../capturas/parte4c-mestre.png) foram feitas por Playwright Test em **867 × 465**, usando somente a fixture sintética própria. Foram inspecionadas visualmente; a prévia exibe imagem/dimensões/contagens, e o inspector do mapa mostra avisos e acesso à estrutura exclusiva do mestre. O formulário continua abaixo do recorte da primeira imagem.

Não houve comparação visual com o importador original nem nova inspeção REA. O contrato estático original foi consultado, e convenções do formato legado foram confrontadas com fontes primárias. Transformação por origem/PPG, confirmação explícita, staging/expiração, idempotência e névoa inicialmente coberta são regras próprias, conforme [guia](IMPORTACAO-DD2VTT.md). Paredes/portais/luzes não são renderizados como recursos funcionais nem convertidos em desenhos públicos. A névoa manual conserva os limites documentados da 4B.
