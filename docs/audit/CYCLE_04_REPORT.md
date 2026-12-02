# Relatório do Ciclo 4

## Estado

Data: 30/11/2026 a 01/12/2026.

O Ciclo 4 começou no HEAD `3e73cdc` com 117 testes PHP e 1273 asserções históricos no ambiente de desenvolvimento. O baseline foi recuperado do código e não da memória da sessão anterior.

## Entregas implementadas

- Migration aditiva para condições e concentração.
- Aplicação, remoção, duração e expiração de condições nativas/personalizadas.
- Visibilidade pública ou mestre, revisão, origem, efeitos estruturados e replay.
- Concentração por personagem, substituição, teste autoritativo de Constituição e intervenção do mestre.
- Migration aditiva para NPC e personagem ativo por matrícula.
- Ativação persistente de personagem/NPC e autoria por persona no chat.
- Tipos de chat público, narração, privado, ação e pensamento.
- Controles Vue na ficha e no compositor da sala.
- Backup PostgreSQL antes das migrations no banco de desenvolvimento.

## Validação real

- Baseline PHP: 119 testes e 1309 asserções aprovadas em `freecast_test`.
- Build: `npm.cmd run build` aprovado com type checking. Aviso de bundle acima de 500 kB mantido.
- Migrations: quatro migrations pendentes aplicadas em `freecast`, incluindo as migrations novas; todas aparecem como `Ran`.
- Playwright isolado: Apache em 8014, Reverb em 8084 e worker iniciados. `/login` respondeu 200.
- Browser: `characters.spec.ts` e `cycle3.spec.ts` falharam em 2 cenários ao não reapresentar personagens na lista da UI.
- Ciclo 4B: `characters.spec.ts` passou em 1 cenário com três contexts.
- Ciclo 4B: `cycle2.spec.ts` falhou no drag de pasta Rascunhos→História.
- Ciclo 4B: `cycle3.spec.ts` falhou no fluxo de descanso por conflito de revisão.
## Ciclo 4B — recuperação parcial

- Causa da primeira regressão: `CharacterPanel.refresh` não garantia atualização mais recente em contexts distantes; a projeção HTTP estava correta.
- Correção: remoção da resposta antiga por geração, polling curto para snapshot, e recarga curta das camadas do mapa.
- `characters.spec.ts` reaprovado em 1 cenário/3 contextos, com PV, vínculo, privacidade, reconexão e atualização da cena.
- `CharacterPanel` sincroniza revisão/PV da ficha aberta sem substituir o conteúdo editado.
- Editor de mapa recarrega `layers` periodicamente como fallback de evento perdido.
- Sala reconcilia eventos periodicamente como fallback sem incluir dados privados.
- Cycle 2/3: ainda falham após a recuperação principal:
  - `cycle2.spec.ts` não move Rascunhos para História no drag verificado.
  - `cycle3.spec.ts` não conclui o fluxo de descanso por revisão/ação, e não repetiu integralmente a aprovação anterior.

Os falhos browser não são aprovados. PHP confirma os dados e políticas, mas a correção da regressão de projeção/reapresentação é bloqueadora para declarar condições, concentração e personas verificadas integralmente.

## Matriz

Alterações conservadoras:

- `ROOM-04`: NOT_IMPLEMENTED para PARTIAL.
- `CHAT-02`: PARTIAL, ampliada por ação/pensamento/persona.
- `CHAT-03`: NOT_IMPLEMENTED para PARTIAL.
- `COM-03`: PARTIAL, incluindo condições persistentes.
- `SHEET-08`: PARTIAL, incluindo condições persistentes.

Nenhum requisito foi marcado VERIFIED apenas por código ou teste unitário.

## Pendências críticas

1. Investigar por que personagens deixam de reaparecer nos dois cenários Chromium.
2. Validar concentração e condições pela interface em três contexts.
3. Implementar efeitos de magia reutilizáveis.
4. Implementar iniciativa coletiva e controle de turnos.
5. Implementar grupos privados.
6. Consolidar biblioteca, mapas e macros.

## Próxima sessão

Retomar pela falha do drag de pastas em `LibraryFolders/CampaignDocuments` e pela revisão stale no descanso em `Dnd2024Recovery/CharacterPanel`. Corrigir o primeiro PATCH recebido pelo servidor e o revision efetivo da ação curta. Reexecutar `characters.spec.ts`, `cycle2.spec.ts` e `cycle3.spec.ts` antes de avançar.
