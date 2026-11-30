# VTT independente inspirada no Firecast

**Pesquisa funcional e especificação técnica de produto | 30 de novembro de 2026**

**Objetivo:** construir uma mesa virtual de RPG acessível pelo navegador, em português, sem cobrança por desbloqueio de mapas, pastas, macros ou fichas; manter o foco em interpretação por texto e permitir D&D 2024 e sistemas autorais.

## 1. Resumo executivo

O Firecast combina uma plataforma social de RPG, chat narrativo, biblioteca de campanha, fichas programáveis, dados, tabuleiro e extensões. A proposta não é desbloquear a assinatura do serviço existente: é desenvolver um software independente com funcionalidades equivalentes, identidade própria e armazenamento próprio.

**Recomendação:** construir uma aplicação web modular em TypeScript, React e PostgreSQL, com comunicação em tempo real. Antes de iniciar, avaliar por uma pequena prova de conceito o projeto aberto CozyVTT, que já anuncia mapas, iluminação, fichas, macros e chat. Se sua licença AGPL e sua estrutura forem adequadas, um fork poderá evitar trabalho. Caso o foco narrativo, as pastas ou as fichas personalizáveis exijam alterações profundas, seguir com desenvolvimento próprio.

O primeiro produto utilizável deve ter cinco pilares: (1) chat de interpretação persistente; (2) biblioteca hierárquica; (3) mapa compartilhado com controle do mestre; (4) ficha D&D 2024 com rolagens; (5) macros livres para todos. Não é necessário implementar comunidade pública, voz modificada ou dados 3D antes da primeira campanha.

**Escopo da pesquisa.** Inventário amplo baseado nas páginas oficiais, SDK, repositório e notas de versão publicamente acessíveis. Não houve instalação ou teste autenticado do cliente, inspeção de servidor proprietário ou validação de todos os plugins. Não se afirma paridade exaustiva com recursos não documentados. As especificações de engenharia abaixo são propostas, não descrições comprovadas da implementação interna do Firecast.

## 2. Planos do Firecast: o que substituir

A página de preços consultada descreve os seguintes recursos [1]. O plano novo deve oferecer todos os recursos de jogo sem níveis de acesso comerciais; papéis de mestre/jogador continuam necessários por segurança.

| Recurso | Plano Firecast anunciado | Meta da nova VTT |
|---|---|---|
| Chat, fichas, dados 3D, plugins básicos, voz | Silver | Acesso geral |
| Uma mesa criada, uma barra de status | Silver | Sem limite comercial |
| Formatação narrativa e grid restrito | Silver | Chat e mapa completos |
| Várias mesas criadas e abertas simultaneamente | Gold | Inclusos |
| Quatro barras e dois campos textuais | Gold | Configuráveis por mesa |
| Grid avançado, desenhos, luz e névoa | Gold | Inclusos |
| Pastas da biblioteca | Gold | Inclusas, com subpastas |
| FireDrive (600 MB) | Gold | Armazenamento próprio |
| Criação de macros e plugins SDK avançados | Gold | Inclusos |
| Chat privado coletivo e transmissão de áudio | Gold | Inclusos |
| Texturas de dados e efeitos de voz adicionais | Gold | Futuro |
| Macros e plugins avançados para Silver na mesa | Platinum | Todos podem usar |
| 1.200 MB, capas, extras de ranking, texturas por dado, mais vozes | Ruby | Armazenamento configurável; cosméticos opcionais |
| Identificação de contas alternativas | Ruby | Não replicar invasão de privacidade; moderação por evidências |

A página informa Gold a R$ 8,95/mês ou R$ 44,25/12 meses e Platinum a R$ 11,70/mês ou R$ 51,75/12 meses. São valores exibidos na fonte consultada, não cotação de checkout. O custo de desenvolver e hospedar uma VTT própria pode superar esses valores: a justificativa é autonomia, personalização e aprendizado, não economia imediata garantida.

## 3. Inventário funcional e equivalência técnica

**Legenda:** D = documentado em fonte pública; P = proposta complementar, sem afirmar que existe no Firecast exatamente dessa forma. Prioridade P0 = primeira versão jogável; P1 = mapa/automação avançados e acabamento; P2 = expansão. Cada linha pode representar várias funcionalidades testáveis.

### 3.1 Conta, mesa, comunidade e identidade

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| ACC-01 | D: conta e identificação de usuários | Auth, perfil, apelido, avatar, recuperação de acesso | P0 |
| ACC-02 | D: perfil e status; contatos (material histórico [19]) | Perfil, presença, contatos opcionais, bloqueio | P2 |
| ROOM-01 | D: criar e entrar em mesas | CRUD de campanha, convite por link revogável, lista pessoal | P0 |
| ROOM-02 | D: nome, sistema, descrição/status, boas-vindas, logo e site [6] | Formulário de configurações e landing da campanha | P0 |
| ROOM-03 | D: jogador, mestre, espectador e modos de moderação [7] | Papéis, permissões, silenciamento, expulsão e banimento | P0 |
| ROOM-04 | D: personagem principal do jogador [7] | Seletor de identidade ativa por mesa | P0 |
| ROOM-05 | D: presença e reconexão [7] | Presence, heartbeat, indicador de reconexão | P0 |
| ROOM-06 | D: várias mesas ao mesmo tempo [1] | Abas com estado independente; sincronização por campanha | P1 |
| ROOM-07 | D: vagas, mesa moderada, classificação etária [6] | Diretório opt-in, vagas, filtros e moderação | P2 |
| ROOM-08 | D: ranking e recursos sociais [1] | Avaliação opcional e denúncias; sem expor dados privados | P2 |
| ROOM-09 | P: controle detalhado de acesso | Convites por cargo, expiração, revogação, auditoria | P0 |

### 3.2 Chat, interpretação e histórico

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| CHAT-01 | D: bate-papo principal | Mensagens persistidas, ordenadas e paginadas | P0 |
| CHAT-02 | D: fala, ação, narração e pensamento [1, 8] | Tipos de mensagem e estilos semânticos distintos | P0 |
| CHAT-03 | D: NPC e narrador [9] | Seletor de persona; mestre pode falar como NPC autorizado | P0 |
| CHAT-04 | D: formatação automática; Talemark [8, 13] | Rich text seguro, negrito, itálico, cores, convenções de ação | P0 |
| CHAT-05 | D: mensagens privadas e grupos [6, 8] | Canais com membros explícitos e regras de leitura | P0/P1 |
| CHAT-06 | D: rolagem e descrição do resultado [8] | Cartão de dados com expressão, resultados e total | P0 |
| CHAT-07 | D: histórico de mensagens no servidor [8] | Carregar anteriores, busca, exportar sessões | P0 |
| CHAT-08 | D: editar, apagar, histórico e auditoria [14] | Revisões, soft delete, trilha acessível a quem tem permissão | P1 |
| CHAT-09 | D: completar apelidos com Tab, espaçamento ajustável [13] | Autocomplete de nomes/comandos; preferências de leitura | P1 |
| CHAT-10 | D: imagens e conteúdo compartilhado; mods de chat [2, 4] | Cartões de imagem/handout, extensões de apresentação | P1 |
| CHAT-11 | P: fixar mensagens e buscar por NPC/sessão | Índices e filtros, pins, marcadores de sessão | P1 |
| CHAT-12 | P: RPG assíncrono | Notificações de menção e retomada após sair | P1 |

**Experiência proposta:** o chat deve poder ocupar a região central inteira; o mapa pode abrir em uma aba ou painel lateral. O usuário alterna entre nome pessoal, personagem e, se autorizado, narrador/NPC. O editor aceita texto grande e parágrafos sem enviar involuntariamente; Enter/Shift+Enter configuráveis. Mensagens privadas nunca são publicadas no canal geral nem armazenadas em caches acessíveis a terceiros. Ao rolar pela ficha, o resultado aparece no chat com o personagem correto.

### 3.3 Biblioteca e arquivos

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| LIB-01 | D: árvore com pasta raiz e diretórios [10] | Árvore recursiva de itens com parent_id | P0 |
| LIB-02 | D: itens com nome, criador, dono e visibilidade [10] | Metadados, regras herdadas, identificação estável | P0 |
| LIB-03 | D: personagem/ficha e diferentes tipos de cena [10] | Itens tipados: personagem, mapa, pasta | P0 |
| LIB-04 | D: mover/alterar estrutura e criar personagens via SDK autorizado [10, 11] | CRUD, arrastar e soltar, menu contextual e transações | P0 |
| LIB-05 | D: visibilidade dependente do item pai [10] | Autorização efetiva no servidor, inclusive descendentes | P0 |
| LIB-06 | D: links compartilháveis para mesa e itens [6, 10] | URL interna com UUID e acesso validado | P0 |
| LIB-07 | D: armazenamento FireDrive [1, 12] | Upload, metadados, objetos privados, URL assinada | P0 |
| LIB-08 | P: notas, lore, handouts, páginas e imagens como tipos nativos | Editor de documentos com imagens, links e permissões | P0/P1 |
| LIB-09 | P: PDF, áudio, vídeo e anexos | Visualizadores seguros, limites por tipo, thumbnails | P1 |
| LIB-10 | P: busca, tags, favoritos, duplicar, lixeira | Índice por campanha, restauração e exclusão definitiva | P1 |
| LIB-11 | P: compartilhar/recolher handouts com jogadores | Revelação explícita a indivíduos, grupo ou todos | P0 |
| LIB-12 | P: exportação e importação de campanha | ZIP com manifesto JSON, mídias, versões e validação | P1 |

**Exemplo de árvore para uma campanha espacial:**

- 00 — Início: regras da mesa, apresentação e segurança.
- 01 — Personagens: fichas de jogadores e retratos.
- 02 — Universo: planetas, espécies, facções, história, mapa estelar.
- 03 — Missões: contratos, objetivos, recompensas, missões encerradas.
- 04 — NPCs e criaturas: aliados, inimigos, bestiário; segredos do mestre.
- 05 — Mapas: cidades, interiores, naves, combate espacial.
- 06 — Regras e fichas: D&D 2024, homebrew, naves e recursos especiais.
- 07 — Sessões: resumos, registros, imagens e trilhas.
- 99 — Mestre: subárvore privada, pistas e encontros futuros.

**Regra crítica:** impedir mover uma pasta para dentro dela mesma ou de uma descendente. Uma pasta privada não pode vazar títulos, thumbnails, documentos ou resultados de busca. Distinguir proprietário da ficha de proprietário do arquivo. O servidor valida todas as operações.

### 3.4 Dados, iniciativa e combate

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| DICE-01 | D: dados e expressões de rolagem [2, 8, 9] | Parser validado; RNG criptográfico no servidor | P0 |
| DICE-02 | D: descrição do teste e retorno estruturado [8] | Guardar dados individuais, total, modificadores, finalidade | P0 |
| DICE-03 | D: dados 3D e texturas [1, 2] | Animação opcional no cliente sem controlar resultado | P2 |
| DICE-04 | P: vantagem, desvantagem, manter/descartar | DSL com 2d20kh1, 2d20kl1, testes unitários | P0 |
| DICE-05 | P: rolagens públicas, privadas, ao mestre | Audiência determinada pelo servidor | P0 |
| COM-01 | D: iniciativa [2] | Combatentes, ordem, turno, rodada, empate manual | P0 |
| COM-02 | D: barras de status [1] | HP, mana, escudo e recursos customizados por mesa | P0 |
| COM-03 | P: condições, dano, cura, resistência | Alterações autorizadas, log e confirmação quando necessário | P1 |
| COM-04 | P: combate multissistema | Adaptador de iniciativa, regras e condições por sistema | P1 |

Sintaxe proposta: `/r 1d20+5`, `/r 2d20kh1+4`, `/r 4d6kl1`, `/gmroll 1d20+6`. Estes exemplos definem a nova plataforma, não garantem equivalência exata com todos os comandos Firecast. O servidor usa um parser de expressões com limites de tamanho, quantidade e faces; nunca executa a expressão como JavaScript. Um identificador de requisição evita rolagens duplicadas após reconexão.

### 3.5 Tabuleiro virtual (o principal recurso Gold)

O SDK descreve coordenadas de mundo, métrica configurável, fundo, viewport, camadas, itens, névoa, visão de mestre e operações transacionais [15]. Os tutoriais oficiais mostram criação, fundo, tokens e fog [3]. A versão 8.10 documenta fundos animados [14].

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| MAP-01 | D: criar tabuleiro, fundo e dimensões | Canvas 2D com imagem WebP/PNG/JPEG e configuração | P0 |
| MAP-02 | D: grid quadrado/hexagonal e escala [2, 15] | Grid independente do fundo; célula, offset, unidade | P0/P1 |
| MAP-03 | D: zoom, posição de câmera e coordenadas [15] | Pan, zoom focal, conversão tela/mundo | P0 |
| MAP-04 | D: camadas de fundo, objetos e tokens [15] | Adicionar também camada exclusiva do mestre | P0 |
| MAP-05 | D: tokens e manipulação de itens [3, 15] | Seleção, arrastar, posição, tamanho, rotação, bloqueio | P0 |
| MAP-06 | D: desenhos [1] | Traços, formas, cor, espessura e apagar | P1 |
| MAP-07 | D: névoa de guerra [1, 3, 15] | Revelar/ocultar regiões manualmente | P0 |
| MAP-08 | D: paredes, visão e luz [2, 15] | Segmentos, ray casting, polígonos de visibilidade | P1 |
| MAP-09 | D: visualização como jogador [15] | Preview real usando a mesma política de acesso | P1 |
| MAP-10 | D: fundo animado/vídeo [14] | Vídeo local com fallback estático, controle de desempenho | P2 |
| MAP-11 | D: transações de alterações [15] | Commit atômico, versão, histórico para desfazer | P1 |
| MAP-12 | P: régua, ping, templates de área | Medição, linha, cone, círculo e quadrado | P1 |
| MAP-13 | P: tokens vinculados a fichas e barras | IDs de personagens, HP sincronizado e permissões | P0 |
| MAP-14 | P: troca de cena para todos | Mestre ativa mapa; clientes recebem evento autorizado | P0 |
| MAP-15 | P: portas, luz individual, exploração persistente | Paredes com estado, visão por token, polígonos históricos | P1 |
| MAP-16 | P: importação de mapas e assets padronizados | Upload e, depois, formatos compatíveis como Universal VTT | P2 |
| MAP-17 | P: múltiplas escalas | Metros, pés, quilômetros; cenas sem grid e mapas estelares | P1 |

**Fluxo de uso:** mestre cria pasta de mapas → carrega imagem → calibra grid → coloca tokens → define donos → oculta regiões → ativa cena → jogadores arrastam tokens autorizados → mestre avança iniciativa. O estado é salvo ao final de cada operação confirmada; movimentos provisórios podem ser enviados a baixa frequência para suavidade.

**Detalhe importante da névoa:** uma máscara preta no navegador não é segurança. Tokens invisíveis, notas privadas e entidades ocultas devem ser filtrados antes de chegar ao jogador. Se o fundo completo for enviado como imagem única, um jogador técnico pode inspecioná-lo; para segredo rigoroso, usar tiles/revelação de regiões no servidor ou fundos separados, além da máscara visual. Tratar o modo básico como conveniência de jogo, não sigilo criptográfico do mapa.

### 3.6 Fichas e automação de personagem

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| SHEET-01 | D: modelos prontos, inclusive D&D 5e [2] | Ficha D&D 2024 e ficha genérica | P0 |
| SHEET-02 | D: formulários Lua e dados vinculados [16] | Schema JSON + componentes React declarativos | P0 |
| SHEET-03 | D: persistência e sincronização do NodeDatabase [6, 16] | PostgreSQL JSONB versionado e atualizações em tempo real | P0 |
| SHEET-04 | D: proprietário e permissões [10, 11, 16] | Acesso por mestre, dono, leitor e campos protegidos | P0 |
| SHEET-05 | D: CA automática por equipamento e DES [13] | Motor de regras testado e override manual | P0 |
| SHEET-06 | D: plugins de fichas e layout adaptável [4, 17] | Templates instaláveis, abas e layout responsivo | P1 |
| SHEET-07 | P: ataques, perícias, resistências e magias clicáveis | Ações em ficha ligadas a dice engine e chat | P0 |
| SHEET-08 | P: inventário, descansos, recursos e condições | Operações de domínio, validação e histórico | P0/P1 |
| SHEET-09 | P: editor de fichas sem código | Campos, listas repetíveis, fórmulas, seções, visibilidade | P1 |
| SHEET-10 | P: ficha de criatura, veículo/nave e sistema próprio | Templates versionados e motor de regras extensível | P1 |
| SHEET-11 | P: importação/exportação individual | JSON próprio, CSV seletivo, PDF de impressão | P1 |

O Firecast 8.13 confirma uma ficha D&D 5e com automação de CA, mas a pesquisa não confirmou que ela implemente integralmente as regras de 2024. A nova aplicação deverá distinguir 5e 2014 de 5e 2024 explicitamente, sem misturar fórmulas e conteúdo.

## 4. Ficha D&D 2024: especificação de produto

A base de conteúdo redistribuível é o SRD 5.2.1, publicado sob CC BY 4.0 [18]. A ficha em si terá layout original e campos para conteúdo manual. Não incluir textos integrais, ilustrações ou opções exclusivas de livros comerciais fora do conteúdo licenciado.

| Área | Campos e comportamento propostos |
|---|---|
| Identidade | Nome, retrato, jogador, espécie, antecedente, classe, subclasse, nível, XP, idiomas |
| Atributos | FOR, DES, CON, INT, SAB, CAR; valor, modificador, overrides |
| Perícias e salvaguardas | Proficiência, expertise quando aplicável, bônus extra, vantagem/desvantagem |
| Combate | CA, iniciativa, deslocamento(s), PV máximos/atuais/temporários, dados de vida, salvaguardas contra morte |
| Ataques | Arma/ação, atributo, proficiência, bônus, alcance, propriedades, dano, tipo, crítico, maestria quando aplicável |
| Magia | Classe de conjuração, CD, ataque mágico, espaços por nível, preparadas/conhecidas, concentração e uso |
| Recursos | Usos por descanso, cargas, inspiração heroica, traços, talentos, habilidades e condições |
| Equipamento | Itens, moedas, peso, quantidade, equipado, sintonização, armadura, escudo |
| Narrativa | História, aparência, objetivos, aliados, anotações e campos privados |
| Crescimento | Multiclasse, progressão, escolhas manuais, registro de alterações |

**Cálculos iniciais para testar:** modificador de atributo = floor((valor − 10) / 2); proficiência padrão dos níveis 1–20 = 2 + floor((nível − 1) / 4); salvaguarda = modificador + proficiência se aplicável + bônus; perícia com expertise = modificador + duas vezes a proficiência + bônus; CD de magia = 8 + proficiência + modificador de conjuração + bônus; ataque mágico = proficiência + modificador de conjuração + bônus. Implementar exceções como dados de vida, armaduras, multiclasses, magias e efeitos por regras específicas em módulos separados.

**Testes de referência:** DES 16 → modificador +3; personagem de nível 5 → proficiência +3; perícia baseada em DES com expertise → +9 antes de outros bônus; conjurador com INT 18 no nível 5 → CD 15. Armadura média convencional limita o bônus positivo de DES a +2, armadura pesada convencional não soma DES; prever regras específicas e ajustes manuais. Críticos duplicam dados de dano pertinentes, não todos os modificadores estáticos. Não forçar automações quando uma regra tiver exceções ou não estiver implementada.

**Modelo extensível:** criar `system_id` e `system_version`, por exemplo `dnd5e-2024`, `dnd5e-2014`, `generic`, `voyage`. Cada template especifica abas, campos, fórmulas permitidas, ações e migrações. Dados de uma ficha antiga nunca devem ser convertidos silenciosamente.

## 5. Macros e plugins: equivalência sem bloqueios

### 5.1 O modelo do Firecast

O Firecast oferece macros sequenciais de texto/comandos e macros Lua [5]. A API documentada expõe personagem ativo, ficha, mesa, jogadores, mensagens, rolagens e diálogos [9]. O SDK3 trabalha com formulários declarativos, Lua, dados persistentes, notificações/eventos, recursos de interface e extensões [4, 12, 16, 17]. O repositório público contém exemplos, não o núcleo cliente-servidor inteiro.

### 5.2 Nossa implementação em três níveis

| Nível | Recurso | Segurança |
|---|---|---|
| P0: macros de texto | Comando personalizado, sequência de mensagens/rolagens, botões, argumentos simples | Parser de comandos e permissões por ação |
| P1: macros estruturadas | Variáveis, condições, escolha de alvo, leitura de ficha, atualização de recursos | Interpretador declarativo com allowlist e transações |
| P2: Lua compatível em parte | Runtime Lua isolado, adaptadores para APIs selecionadas, importador | Sem acesso livre a sistema, rede, arquivos, banco ou segredos |

O uso de macro nunca exige Gold, mas não concede privilégios extras. Macros pessoais, de personagem e de campanha, com editor, pesquisa, duplicação, exportação JSON, teste prévio e botão na barra rápida. A publicação de macro de campanha é controlada pelo mestre; cada jogador executa com seus próprios direitos.

### 5.3 Exemplo de macro para a nova VTT

Macro simples `/espada`, com substituição de campos autorizados e mensagem narrativa:

```text
/act ergue sua espada e ataca.
/r 1d20+@sheet.attackBonus : Ataque de espada
/r 1d8+@sheet.strMod : Dano
```

Uma macro estruturada pode solicitar alvo e CD, rolar, comparar o resultado e publicar sucesso/falha. A aplicação de dano deve ser uma operação separada, com validação do alvo e autorização. Se ocorrer falha, não repetir automaticamente uma etapa que já alterou dados; utilizar IDs de execução e operações idempotentes.

### 5.4 Compatibilidade planejada com o SDK

| Conceito Firecast | Equivalente proposto |
|---|---|
| `enviar` / `send`, `agir` / `act` | `chat.send`, `chat.action` |
| `narrar`, `enviarNPC` | `chat.narrate`, `chat.asNpc` com privilégio |
| `rolar` / `roll` | `dice.roll`, retorno validado pelo servidor |
| `sheet`, `myCharacter` | `character.getActive`, `character.readField` |
| `mesa`, `jogadores` | `room.getContext`, `room.listVisibleMembers` |
| Diálogos de entrada e escolha | Modais com campos tipados e respostas limitadas |
| NDB / Lua Forms | JSON Schema, formulários React e store versionado |
| Firecast.Messaging | Event bus com assinaturas limitadas |
| SceneLib | `scene` API restrita a ações autorizadas |
| FireDrive / VHD | Storage privado de recursos da extensão |
| Plugins de ficha, chat e janelas | Registro de componentes, menus e painéis aprovados |

A tabela é um plano de adaptação, não uma promessa de execução de `.rpk` ou `.lfm` sem conversão. Os nomes de campos variam entre fichas. Macros Lua existentes precisam de inventário, mapeamento e testes. Começar pela compatibilidade com os 10–20 comandos mais usados nas suas mesas, antes de tentar reproduzir centenas de funções do SDK.

**Política do runtime:** não usar `eval`, `new Function` ou Lua direto no processo da API. Se Lua for necessário, executar em worker/processo isolado ou WebAssembly com orçamento de instruções, memória, tempo e ações; desativar bibliotecas perigosas (`os`, `io`, `package`, `debug` e carregamento arbitrário); a API externa revalida autorização. A macro não escolhe o resultado do dado nem acessa entidades ocultas.

## 6. Áudio, aparência e acessibilidade

| ID | Comportamento / referência | Implementação independente | Fase |
|---|---|---|---|
| AUDIO-01 | D: conferência por voz [1, 2] | Inicialmente chamada externa; depois WebRTC com servidor TURN/SFU se necessário | P2 |
| AUDIO-02 | D: música e efeitos transmitidos [1, 2, 6] | Playlist autorizada, play/pause/seek e volume local | P1/P2 |
| AUDIO-03 | D: alterações de voz [1, 2] | Web Audio, processamento local e consentimento | P2 |
| UI-01 | D: janelas múltiplas, layout de ficha adaptável [14, 17] | Painéis redimensionáveis, abas, modo janela/desktop | P1 |
| UI-02 | D: personalização de dados e capas [1] | Temas e preferências, visual original | P2 |
| UI-03 | P: acessibilidade | Navegação teclado, leitores de tela, contraste e redução de movimento | P0 |
| UI-04 | P: uso móvel | PWA responsiva; menu inferior, toque, mapa sem mouse | P1 |

Para evitar custos, usar Discord para a voz na primeira versão. Implementar áudio ambiente com arquivos licenciados e controle de volume; não depender de capturar ou retransmitir ilegalmente serviços de streaming. Dados 3D e efeitos são opcionais para desempenho.

## 7. Interface proposta (desktop e mobile)

```text
+-------------------------------------------------------------------+
| Logo próprio | Campanha | Cena ativa | Conexão | Perfil            |
+----------------+---------------------------------+----------------+
| BIBLIOTECA     | Abas: Chat | Mapa | Ficha         | PARTICIPANTES  |
| + Novo item    |                                 | Mestre         |
| > Personagens  | Narrador: descrição da cena     | Jogador 1      |
| > Universo     | NPC: fala                       | PV / recursos  |
| > Mapas        | Jogador: ação                   | Jogador 2      |
| > Missões      | [Resultado do dado]             | Iniciativa     |
| > Mestre       |                                 |                |
| Busca          | [Persona] [Escrever...] [Enviar] |                |
+----------------+---------------------------------+----------------+
| Dados rápidos | Macros favoritas | Ficha ativa | Música / Volume  |
+-------------------------------------------------------------------+
```

O jogador pode alternar mapa/chat sem perder o texto que estava escrevendo. No modo mapa, manter chat em painel auxiliar e abrir ficha em painel acoplado. No celular, substituir colunas por telas de Biblioteca, Chat, Mapa, Ficha e Grupo. Layout próprio, sem copiar a marca, ícones ou artes do Firecast.

## 8. Arquitetura recomendada

### 8.1 Stack para desenvolvimento próprio

| Componente | Tecnologia sugerida | Motivo |
|---|---|---|
| Interface | React + Vite + TypeScript | SPA responsiva e base única para navegador |
| Mapas | React-Konva inicialmente; PixiJS se escala exigir | Canvas e manipulação de objetos; caminho de otimização |
| Editor de texto | Tiptap/ProseMirror | Documento estruturado; sanitização adicional |
| API | Node.js + Fastify, TypeScript | Validação e domínio centralizado |
| Tempo real | Socket.IO ou WebSocket | Presença, eventos, reconexão e sincronização |
| Banco | PostgreSQL | Relações, transações, JSONB e políticas de acesso |
| Autenticação | Supabase Auth ou provedor equivalente | Sessões e recuperação; não reinventar senhas |
| Arquivos | Supabase Storage ou bucket S3/R2 privado | Mídias fora do banco; URLs assinadas |
| Testes | Vitest + Playwright | Regras, integração e testes multiusuário |
| Execução | Docker Compose local; proxy HTTPS em produção | Ambiente reproduzível, migrações e backup |

Não combinar dois sistemas de realtime para a mesma entidade sem necessidade. Na arquitetura principal, API + Socket.IO controlam as mutações e a distribuição de eventos; Supabase pode fornecer autenticação, banco e armazenamento. Para um protótipo mais econômico, usar Supabase Realtime com funções/RPC autorizadas e retirar a API WebSocket separada até precisar dela. Escolher uma abordagem antes de programar.

```text
Navegadores (mestre / jogadores)
        | HTTPS + eventos autenticados
        v
API de domínio + canal realtime
        | validação de papel, objeto e versão
        +----> PostgreSQL (estado, histórico, permissões)
        +----> Bucket privado (mapas, retratos, mídia)
        +----> Motor de dados / macros / regras
        +----> Fila opcional (thumbnails, exportações)
```

### 8.2 Entidades do banco

| Tabela | Campos essenciais |
|---|---|
| profiles | id, display_name, avatar_asset_id, preferences |
| campaigns | id, owner_id, name, system_id, active_scene_id, settings |
| memberships | campaign_id, user_id, role, active_character_id, status |
| invites | campaign_id, token_hash, role, expires_at, revoked_at |
| library_items | id, campaign_id, parent_id, kind, title, owner_id, sort_order, visibility, version |
| item_acl | item_id, subject_id/role, capability, allow/deny |
| assets | id, campaign_id, object_key, mime, bytes, checksum, owner_id |
| journals | item_id, body_json, version |
| characters | id, item_id, campaign_id, template_id, owner_id, data_json, version |
| sheet_templates | id, system_id, version, schema_json, rules_json |
| chat_channels / channel_members | id, campaign_id, type; vínculo de participantes |
| messages / message_revisions | id, channel_id, author_id, persona, type, payload, sequence, timestamp; revisões |
| dice_rolls | id, message_id, expression, individual_results, total, audience, request_id |
| macros / macro_runs | id, scope, owner_id, script_json, version; execução e status |
| scenes | id, item_id, campaign_id, background_asset_id, grid_json, dimensions, version |
| tokens | id, scene_id, character_id, x, y, rotation, size, owner, visibility, data_json, version |
| walls / lights / drawings | id, scene_id, geometria/configuração, visibilidade |
| fog_regions | scene_id, audience, geometry, revealed, version |
| encounters / combatants | campaign_id, scene_id, round, turn, ordem, recursos |
| audit_events | campaign_id, actor_id, event_type, object_id, timestamp, summary |

Usar UUIDs, chaves estrangeiras, índices por campanha e canal, timestamps UTC, exclusão lógica onde pertinente e constraints para impedir relações cruzadas. A audiência deve ser explícita; papéis nunca são aceitos de forma cega do frontend. Guardar arquivos no bucket, não como blobs Base64 em JSON.

### 8.3 API e eventos sugeridos

| Operação | API exemplificativa | Evento |
|---|---|---|
| Entrar em campanha | POST /campaigns/:id/join | member.joined |
| Mensagem | POST /channels/:id/messages | chat.message.created |
| Rolagem | POST /campaigns/:id/rolls | dice.rolled |
| Criar/mover pasta | POST /library; PATCH /library/:id | library.item.changed |
| Alterar ficha | PATCH /characters/:id | character.updated |
| Executar macro | POST /macros/:id/run | macro.run.completed |
| Ativar mapa | POST /scenes/:id/activate | scene.activated |
| Mover token | PATCH /tokens/:id/position | token.moved |
| Revelar região | POST /scenes/:id/fog/reveal | fog.changed |
| Próximo turno | POST /encounters/:id/advance | combat.turn.changed |

Todas as rotas são contratos propostos. Definir schemas de entrada/saída; autenticar assinatura de sessão; checar participação, papel e autorização por entidade; usar `requestId`, `version`, `sequence`, confirmação e reconexão com snapshot. Eventos privados são enviados apenas a destinatários permitidos. Ao conectar, o cliente obtém snapshot autorizado + deltas posteriores; não confia em caches antigos após revogação.

## 9. Segurança, permissões e manutenção

| Operação | Mestre | Jogador | Espectador |
|---|---|---|---|
| Administrar campanha e participantes | Sim | Não | Não |
| Criar pastas e mapas globais | Sim | Por delegação | Não |
| Ler item público | Sim | Sim | Se permitido |
| Ler item secreto do mestre | Sim | Não | Não |
| Editar ficha | Qualquer da mesa | Própria/delegada | Não |
| Mover token | Qualquer da mesa | Próprio/delegado | Não |
| Revelar mapa e controlar iniciativa | Sim | Por delegação | Não |
| Rolar dados e executar macros | Sim | Sim | Conforme mesa |
| Enviar mensagens | Sim | Sim, salvo mute | Conforme mesa |
| Ver mensagens privadas de terceiros | Não por padrão | Não | Não |

Mestre não é administrador global e não deve ganhar acesso automático a conversas privadas alheias. Prever moderação por denúncia com regras transparentes. Se houver co-mestres, criar capacidade explícita de administrar conteúdo secreto compartilhado.

Medidas mínimas: validação de dados, sanitização de HTML, CSP, limite de requisições, sessão segura, upload com verificação de tipo e tamanho, proteção contra acesso direto por ID, controle de arquivos por campanha, backups testados, logs sem segredos, segregação de produção e teste. Não usar chave de serviço Supabase no cliente. Se a API utilizar credenciais privilegiadas, precisa aplicar integralmente autorização própria; RLS serve como defesa adicional quando aplicável. Aplicar LGPD: coletar o mínimo, informar armazenamento e retenção, permitir exclusão/exportação e proteger dados de menores caso abra a comunidade.

**Critérios de desempenho propostos para uma mesa doméstica:** 1 mestre e 5 jogadores, 50 tokens em uma cena, chat com 10 mil mensagens paginado, mapas de até 4.096 × 4.096 inicialmente, operações de texto/token abaixo de 300 ms p95 em rede de teste regional (meta, não benchmark medido). Medir FPS e consumo de memória em notebook e celular. Thumbnails, lazy loading, imagens comprimidas, batching e descarte de eventos intermediários de drag; persistir posição final.

## 10. Hospedagem: como não pagar por Gold

### Opção A — Local e gratuita para desenvolver

Docker Compose no PC: aplicação, API e PostgreSQL, arquivos no volume local. Acesso pelo localhost e testes com duas sessões do navegador. Para grupo remoto, um túnel seguro ou rede privada pode expor o serviço; exige autenticação, HTTPS, avaliação do provedor e PC ligado. Não abrir o banco diretamente na internet. Energia e internet são custos reais.

### Opção B — Protótipo publicado com serviços gratuitos

Frontend estático em hospedagem compatível; Supabase Free para Auth, banco e storage, com RPC/Realtime se escolher essa arquitetura. A página oficial anuncia 1 GB de arquivos no plano Free [20]; limites, pausas, conexões e tráfego precisam ser confirmados antes de publicar. O uso intensivo de mapas e mídia pode excedê-los. Não colocar um servidor Socket.IO permanente em hospedagem puramente estática/serverless que não o suporte.

### Opção C — Self-host estável

Hospedar os containers numa VPS com volume persistente, proxy HTTPS e backups externos; opcionalmente usar R2 para imagens e mapas [21]. Esta é a opção mais previsível quando o grupo depende da aplicação. Custo depende do provedor, região, tráfego e espaço; cotar depois de medir o protótipo. R2 possui franquia mensal gratuita para armazenamento padrão e operações, mas excedentes podem ser cobrados.

**Conclusão financeira:** sem assinatura por funcionalidade é viável; hospedagem sem custo para sempre não é garantida. Priorizar limites operacionais configuráveis (por exemplo, 10 MB por imagem no MVP e cotas de armazenamento), compressão e alerta de consumo. Nunca anunciar armazenamento ilimitado quando depende de cotas externas.

## 11. Reaproveitar código aberto ou começar do zero?

| Projeto | Vantagem | Limitação / decisão |
|---|---|---|
| Firecast GitHub [4] | Exemplos oficiais de macros, plugins e fichas; licença Apache 2.0 no repositório | Não é o servidor/client completo; APIs SDK dependem do Firecast. Usar como referência e portar somente código com licença confirmada. |
| CozyVTT [22] | Web self-host, mapas, luz, névoa, chat, fichas e macros; AGPL-3.0 | Avaliar pastas, texto narrativo, D&D 2024 e migração; fork em rede exige oferta do código correspondente sob AGPL. |
| MapTool [23] | Código aberto, mapas, tokens, chat, iniciativa, macros | Aplicação desktop Java; não é a base ideal se navegador for requisito obrigatório. |
| Fari [24] | Código aberto, experiência de fichas e narrativa | Confirmar estado de manutenção e adequação de combate tático antes de adotar. |
| Tableloom [25] | Base web TypeScript, Canvas/mapas, fichas e dados, self-host | Projeto menor; verificar licença, maturidade, recursos e manutenção. |
| Desenvolvimento próprio | Controle total de UX, chat, biblioteca, SDK e sistema autoral | Mais engenharia, manutenção, segurança e testes. |

**Prova de conceito para escolher:** instalar uma cópia local de CozyVTT, revisar LICENSE e dependências, criar uma campanha de teste, avaliar árvore de pastas, dois clientes, macros, ficha D&D, neblina e exportação. Registrar cada requisito como passa/parcial/falha. Se o código não for adequado às prioridades, abandonar o fork antes de investir em customização. Não considerar nenhuma alternativa como testada nesta pesquisa.

## 12. Roadmap de construção

| Etapa | Entrega | Critério de saída |
|---|---|---|
| 0 — Descoberta | Validar fork versus projeto próprio; decisões técnicas; repositório | ADR de arquitetura e inventário de lacunas |
| 1 — Fundação | Auth, campanha, convites, membros, ACL, banco, Docker | Dois usuários entram e papéis funcionam |
| 2 — Biblioteca e chat | Pastas aninhadas, fichas genéricas, NPC, história, whispers, dados | Jogar uma sessão por texto e recuperar histórico |
| 3 — Mapa básico | Upload, grid, câmera, token, HP, cena ativa, fog manual | Jogar encontro com mapa e 2 clientes |
| 4 — D&D 2024 e macros | Ficha, ataques, recursos, rolagens, iniciativa, macro sequencial | Combate completo com ficha vinculada e macros |
| 5 — Mapa avançado | Paredes, portas, luz, visão, desenhos, medidas | Jogadores não recebem entidades secretas; desempenho aceitável |
| 6 — Ferramentas de mestre | Editor de fichas, handouts, macros estruturadas, exportação, backups | Campanha autoral e restauração comprovada |
| 7 — Expansão | Lua isolado, plugins, voz, dados 3D, comunidade | Segurança, documentação e testes antes de abrir ao público |

Prioridade absoluta: etapas 1–4 constituem o MVP; etapa 5 conclui a paridade de mapa avançado pretendida. Não começar por identidade visual elaborada, marketplace ou dados 3D. A duração não pode ser estimada de forma confiável sem avaliar código-base, disponibilidade do desenvolvedor e escopo de fichas.

### 12.1 Checklist de aceitação

- [ ] Mestre cria duas campanhas e convida dois jogadores sem cobrança.
- [ ] Mestre cria pasta com três níveis, move itens e impede ciclos.
- [ ] Jogador não encontra pasta secreta nem por URL direta, busca ou evento WebSocket.
- [ ] Mestre e jogadores usam chat, NPCs, narração, rolagens e histórico com autores corretos.
- [ ] Usuário não lê canal privado que não integra; sessão revogada deixa de receber eventos.
- [ ] Roll parser rejeita expressões inválidas e abusivas; resultados são gerados no servidor.
- [ ] Mestre ativa cena; ambos os jogadores recebem estado correto e movem somente tokens permitidos.
- [ ] Ao desconectar e reconectar, estado do mapa e chat é recuperado sem duplicar dados.
- [ ] Ficha calcula modificadores, proficiência, CD, CA e perícias; aceita exceções manuais.
- [ ] Macro usa atributos da ficha e rola dados; tentativa de ler ficha alheia falha.
- [ ] HP e barras atualizam no mapa e ficha, sem divergência de valor.
- [ ] Iniciativa avança rodada e turno; mestre pode corrigir empate e ordem.
- [ ] Névoa manual esconde regiões e servidor filtra tokens não revelados.
- [ ] Paredes, portas e luz funcionam em testes geométricos; jogador não recebe notas secretas.
- [ ] Exportação e restauração mantêm árvore, personagens, mapas, macros e referências.
- [ ] Interface funciona no teclado, zoom do navegador e celular sem perda de funções essenciais.
- [ ] Teste completo realizado com perfis separados de mestre, jogador e espectador.

## 13. Migração das suas mesas do Firecast

1. Fazer inventário manual de campanhas, árvores de pastas, personagens, imagens, mapas e macros. Registrar o template e sua versão.
2. Salvar apenas os dados e arquivos que você tem autorização de exportar pelo cliente ou por meios oficiais. A pesquisa não confirmou um exportador integral da campanha.
3. Copiar macros próprias ou devidamente licenciadas; criar uma tabela de dependências de funções e campos `sheet`.
4. Criar importadores independentes para JSON/CSV próprios e, se possível, para dados legalmente exportados. Validar schema, tamanho, referências e versões; nunca executar código importado automaticamente.
5. Migrar primeiro uma pasta, um mapa, uma ficha e três macros. Comparar resultados com o original e validar permissões.
6. Exportar a nova campanha, restaurar em ambiente limpo e só então migrar a mesa inteira.

Não depender de endpoints privados, raspagem autenticada de terceiros, cópia de banco do serviço nem alterações para contornar seu pagamento. A licença Apache do repositório Firecast não concede automaticamente direito de usar conteúdo de terceiros ou a marca. Manter avisos de licença, atribuição CC BY e créditos de assets; revisar licenças arquivo por arquivo.

## 14. Prompt inicial para Codex / equipe de agentes

Use este documento como especificação de produto, mas implemente por etapas. Sugestão de instrução para iniciar o repositório:

> Atue como equipe de engenharia de uma VTT brasileira independente, com foco em RPG por texto, biblioteca hierárquica e D&D 2024. Leia este documento completo. Não tente clonar o Firecast nem contornar seus recursos pagos. Primeiro execute uma análise comparativa de CozyVTT e desenvolvimento próprio: licença, stack, maturidade, chat, pastas, macros, fichas, permissões e mapa. Produza ADR-001 com evidências e decisão. Não adote código sem verificar licenças. Para desenvolvimento próprio, priorize React/TypeScript, PostgreSQL, API de domínio e realtime autorizado. Defina schemas, testes e infraestrutura local reproduzível. Entregue apenas uma fatia vertical por vez: criar campanha, convidar dois usuários, criar pasta e subpasta, postar mensagem, rolar 1d20, mover token próprio e verificar persistência. Use SRD 5.2.1 com atribuição quando incorporar conteúdo. Nenhum dado secreto deve ser enviado a jogadores sem autorização. Não invente testes aprovados: execute, registre saída, pendências e instruções de reprodução. Mantenha PROJECT_STATE.md, ARCHITECTURE.md, BACKLOG.md, TEST_REPORT.md e THIRD_PARTY_NOTICES.md. Não publique em produção sem solicitação explícita.

Papéis de agentes (ou responsabilidades equivalentes): Product Manager prioriza requisitos; UX/UI Designer define interface e acessibilidade; Software Architect define domínio e ADRs; Frontend Developer implementa biblioteca/chat/fichas; Backend Developer implementa API e persistência; Realtime Engineer implementa reconexão e distribuição autorizada; Technical Artist/Game Engineer cuida de canvas, tokens, grid e iluminação; Rules Engineer valida D&D; Security Engineer revisa macros, isolamento e ACL; QA executa testes multiusuário; DevOps cuida de Docker, migrações e backups. Um agente de integração revisa contratos antes de combinar mudanças.

**Primeiro resultado esperado:** um README com setup local, dados de demonstração de uma campanha espacial e testes que mostrem mestre e jogador usando a mesma mesa. Nada de fachada com botões inertes nem funcionalidades declaradas completas sem teste.

## 15. Fontes e rastreabilidade

Consulta: 30/11/2026. Links são referências públicas para conferir os fatos do inventário, não bibliotecas obrigatórias da implementação.

[1] Firecast — planos e recursos: https://firecast.app/pt_br/pricing/

[2] Firecast — funcionalidades: https://firecast.app/pt_br/features/ e https://firecast.app/pt_br/

[3] Firecast — tutoriais de grid: https://firecast.app/pt_br/how-to-use/

[4] Firecast — repositório público, estrutura e licença: https://github.com/rrpgfirecast/firecast

[5] Firecast SDK — macros simples e Lua: https://firecast.app/sdk3/Macros.html

[6] Firecast SDK — Objeto Mesa: https://firecast.app/sdk3/ObjetoMesa.html

[7] Firecast SDK — Objeto Jogador: https://firecast.app/sdk3/ObjetoJogador.html

[8] Firecast SDK — Objeto Chat: https://firecast.app/sdk3/ObjetoChat.html

[9] Firecast SDK — funções de macros: https://firecast.app/sdk3/BibliotecaparaMacrosemLua.html

[10] Firecast SDK — biblioteca e itens: https://firecast.app/sdk3/ObjetoBibliotecaItem.html

[11] Firecast SDK — criação de personagem e segurança: https://firecast.app/sdk3/BibliotecaFirecastRequests.html

[12] Firecast SDK — bibliotecas Lua: https://firecast.app/sdk3/BibliotecasLUA.html

[13] Firecast 8.13 — chat, rolagens e ficha D&D 5e, 13/07/2024: https://firecast.app/pt_br/2024/07/13/firecast-8-13-release-notes/

[14] Firecast — notícias e versões anteriores: https://firecast.app/pt_br/news/ ; versão 8.9: https://firecast.app/pt_br/2023/08/28/firecast-8-9/ ; versão 8.10: https://firecast.app/pt_br/2023/10/30/firecast-8-10/

[15] Firecast SDK — Scene: https://firecast.app/sdk3/ObjetoScene.html ; SceneLib: https://firecast.app/sdk3/BibliotecaSceneLib.html ; grid: https://firecast.app/sdk3/ObjetoSceneGridLayer.html

[16] Firecast SDK — Lua Form / NodeDatabase: https://firecast.app/sdk3/LuaFormeNodeDatabase.html ; NDB: https://firecast.app/sdk3/BibliotecaNDB.html

[17] Firecast SDK 3 — livro 2 e layout adaptável: https://sdk3.firecast.app/

[18] Wizards of the Coast — SRD 5.2.1 e licenças: https://www.dndbeyond.com/srd

[19] RRPG Firecast — histórico de recursos mobile e contatos (material antigo, não comprova paridade atual): https://www.catarse.com.br/rrpg

[20] Supabase — planos e limites: https://supabase.com/pricing ; https://supabase.com/docs/guides/platform/billing-on-supabase

[21] Cloudflare R2 — custos e franquias: https://developers.cloudflare.com/r2/pricing/

[22] CozyVTT — repositório, recursos e AGPL: https://github.com/CheekyChinchilla/CozyVTT

[23] MapTool — repositório: https://github.com/RPTools/maptool

[24] Fari — repositório: https://github.com/farirpgs/fari-app

[25] Tableloom — repositório: https://github.com/daeken/Tableloom

**Decisão final:** construir para a experiência que importa: uma biblioteca que funciona como wiki de campanha, chat narrativo de primeira classe, mapa completo e fichas/macros que qualquer jogador pode usar. O projeto deve ser independente de pagamentos por recursos, com custos de infraestrutura transparentes e liberdade para criar sistemas de RPG próprios.
