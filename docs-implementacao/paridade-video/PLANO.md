# Plano e checkpoint da revisão por vídeo

Pedido: evoluir a implementação existente para os estados demonstrados no vídeo; preservar dados e registrar diferenças. O fechamento 4D é histórico da etapa anterior e não certifica paridade com este vídeo.

1. Auditoria visual completa, inventário timestampado, REA focal de contratos da ficha e catálogo de assets. Artefatos pessoais brutos somente em storage ignorado.
2. Correções imediatas: catálogo no servidor com Minhas/Participo, privacidade/busca/paginação/contagem; remover apresentação fictícia de recursos/presença. Identificar seed e dependências sem excluir registros.
3. Estrutura visual, navegação, cartões e mesa: antes/depois sintético em1920×990 e867×465; árvore, modais, participantes, chat e espaço de combate.
4. Ficha demonstrada: persistência estruturada validada das sete abas, proteção de campos privados/revisões e interface funcional. Mudanças aditivas em migration apenas no freecast_test; aplicação em desenvolvimento documentada e pendente.
5. Mapas: ferramentas verticais e propriedades em modal, reaproveitando canvas/ACL/realtime4B/4C; não alegar iluminação/portas/colisão/plugins.
6. Evidence Collector: testar proprietários distintos, catálogo privado, presença/reconexão, ficha/mapa/reload/ACL/console; regressões afetadas e build. Não executar PHPUnit concorrendo com browser na mesma base.
7. Reality Checker: revisão baseada nas evidências, lacunas explícitas, instruções curtas e resultado de cada teste realmente executado.

## Preservação obrigatória

- Nenhum seed/reset/fresh/setup/keygen em `freecast`; não alterar `.env`, APP_KEY, storage privado, senhas, membros ou configuração de outros projetos.
- Novos testes usam guardas PHP e scripts existentes, PostgreSQL exatamente `freecast_test`, storage exclusivo e CSRF ativo em ambiente validation. Nenhum túnel.
- No máximo um subagente ativo; um editor por vez. Perfis instalados lidos e aplicados sequencialmente: Backend Architect → Frontend Developer → Backend Architect/ficha se necessário → Frontend Developer/ficha → Evidence Collector → Reality Checker.
- Limpeza de dados demonstrativos somente após autorização específica; proposta em [DADOS-REAIS.md](DADOS-REAIS.md).

## Checkpoint atual

- Mídia localizada, vídeo decodificado integralmente, amostragem visual de todos os segundos e menus ampliados; inventário e matriz iniciais preparados.
- Backend Architect implementou contrato do catálogo e confirmou **7 testes /207 assertions**, isolados; sem migration ou escrita no desenvolvimento.
- Frontend Developer capturou baseline sintético no servidor isolado antes das alterações visuais e assumiu a interface.
- REA6.5.0 realmente usado por MCP stdio efêmero, sem reconfigurar instalação; inventário do pacote DnD5 estático, complementado por leitura de bindings. Nenhum runtime Delphi/GUI/Lua presumido.
- Ficha detalhada implementada e smoke individual aprovado em 20/10/2026: sete abas, persistência após reload, escolha explícita do modelo e viewport reduzido. Resultado e limites em [CHECKPOINT-FRONTEND.md](CHECKPOINT-FRONTEND.md).
- Evidence Collector concluiu a rodada integrada: **69 testes backend/870 assertions**, build oficial e **13 cenários browser distintos aprovados**, em invocações separadas. Catálogo com dois proprietários, presença real de três contexts, documento privado/reconexão/reatribuição, árvore/cancelamento e regressões 4A–4D/realtime. Antes/depois conferidos em 1920×990 e867×465. Falhas e correções de roteiros/esperas, resultados e limites em [VALIDACAO.md](VALIDACAO.md), transcrição real em [RESULTADOS-EXECUTADOS.md](RESULTADOS-EXECUTADOS.md).
- Build local restaurado pelo agente principal em 20/10/2026 e configuração cliente 8082 conferida, sem `public/hot` ou cliente 8084. [Revisão final Reality Checker](REVISAO-FINAL.md) concluída por inspeção de fontes, testes e evidências reais: rodada funcional validada, objetivo integral de fidelidade ainda aberto. Persistem diferenças de navegação/menus, ficha modal/métricas/arte, propriedades do mapa e capacidades não implementadas. **Paridade 1:1 não concluída.** Migration da ficha continua pendente no desenvolvimento; nenhuma recuperação/limpeza de contas/mesa foi presumida.
