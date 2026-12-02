# Estado do Freecast

Referência de retomada em 1/12/2026. O produto mantém Laravel 12, Vue 3, PostgreSQL, Reverb e Konva. O Ciclo 4C começou em `3e73cdc` com alterações locais dos Ciclos 4 e 4B. [Relatório do Ciclo 4C](audit/CYCLE_04C_REPORT.md).

## Mudanças desta rodada

- **Ciclo 4C.** A biblioteca busca a revisão autorizada antes de confirmar o movimento quando a árvore chega primeiro. O painel de ficha preserva rascunhos durante mudanças remotas e aguarda o snapshot da revisão salva antes de liberar a próxima ação. As três regressões anteriores passaram, incluindo o arraste de Rascunhos para História e o descanso após a conjuração. [Análise](audit/CYCLE_04_REGRESSION_ANALYSIS.md).
- **Sincronização e personas.** Lacunas do WebSocket acionam recuperação ordenada. O compositor atualiza a persona ativa com o snapshot autorizado e a reatribuição revoga a seleção anterior. Detalhes de condição permanecem na audiência dos mestres, e a mesa busca a projeção atual. O cenário dedicado validou condições, concentração, personas e reconexão em três contextos.

- **Ciclo 4 — continuidade parcial.** Foram adicionadas condições nativas/personalizadas, concentração com teste de resistência 2024, personagem ativo por matrícula, NPC controlado pelo mestre e tipos de mensagem ação/pensamento com autoria por persona. A migração aditiva foi aplicada no desenvolvimento após backup. O baseline PHP passou com 119 testes e 1309 asserções. O build passou. A regressão Playwright de personagens/combate falhou em 2 cenários ao não reapresentar personagens na UI; está registrada como pendência, não como aprovação.
- **Ciclo 4B — recuperação parcial.** `characters.spec.ts` passou em três contexts após corrigir a reconciliação de personagens e da lista de tokens. Cycle 2/3 permaneceram com falhas independentes: arraste de `Rascunhos` para `História` e descanso/revisão da ficha. Não foram marcados como aprovados.

- **Armas.** Na ficha D&D 2024, abra **Armas e ataques**, cadastre arma, dados e tipo de dano, então salve. Reabra a ficha para atacar normalmente, com vantagem, desvantagem ou ajuste personalizado. Dano, crítico e dano adicional têm botões separados. Os cartões chegam ao autor e aos mestres.
- **Descansos, recursos e magias.** Cadastre dados de vida por classe. Nas abas **Contadores** e **Magias**, configure reposição, magias preparadas e espaços. Após salvar, abra **Dados de vida, descansos e recursos** para gastar contadores, conjurar e descansar. As ações usam a configuração salva.
- **Dano e reversão.** O mestre usa **Aplicar dano do cartão**, seleciona uma ficha D&D 2024 e confirma. A ficha aceita partes de dano com tipos distintos. O mestre pode usar **Reverter última alteração de PV** enquanto a ficha estiver na revisão da ação.
- **Histórico.** **Carregar mensagens anteriores** aparece quando há outra página autorizada. Mensagens privadas entram apenas nas páginas do autor e destinatário. O histórico e a recuperação HTTP consultam a visibilidade atual dos anexos.

### Histórico do Ciclo 2

- **Biblioteca.** Abra **Mapas e biblioteca**. Em **Organizar pastas**, crie pastas e subpastas. Selecione uma pasta e use **Configurar pasta** para movê-la ou tornar privada. **Novo documento** oferece título, Markdown básico, pasta e opção **Somente mestre**. **Editar documento** também permite movê-lo. **Compartilhar handout** dá acesso direto aos jogadores marcados. Desmarque e salve para recolher.
- **D&D 2024.** Em **Novo personagem**, escolha **D&D 2024**. Preencha atributos, nível e proficiências, atribua a ficha e salve. Ao reabri-la, **Rolar pela ficha** usa os valores salvos e publica um cartão para o autor e os mestres. Fichas básicas e D&D 5e continuam disponíveis.
- **Combate.** Adicione o personagem ao rastreador e use **Rolar iniciativa de** para a ficha D&D 2024. Em **Ação de pontos de vida**, escolha dano, cura ou PV temporários, informe a quantidade e aplique. O servidor sincroniza os PV visíveis na ficha e nos tokens vinculados.

### Histórico do Ciclo 1

- **ROOM-01/09.** O menu **Convidar jogadores** em uma mesa abre a gestão de links. O mestre usa **Criar convite** e envia um link por pessoa. O link autoriza um jogador, tem uso único e expira em 24 horas. Ao abrir a URL, a pessoa entra ou se cadastra e usa **Aceitar convite**. O mestre pode revogar links ainda ativos. A base de desenvolvimento precisa receber a migration aditiva `2026_11_30_000000_create_room_invites_table` para habilitar a tela.
- **DICE-04.** No chat e em macros de rolagem, `khN` mantém os N maiores e `klN` os N menores. Exemplos `/r 2d20kh1+4`, `/r 2d20kl1+4` e `/r 4d6kh3`. O cartão mostra todos os dados e os valores mantidos. O servidor gera o resultado e persiste os componentes.
- **CHAT-01 e MAP-05.** Os cartões no chat respeitam o tipo e a identidade do registro. O histórico sem anexos pula a consulta de recursos e a cena carrega em lote os dados necessários para autorizar a projeção. [Benchmark](testing/PERFORMANCE_REPORT.md).
- **MAP-05.** Atualizações do mapa deixam a seleção do token aberta enquanto ele continuar presente na projeção autorizada. Tokens que saem da projeção deixam de estar selecionados.

## Testes e operação

Consulte [README](../README.md) para os comandos de desenvolvimento e [TEST_REPORT](testing/TEST_REPORT.md) para reproduzir a validação. O banco de testes usa PostgreSQL `freecast_test` e storage exclusivo. Testes de navegador usam 8014/8084, com contas fictícias. Desenvolvimento normal usa 8000/8082.

As variáveis necessárias estão em [`.env.example`](../.env.example). Configure `APP_URL`, `APP_KEY`, `DB_*`, `REVERB_*` e `VITE_REVERB_*`, mais fila, sessão e storage da instância. Em instalação nova, gere a chave uma vez. Em instalação existente preserve a chave. Faça backup verificável antes de migrar essa instância.

Depois de conferir o backup, use o shell de desenvolvimento descrito no README para verificar e atualizar a instância configurada:

```powershell
php artisan migrate:status
php artisan migrate
```

O comando de migration dispensa seed. A migração `2026_11_30_000100_add_campaign_library` é necessária para a biblioteca. Para instalar dependências em um checkout novo, use `composer install` e `npm ci`. O teste isolado usa `Run-Part4ATests.ps1 -Action Prepare` para migrar e semear exclusivamente `freecast_test`.

## Pendências

A próxima fatia é **efeitos reutilizáveis de magia**, seguida de iniciativa coletiva e turnos. Grupos privados, biblioteca unificada, macros estruturadas, mapas avançados, piloto externo e restauração seguem pendentes. [Relatório do Ciclo 4C](audit/CYCLE_04C_REPORT.md).

[Matriz de requisitos](FEATURE_MATRIX.md) · [Roadmap](ROADMAP.md) · [Arquitetura](architecture/ARCHITECTURE.md) · [Relatório final](audit/FINAL_AUDIT.md).
