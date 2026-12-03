# Freecast · Relatório do Ciclo 6

## A. Resumo

O Ciclo 6 partiu de `23e81b8` com o workspace limpo. O foco do beta passou a ser jogar com os recursos existentes. As etapas 43–46 do roteiro histórico foram adiadas por decisão do proprietário. O editor atual e a geometria importada de DD2VTT continuam no escopo de compatibilidade.

## B. Evolução da matriz

Os 79 IDs receberam triagem de release independente do estado funcional. DICE-05 passou de PARTIAL a VERIFIED após testar audiência de rolagens, persistência, replay e recarga em três sessões. A matriz passou a 4 VERIFIED, 52 PARTIAL, 6 IMPLEMENTED_UNTESTED e 17 NOT_IMPLEMENTED. [Matriz](../FEATURE_MATRIX.md).

## C. Funcionalidades

- **SHEET-07/08 e COM-03.** Dano em concentração ativa cria uma solicitação por comando. O painel mostra a fila e a CD da primeira solicitação. A reversão remove a solicitação do dano revertido. A falha, o fim ou a substituição da concentração cancelam solicitações restantes na trilha de mestres. O `pending_dc` de saves anteriores ainda representa uma solicitação. A CD segue a regra de Constituição após dano do SRD 5.2.1. [SRD](https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf#page=179).
- **SHEET-07.** Uma magia salva, preparada e marcada como ritual pode ser conjurada sem ocupar espaço. A ficha e o cartão informam os 10 minutos adicionais. A passagem de tempo continua na condução do mestre. [SRD](https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf#page=104).
- **CHAT-05/06 e DICE-05.** O compositor permite selecionar audiência de `/r`. Rolagens restritas usam replay autorizado, com vínculo à participação para entregas pessoais. A audiência de mensagens narrativas e o painel de grupos ainda usam os fluxos anteriores.
- **MAP-07.** O controle de névoa informa ao mestre que jogadores com acesso ao mapa recebem a imagem de fundo integral. Entidades privadas continuam filtradas na projeção.
- **ROOM-02/03.** O proprietário pode alterar nome, sistema, descrição, senha e visibilidade. O mesmo painel permite gerenciar co-mestres, revogar acesso e bloquear reentrada por catálogo ou convite. Operações usam revisão e recibo. Espectador e mute seguem pendentes.
- **LIB-08.** O editor ganhou prévia, títulos, listas, ênfase, tabelas e feedback. O renderizador Vue mantém HTML como texto e resolve mídia na lista autorizada. A biblioteca conserva o comando de movimento existente.

Ataques mágicos integrados, efeitos sustentados, automação mais ampla de condições e ações adicionais de macro seguem no backlog aplicável.

## D. Testes

O baseline PHP passou com 133 testes e 1.668 asserções. O build de baseline passou. O primeiro teste focado de concentração, rituais e audiência passou com 9 testes e 219 asserções. [Relatório de testes](../testing/TEST_REPORT.md).

A suíte final passou com **141 testes PHP e 1.891 asserções**. O build Vue/TypeScript/Vite passou e manteve o aviso de tamanho do chunk principal. Os testes operacionais confirmaram as recusas de startup inseguro do beta e a propagação de falhas dos comandos isolados.

**Chromium passou 11 cenários em 11,1 minutos.** Foram oito regressões e três cenários do Ciclo 6. A suíte de magias também validou o ritual com o espaço já gasto, a fila de dano após recarga e a reversão. Dois comandos concorrentes de cura produziram uma mutação. [Concentração](ciclo6-concentracao-pendente.png) · [Papéis na mesa](ciclo6-papeis-da-mesa.png) · [Prévia de documento](ciclo6-previa-tabela.png).

## E. Roteiro do beta

O histórico do Ciclo 5 conserva 46 de 50. O Ciclo 6 reaprovou os cenários que sustentam as 46 etapas aplicáveis em cobertura consolidada. A aplicação ao beta conserva os números 01–42 e 47–50, com 43–46 em DEFERRED. O cenário único de 46 etapas permanece `NOT_RUN`. [Roteiro](../testing/BETA_ACCEPTANCE.md).

## F. Segurança

Os testes usam `freecast_test` e armazenamento exclusivo. `migrate:status` confirmou que as três migrations do Ciclo 5 e a migration de banimento do Ciclo 6 estavam pendentes no desenvolvimento. O banco e a mídia de desenvolvimento foram preservados e a APP_KEY permaneceu a mesma.

A revisão independente apontou riscos em previews reservados, recibos de rolagens restritas e execução de binário em cache. Os previews reservados passaram a sincronizar após salvar. Recibos restritos retornam somente confirmação. O launcher registra a impressão digital do executável Caddy extraído da versão verificada e confere o cache antes de executar.

O ensaio de integridade restaurou 39 tabelas, 929 linhas, 30 sequências e 155 arquivos privados sintéticos, com comparação por conteúdo e SHA-256. Em duas tentativas do smoke funcional, o mestre abriu a mesa e o mapa, viu o token vinculado e conferiu o PNG servido pela cópia. O cenário completo parou antes de aprovar recarga e autorização. A terceira tentativa parou durante o login. Os ambientes descartáveis foram encerrados. [Runbook](../deployment/BETA_RUNBOOK.md#backup-e-recuperação).

## G. Performance

O benchmark local passou com 38 asserções. As contagens ficaram em 4 consultas para cada leitura de chat, 6 para biblioteca e 11 para cena. O bundle principal terminou em 598,95 kB minificados. Latência externa e carga de campanha longa seguem pendentes. [Medições](../testing/PERFORMANCE_REPORT.md).

## H. Agentes e ferramentas

Houve delegação de audiências e biblioteca, administração de sala, preparação operacional e ensaio de restauração. O Reality Checker examinou o acesso, o transporte, o launcher e os critérios de prontidão. A integração e os testes de concentração, rituais e isolamento foram coordenados na sessão principal. Context7 foi consultado sobre casts JSON e transações Laravel. Usamos o SRD 5.2.1 sob CC BY 4.0 para as regras. [Fonte e licença](https://www.dndbeyond.com/srd).

## I. Como iniciar o Freecast

Use o README para o modo de desenvolvimento e o executor `Run-Part4ATests.ps1` para testes isolados. No ambiente de beta configurado, entre como mestre, crie uma mesa privada e abra **Convidar jogadores**. Crie um link individual por jogador. Cada convidado entra com a própria conta e aceita o convite. [README](../../README.md) · [Guia de implantação](../deployment/DEPLOYMENT_GUIDE.md).

## J. Hospedagem

Piloto privado requer instância e credenciais próprias, HTTPS/WSS e autorização específica para publicar. O preflight recusou um PostgreSQL efêmero de beta com schema vazio e aprovou a mesma instância após as migrations. O contêiner descartável foi removido. A infraestrutura externa de uma campanha real permanece sem execução. [Runbook](../deployment/BETA_RUNBOOK.md) · [Checklist](../deployment/BETA_CHECKLIST.md).

## K. Posso jogar com meus amigos?

A validação em loopback cobre os fluxos consolidados de mesa, ficha, chat e combate descritos no roteiro. A prontidão de campanha pela internet depende do piloto em HTTPS/WSS e da recuperação funcional.

## L. Bloqueadores reais do beta

- Exportação e importação portátil pela interface. O ensaio de snapshot precisa completar a abertura, recarga e autorização na mesma execução sobre a cópia restaurada.
- Cenário integrado das 46 etapas aplicáveis e sessão de campanha completa em dispositivos independentes.
- Exercício do piloto autorizado com validação de convite, reconexão, backup e rollback.

## M. Backlog pós-beta

Paredes, portas, luz, sombras, oclusão, visão individual, exploração e proteção seletiva dos pixels. Também ficam para depois Lua, SDK completo, voz, música, dados 3D e sistemas autorais avançados. [Roadmap](../ROADMAP.md).

## N. Próxima ação do usuário

A próxima mesa externa depende da seleção de um ambiente privado próprio e da aprovação explícita do piloto. A abertura local usa os comandos do README e o fluxo de convites da mesa.
