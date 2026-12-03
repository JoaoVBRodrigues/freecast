# Aceitação do beta privado do Freecast

Use três sessões Chromium independentes em uma mesa com acesso por convite. Anote papel, viewport, revisão do código, estado e evidência de cada etapa. As etapas 43–46 conservam a numeração histórica e estão **DEFERRED**. O beta tem 46 etapas aplicáveis.

| Etapas | O que o cenário integrado precisa comprovar |
|---|---|
| 01–04 | Cadastrar e entrar como mestre, criar campanha privada e aceitar convites em duas sessões de jogadores. |
| 05–09 | Criar e atribuir ficha, cadastrar uma arma, um recurso e uma magia preparada. |
| 10–15 | Selecionar personagem ativo, enviar fala, ação e pensamento, interpretar NPC e narrar como mestre. |
| 16–18 | Criar documento e pasta, mover um item e abrir mapa e ficha vinculados à árvore. |
| 19–21 | Compartilhar handout com um jogador, conferir o isolamento e recolher em sessão aberta. |
| 22–26 | Criar grupo privado, testar mensagem privada, rolagem pública e restrita e confirmar audiência em três sessões. |
| 27–30 | Criar mapa, posicionar token, vincular ficha e iniciar combate com iniciativa. |
| 31–34 | Rolar ataque e dano, aplicar dano com permissão e observar atualização de PV na ficha e no token. |
| 35–38 | Aplicar condição, conjurar, gastar recurso e resolver concentração. |
| 39–42 | Executar macro com ficha, descansar, conferir recuperação e reverter alteração de PV. |
| 47–50 | Recarregar estado, reconectar jogador, paginar histórico e confirmar recusa a ação sem permissão. |

## Evidência e prontidão

- Registre o roteiro histórico de 50 etapas, a cobertura entre suítes e o cenário integrado de 46 em campos separados. Use `PASS`, `FAIL`, `BLOCKED` ou `NOT_RUN` para cada resultado aplicável.
- Testes complementares do beta incluem concorrência de comandos, revogação em sessão aberta, recuperação de campanha pela interface, HTTPS/WSS, convite e reconexão em dispositivos independentes.
- O histórico do Ciclo 5 conserva 46 de 50. As oito regressões do Ciclo 6 reaprovam a cobertura de 46 de 46 em múltiplos cenários. O cenário único de beta tem estado NOT_RUN. [Ciclo 5](../audit/CYCLE_05_REPORT.md) · [Ciclo 6](../audit/CYCLE_06_REPORT.md).
