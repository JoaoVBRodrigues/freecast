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

## Prioridades para o beta privado

O [relatório do Ciclo 7](audit/CYCLE_07_REPORT.md) acompanha os bloqueadores do release. A portabilidade de `LIB-12` segue o recorte de ZIP do Freecast, com validação funcional e de privacidade da cópia. A infraestrutura externa depende de autorização para o piloto.

1. Fechar as lacunas de uso em concentração, magias e condições. SHEET-07/08 e COM-03.
2. Consolidar audiências, macros declarativas, organização da biblioteca e gestão de campanha e participantes. CHAT-05/06, DICE-05, §5.2, LIB-01/05/11 e ROOM-02/03.
3. Estabilizar mapa, token, névoa manual, régua e importação DD2VTT. Testar autorização nas projeções, no replay e no acesso à mídia. A névoa manual protege a projeção de entidades, enquanto um jogador autorizado a abrir o mapa recebe a imagem de fundo integral. MAP-01/05/07/12–16.
4. Preservar a recuperação e a aceitação integradas já comprovadas e validar HTTPS/WSS antes do piloto autorizado. LIB-12, ROOM-03/05/09 e §9.

### Pós-beta

As etapas 43–46 do roteiro histórico ficam adiadas. Esse escopo inclui paredes, portas, luz, sombras, oclusão, visão individual e exploração por jogador. A importação DD2VTT conserva os dados geométricos e a política atual de privacidade. Lua, SDK completo, voz e dados 3D também ficam para depois do beta.

## Histórico do Ciclo 4

- Condições nativas/personalizadas e concentração possuem persistência, revisão, audiência, replay e testes PHP focados.
- Personagem ativo por matrícula, marcação de NPC e tipos de chat por ação/pensamento/persona possuem persistência e testes PHP focados.
- No Ciclo 4C, `characters.spec.ts`, `cycle2.spec.ts` e `cycle3.spec.ts` voltaram a passar. A reconciliação de ficha, arraste e eventos foi revisada. [Relatório](audit/CYCLE_04C_REPORT.md).
- Efeitos de magia, turnos coletivos, grupos privados, biblioteca unificada e mapa avançado permanecem pendentes.

Primeiro marco jogável com cobertura integral exige executar as 36 etapas do pedido com duas contas de jogadores independentes e registrar cada lacuna. O [relatório final do ciclo](audit/FINAL_AUDIT.md) documenta o que foi evidenciado até aqui.
