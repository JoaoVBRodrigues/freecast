# Estado do Freecast

Referência de retomada em 30/11/2026. O produto mantém a base Laravel 12 / Vue 3 / PostgreSQL / Reverb. O Ciclo 2 parte de `2518bca`. O [relatório de recuperação](audit/FINAL_AUDIT.md) preserva o histórico anterior.

## Mudanças desta rodada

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

A próxima fatia é **ações complementares da ficha D&D 2024**. Ataques com arma, dados de vida, descansos, automação de magias, iniciativa coletiva e reversão de dano seguem pendentes. A biblioteca precisa de vínculos de mapas e fichas, ordenação, busca de conteúdo e política para mudança de visibilidade de imagens usadas no histórico. Consulte o [relatório do Ciclo 2](audit/CYCLE_02_REPORT.md) para o resultado do fluxo de 36 etapas.

[Matriz de requisitos](FEATURE_MATRIX.md) · [Roadmap](ROADMAP.md) · [Arquitetura](architecture/ARCHITECTURE.md) · [Relatório final](audit/FINAL_AUDIT.md).
