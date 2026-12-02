# Roadmap e backlog

O Ciclo 3 acrescentou ataques com armas, dados de vida, descansos, consumo de recursos e espaços de magia, dano por cartão e reversão de PV. O chat passou a carregar páginas anteriores pela interface. O [relatório do ciclo](audit/CYCLE_03_REPORT.md) documenta evidências e lacunas.

Cada fatia usa os critérios de aceitação da [matriz](FEATURE_MATRIX.md). A ordem responde às lacunas encontradas no Freecast.

| Ordem | Prioridade e IDs | Entrega | Evidência de saída |
|---|---|---|---|
| 1 | P0 · ROOM-01/09, DICE-04 | Link de convite e rolagens com manter maior/menor. | Testes de aceitação de convite e chat com três contextos, expiração, revogação e recarga. |
| 2 | P0 · LIB-01/02/04/05/08/11 | Documento simples e hierarquia com privacidade efetiva. | Mestre cria pasta, subpasta e nota privada. Dois jogadores autorizados recebem apenas recursos válidos. Reparenting rejeita ciclos e preserva visibilidade. |
| 3 | P0 · SHEET-01/04/05/07, DICE-05, COM-01/02 | Versão D&D 2024 explícita e rolagem por perícia. | Preservar fichas antigas, testar cálculo e mostrar rolagem de ficha no chat. Confirmar iniciativa e dano repercutindo em token e ficha. |
| 4 | P0 · SHEET-07/08, COM-01/03 | Condições e concentração com remoção e auditoria. | Aplicar e remover uma condição autorizada, reconciliar revisão e comprovar visibilidade em três sessões. |
| 5 | P0 · CHAT-02/03/04/05/07, ROOM-04 | Personagem ativo, NPC e compositor por persona. | Exercitar fala, ação e pensamento com autoria validada, recarga e isolamento. |
| 6 | P0 · ROOM-02/03, UI-03, §5 | Configuração de mesa, ciclo de participante, macros de texto e acessibilidade essencial. | Papéis coerentes, macro limitada às capacidades do executor, fluxo por teclado. |
| 7 | P1 · MAP-07/08/09/12/15, LIB-12 e §9 | Visão e portas, exportação, backups e medidas de escala. | Filtrar dados por observador, testar restauração e medir gargalos sob mesmas condições. |
| 8 | P2 · SHEET-09/10, AUDIO, DICE-03 e §5 | Sistemas autorais, formatos, voz, plugins Lua isolados e cosméticos. | Schema versionado e integridade de importação, permissões e limites antes da publicação. |

## Continuidade após o Ciclo 5

1. Implementar paredes e portas antes de luz e visão. Aplicar a política de projeção no servidor e testar acesso direto, replay e WebSocket para observadores com visões distintas. MAP-07/08/09/15, etapas 43–46.
2. Ampliar a automação com alvos, duração e término de efeitos sustentados e audiências revogáveis. SHEET-07/08, COM-03, CHAT-05/06 e LIB-11.
3. Ampliar as macros estruturadas v1 com ações de ataque, recursos e efeitos. Reaproveitar os serviços existentes com revisão e recibo. §5, DICE-01, SHEET-07 e COM-03.
4. Consolidar a cobertura de 50 etapas e preparar o piloto com convites, HTTPS/WSS e restauração verificada em ambiente próprio. LIB-12, ROOM-03/05/09 e §9.

## Histórico do Ciclo 4

- Condições nativas/personalizadas e concentração possuem persistência, revisão, audiência, replay e testes PHP focados.
- Personagem ativo por matrícula, marcação de NPC e tipos de chat por ação/pensamento/persona possuem persistência e testes PHP focados.
- No Ciclo 4C, `characters.spec.ts`, `cycle2.spec.ts` e `cycle3.spec.ts` voltaram a passar. A reconciliação de ficha, arraste e eventos foi revisada. [Relatório](audit/CYCLE_04C_REPORT.md).
- Efeitos de magia, turnos coletivos, grupos privados, biblioteca unificada e mapa avançado permanecem pendentes.

Primeiro marco jogável com cobertura integral exige executar as 36 etapas do pedido com duas contas de jogadores independentes e registrar cada lacuna. O [relatório final do ciclo](audit/FINAL_AUDIT.md) documenta o que foi evidenciado até aqui.
