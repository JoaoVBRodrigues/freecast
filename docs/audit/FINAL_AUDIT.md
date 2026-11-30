# Relatório do ciclo de recuperação

Continuação em [Relatório do Ciclo 2](CYCLE_02_REPORT.md).

30/11/2026. O Freecast voltou a rodar com banco de teste isolado. O ciclo entrega convites revogáveis de uso único, rolagem com vantagem/desvantagem, correções na exibição de chat e na seleção de tokens durante a sincronização.

## A–B. Estado de entrada e mudanças

O repositório continha uma VTT Laravel/Vue com persistência PostgreSQL, sessão, Reverb, campanha, biblioteca de imagens, mapa, fichas manuais e iniciativa. Abrir o endereço copiado pelo botão de convite exigia vínculo com a mesa. O parser aceitava a soma de todos os dados. O chat comparava IDs vindos de duas tabelas diferentes e agrupava por comando, o que podia retirar cartões distintos da tela. A [auditoria inicial](INITIAL_AUDIT.md) registra baseline e histórico.

Agora o mestre pode emitir um link por convidado, revogar links ativos e consultar validade. O token aleatório tem digest persistido, aceite transacional, expiração de 24 horas e associação de jogador. O convidado entra ou se cadastra e confirma a associação. `DiceExpression` aceita `kh` e `kl` em chat e macros, com os dados originais e os mantidos. A interface identifica cartões de mensagem e de rolagem separadamente e mantém ações distintas da mesma macro. A [arquitetura](../architecture/ARCHITECTURE.md) descreve a decisão e a gramática. O ciclo usa a pilha existente e nenhuma dependência nova.

O benchmark encontrou consultas repetidas na leitura do histórico e da cena. O histórico de 50 mensagens sem anexo reduziu de **104 para 4 consultas**. A projeção de 100 tokens para jogador reduziu de **209 para 11 consultas**, preservando a política de visibilidade. [Medição reproduzível](../testing/PERFORMANCE_REPORT.md).

## C. Estado por módulo

| Módulo | Antes | Agora e evidência | Pendente |
|---|---|---|---|
| Autenticação | Cadastro, login, recuperação e perfil | Suíte PHP, continuidade de cadastro com link | Apelido/avatar separado e ensaio de e-mail real |
| Campanhas | Criação, catálogo, entrada pública/por senha | Link privado de jogador, aceite e revogação | Edição, co-mestre, espectador e banimento |
| Chat | Público, privado, narração e histórico | Cartões preservados durante execução de macro. Integração multiusuário | Persona, ação/pensamento distintos, grupo, busca/exportação |
| Biblioteca | Imagens privadas, busca local e pastas | Upload e acesso em testes de mapa | Documentos, handouts, tipos unificados |
| Pastas | Hierarquia básica de imagens | Evidência histórica de subpastas | Mover, validar ciclos, ACL herdada extensível |
| Mapas e tokens | Cenas, upload, grid e movimento | Projeção e integração multiusuário cobertas | Variantes avançadas de grid, ferramentas e visão |
| Dados | Expressão aritmética persistida | `kh`/`kl` implementados. Cartão com resultados mantidos | Rolagens secretas/ao mestre, semântica de teste |
| Ficha D&D | Genérica e formulário manual `dnd5` | Contrato e projeção cobertos em PHP | D&D 2024, CA, perícias, magia e rolagem para chat |
| Macros | Texto por etapas, pessoal e compartilhada | Resultados de várias etapas no chat | Parâmetros, variáveis, integração com ficha e recursos |
| Iniciativa | Ordem manual, rodada e turno | Combate, vínculo de PV e estado testados | Rolagem de iniciativa, dano regulamentado |
| Névoa | Manual, projeções filtradas | Entidades ocultas e permissões cobertas | Sigilo dos pixels do fundo, visão individual |
| Iluminação | Geometria privada importada | Dados persistidos para mestre | Iluminação e portas funcionais |
| Multiplayer | Eventos, outbox, presença e reconexão | Três contextos em loopback | Dispositivos externos e sessão prolongada |
| Segurança | Políticas, CSRF, ACL, mídia privada | Novas operações autorizadas e teste de negação de acesso | Revisão de operação das contas e cobertura de concorrência dos convites |
| Hospedagem | PostgreSQL em Docker e roteiro de piloto | Execução local e alternativas documentadas | Piloto online e implantação estável em ambiente real |

## D–F. Agentes, ferramentas e testes

O Backend Architect foi usado na implementação de convites pelo agente de execução. API Tester auditou política e lacunas de acesso. Evidence Collector conferiu asserções do roteiro de 36 etapas e evidências históricas. Reality Checker avaliou o código novo, registrou a falha de identidade dos cartões e confirmou que a cobertura integral do MVP continua pendente. Performance Benchmarker preparou o ensaio de leituras sintéticas. A coordenação, integração e documentação ficaram na sessão principal. [Definições de especialidade](https://github.com/msitarzewski/agency-agents).

Foi utilizado Playwright MCP para navegação/capturas, Playwright CLI para cenários de regressão, Context7 para Laravel e Vue, PHP/PHPUnit/Pint, npm/Vite, Git, Docker, PowerShell e a documentação pública. Reverse Engineer Anything era opcional e ficou fora desta rodada. [Relatório de testes e evidências](../testing/TEST_REPORT.md) · [Benchmark](../testing/PERFORMANCE_REPORT.md).

## G–H. Uso para jogo e pendências

| Pergunta | Resposta no ambiente local |
|---|---|
| Criar campanha? | SIM. O fluxo de criação e catálogo está operacional. |
| Convidar amigos? | SIM para contas autorizadas com acesso à instância. Link privado por jogador, de uso único e revogável. |
| Interpretar pelo chat? | SIM. Mensagem pública/privada e narração persistem. Persona dedicada permanece pendente. |
| Utilizar pastas? | PARCIAL. Subpastas de imagens existem. Documentos e movimentação ficam pendentes. |
| Utilizar mapa e mover tokens? | SIM. Mestre ativa a cena e usuários autorizados movem tokens. |
| Utilizar ficha D&D 2024? | PARCIAL. Ficha manual dnd5 e ficha genérica existentes. Automação e versão 2024 explícita pendentes. |
| Criar macros? | SIM para sequências de texto e dados com escopo pessoal ou compartilhado. |
| Realizar combate? | PARCIAL. Ordem, rodada, turno e PV funcionam. Rolar iniciativa e aplicar efeitos de regras pendem. |
| Salvar progresso e jogar simultaneamente? | SIM nos fluxos locais exercitados, com persistência e reconexão. |
| Hospedar online? | NÃO VERIFICADO neste ciclo. Existe procedimento de piloto e opções de implantação. |

As lacunas **críticas e altas** são documento privado na biblioteca, ficha D&D 2024 com rolagens, e completar o roteiro de 36 passos. **Média** inclui automações de chat e macros, mapas avançados, acessibilidade, backup e testes de concorrência. **Baixa** inclui Lua, voz, dados 3D e comunidade pública. A [matriz](../FEATURE_MATRIX.md) detalha dependências e critérios por ID.

## I–J. Execução e continuação

Consulte o [README](../../README.md) para PHP 8.2 com PDO PostgreSQL e GD, Node 22, Docker e os comandos para servidor, Reverb, fila e scheduler. O ambiente usa as chaves de `.env.example` sem valores de produção no relatório. Na instalação existente, faça backup verificável e aplique a migration aditiva de convites antes de usar a tela. A entrada normal é `http://127.0.0.1:8000`. Para teste, siga o [executor isolado](../../docs-implementacao/ENTREGA-4D.md#repetir-os-testes) e use o cadastro na instância local de validação. Para jogar com pessoas de fora do PC consulte [opções de hospedagem](../deployment/DEPLOYMENT_GUIDE.md).

> Leia docs/PROJECT_STATE.md e a matriz LIB-01/04/05/08/11. Implemente documento simples em pasta/subpasta com autorização efetiva na API e nos eventos. Valide criação, leitura após recarga e bloqueio para dois jogadores no ambiente PostgreSQL/Playwright isolado. Preserve o fluxo de imagens e atualize o relatório de testes.
