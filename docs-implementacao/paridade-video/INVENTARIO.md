# Inventário do vídeo — revisão em andamento

Referência principal: `referencias/firecast/Firecast Video.mp4`, fornecida pelo usuário. ffprobe local: 1920 × 1080, H.264, 60 fps, duração 260,166 s. A leitura visual cobre o clipe completo com 260 quadros de amostragem a 1 fps, complementada por 72 mudanças de cena e amostras a 4 fps nos menus rápidos. Não houve interpretação do áudio. Timestamps abaixo são aproximados (resolução de um segundo no inventário); não comprovam ações que não chegam a apresentar resultado.

Os quadros brutos ficam em `storage/app/testing/paridade-video`, ignorado pelo Git. Contêm nomes, histórico de conversa e identificadores pessoais, por isso não são fixtures nem evidências públicas. As capturas do Freecast usam somente fixtures sintéticos isolados.

Legenda: **V** observado no vídeo; **R** artefato estático inspecionado com REA (não execução); **F** Freecast em execução; **I** inferência; **N** não verificado. Uma linha V não implica que sua persistência, autorização ou sincronização tenham sido verificadas no Firecast.

| Tempo | Estado / ação observada | Classe e limite |
|---|---|---|
| 00:00–00:04 | Login nativo, painel central com marca à esquerda e credenciais à direita; tentativa de conexão | V; não reproduzir os valores pessoais |
| 00:05–00:06 | Formulário de registro e retorno ao login | V; resultado do registro não demonstrado |
| 00:12–00:22 | Navegador externo/recuperação, outra aplicação e gravador | V; conteúdo externo ao produto, excluído da reconstrução |
| 00:23–00:25 | Login, carregamento e entrada na aplicação | V |
| 00:26–00:29 | Configuração Geral: idioma, fonte, escala e modo de interface | V; escolhas não comprovam persistência |
| 00:30–00:31 | Lista de plugins instalados | V; não implica suporte a plugins no Freecast |
| 00:32–00:33 | Seu Perfil, retrato e informações | V; sem alteração concluída |
| 00:34–00:37 | Sua Conta, assinatura e ações de gerenciamento | V; serviços comerciais fora desta implementação |
| 00:38–00:39 | Preferências de Rato | V; múltiplas opções de gesto e permissão |
| 00:40 | Conferência | V; fluxo de áudio não exercitado |
| 00:41 | Notificações | V |
| 00:42 | Utilitários e suporte | V; não testar links externos |
| 00:43–00:45 | Retorno a Geral | V |
| 00:46–00:49 | Início: recomendação, quatro ações saturadas e seções de mesas | V |
| 00:50–00:55 | Rolagem do Início: Recentes, Favoritas e Minhas, três colunas de cartões | V |
| 00:56–00:58 | Mesas online: menu secundário, busca e carregamento da grade | V; presença do original não prova presença do Freecast |
| 00:59–01:02 | Recomendadas, grade e paginação | V |
| 01:03–01:05 | Descobrir mesas, carregamento e cartões | V |
| 01:06–01:08 | Recentes | V |
| 01:09–01:18 | Favoritas, cartões em três colunas | V |
| 01:19–01:24 | Minhas mesas, busca e paginação | V; critério de propriedade requerido explicitamente pelo usuário |
| 01:25–01:26 | Modal de detalhes da mesa e entrada | V |
| 01:27–01:34 | Mesa: árvore à esquerda, conversa central, participantes à direita; abas persistem no topo | V; histórico original contém dados pessoais |
| 01:35–01:43 | Menus do compositor e modos de fala | V; ícones não exercitados permanecem N |
| 01:46–01:50 | Menu superior da mesa, opções de organização/visualização | V; resultados de cada comando não demonstrados |
| 01:51–01:55 | Expansão da árvore de jogadores e abertura de personagem | V |
| 01:56–02:07 | Aba de ficha carregando sem fechar a aba Mesa | V |
| 02:08–02:12 | Ficha D&D 5e: Atributos, rolagem vertical | V; ver campos abaixo |
| 02:13–02:19 | Características: identidade física, aparência, personalidade, ideais, vínculos, fraquezas, proficiências, classe, raça e talentos | V |
| 02:20–02:26 | Equipamentos: itens/ataques, detalhes, defesa, moedas, texto de equipamento e carga | V |
| 02:27–02:31 | Magias: classe/habilidade, CD, ataque, espaços totais/gastos por nível e lista | V |
| 02:32–02:34 | Modal de informações de uma magia | V; sem execução de magia demonstrada |
| 02:35–02:39 | Contadores configuráveis com atual/máximo, cor, descrição, rolagem e descanso | V |
| 02:40–02:41 | Anotações, área textual | V; texto pessoal não reutilizado |
| 02:42–02:43 | Outros: Exportar XML, Importar XML, Descanso Curto e Descanso Longo | V; botões não acionados, schema XML N |
| 02:44–02:45 | Retorno a Atributos | V |
| 02:46–02:59 | Retorno à mesa, expansão de diretórios de mapas e menu contextual | V |
| 03:00–03:03 | Mapa aberto em nova aba, fundo carregado e toolbar vertical | V |
| 03:04–03:10 | Menus da toolbar e zoom alterando enquadramento | V; gesto exato do zoom é I |
| 03:11–03:15 | Ferramenta de desenho, opções de contorno/preenchimento/encaixe e desenho no mapa | V |
| 03:16–03:23 | Outros menus de ferramentas e seleção | V; funcionalidades não acionadas N |
| 03:24–03:32 | Régua: linha sobre mapa e distância exibida em metros; menu da ferramenta | V; fórmula original I |
| 03:33–03:36 | Propriedades do Tabuleiro / Layout: célula, diagonais, escala, dimensões, fundo e grade | V |
| 03:37–03:42 | Imagem de Fundo, seletor de imagem/URL, retorno e Névoa da Guerra | V; FireDrive não exercitado |
| 03:43–03:46 | Fechamento de propriedades, mapa preservado | V; alteração persistida não comprovada |
| 03:47–03:50 | Alternância entre Início e mapa sem perder a aba | V |
| 03:51–03:54 | Retorno à Mesa | V |
| 03:55–04:01 | Novo item: Personagem / Diretório / Grid; campos aparecem após seleção | V |
| 04:02–04:14 | Personagem: nome, publicação, modelo de ficha e dono; seleção D&D 5e entre modelos | V; criação não concluída |
| 04:15–04:18 | Cancelar e confirmar cancelamento; retorno à mesa | V |
| 04:19–04:20 | Gravador externo e fim | V; fora do produto |

## Medidas de referência

Área útil do Firecast: recorte `(0,29,1920,990)`; exclui moldura superior de 29 px e taskbar inferior de 61 px. Validação principal do Freecast deve usar viewport **1920 × 990**, sem browser chrome, e complementar **867 × 465**. As medidas são leitura de pixels de quadros, não valores extraídos do layout nativo.

- Rail lateral: 80 px (4,17% da largura); abas: cerca de 58 px de altura, linha de acento magenta.
- Início em 00:50: três colunas de cartões de aproximadamente 536 × 249 px, imagem de 120 × 120 px e intervalos de cerca de 38 px.
- Mesa em 01:28: biblioteca x=80–468 (388 px), conversa x=488–1163 (675 px), participantes x=1182–1910 (728 px). A referência também tem uma coluna de participantes larga; a solicitação de ampliar conversa exige adaptação declarada, não alegação de proporção idêntica.
- Mapa em 03:28: canvas x≈99–1890, y≈123–997; ferramentas x≈106–154, largura de 48 px.
- Propriedades do mapa em 03:33: modal de aproximadamente 510 × 660 px. Novo item em 03:57: aproximadamente 980 × 500 px (altura varia com tipo).

## Ficha efetivamente demonstrada

**Atributos:** nome; classe/nível; antecedentes; jogador; raça; tendência; experiência; proficiência; bônus de habilidades/resistência; inspiração; percepção passiva; seis atributos com modificadores, testes e perícias; CA; iniciativa; deslocamento; PV atual/máximo/temporário; dados de vida e testes contra morte. O vídeo navega e rola a página, sem demonstrar todos os comandos.

**Características:** idade, altura, peso, olhos, pele, cabelo, aparência, personalidade, ideais, vínculos, fraquezas, proficiências, características de classe, traços raciais, talentos, aliados/organizações e história (alguns campos confirmados estaticamente, visibilidade parcial no vídeo).

**Equipamentos:** margem/dado adicional de crítico e rerrolagem; lista de ataques com propriedades, alcance, ataque, dano, tipo, munição/quantidade; defesas com peso/tipo/uso/CA/desvantagem; moedas, texto e carga. **Magias:** classe e habilidade de conjuração, CD/bônus/ataque, espaços por nível e modal de descrição. **Contadores:** nome, atual/máximo, cor, descrição, expressão de rolagem e política de descanso. **Anotações:** texto. **Outros:** quatro botões observados, sem execução no vídeo.

## REA e limites de investigação

Skill `reverse-engineer-anything` lida e aplicada. Não há REA MCP diretamente exposto nesta sessão; o launcher público **instalado** 6.5.0 foi usado por MCP stdio efêmero, sem instalação/configuração global. `tools/list` anunciou 207 ferramentas; `binary_session`, `open_binary`, `inspect_artifact` e `close_binary` foram realmente executados. Inspeção focal do pacote DnD5_SDK3.rpk, 190 entradas, Evidence `ev_1306f4e2e863bc1ff3e697abac69387ae5925477ea83aab932a2eea251a6dff5`, provider `rea-artifact-graph`, autoridade `shipped-artifact`.

O inventário REA confirma o artefato/entradas, não o comportamento Delphi. A extração independente dos bindings XML/LFM (Node, somente leitura e sem executar Lua) é evidência estática complementar, explicitamente distinta de Evidence REA. `fichaDnD5.lfm` importa `frente.xml`, `caracteristicas.xml`, `equipamento.xml`, `magias.xml`, `contadores.xml`; ligações usam campos NDB e eventos do host. A investigação anterior em `docs-firecast/fase2/03-contrato-ndb.md` permanece válida. Nenhum runtime universal GUI/NDB/Scene foi implementado ou presumido.

Os quatro prints também foram localizados: três mostram problemas do **Freecast**, o quarto é login do **Firecast**. São referências distintas; não classificar os três primeiros como tela original. Todos permanecem locais e não são assets da interface.
